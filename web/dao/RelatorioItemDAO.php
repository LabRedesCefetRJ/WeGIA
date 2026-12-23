<?php
require_once __DIR__ . '/RelatorioMatPatDAO.php';
require_once ROOT . '/classes/RelatorioItem.php';

class RelatorioItemDAO
{

    private RelatorioItem $item;
    private $query;
    private $paramsExternos = [];
    private $DDL_cmd;

    public function __construct(RelatorioItem $item)
    {
        $this->item = $item;
    }

    private function param($params, $cont)
    {
        if ($cont) {
            return $params . ' AND ';
        }
        return $params;
    }

    private function entrada()
    {
        if ($this->item->hasValue()) {
            $params = "WHERE ientrada.qtd > 0 AND ientrada.oculto = false AND entrada.ativo = 1 AND almoxarifado.ativo = 1 AND produto.ativo = 1";
            $cont = 2;

            if ($this->item->getOrigem()) {
                $params = $this->param($params, $cont) . ' origem.id_origem = :idOrigem ';
                $this->paramsExternos[':idOrigem'] = $this->item->getOrigem();
                $cont++;
            }

            if ($this->item->getTipo()) {
                $params = $this->param($params, $cont) . ' tipo_entrada.id_tipo = :idTipo ';
                $this->paramsExternos[':idTipo'] = $this->item->getTipo();
                $cont++;
            }

            if (!$this->item->getTipo() && $this->item->getTiposEntrada()) {
                $marcadores = [];
                foreach ($this->item->getTiposEntrada() as $indice => $idTipo) {
                    $marcador = ':tipoEntrada' . $indice;
                    $marcadores[] = $marcador;
                    $this->paramsExternos[$marcador] = $idTipo;
                }
                $params = $this->param($params, $cont) . ' tipo_entrada.id_tipo IN (' . implode(', ', $marcadores) . ') ';
                $cont++;
            }

            if ($this->item->getResponsavel()) {
                $params = $this->param($params, $cont) . ' pessoa.id_pessoa = :idPessoa ';
                $this->paramsExternos[':idPessoa'] = $this->item->getResponsavel();
                $cont++;
            }

            if ($this->item->getAlmoxarifado()) {
                $params = $this->param($params, $cont) . ' almoxarifado.id_almoxarifado = :idAlmoxarifado ';
                $this->paramsExternos[':idAlmoxarifado'] = $this->item->getAlmoxarifado();
                $cont++;
            }

            if ($this->item->getPeriodo()['inicio']) {
                $params = $this->param($params, $cont) . ' entrada.data >= :dataInicio ';
                $this->paramsExternos[':dataInicio'] = $this->item->getPeriodo()['inicio'];
                $cont++;
            }

            if ($this->item->getPeriodo()['fim']) {
                $params = $this->param($params, $cont) . ' entrada.data <= :dataFim ';
                $this->paramsExternos[':dataFim'] = $this->item->getPeriodo()['fim'];
                $cont++;
            }

            $this->setQuery("
                SELECT 
                    SUM(ientrada.qtd) as qtd_total, 
                    produto.descricao, 
                    SUM(ientrada.qtd * ientrada.valor_unitario) as valor_total, 
                    ientrada.valor_unitario, 
                    entrada.data as data,
                    unidade.descricao_unidade as unidade,
                    tipo_entrada.id_tipo AS id_tipo,
                    tipo_entrada.descricao as tipo
                FROM ientrada 
                LEFT JOIN produto ON produto.id_produto = ientrada.id_produto 
                LEFT JOIN entrada ON entrada.id_entrada = ientrada.id_entrada 
                LEFT JOIN origem ON origem.id_origem = entrada.id_origem 
                LEFT JOIN tipo_entrada ON tipo_entrada.id_tipo = entrada.id_tipo 
                LEFT JOIN almoxarifado ON almoxarifado.id_almoxarifado = entrada.id_almoxarifado 
                LEFT JOIN pessoa ON pessoa.id_pessoa = entrada.id_responsavel
                LEFT JOIN unidade ON unidade.id_unidade = produto.id_unidade
                $params
                GROUP BY 
                ientrada.id_produto,
                ientrada.valor_unitario,
                tipo_entrada.id_tipo,
                tipo_entrada.descricao
                ORDER BY produto.descricao
            ");
        } else {
            $this->setQuery("
                SELECT 
                    SUM(ientrada.qtd) as qtd_total, 
                    produto.descricao, 
                    SUM(ientrada.qtd * ientrada.valor_unitario) as valor_total,
                    ientrada.valor_unitario, 
                    entrada.data as data,
                    unidade.descricao_unidade as unidade,
                    tipo_entrada.id_tipo AS id_tipo,
                    tipo_entrada.descricao as tipo
                FROM ientrada 
                LEFT JOIN produto ON produto.id_produto = ientrada.id_produto 
                LEFT JOIN entrada ON entrada.id_entrada = ientrada.id_entrada
                LEFT JOIN tipo_entrada ON tipo_entrada.id_tipo = entrada.id_tipo
                LEFT JOIN almoxarifado ON almoxarifado.id_almoxarifado = entrada.id_almoxarifado
                LEFT JOIN unidade ON unidade.id_unidade = produto.id_unidade
                WHERE ientrada.qtd > 0 AND ientrada.oculto = false AND entrada.ativo = 1 AND almoxarifado.ativo = 1 AND produto.ativo = 1
                GROUP BY 
                ientrada.id_produto,
                ientrada.valor_unitario,
                tipo_entrada.id_tipo,
                tipo_entrada.descricao
                ORDER BY produto.descricao
            ");
        }
    }


    //analisar método
    private function saida()
    {
        if ($this->item->hasValue() || $this->item->getRelatorio() === 'saida') {
            $params = "WHERE isaida.qtd > 0 AND isaida.oculto = false AND saida.ativo = 1 AND almoxarifado.ativo = 1 AND produto.ativo = 1";
            $cont = 2;

            if ($this->item->getDestino()) {
                $params = $this->param($params, $cont) . ' destino.id_destino = :idDestino ';
                $this->paramsExternos[':idDestino'] = $this->item->getDestino();
                $cont++;
            }

            if ($this->item->getTipo()) {
                $params = $this->param($params, $cont) . ' tipo_saida.id_tipo = :idTipo ';
                $this->paramsExternos[':idTipo'] = $this->item->getTipo();
                $cont++;
            }

            if (!$this->item->getTipo() && $this->item->getTiposSaida()) {
                $marcadores = [];
                foreach ($this->item->getTiposSaida() as $indice => $idTipo) {
                    $marcador = ':tipoSaida' . $indice;
                    $marcadores[] = $marcador;
                    $this->paramsExternos[$marcador] = $idTipo;
                }
                $params = $this->param($params, $cont) . ' tipo_saida.id_tipo IN (' . implode(', ', $marcadores) . ') ';
                $cont++;
            }

            if ($this->item->getResponsavel()) {
                $params = $this->param($params, $cont) . ' pessoa.id_pessoa = :idResponsavel ';
                $this->paramsExternos[':idResponsavel'] = $this->item->getResponsavel();
                $cont++;
            }

            if ($this->item->getAlmoxarifado()) {
                $params = $this->param($params, $cont) . ' almoxarifado.id_almoxarifado = :idAlmoxarifado ';
                $this->paramsExternos[':idAlmoxarifado'] = $this->item->getAlmoxarifado();
                $cont++;
            }

            if ($this->item->getPeriodo()['inicio']) {
                $params = $this->param($params, $cont) . ' saida.data >= :dataInicio ';
                $this->paramsExternos[':dataInicio'] = $this->item->getPeriodo()['inicio'];
                $cont++;
            }

            if ($this->item->getPeriodo()['fim']) {
                $params = $this->param($params, $cont) . ' saida.data <= :dataFim ';
                $this->paramsExternos[':dataFim'] = $this->item->getPeriodo()['fim'];
                $cont++;
            }

            $divisor = RelatorioMatPatDAO::divisorMediaConsumoSql($this->item->getPeriodo(), $this->item->getTipoMedia(), $this->paramsExternos);

            $this->setQuery("
                SELECT 
                    SUM(isaida.qtd) as qtd_total, 
                    produto.descricao, 
                    SUM(isaida.qtd * isaida.valor_unitario) as valor_total, 
                    isaida.valor_unitario, 
                    saida.data as data,
                    unidade.descricao_unidade as unidade,
                    tipo_saida.id_tipo AS id_tipo,
                    tipo_saida.descricao as tipo,
                    ROUND(
                        SUM(isaida.qtd) / NULLIF($divisor, 0),
                        2
                    ) as media_saida
                FROM isaida 
                LEFT JOIN produto ON produto.id_produto = isaida.id_produto 
                LEFT JOIN saida ON saida.id_saida = isaida.id_saida 
                LEFT JOIN destino ON destino.id_destino = saida.id_destino 
                LEFT JOIN tipo_saida ON tipo_saida.id_tipo = saida.id_tipo 
                LEFT JOIN almoxarifado ON almoxarifado.id_almoxarifado = saida.id_almoxarifado 
                LEFT JOIN pessoa ON pessoa.id_pessoa = saida.id_responsavel 
                LEFT JOIN unidade ON unidade.id_unidade = produto.id_unidade
                $params
                GROUP BY 
                isaida.id_produto,
                isaida.valor_unitario,
                tipo_saida.id_tipo,
                tipo_saida.descricao
                ORDER BY produto.descricao
            ");
        } else {
            $this->setQuery("
                SELECT 
                    SUM(isaida.qtd) as qtd_total, 
                    produto.descricao, 
                    SUM(isaida.qtd * isaida.valor_unitario) as valor_total, 
                    isaida.valor_unitario, 
                    saida.data as data,
                    unidade.descricao_unidade as unidade,
                    tipo_saida.id_tipo AS id_tipo,
                    tipo_saida.descricao as tipo
                FROM isaida 
                LEFT JOIN produto ON produto.id_produto = isaida.id_produto 
                LEFT JOIN saida ON saida.id_saida = isaida.id_saida
                LEFT JOIN tipo_saida ON tipo_saida.id_tipo = saida.id_tipo
                LEFT JOIN almoxarifado ON almoxarifado.id_almoxarifado = saida.id_almoxarifado
                LEFT JOIN unidade ON unidade.id_unidade = produto.id_unidade
                WHERE isaida.qtd > 0 AND isaida.oculto = false AND saida.ativo = 1 AND almoxarifado.ativo = 1 AND produto.ativo = 1
                GROUP BY
                isaida.id_produto,
                isaida.valor_unitario,
                tipo_saida.id_tipo,
                tipo_saida.descricao
                ORDER BY produto.descricao
            ");
        }
    }


    private function consultaConsumo(): string
    {
        $filtroPeriodoConsumo = "";

        if ($this->item->getPeriodo()['inicio']) {
            $filtroPeriodoConsumo .= " AND saida.data >= :dataInicio";

            $this->paramsExternos[':dataInicio']
                = $this->item->getPeriodo()['inicio'];
        }

        if ($this->item->getPeriodo()['fim']) {
            $filtroPeriodoConsumo .= " AND saida.data <= :dataFim";

            $this->paramsExternos[':dataFim']
                = $this->item->getPeriodo()['fim'];
        }

        return "LEFT JOIN (
                SELECT
                    isaida.id_produto,
                    saida.id_almoxarifado,
                    SUM(isaida.qtd) AS qtd_saida
                FROM isaida
                INNER JOIN saida
                    ON saida.id_saida = isaida.id_saida
                WHERE isaida.oculto = false AND saida.ativo = 1
                $filtroPeriodoConsumo
                GROUP BY isaida.id_produto, saida.id_almoxarifado
            ) consumo
                ON consumo.id_produto = e.id_produto
                AND consumo.id_almoxarifado = e.id_almoxarifado";
    }

    private function estoque()
    {
        $consumo = $this->consultaConsumo();
        $divisor = RelatorioMatPatDAO::divisorMediaConsumoSql($this->item->getPeriodo(), $this->item->getTipoMedia(), $this->paramsExternos);
        if ($this->item->hasValue()) {
            $params = "WHERE e.oculto = false AND e.ativo = 1 AND e.produto_ativo = 1";
            $cont = 1;

            if (!$this->item->getMostrarZerado()) {
	            $params = $this->param($params, $cont) . " e.qtd != 0 ";
	            $cont++;
            }

            if ($this->item->getAlmoxarifado()) {
	            $params = $this->param($params, $cont) . " e.id_almoxarifado = :idAlmoxarifado ";
	            $this->paramsExternos[':idAlmoxarifado'] = $this->item->getAlmoxarifado();
	            $cont++;
            }

            if ($this->item->getTipo()) {
	            $params = $this->param($params, $cont) . " e.id_categoria_produto = :idCategoriaProduto ";
	            $this->paramsExternos[':idCategoriaProduto'] = $this->item->getTipo();
	            $cont++;
            }

            // DDL com tabelas temporárias
            $this->setDDL_cmd(
                    "CREATE TEMPORARY TABLE IF NOT EXISTS tabela_entradas AS
                    SELECT 
                        ientrada.id_produto,
                        entrada.id_almoxarifado,
                        SUM(ientrada.qtd) AS qtd_entrada,
                        SUM(ientrada.qtd * ientrada.valor_unitario) AS valor_entrada
                    FROM ientrada
                    INNER JOIN entrada ON entrada.id_entrada = ientrada.id_entrada
                    WHERE entrada.ativo = 1
                        AND ientrada.oculto = false
                    GROUP BY ientrada.id_produto, entrada.id_almoxarifado;

                    CREATE TEMPORARY TABLE IF NOT EXISTS estoque_com_preco_atualizado AS
                    SELECT
                        p.id_produto,
                        p.id_categoria_produto,
                        p.id_grupo_produto,
                        p.descricao,
                        u.descricao_unidade AS unidade,
                        a.id_almoxarifado,
                        est.qtd AS qtd,
                        est.qtd * IFNULL(
                            te.valor_entrada / NULLIF(te.qtd_entrada, 0),
                            p.preco
                        ) AS Total,
                        IFNULL(
                            te.valor_entrada / NULLIF(te.qtd_entrada, 0),
                            p.preco
                        ) AS PrecoMedio,
                        p.oculto,
                        p.ativo AS produto_ativo,
                        a.ativo
                    FROM estoque est
                    INNER JOIN produto p ON p.id_produto = est.id_produto
                    INNER JOIN almoxarifado a ON a.id_almoxarifado = est.id_almoxarifado
                    LEFT JOIN unidade u ON u.id_unidade = p.id_unidade
                    LEFT JOIN tabela_entradas te 
                        ON te.id_produto = est.id_produto
                        AND te.id_almoxarifado = est.id_almoxarifado;
                    "
                );

            // Query principal segura
            $this->setQuery(
                "SELECT 
                    SUM(e.qtd) AS qtd_total,
                    ROUND(COALESCE(SUM(consumo.qtd_saida), 0) / $divisor, 2) AS media_saida,
                    e.descricao, 
                    g.descricao_grupo,
                    SUM(e.Total) AS valor_total,
                    CASE 
                        WHEN SUM(e.qtd) != 0 THEN SUM(e.Total) / SUM(e.qtd)
                        ELSE AVG(e.PrecoMedio)
                    END AS PrecoMedio,
                    e.unidade
                FROM estoque_com_preco_atualizado e
                $consumo
                LEFT JOIN grupo_produto g ON g.id_grupo_produto = e.id_grupo_produto
                $params
                GROUP BY 
                    e.id_produto,
                    g.descricao_grupo,
                    e.descricao,
                    e.unidade
                ORDER BY e.descricao;
                "
            );
        } else {
            // Parte sem filtros continua igual (sem entrada externa)
            $this->setDDL_cmd(
                "CREATE TEMPORARY TABLE IF NOT EXISTS tabela_entradas AS
                SELECT 
                    ientrada.id_produto,
                    entrada.id_almoxarifado,
                    SUM(ientrada.qtd) AS qtd_entrada,
                    SUM(ientrada.qtd * ientrada.valor_unitario) AS valor_entrada
                FROM ientrada
                INNER JOIN entrada ON entrada.id_entrada = ientrada.id_entrada
                WHERE entrada.ativo = 1
                    AND ientrada.oculto = false
                GROUP BY ientrada.id_produto, entrada.id_almoxarifado;

                CREATE TEMPORARY TABLE IF NOT EXISTS estoque_com_preco_atualizado AS
                SELECT
                    p.id_produto,
                    p.id_categoria_produto,
                    p.id_grupo_produto,
                    p.descricao,
                    u.descricao_unidade AS unidade,
                    a.id_almoxarifado,
                    est.qtd AS qtd,
                    est.qtd * IFNULL(
                        te.valor_entrada / NULLIF(te.qtd_entrada, 0),
                        p.preco
                    ) AS Total,
                    IFNULL(
                        te.valor_entrada / NULLIF(te.qtd_entrada, 0),
                        p.preco
                    ) AS PrecoMedio,
                    p.oculto,
                    p.ativo AS produto_ativo,
                    a.ativo
                FROM estoque est
                INNER JOIN produto p ON p.id_produto = est.id_produto
                INNER JOIN almoxarifado a ON a.id_almoxarifado = est.id_almoxarifado
                LEFT JOIN unidade u ON u.id_unidade = p.id_unidade
                LEFT JOIN tabela_entradas te 
                    ON te.id_produto = est.id_produto
                    AND te.id_almoxarifado = est.id_almoxarifado;
                ");

            $this->setQuery("
                SELECT 
                    SUM(e.qtd) AS qtd_total,
                    ROUND(COALESCE(SUM(consumo.qtd_saida), 0) / $divisor, 2) AS media_saida,
                    e.descricao,
                    g.descricao_grupo,
                    SUM(e.Total) AS valor_total,
                    CASE 
                        WHEN SUM(e.qtd) != 0 THEN SUM(e.Total) / SUM(e.qtd)
                        ELSE AVG(e.PrecoMedio)
                    END AS PrecoMedio,
                    e.unidade
                FROM estoque_com_preco_atualizado e
                $consumo
                LEFT JOIN grupo_produto g ON g.id_grupo_produto = e.id_grupo_produto
                WHERE e.qtd != 0 
                    AND e.oculto = false 
                    AND e.produto_ativo = 1 
                    AND (e.ativo IS NULL OR e.ativo = 1)
                GROUP BY 
                    e.id_produto,
                    g.descricao_grupo,
                    e.descricao,
                    e.unidade
                ORDER BY e.descricao;
            ");
        }
    }

    private function itensCompra()
    {
        $params = "WHERE p.oculto = false AND a.ativo = 1 AND p.ativo = 1 AND e.qtd<= e.qtd_minima";
        $cont = 1;

        if ($this->item->getAlmoxarifado()) {
         $params = $this->param($params, $cont) . " e.id_almoxarifado = :idAlmoxarifado ";
         $this->paramsExternos[':idAlmoxarifado'] = $this->item->getAlmoxarifado();
         $cont++;
        }

        if ($this->item->getTipo()) {
         $params = $this->param($params, $cont) . " p.id_categoria_produto = :idCategoriaProduto ";
         $this->paramsExternos[':idCategoriaProduto'] = $this->item->getTipo();
         $cont++;
        }

        $consumo = $this->consultaConsumo();
        $divisor = RelatorioMatPatDAO::divisorMediaConsumoSql($this->item->getPeriodo(), $this->item->getTipoMedia(), $this->paramsExternos);

        // Query principal segura
        $this->setQuery(
            "SELECT
                p.descricao,
                e.qtd AS qtd_total,
                e.qtd_minima,
                u.descricao_unidade AS unidade,
                COALESCE(
                    dados_entrada.valor_entrada
                    / NULLIF(dados_entrada.qtd_entrada, 0),
                    p.preco,
                    0
                ) AS PrecoMedio,
                e.qtd * COALESCE(
                    dados_entrada.valor_entrada
                    / NULLIF(dados_entrada.qtd_entrada, 0),
                    p.preco,
                    0
                ) AS valor_total,

                COALESCE(consumo.qtd_saida,0) AS qtd_saida,
                ROUND(
                    COALESCE(consumo.qtd_saida, 0)
                    / NULLIF($divisor, 0),
                    2
                ) AS media_saida
            FROM estoque e
            JOIN almoxarifado a ON a.id_almoxarifado = e.id_almoxarifado
            JOIN produto p ON p.id_produto = e.id_produto
            LEFT JOIN unidade u ON u.id_unidade = p.id_unidade
            $consumo
            LEFT JOIN (
                SELECT ientrada.id_produto,
                    entrada.id_almoxarifado,
                    SUM(ientrada.qtd) AS qtd_entrada,
                    SUM(ientrada.qtd*ientrada.valor_unitario) AS valor_entrada
                FROM ientrada
                INNER JOIN entrada ON entrada.id_entrada = ientrada.id_entrada
                WHERE entrada.ativo = 1 AND ientrada.oculto = false
                GROUP BY ientrada.id_produto, entrada.id_almoxarifado
            ) dados_entrada
                ON dados_entrada.id_produto = e.id_produto
                AND dados_entrada.id_almoxarifado = e.id_almoxarifado
            $params
            ORDER BY p.descricao;
            "
        );
    }

    private function selecRelatorio()
    {
        switch ($this->item->getRelatorio()) {
            case 'entrada':
                $this->entrada();
                break;
            case 'saida':
                $this->saida();
                break;
            case 'estoque':
                $this->estoque();
                break;
            case 'requisicao':
                $this->requisicao();
                break;
            case 'itens_compra':
                $this->itensCompra();
                break;
        }
    }

    public function listar(): array
    {
        $this->selecRelatorio();
        $pdo = Conexao::connect();

        if ($this->getDDL_cmd()) {
            $pdo->exec($this->getDDL_cmd());
        }

        $res = $pdo->prepare($this->getQuery());

        foreach ($this->paramsExternos as $key => $value) {
            $res->bindValue($key, $value); // Bind seguro com chave e valor
        }

        $res->execute(); // Importante: executar a query após bind
        return $res->fetchAll(PDO::FETCH_ASSOC);
    }

    private function requisicao()
    {
	    if ($this->item->getModoRequisicao() === 'completo') {
		    $this->requisicaoCompleta();
		    return;
	    }

	    $params = "
		    WHERE isaida.qtd > 0
		    AND isaida.oculto = false
		    AND saida.ativo = 1
		    AND p.oculto = false
		    AND p.ativo = 1
		    AND a.ativo = 1
	    ";

	    if ($this->item->getAlmoxarifado()) {
		    $params .= " AND saida.id_almoxarifado = :idAlmoxarifado";
		    $this->paramsExternos[':idAlmoxarifado'] = $this->item->getAlmoxarifado();
	    }

	    if ($this->item->getTipo()) {
		    $params .= " AND c.id_categoria_produto = :idCategoriaProduto";
		    $this->paramsExternos[':idCategoriaProduto'] = $this->item->getTipo();
	    }

	    if ($this->item->getPeriodo()['inicio']) {
		    $params .= " AND saida.data >= :dataInicio";
		    $this->paramsExternos[':dataInicio'] = $this->item->getPeriodo()['inicio'];
	    }

	    if ($this->item->getPeriodo()['fim']) {
		    $params .= " AND saida.data <= :dataFim";
		    $this->paramsExternos[':dataFim'] = $this->item->getPeriodo()['fim'];
	    }

	    $this->setQuery("
		    SELECT
			    p.id_produto,
			    p.descricao,
			    c.descricao_categoria,
			    SUM(isaida.qtd) AS qtd_saida
		    FROM isaida
		    INNER JOIN saida 
			    ON saida.id_saida = isaida.id_saida
		    INNER JOIN produto p 
			    ON p.id_produto = isaida.id_produto
		    INNER JOIN categoria_produto c 
			    ON c.id_categoria_produto = p.id_categoria_produto
		    INNER JOIN almoxarifado a 
			    ON a.id_almoxarifado = saida.id_almoxarifado
		    $params
		    GROUP BY
			    p.id_produto,
			    p.descricao,
			    c.descricao_categoria
            HAVING SUM(isaida.qtd) >= 10
		    ORDER BY
			    c.descricao_categoria ASC,
			    qtd_saida DESC,
			    p.descricao ASC
	    ");
    }

    private function requisicaoCompleta()
    {
    	$params = "WHERE p.oculto = false AND p.ativo = 1 AND a.ativo = 1";
	    $having = "";

	    if ($this->item->getAlmoxarifado()) {
		    $params .= " AND e.id_almoxarifado = :idAlmoxarifado";
		    $this->paramsExternos[':idAlmoxarifado'] = $this->item->getAlmoxarifado();
	    }

	    if ($this->item->getTipo()) {
		    $params .= " AND c.id_categoria_produto = :idCategoriaProduto";
		    $this->paramsExternos[':idCategoriaProduto'] = $this->item->getTipo();
	    }

	    if (!$this->item->getMostrarZerado()) {
		    $having = "HAVING SUM(e.qtd) > 0";
	    }

	    $this->setQuery("
		    SELECT
			    p.id_produto,
			    p.descricao,
			    c.descricao_categoria,
			    SUM(e.qtd) AS qtd
		    FROM produto p
		    INNER JOIN categoria_produto c 
			    ON c.id_categoria_produto = p.id_categoria_produto
		    INNER JOIN estoque e 
			    ON e.id_produto = p.id_produto
		    INNER JOIN almoxarifado a 
			    ON a.id_almoxarifado = e.id_almoxarifado
		    $params
		    GROUP BY
			    p.id_produto,
			    p.descricao,
			    c.descricao_categoria
		    $having
		    ORDER BY c.descricao_categoria ASC, p.descricao ASC
	    ");
    }

    private function getQuery()
    {
        return $this->query;
    }

    private function setQuery($query)
    {
        $this->query = $query;

        return $this;
    }

    private function getDDL_cmd()
    {
        return $this->DDL_cmd;
    }

    private function setDDL_cmd($DDL_cmd)
    {
        $this->DDL_cmd = $DDL_cmd;

        return $this;
    }
}
