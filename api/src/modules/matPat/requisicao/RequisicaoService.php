<?php

namespace api\modules\matPat\requisicao;

use api\contracts\services\RequisicaoServiceInterface;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

class RequisicaoService implements RequisicaoServiceInterface
{
    public function __construct(
        private PDO $pdo,
        private RequisicaoRepository $requisicoes,
        private ItemRequisicaoRepository $itens
    ) {
    }

    public function listarDoAlmoxarife(int $idPessoa): array
    {
        return $this->requisicoes->listarDoAlmoxarife($idPessoa);
    }

    public function listarDoSolicitante(int $idPessoa): array
    {
        return $this->requisicoes->listarDoSolicitante($idPessoa);
    }

    public function detalharDoSolicitante(int $idRequisicao, int $idPessoa): ?array
    {
        $requisicao = $this->requisicoes->buscarDoSolicitante($idRequisicao, $idPessoa);
        if ($requisicao === null) {
            return null;
        }

        return $requisicao + [
            'itens' => $this->itens->listarParaAtendimento(
                $idRequisicao,
                (int) $requisicao['id_almoxarifado'],
                $requisicao['id_almoxarifado_destino'] === null ? null : (int) $requisicao['id_almoxarifado_destino']
            ),
        ];
    }

    public function editar(int $idRequisicao, int $idPessoa, array $dados): ?int
    {
        return $this->salvar($idPessoa, $dados, $idRequisicao);
    }

    public function excluir(int $idRequisicao, int $idPessoa): bool
    {
        $this->pdo->beginTransaction();
        try {
            if ($this->bloquearRequisicaoPendenteDoSolicitante($idRequisicao, $idPessoa) === null) {
                $this->pdo->rollBack();
                return false;
            }

            $this->requisicoes->excluirPendente($idRequisicao, $idPessoa);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $this->processarNotificacao($idRequisicao, 'excluir aviso', fn () =>
            $this->requisicoes->excluirNotificacaoDaRequisicao($idRequisicao)
        );

        return true;
    }

    private function bloquearRequisicaoPendenteDoSolicitante(int $idRequisicao, int $idPessoa): ?array
    {
        $requisicao = $this->requisicoes->buscarDoSolicitante($idRequisicao, $idPessoa, true);
        if ($requisicao === null) {
            return null;
        }

        if ($requisicao['status'] !== 'pendente') {
            throw new DomainException('Somente requisições pendentes podem ser editadas ou excluídas.');
        }

        return $requisicao;
    }

    public function detalharAtendimento(int $idRequisicao, int $idPessoa): ?array
    {
        $requisicao = $this->requisicoes->buscarParaAtendimento($idRequisicao, $idPessoa);
        if ($requisicao === null) {
            return null;
        }

        return $requisicao + [
            'itens' => $this->itens->listarParaAtendimento(
                $idRequisicao,
                (int) $requisicao['id_almoxarifado'],
                $requisicao['id_almoxarifado_destino'] === null ? null : (int) $requisicao['id_almoxarifado_destino']
            ),
            'tipos_saida' => $requisicao['id_almoxarifado_destino'] === null ? $this->requisicoes->listarTiposSaida() : [],
        ];
    }

    public function atender(int $idRequisicao, int $idPessoa, array $dados): ?array
    {
        $this->pdo->beginTransaction();
        try {
            $requisicao = $this->requisicoes->buscarParaAtendimento($idRequisicao, $idPessoa, true);
            if ($requisicao === null) {
                $this->pdo->rollBack();
                return null;
            }

            if (($dados['acao'] ?? 'entregar') !== 'entregar') {
                throw new InvalidArgumentException('Ação de atendimento inválida.');
            }

            if ($requisicao['status'] !== 'pendente') {
                throw new DomainException('Esta requisição já foi finalizada.');
            }

            $resultado = $this->confirmarEntrega($requisicao, $idPessoa, $dados);
            $this->requisicoes->atualizarAtendimento($idRequisicao, $resultado['status'], $resultado['id_saida'], $resultado['id_entrada']);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }

        $this->processarNotificacao($idRequisicao, 'marcar aviso como visualizado', fn () =>
            $this->requisicoes->marcarNotificacaoComoVisualizada($idRequisicao)
        );
        if ($resultado['status'] === 'concluida') {
            $this->processarNotificacao($idRequisicao, 'notificar conclusão', fn () =>
                $this->requisicoes->notificarConclusao($idRequisicao, (int) $requisicao['id_solicitante'])
            );
        }

        return $resultado;
    }

    private function confirmarEntrega(array $requisicao, int $idPessoa, array $dados): array
    {
        $idTipo = $this->inteiroPositivo($dados['id_tipo_saida'] ?? null);
        $quantidades = $dados['quantidades'] ?? null;
        $itens = $this->itens->listarPorRequisicao((int) $requisicao['id_requisicao']);

        $idDestino = $requisicao['id_almoxarifado_destino'];
        if ($idDestino === null && !$idTipo) {
            throw new InvalidArgumentException('Informe o tipo de saída.');
        }
        if (!is_array($quantidades) || !$itens || count($itens) !== count($quantidades)) {
            throw new InvalidArgumentException('Informe a quantidade entregue de cada produto.');
        }
        if ($idDestino !== null && !$this->requisicoes->almoxarifadosAtivos((int) $requisicao['id_almoxarifado'], (int) $idDestino)) {
            throw new DomainException('Os almoxarifados de origem e destino precisam estar ativos para transferir produtos.');
        }

        $estoque = $this->requisicoes->bloquearEstoque(
            (int) $requisicao['id_almoxarifado'],
            array_column($itens, 'id_produto')
        );
        $status = 'concluida';
        foreach ($itens as $item) {
            $idItem = $item['id_item_requisicao'];
            $solicitada = (int) $item['qtd_solicitada'];
            $valor = $quantidades[$idItem] ?? null;
            $quantidade = is_int($valor) || is_string($valor)
                ? filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $solicitada]])
                : false;

