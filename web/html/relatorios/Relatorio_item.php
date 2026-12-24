<?php
require_once ROOT . '/classes/Util.php';

class Item
{
    public static function display(array $itens, string $relatorio, string $tipoMedia)
    {
        $tot_val = 0;

        foreach ($itens as $item) {
            if ($relatorio == 'estoque' || $relatorio == 'itens_compra') {
                $class = '';
                if ($item['qtd_total'] < 0) {
                    $item['valor_total'] = 0;
                    $class = 'class="table-danger"';
                }

                $grupoTd = '';
                $minimaTd = '';
                $mediaTd = '<td>'. number_format($item['media_saida'], 2) .' /' . htmlspecialchars($tipoMedia, ENT_QUOTES, 'UTF-8') .'</td>';
                if ($relatorio == 'itens_compra') {
                    $minimaTd = '<td>' . htmlspecialchars($item['qtd_minima']) . '</td>';
                } else {
                    $grupoTd = '<td>' . htmlspecialchars($item['descricao_grupo'] ?? 'Sem grupo', ENT_QUOTES, 'UTF-8') . '</td>';
                }

                echo ('
                <tr ' . $class . '>
                    <td scope="row" class="align-right">' . htmlspecialchars($item['qtd_total']) . '</td>
                    ' . $minimaTd  . $mediaTd . '
                    <td>' . htmlspecialchars($item['descricao'], ENT_QUOTES, 'UTF-8') . '</td>
                    ' . $grupoTd . '
                    <td>R$ ' . number_format($item['PrecoMedio'], 2) . '</td>
                    <td>' . htmlspecialchars($item['unidade'], ENT_QUOTES, 'UTF-8') . '</td>
                    <td>R$ ' . number_format($item['valor_total'], 2) . '</td>
                </tr>
            ');
            } else {
                $util = new Util();
                $tipo_label = !empty($item['tipo']) ? htmlspecialchars($item['tipo'], ENT_QUOTES, 'UTF-8') : 'N/A';

                $classe_tipo = Util::getClassePorTipo($tipo_label);

                if($relatorio == 'saida') {
                
                    echo ('
                    <tr>
                        <td scope="row" class="align-right">' . htmlspecialchars($item['qtd_total']) . '</td>
                        <td>'. number_format($item['media_saida'], 2) .' /' . htmlspecialchars($tipoMedia, ENT_QUOTES, 'UTF-8') .'</td>
                        <td>' . htmlspecialchars($item['descricao'], ENT_QUOTES, 'UTF-8') . '</td>
                        <td><span class="badge ' . $classe_tipo . '">' . $tipo_label . '</span></td>
                        <td>' . htmlspecialchars($util->formatoDataDMY($item['data']), ENT_QUOTES, 'UTF-8') . '</td>
                        <td>R$ ' . number_format($item['valor_unitario'], 2) . '</td>
                        <td>' . htmlspecialchars($item['unidade'], ENT_QUOTES, 'UTF-8') . '</td>
                        <td>R$ ' . number_format($item['valor_total'], 2) . '</td>
                    </tr>
                ');
                } else {
                    echo ('
                        <tr>
                            <td scope="row" class="align-right">' . htmlspecialchars($item['qtd_total']) . '</td>
                            <td>' . htmlspecialchars($item['descricao'], ENT_QUOTES, 'UTF-8') . '</td>
                            <td><span class="badge ' . $classe_tipo . '">' . $tipo_label . '</span></td>
                            <td>' . htmlspecialchars($util->formatoDataDMY($item['data']), ENT_QUOTES, 'UTF-8') . '</td>
                            <td>R$ ' . number_format($item['valor_unitario'], 2) . '</td>
                            <td>' . htmlspecialchars($item['unidade'], ENT_QUOTES, 'UTF-8') . '</td>
                            <td>R$ ' . number_format($item['valor_total'], 2) . '</td>
                        </tr>
                    ');
                }
            }

            $tot_val += $item['valor_total'];
        }

        if ($relatorio == 'saida') {
            echo ('
                <tr class="table-info">
                    <td scope="row" colspan="7">Valor total:</td>
                    <td>R$ ' . number_format($tot_val, 2) . '</td>
                </tr>
            ');
        } else {
            echo ('
                <tr class="table-info">
                    <td scope="row" colspan="6">Valor total:</td>
                    <td>R$ ' . number_format($tot_val, 2) . '</td>
                </tr>
            ');
        }
    }

    public static function displayRequisicao(array $produtos, string $modoRequisicao)
    {

        if (empty($produtos)) {
            echo '<p>Nenhum produto encontrado para gerar o relatório de requisição.</p>';
            return;
        }

        $produtosPorCategoria = [];

        foreach ($produtos as $produto) {
            $categoria = $produto['descricao_categoria'] ?: 'Sem categoria';
            $produtosPorCategoria[$categoria][] = $produto;
        }

        $produtosPorFolha = 10;

        foreach ($produtosPorCategoria as $categoria => $listaProdutos) {
	        if ($modoRequisicao === 'movimentados') {
		        $listaProdutos = array_slice($listaProdutos, 0, 8);

		        for ($i = 1; $i <= 2; $i++) {
	                $listaProdutos[] = [
		                'id_produto' => null,
		                'descricao' => '',
		                'descricao_categoria' => $categoria,
		                'linha_manual' => true
	                ];
                }
	        }

	        $folhas = array_chunk($listaProdutos, $produtosPorFolha);
            $totalFolhas = count($folhas);

            foreach ($folhas as $indiceFolha => $produtosFolha) {
                $numeroFolha = $indiceFolha + 1;

                echo '<section class="folha-requisicao">';
                echo '<div class="cabecalho-requisicao">';
                echo htmlspecialchars(mb_strtoupper($categoria, 'UTF-8')) . ' &nbsp; | &nbsp; ';
                echo 'FOLHA ' . $numeroFolha . '/' . $totalFolhas . ' &nbsp; | &nbsp; ';
                echo 'MÊS/ANO: ____/________';
                echo '</div>';

                echo '<div class="instrucao-requisicao">';
                echo 'Anote a quantidade retirada no quadrinho do dia. Se houver mais de uma saída no mesmo dia, escreva no mesmo espaço separando os números.';
                echo '</div>';

                echo '<table class="tabela-requisicao">';

                foreach ($produtosFolha as $produto) {
                    echo '<tr>';

                    $isLinhaManual = !empty($produto['linha_manual']);

                    echo '<td class="produto-requisicao' . ($isLinhaManual ? ' produto-requisicao-manual' : '') . '" rowspan="2">';

                    if ($isLinhaManual) {
	                    echo '<div class="texto-produto-manual">OUTRO PRODUTO:</div>';
	                    echo '<div class="linha-produto-manual"></div>';
                    } else {
	                    echo htmlspecialchars($produto['descricao'], ENT_QUOTES, 'UTF-8');
                    }

                    echo '</td>';

                    for ($dia = 1; $dia <= 16; $dia++) {
                        echo '<td class="dia-requisicao dia-azul">';
                        echo str_pad($dia, 2, '0', STR_PAD_LEFT);
                        echo '</td>';
                    }

                    echo '</tr>';

                    echo '<tr>';

                    for ($dia = 17; $dia <= 31; $dia++) {
                        echo '<td class="dia-requisicao">';
                        echo str_pad($dia, 2, '0', STR_PAD_LEFT);
                        echo '</td>';
                    }

                    echo '<td class="dia-requisicao total-requisicao">TOT.</td>';

                    echo '</tr>';
                }

                echo '</table>';
                echo '<div class="rodape-requisicao">Controle mensal de requisição - modelo compacto</div>';
                echo '</section>';
            }
        }
    }
}
