<?php

namespace api\modules\matPat\requisicao;

use PDO;

class RequisicaoRepository
{
    private const TIPO_TROCA = 'Troca';

    private const ACESSO_ALMOXARIFE = 'EXISTS (
        SELECT 1
        FROM almoxarife al
        JOIN funcionario f ON f.id_funcionario = al.id_funcionario
        WHERE al.id_almoxarifado = r.id_almoxarifado AND f.id_pessoa = ?
    )';

    public function __construct(private PDO $pdo)
    {
    }

    public function incluir(Requisicao $requisicao): int
    {
        $sql = "INSERT INTO requisicao (id_destino, id_almoxarifado_destino, id_almoxarifado, id_solicitante, dataHora, data_entrega_desejada, status)
                VALUES (:id_destino, :id_almoxarifado_destino, :id_almoxarifado, :id_solicitante,
                        COALESCE(:dataHora, CURRENT_TIMESTAMP), :data_entrega_desejada, 'pendente')";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_destino' => $requisicao->getId_destino(),
            ':id_almoxarifado_destino' => $requisicao->getIdAlmoxarifadoDestino(),
            ':id_almoxarifado' => $requisicao->getId_almoxarifado(),
            ':id_solicitante' => $requisicao->getId_solicitante(),
            ':dataHora' => $requisicao->getDataHora(),
            ':data_entrega_desejada' => $requisicao->getDataEntregaDesejada(),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function listarDoAlmoxarife(int $idPessoa): array
    {
        return $this->listarComDestino(self::ACESSO_ALMOXARIFE, $idPessoa);
    }

    public function listarDoSolicitante(int $idPessoa): array
    {
        return $this->listarComDestino('r.id_solicitante = ?', $idPessoa);
    }

    public function ehAlmoxarife(int $idPessoa): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM almoxarife al JOIN funcionario f ON f.id_funcionario = al.id_funcionario
             WHERE f.id_pessoa = ? LIMIT 1'
        );
        $stmt->execute([$idPessoa]);

        return $stmt->fetchColumn() !== false;
    }

    public function notificarNovaRequisicao(int $idRequisicao, int $idAlmoxarifado): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT f.id_pessoa
             FROM almoxarife al
             JOIN funcionario f ON f.id_funcionario = al.id_funcionario
             WHERE al.id_almoxarifado = ?'
        );
        $stmt->execute([$idAlmoxarifado]);
        $destinatarios = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!$destinatarios) {
            return;
        }

        $this->criarNotificacao(
            'Nova requisição de produtos',
            "A requisição #{$idRequisicao} está aguardando atendimento no seu almoxarifado.",
            'nova_requisicao',
            $this->linkNotificacao($idRequisicao),
            $destinatarios
        );
    }

    public function notificarConclusao(int $idRequisicao, int $idSolicitante): void
    {
        $this->criarNotificacao(
            'Requisição concluída',
            "A sua requisição #{$idRequisicao} foi concluída.",
            'requisicao_concluida',
            "html/matPat/minhasRequisicoes.php?id={$idRequisicao}",
            [$idSolicitante]
        );
    }

    private function criarNotificacao(string $titulo, string $mensagem, string $tipo, string $link, array $destinatarios): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO notificacao (id_recurso, titulo, mensagem, tipo, link)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([Requisicao::ID_RECURSO, $titulo, $mensagem, $tipo, $link]);
        $idNotificacao = (int) $this->pdo->lastInsertId();

        $stmt = $this->pdo->prepare(
            'INSERT INTO notificacao_destinatario (id_notificacao, id_pessoa) VALUES (?, ?)'
        );
        foreach ($destinatarios as $idPessoa) {
            $stmt->execute([$idNotificacao, $idPessoa]);
        }
    }

    public function marcarNotificacaoComoVisualizada(int $idRequisicao): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE notificacao_destinatario nd
             INNER JOIN notificacao n ON n.id_notificacao = nd.id_notificacao
             SET nd.visualizada = 1, nd.data_visualizacao = NOW()
             WHERE n.id_recurso = ? AND n.tipo = ? AND n.link = ? AND nd.visualizada = 0'
        );
        $stmt->execute([Requisicao::ID_RECURSO, 'nova_requisicao', $this->linkNotificacao($idRequisicao)]);
    }

    public function linkNotificacao(int $idRequisicao): string
    {
        return "html/matPat/listarRequisicoes.php?id={$idRequisicao}";
    }

    public function excluirNotificacaoDaRequisicao(int $idRequisicao): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM notificacao WHERE id_recurso = ? AND tipo = ? AND link = ?'
        );
        $stmt->execute([Requisicao::ID_RECURSO, 'nova_requisicao', $this->linkNotificacao($idRequisicao)]);
    }

    public function listarEmailsDosAlmoxarifes(int $idAlmoxarifado): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT TRIM(p.email)
             FROM almoxarife al
             JOIN funcionario f ON f.id_funcionario = al.id_funcionario
             JOIN pessoa p ON p.id_pessoa = f.id_pessoa
             WHERE al.id_almoxarifado = ? AND p.email IS NOT NULL'
        );
        $stmt->execute([$idAlmoxarifado]);

        return array_filter($stmt->fetchAll(PDO::FETCH_COLUMN), static fn ($email) =>
            filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        );
    }

    private function listarComDestino(string $filtro, int $idPessoa): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.id_requisicao, r.id_destino, r.id_almoxarifado_destino, r.id_almoxarifado, r.id_solicitante,
                    r.dataHora, r.data_entrega_desejada, r.status, COALESCE(ad.descricao_almoxarifado, d.nome_destino) AS nome_destino,
                    a.descricao_almoxarifado,
                    TRIM(CONCAT_WS(\' \', p.nome, p.sobrenome)) AS nome_solicitante
             FROM requisicao r
             LEFT JOIN destino d ON d.id_destino = r.id_destino
             LEFT JOIN almoxarifado ad ON ad.id_almoxarifado = r.id_almoxarifado_destino
             JOIN almoxarifado a ON a.id_almoxarifado = r.id_almoxarifado
             JOIN pessoa p ON p.id_pessoa = r.id_solicitante
             WHERE ' . $filtro . '
             ORDER BY r.dataHora DESC, r.id_requisicao DESC'
        );
        $stmt->execute([$idPessoa]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarParaAtendimento(int $idRequisicao, int $idPessoa, bool $bloquear = false): ?array
    {
        return $this->buscarComAcesso($idRequisicao, $idPessoa, self::ACESSO_ALMOXARIFE, $bloquear);
    }

    public function buscarDoSolicitante(int $idRequisicao, int $idPessoa, bool $bloquear = false): ?array
    {
        return $this->buscarComAcesso($idRequisicao, $idPessoa, 'r.id_solicitante = ?', $bloquear);
    }

    private function buscarComAcesso(int $idRequisicao, int $idPessoa, string $filtro, bool $bloquear): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.id_requisicao, r.id_destino, r.id_almoxarifado_destino, r.id_almoxarifado,
                    r.id_solicitante, r.dataHora, r.data_entrega_desejada, r.status
             FROM requisicao r
             WHERE r.id_requisicao = ? AND ' . $filtro
             . ($bloquear ? ' FOR UPDATE' : '')
        );
        $stmt->execute([$idRequisicao, $idPessoa]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function listarTiposSaida(): array
    {
        return $this->pdo->query('SELECT id_tipo, descricao FROM tipo_saida ORDER BY descricao, id_tipo')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function registrarSaida(array $requisicao, int $idPessoa, ?int $idTipo): ?int
    {
        $idDestino = $requisicao['id_destino'];
        if ($requisicao['id_almoxarifado_destino'] !== null) {
            $idTipo = $this->buscarTipoTroca('tipo_saida');
            $idDestino = $this->obterCadastroDoAlmoxarifado((int) $requisicao['id_almoxarifado_destino'], 'destino');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO saida (id_destino, id_almoxarifado, id_tipo, id_responsavel, data, hora)
             SELECT ?, ?, id_tipo, ?, CURRENT_DATE, CURRENT_TIME FROM tipo_saida WHERE id_tipo = ?'
        );
        $stmt->execute([$idDestino, $requisicao['id_almoxarifado'], $idPessoa, $idTipo]);

        return $stmt->rowCount() === 1 ? (int) $this->pdo->lastInsertId() : null;
    }

    public function registrarEntrada(int $idOrigem, int $idDestino, int $idPessoa): int
    {
        $idTipo = $this->buscarTipoTroca('tipo_entrada');
        $idOrigemCadastro = $this->obterCadastroDoAlmoxarifado($idOrigem, 'origem');
        $stmt = $this->pdo->prepare(
            'INSERT INTO entrada (id_origem, id_almoxarifado, id_tipo, id_responsavel, data, hora)
             VALUES (?, ?, ?, ?, CURRENT_DATE, CURRENT_TIME)'
        );
        $stmt->execute([$idOrigemCadastro, $idDestino, $idTipo, $idPessoa]);

        return (int) $this->pdo->lastInsertId();
    }

    private function buscarTipoTroca(string $tabela): int
    {
        $stmt = $this->pdo->prepare("SELECT id_tipo FROM {$tabela} WHERE descricao = ? ORDER BY id_tipo LIMIT 1");
        $stmt->execute([self::TIPO_TROCA]);
        $idTipo = $stmt->fetchColumn();
        if ($idTipo === false) {
            $movimento = $tabela === 'tipo_entrada' ? 'entrada' : 'saída';
            throw new \DomainException("Cadastre o tipo de {$movimento} Troca para registrar a transferência.", 409);
        }

        return (int) $idTipo;
    }

    private function obterCadastroDoAlmoxarifado(int $idAlmoxarifado, string $tabela): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO {$tabela} (nome_{$tabela}, id_almoxarifado)
             SELECT LEFT(descricao_almoxarifado, 100), id_almoxarifado
             FROM almoxarifado WHERE id_almoxarifado = ?
             ON DUPLICATE KEY UPDATE id_{$tabela} = LAST_INSERT_ID(id_{$tabela})"
        );
        $stmt->execute([$idAlmoxarifado]);

        return (int) $this->pdo->lastInsertId();
    }

    public function atualizarAtendimento(int $idRequisicao, string $status, int $idSaida, ?int $idEntrada): void
    {
        $stmt = $this->pdo->prepare('UPDATE requisicao SET status = ?, id_saida = ?, id_entrada = ? WHERE id_requisicao = ?');
        $stmt->execute([$status, $idSaida, $idEntrada, $idRequisicao]);
    }

    public function almoxarifadosAtivos(int $idOrigem, int $idDestino): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_almoxarifado FROM almoxarifado
             WHERE id_almoxarifado IN (?, ?) AND ativo = 1
             ORDER BY id_almoxarifado FOR UPDATE'
        );
        $stmt->execute([$idOrigem, $idDestino]);

        return count($stmt->fetchAll(PDO::FETCH_COLUMN)) === 2;
    }

    public function listarEstoque(int $idAlmoxarifado): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_produto, qtd FROM estoque WHERE id_almoxarifado = ?'
        );
        $stmt->execute([$idAlmoxarifado]);

        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function bloquearEstoque(int $idAlmoxarifado, array $idsProdutos): array
    {
        $parametros = implode(', ', array_fill(0, count($idsProdutos), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT id_produto, qtd FROM estoque
             WHERE id_almoxarifado = ? AND id_produto IN ($parametros)
             ORDER BY id_produto FOR UPDATE"
        );
        $stmt->execute([$idAlmoxarifado, ...$idsProdutos]);

        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function listarOpcoes(?int $idAlmoxarifado = null): array
    {
        return [
            'almoxarifados' => $this->pdo->query(
                'SELECT id_almoxarifado, descricao_almoxarifado
                 FROM almoxarifado WHERE ativo = 1 ORDER BY descricao_almoxarifado'
            )->fetchAll(PDO::FETCH_ASSOC),
            'produtos' => $this->listarProdutosParaCadastro($idAlmoxarifado),
        ];
    }

    private function listarProdutosParaCadastro(?int $idAlmoxarifado): array
    {
        if ($idAlmoxarifado === null) {
            return $this->pdo->query(
                'SELECT p.id_produto, p.descricao, p.codigo, u.descricao_unidade,
                        c.id_categoria_produto, c.descricao_categoria
                 FROM produto p
                 LEFT JOIN unidade u ON u.id_unidade = p.id_unidade
                 LEFT JOIN categoria_produto c ON c.id_categoria_produto = p.id_categoria_produto
                 WHERE p.ativo = 1 AND COALESCE(p.oculto, 0) = 0
                 ORDER BY c.descricao_categoria, p.descricao, p.codigo, p.id_produto'
            )->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt = $this->pdo->prepare(
            'SELECT p.id_produto, p.descricao, p.codigo, u.descricao_unidade,
                    c.id_categoria_produto, c.descricao_categoria, e.qtd AS qtd_disponivel
             FROM estoque e
             JOIN produto p ON p.id_produto = e.id_produto
             LEFT JOIN unidade u ON u.id_unidade = p.id_unidade
             LEFT JOIN categoria_produto c ON c.id_categoria_produto = p.id_categoria_produto
             JOIN almoxarifado a ON a.id_almoxarifado = e.id_almoxarifado
             WHERE e.id_almoxarifado = ? AND e.qtd > 0 AND a.ativo = 1
               AND p.ativo = 1 AND COALESCE(p.oculto, 0) = 0
             ORDER BY c.descricao_categoria, p.descricao, p.codigo, p.id_produto'
        );
        $stmt->execute([$idAlmoxarifado]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarUm(int $idRequisicao): ?Requisicao
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_requisicao, id_destino, id_almoxarifado_destino, id_almoxarifado, id_solicitante, dataHora, status
             FROM requisicao
             WHERE id_requisicao = :id_requisicao'
        );
        $stmt->execute([':id_requisicao' => $idRequisicao]);
        $linha = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($linha === false) {
            return null;
        }

        $requisicao = new Requisicao(
            $linha['id_destino'],
            $linha['id_almoxarifado'],
            $linha['id_solicitante'],
            $linha['dataHora'],
            $linha['status'],
            $linha['id_almoxarifado_destino'] === null ? null : (int) $linha['id_almoxarifado_destino']
        );
        $requisicao->setId_requisicao($linha['id_requisicao']);

        return $requisicao;
    }

    public function listarPorSolicitante(int $idSolicitante): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_requisicao, id_destino, id_almoxarifado_destino, id_almoxarifado, id_solicitante, dataHora, status
             FROM requisicao
             WHERE id_solicitante = :id_solicitante
             ORDER BY dataHora DESC, id_requisicao DESC'
        );
        $stmt->execute([':id_solicitante' => $idSolicitante]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function atualizar(Requisicao $requisicao, int $idSolicitante): bool
    {
        $sql = "UPDATE requisicao
                SET id_destino = :id_destino, id_almoxarifado_destino = :id_almoxarifado_destino,
                    id_almoxarifado = :id_almoxarifado,
                    data_entrega_desejada = :data_entrega_desejada
                WHERE id_requisicao = :id_requisicao
                  AND id_solicitante = :id_solicitante
                  AND status = 'pendente'";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_destino' => $requisicao->getId_destino(),
            ':id_almoxarifado_destino' => $requisicao->getIdAlmoxarifadoDestino(),
            ':id_almoxarifado' => $requisicao->getId_almoxarifado(),
            ':id_requisicao' => $requisicao->getId_requisicao(),
            ':data_entrega_desejada' => $requisicao->getDataEntregaDesejada(),
            ':id_solicitante' => $idSolicitante,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function excluirPendente(int $idRequisicao, int $idPessoa): void
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM requisicao WHERE id_requisicao = ? AND id_solicitante = ?
             AND status = 'pendente'"
        );
        $stmt->execute([$idRequisicao, $idPessoa]);
    }

}