            if ($quantidade === false) {
                throw new InvalidArgumentException('A quantidade entregue deve estar entre zero e a quantidade solicitada.');
            }

            if ($quantidade > max(0, (int) ($estoque[$item['id_produto']] ?? 0))) {
                throw new DomainException('O estoque mudou e é insuficiente para a entrega informada.');
            }

            $quantidades[$idItem] = $quantidade;
            if ($quantidade < $solicitada) {
                $status = 'parcial';
            }
        }

        if (max($quantidades) === 0) {
            throw new InvalidArgumentException('Informe uma quantidade entregue maior que zero para pelo menos um produto.');
        }

        $idSaida = $this->requisicoes->registrarSaida($requisicao, $idPessoa, $idTipo ?: null);
        if ($idSaida === null) {
            throw new InvalidArgumentException('Tipo de saída inválido.');
        }

        $idEntrada = $idDestino === null ? null : $this->requisicoes->registrarEntrada(
            (int) $requisicao['id_almoxarifado'],
            (int) $idDestino,
            $idPessoa
        );
        foreach ($itens as $item) {
            $quantidade = $quantidades[$item['id_item_requisicao']];
            $this->itens->registrarEntrega($idSaida, $item, $quantidade);
            if ($idEntrada !== null && $quantidade > 0) {
                $this->itens->registrarItemEntrada($idEntrada, (int) $idDestino, (int) $item['id_produto'], $quantidade);
            }
        }

        return ['status' => $status, 'id_saida' => $idSaida, 'id_entrada' => $idEntrada];
    }

    public function listarEstoqueDestino(int $idAlmoxarifado): array
    {
        return $this->requisicoes->listarEstoque($idAlmoxarifado);
    }

    public function listarOpcoes(?int $idAlmoxarifado = null): array
    {
        return $this->requisicoes->listarOpcoes($idAlmoxarifado);
    }

    public function incluir(int $idSolicitante, array $dados): int
    {
        $idRequisicao = $this->salvar($idSolicitante, $dados);
        $this->avisarAlmoxarifes($idRequisicao, (int) $dados['id_almoxarifado']);

        return $idRequisicao;
    }

    private function avisarAlmoxarifes(int $idRequisicao, int $idAlmoxarifado): void
    {
        try {
            $destinatarios = $this->requisicoes->listarEmailsDosAlmoxarifes($idAlmoxarifado);
            if (!$destinatarios) {
                return;
            }

            require_once dirname(__DIR__, 5) . '/web/controle/EmailControle.php';
            $email = new \EmailControle($this->pdo);
            if (!$email->isEnabled() || !$email->isConfigured()) {
                error_log("Requisição {$idRequisicao}: aviso por e-mail não enviado. SMTP desativado ou incompleto.");
                return;
            }

            $url = rtrim(WWW, '/') . '/' . $this->requisicoes->linkNotificacao($idRequisicao);
            $link = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
            $mensagem = "<p>A requisição #{$idRequisicao} está aguardando atendimento no seu almoxarifado.</p>"
                . "<p><a href=\"{$link}\">Abrir requisição no WeGIA</a></p>";

            $resultado = $email->enviarEmailMultiplo(
                array_values($destinatarios),
                "WeGIA | Requisição #{$idRequisicao} pendente",
                $mensagem
            );
            if (!$resultado['success']) {
                error_log("Requisição {$idRequisicao}: falha ao enviar aviso para {$resultado['falhas']} almoxarife(s).");
            }
        } catch (Throwable $e) {
            error_log("Requisição {$idRequisicao}: não foi possível enviar o aviso por e-mail (" . get_class($e) . ').');
        }
    }

    private function salvar(int $idSolicitante, array $dados, ?int $idRequisicao = null): ?int
    {
        $idDestino = $this->inteiroPositivo($dados['id_almoxarifado_destino'] ?? null);
        $idAlmoxarifado = $this->inteiroPositivo($dados['id_almoxarifado'] ?? null);

        if (!$idDestino || $idDestino === $idAlmoxarifado) {
            throw new InvalidArgumentException('Selecione um almoxarifado de destino diferente do almoxarifado de origem.');
        }

        if (!$idAlmoxarifado) {
            throw new InvalidArgumentException('Almoxarifado inválido.');
        }

        if (!is_array($dados['itens'] ?? null)) {
            throw new InvalidArgumentException('A lista de produtos é inválida.');
        }

        $itens = $this->validarItens($dados['itens']);
        $dataEntregaDesejada = $dados['data_entrega_desejada'] ?? null;
        $dataHora = (new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE)))->format('Y-m-d H:i:s');
        $requisicao = new Requisicao(null, $idAlmoxarifado, $idSolicitante, $dataHora, idAlmoxarifadoDestino: $idDestino);
        $novaRequisicao = $idRequisicao === null;

        $this->pdo->beginTransaction();
        try {
            if ($idRequisicao !== null) {
                $requisicaoAtual = $this->bloquearRequisicaoPendenteDoSolicitante($idRequisicao, $idSolicitante);
                if ($requisicaoAtual === null) {
                    $this->pdo->rollBack();
                    return null;
                }
                $dataHora = $requisicaoAtual['dataHora'];
                if (!array_key_exists('data_entrega_desejada', $dados)) {
                    $dataEntregaDesejada = $requisicaoAtual['data_entrega_desejada'];
                }
            }
            $requisicao->setDataEntregaDesejada(
                $this->validarDataEntregaDesejada($dataEntregaDesejada, substr($dataHora, 0, 10))
            );

            if (!$this->requisicoes->almoxarifadosAtivos($idAlmoxarifado, $idDestino)) {
                throw new InvalidArgumentException('Selecione almoxarifados ativos para a origem e o destino.');
            }

            $estoque = $this->requisicoes->listarEstoque($idAlmoxarifado);
            foreach ($itens as $item) {
                $idProduto = $item['id_produto'];
                if (!array_key_exists($idProduto, $estoque)) {
                    throw new InvalidArgumentException('Produto sem estoque no almoxarifado selecionado.');
                }

                if ((int) $estoque[$idProduto] < $item['qtd_solicitada']) {
                    throw new InvalidArgumentException('Quantidade solicitada maior que o estoque disponível.');
                }
            }

            if ($idRequisicao === null) {
                $idRequisicao = $this->requisicoes->incluir($requisicao);
            } else {
                $requisicao->setId_requisicao($idRequisicao);
                $this->requisicoes->atualizar($requisicao, $idSolicitante);
                $this->itens->removerItensDaRequisicao($idRequisicao);
            }

            foreach ($itens as $item) {
                $registro = new ItemRequisicao($idRequisicao, $item['id_produto'], $item['qtd_solicitada']);
                if ($this->itens->incluir($registro, $idSolicitante) === null) {
                    throw new RuntimeException('Erro ao cadastrar item da requisição.');
                }
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }

        if ($novaRequisicao) {
            $this->processarNotificacao($idRequisicao, 'notificar cadastro', function () use ($idRequisicao, $idSolicitante): void {
                $requisicao = $this->requisicoes->buscarDoSolicitante($idRequisicao, $idSolicitante, true);
                if (($requisicao['status'] ?? null) === 'pendente') {
                    $this->requisicoes->notificarNovaRequisicao($idRequisicao, (int) $requisicao['id_almoxarifado']);
                }
            });
        }

        return $idRequisicao;
    }

    private function processarNotificacao(int $idRequisicao, string $acao, callable $operacao): void
    {
        try {
            $this->pdo->beginTransaction();
            $operacao();
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                try {
                    $this->pdo->rollBack();
                } catch (Throwable $erroRollback) {
                    error_log("Requisição {$idRequisicao}: falha ao reverter notificação (" . get_class($erroRollback) . ').');
                }
            }

            error_log("Requisição {$idRequisicao}: falha ao {$acao} (" . get_class($e) . ').');
        }
    }

    private function validarDataEntregaDesejada(mixed $valor, string $dataRequisicao): ?string
    {
        if ($valor === null) {
            return null;
        }

        if (!is_string($valor) || !preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $valor, $partes)
            || !checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])) {
            throw new InvalidArgumentException('Data de entrega desejada inválida.');
        }

        if ($valor < $dataRequisicao) {
            throw new InvalidArgumentException('A data de entrega desejada deve ser igual ou posterior à data da requisição.');
        }

        return $valor;
    }

    private function inteiroPositivo(mixed $valor): int|false
    {
        if (!is_int($valor) && !is_string($valor)) {
            return false;
        }

        return filter_var($valor, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647],
        ]);
    }

    private function validarItens(array $itens): array
    {
        if ($itens === [] || !array_is_list($itens)) {
            throw new InvalidArgumentException(
                'A requisição precisa ter pelo menos um produto.'
            );
        }

        $produtosEncontrados = [];
        $itensValidados = [];

        foreach ($itens as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException(
                    'Formato de item inválido.'
                );
            }

            $idProduto = $this->inteiroPositivo($item['id_produto'] ?? null);

            $quantidade = $this->inteiroPositivo($item['qtd_solicitada'] ?? null);

            if (!$idProduto || $idProduto < 1) {
                throw new InvalidArgumentException(
                    'Produto inválido.'
                );
            }

            if (!$quantidade || $quantidade < 1) {
                throw new InvalidArgumentException(
                    'A quantidade deve ser maior que zero.'
                );
            }

            if (isset($produtosEncontrados[$idProduto])) {
                throw new InvalidArgumentException(
                    'Produto duplicado na requisição.'
                );
            }

            $produtosEncontrados[$idProduto] = true;

            $itensValidados[] = [
                'id_produto' => $idProduto,
                'qtd_solicitada' => $quantidade
            ];
        }

        return $itensValidados;
    }
}
