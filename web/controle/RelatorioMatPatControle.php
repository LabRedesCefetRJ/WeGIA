<?php
require_once ROOT . '/dao/RelatorioMatPatDAO.php';
require_once ROOT . '/classes/RelatorioItem.php';
require_once ROOT . '/dao/RelatorioItemDAO.php';
require_once ROOT . '/html/relatorios/RelatorioMatPat.php';

class RelatorioMatPatControle
{
    private RelatorioMatPatDAO $dao;

    public function __construct()
    {
        $this->dao = new RelatorioMatPatDAO(Conexao::connect());
    }

    public function produto(array $dados): array
    {
        $idAlmoxarifado = RelatorioItem::idOpcional($dados['almoxarifado'] ?? null);
        $idProduto = RelatorioItem::idOpcional($dados['produto'] ?? null);
        $dataInicio = $dados['data_inicio'] ?? null;
        $dataFim = $dados['data_fim'] ?? null;
        if (!$idProduto || !$idAlmoxarifado) {
            throw new InvalidArgumentException('Selecione o produto e o almoxarifado.', 400);
        }
        RelatorioItem::validarPeriodo($dataInicio, $dataFim);
        $tipoMedia = $dados['tipo_media'] ?? 'dia';
        if (!in_array($tipoMedia, ['dia', 'mes', 'ano'], true)) {
            $tipoMedia = 'dia';
        }

        $entradas = $this->dao->entradas($idProduto, $idAlmoxarifado, $dataInicio, $dataFim);
        $saidas = $this->dao->saidas($idProduto, $idAlmoxarifado, $dataInicio, $dataFim);
        $produtoResumo = $this->dao->resumoProduto($idProduto, $idAlmoxarifado, $dataInicio, $dataFim, $tipoMedia);
        $nomeAlmoxarifado = $this->dao->almoxarifado($idAlmoxarifado) ?? 'Não registrado';
        $totalEntradas = array_sum(array_column($entradas, 'quantidade_entrada'));
        $totalSaidas = array_sum(array_column($saidas, 'quantidade_saida'));
        $nomeProduto = $produtoResumo['descricao'] ?? 'Não registrado';
        $unidadeMedia = ['dia' => 'dia', 'mes' => 'mês', 'ano' => 'ano'][$tipoMedia];
        $mediaConsumo = 'Não registrado';
        $divisor = (float) ($produtoResumo['divisor'] ?? 0);
        if ($divisor > 0) {
            $media = $totalSaidas / $divisor;
            $mediaConsumo = number_format($media, 2, ',', '.') . ' /' . $unidadeMedia;
        }
        $resumo = [
            'Produto' => $nomeProduto,
            'Almoxarifado' => $nomeAlmoxarifado,
            'Período' => RelatorioMatPat::periodo($dataInicio, $dataFim),
        ];

        return compact('entradas', 'saidas', 'totalEntradas', 'totalSaidas', 'produtoResumo', 'mediaConsumo', 'resumo');
    }

    public function gerar(array $dados): array
    {
        $tipo = $dados['tipo_relatorio'] ?? '';
        $periodo = ['inicio' => $dados['data_inicio'] ?? '', 'fim' => $dados['data_fim'] ?? ''];

        $origemDestino = null;
        if ($tipo === 'entrada') {
            $origemDestino = $dados['origem'] ?? null;
        } elseif ($tipo === 'saida') {
            $origemDestino = $dados['destino'] ?? null;
        }
        $categoria = in_array($tipo, ['requisicao', 'estoque', 'itens_compra'], true)
            ? ($dados['categoria_produto'] ?? null) : null;
        $responsavel = $dados['responsavel'] ?? null;
        $almoxarifado = $dados['almoxarifado'] ?? null;
        $mostrarZerados = ($dados['mostrarZerados'] ?? '') === 'on';
        $item = new RelatorioItem(
            $tipo,
            $origemDestino,
            $categoria,
            $tipo === 'entrada' ? ($dados['tiposEntrada'] ?? []) : [],
            $tipo === 'saida' ? ($dados['tiposSaida'] ?? []) : [],
            $responsavel,
            $periodo,
            $almoxarifado,
            $mostrarZerados,
            $dados['tipo_media'] ?? 'dia',
            $dados['modo_requisicao'] ?? 'movimentados'
        );
        $tipoMedia = $item->getTipoMedia();
        $modoRequisicao = $item->getModoRequisicao();

        $almoxarifado = $item->getAlmoxarifado();
        if ($tipo === 'itens_compra' && $almoxarifado === null) {
            throw new InvalidArgumentException('Selecione um almoxarifado para gerar o relatório de itens de compra.', 400);
        }

        $periodo = $item->getPeriodo();
        if ($tipo === 'requisicao' && $modoRequisicao === 'movimentados' && !$periodo['inicio'] && !$periodo['fim']) {
            $hoje = new DateTimeImmutable('today', new DateTimeZone(APP_TIMEZONE));
            $periodo['inicio'] = $hoje->modify('-365 days')->format('Y-m-d');
            $item->setPeriodo($periodo);
        }

        $filtros = [];
        if (in_array($tipo, ['entrada', 'saida'], true)) {
            $entrada = $tipo === 'entrada';
            $filtros[$entrada ? 'Origem' : 'Destino'] = $origemDestino
                ? ($entrada
                    ? $this->dao->origem($origemDestino)
                    : $this->dao->destino($origemDestino))
                : ($entrada ? 'Todas' : 'Todos');
            $nomesTipos = [];
            foreach ($entrada ? $item->getTiposEntrada() : $item->getTiposSaida() as $idTipo) {
                $nomesTipos[] = $this->dao->tipo($entrada, $idTipo) ?? ('Tipo #' . $idTipo);
            }
            $filtros[$entrada ? 'Tipos de entrada' : 'Tipos de saída'] = $nomesTipos ? implode(', ', $nomesTipos) : 'Todos';
            $filtros['Responsável'] = $responsavel
                ? $this->dao->responsavel($responsavel) : 'Todos';
        }
        $filtros['Período'] = RelatorioMatPat::periodo($periodo['inicio'], $periodo['fim']);
        $filtros['Almoxarifado'] = $almoxarifado
            ? $this->dao->almoxarifado($almoxarifado) : 'Todos';
        if (in_array($tipo, ['estoque', 'requisicao', 'itens_compra'], true)) {
            $filtros['Categoria de produto'] = $categoria
                ? $this->dao->categoria($categoria) : 'Todas';
        }
        if ($tipo === 'estoque') {
            $filtros['Produtos fora de estoque'] = $mostrarZerados ? 'Mostrar' : 'Ocultar';
        }
        if (in_array($tipo, ['saida', 'estoque', 'itens_compra'], true)) {
            $filtros['Média de saída'] = ['dia' => 'Por dia', 'mes' => 'Por mês', 'ano' => 'Por ano'][$tipoMedia] ?? 'Por dia';
        }
        if ($tipo === 'requisicao') {
            $filtros['Modelo da requisição'] = $modoRequisicao === 'completo' ? 'Todos os produtos em estoque' : 'Produtos mais movimentados';
            if ($modoRequisicao !== 'completo') {
                $filtros['Critério'] = 'Saída total igual ou superior a 10 no período selecionado';
            }
        }

        $itens = (new RelatorioItemDAO($item))->listar();
        return compact('itens', 'tipo', 'tipoMedia', 'modoRequisicao', 'filtros');
    }
}
