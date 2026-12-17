<?php
require_once ROOT . "/dao/Conexao.php";
require_once ROOT . "/classes/Util.php";

class Item
{

    private $relatorio;
    private $origem;
    private $destino;
    private $tipo;
    private $tiposEntrada;
    private $tiposSaida;
    private $responsavel;
    private $periodo; // Array('inicio' => data de inicio, 'fim' => data de fim)
    private $almoxarifado;
    private $query;
    private $paramsExternos = [];
    private $mostrarZerado;
    private $DDL_cmd;
    private $tipoMedia;
    private $modoRequisicao;

    // Constructor

    public function __construct($relat, $o_d, $t, $tsE, $tsS, $resp, $p, $a, $z = false, $tipoMedia = 'dia', $modoRequisicao = 'movimentados')
    {
        $this
            ->setRelatorio($relat)
            ->setOrigem($o_d)
            ->setDestino($o_d)
            ->setTipo($t)
            ->setTiposEntrada($tsE)
            ->setTiposSaida($tsS)
            ->setResponsavel($resp)
            ->setPeriodo($p)
            ->setAlmoxarifado($a)
            ->setMostrarZerado($z)
            ->setTipoMedia($tipoMedia)
            ->setModoRequisicao($modoRequisicao);
    }

    // Metodos

    public function hasValue()
    {
        return ($this->getOrigem()
            || $this->getTipo()
            || $this->getTiposEntrada()
            || $this->getTiposSaida()
            || $this->getResponsavel()
            || $this->getPeriodo()['inicio']
            || $this->getPeriodo()['fim']
            || $this->getAlmoxarifado()
            || $this->getMostrarZerado()
        );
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
        if ($this->hasValue()) {
            $params = "WHERE ientrada.qtd > 0 AND ientrada.oculto = false AND entrada.ativo = 1 AND almoxarifado.ativo = 1 AND produto.ativo = 1";
            $cont = 2;

            if ($this->getOrigem()) {
                $params = $this->param($params, $cont) . ' origem.id_origem = :idOrigem ';
                $this->paramsExternos[':idOrigem'] = $this->getOrigem();
                $cont++;
            }

            if ($this->getTipo()) {
                $params = $this->param($params, $cont) . ' tipo_entrada.id_tipo = :idTipo ';
                $this->paramsExternos[':idTipo'] = $this->getTipo();
                $cont++;
            }

            if (!$this->getTipo() && $this->getTiposEntrada()) {
                $marcadores = [];
                foreach ($this->getTiposEntrada() as $indice => $idTipo) {
                    $marcador = ':tipoEntrada' . $indice;
                    $marcadores[] = $marcador;
                    $this->paramsExternos[$marcador] = $idTipo;
                }
                $params = $this->param($params, $cont) . ' tipo_entrada.id_tipo IN (' . implode(', ', $marcadores) . ') ';
                $cont++;
            }

            if ($this->getResponsavel()) {
                $params = $this->param($params, $cont) . ' pessoa.id_pessoa = :idPessoa ';
                $this->paramsExternos[':idPessoa'] = $this->getResponsavel();
                $cont++;
            }

            if ($this->getAlmoxarifado()) {
                $params = $this->param($params, $cont) . ' almoxarifado.id_almoxarifado = :idAlmoxarifado ';
                $this->paramsExternos[':idAlmoxarifado'] = $this->getAlmoxarifado();
                $cont++;
            }

            if ($this->getPeriodo()['inicio']) {
                $params = $this->param($params, $cont) . ' entrada.data >= :dataInicio ';
                $this->paramsExternos[':dataInicio'] = $this->getPeriodo()['inicio'];
                $cont++;
            }

            if ($this->getPeriodo()['fim']) {
                $params = $this->param($params, $cont) . ' entrada.data <= :dataFim ';
                $this->paramsExternos[':dataFim'] = $this->getPeriodo()['fim'];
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
        if ($this->hasValue() || $this->getRelatorio() === 'saida') {
            $params = "WHERE isaida.qtd > 0 AND isaida.oculto = false AND saida.ativo = 1 AND almoxarifado.ativo = 1 AND produto.ativo = 1";
            $cont = 2;

            if ($this->getDestino()) {
                $params = $this->param($params, $cont) . ' destino.id_destino = :idDestino ';
                $this->paramsExternos[':idDestino'] = $this->getDestino();
                $cont++;
            }

            if ($this->getTipo()) {
                $params = $this->param($params, $cont) . ' tipo_saida.id_tipo = :idTipo ';
                $this->paramsExternos[':idTipo'] = $this->getTipo();
                $cont++;
            }

            if (!$this->getTipo() && $this->getTiposSaida()) {
                $marcadores = [];
                foreach ($this->getTiposSaida() as $indice => $idTipo) {
                    $marcador = ':tipoSaida' . $indice;
                    $marcadores[] = $marcador;
                    $this->paramsExternos[$marcador] = $idTipo;
                }
                $params = $this->param($params, $cont) . ' tipo_saida.id_tipo IN (' . implode(', ', $marcadores) . ') ';
                $cont++;
            }

            if ($this->getResponsavel()) {
                $params = $this->param($params, $cont) . ' pessoa.id_pessoa = :idResponsavel ';
                $this->paramsExternos[':idResponsavel'] = $this->getResponsavel();
                $cont++;
            }

            if ($this->getAlmoxarifado()) {
                $params = $this->param($params, $cont) . ' almoxarifado.id_almoxarifado = :idAlmoxarifado ';
                $this->paramsExternos[':idAlmoxarifado'] = $this->getAlmoxarifado();
                $cont++;
            }

            if ($this->getPeriodo()['inicio']) {
                $params = $this->param($params, $cont) . ' saida.data >= :dataInicio ';
                $this->paramsExternos[':dataInicio'] = $this->getPeriodo()['inicio'];
                $cont++;
            }

            if ($this->getPeriodo()['fim']) {
                $params = $this->param($params, $cont) . ' saida.data <= :dataFim ';
                $this->paramsExternos[':dataFim'] = $this->getPeriodo()['fim'];
                $cont++;
            }

            $tipoMedia = $this->getTipoMedia();

            $inicio = !empty($this->getPeriodo()['inicio'])
                ? ':dataInicio'
                : '(SELECT MIN(s2.data) FROM saida s2)';

            $fim = !empty($this->getPeriodo()['fim'])
                ? ':dataFim'
                : 'CURDATE()';

            switch ($tipoMedia) {
                case 'mes':
                     $divisor = "GREATEST(ROUND((TIMESTAMPDIFF(DAY, $inicio, $fim) + 1) / 30), 1)";
                    break;
                case 'ano':
                    $divisor = "GREATEST(ROUND((TIMESTAMPDIFF(DAY, $inicio, $fim) + 1) / 365), 1)";
                    break;
                case 'dia':
                    $divisor = "GREATEST(TIMESTAMPDIFF(DAY, $inicio, $fim) + 1, 1)";
                    break;
            }
 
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


    private function estoque()
    {
        if ($this->hasValue()) {
            $params = "WHERE e.oculto = false AND e.ativo = 1 AND e.produto_ativo = 1";
            $cont = 1;

            if (!$this->getMostrarZerado()) {
	            $params = $this->param($params, $cont) . " e.qtd != 0 ";
	            $cont++;
            }

            if ($this->getAlmoxarifado()) {
	            $params = $this->param($params, $cont) . " e.id_almoxarifado = :idAlmoxarifado ";
	            $this->paramsExternos[':idAlmoxarifado'] = $this->getAlmoxarifado();
	            $cont++;
            }

            if ($this->getTipo()) {
	            $params = $this->param($params, $cont) . " e.id_categoria_produto = :idCategoriaProduto ";
	            $this->paramsExternos[':idCategoriaProduto'] = $this->getTipo();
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

                    CREATE TEMPORARY TABLE IF NOT EXISTS tabela_saidas AS
                    SELECT 
                        isaida.id_produto,
                        saida.id_almoxarifado,
                        SUM(isaida.qtd) AS qtd_saida,
                        SUM(isaida.qtd * isaida.valor_unitario) AS valor_saida
                    FROM isaida
                    INNER JOIN saida ON saida.id_saida = isaida.id_saida
                    WHERE saida.ativo = 1
                        AND isaida.oculto = false
                    GROUP BY isaida.id_produto, saida.id_almoxarifado;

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
                        AND te.id_almoxarifado = est.id_almoxarifado
                    LEFT JOIN tabela_saidas ts 
                        ON ts.id_produto = est.id_produto
                        AND ts.id_almoxarifado = est.id_almoxarifado;
                    "
                );

            // Query principal segura
            $this->setQuery(
                "SELECT 
                    SUM(e.qtd) AS qtd_total, 
                    e.descricao, 
                    g.descricao_grupo,
                    SUM(e.Total) AS valor_total,
                    CASE 
                        WHEN SUM(e.qtd) != 0 THEN SUM(e.Total) / SUM(e.qtd)
                        ELSE AVG(e.PrecoMedio)
                    END AS PrecoMedio,
                    e.unidade
                FROM estoque_com_preco_atualizado e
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

                CREATE TEMPORARY TABLE IF NOT EXISTS tabela_saidas AS
                SELECT 
                    isaida.id_produto,
                    saida.id_almoxarifado,
                    SUM(isaida.qtd) AS qtd_saida,
                    SUM(isaida.qtd * isaida.valor_unitario) AS valor_saida
                FROM isaida
                INNER JOIN saida ON saida.id_saida = isaida.id_saida
                WHERE saida.ativo = 1
                    AND isaida.oculto = false
                GROUP BY isaida.id_produto, saida.id_almoxarifado;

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
                    AND te.id_almoxarifado = est.id_almoxarifado
                LEFT JOIN tabela_saidas ts 
                    ON ts.id_produto = est.id_produto
                    AND ts.id_almoxarifado = est.id_almoxarifado;
                ");

            $this->setQuery("
                SELECT 
                    SUM(e.qtd) AS qtd_total,
                    e.descricao,
                    g.descricao_grupo,
                    SUM(e.Total) AS valor_total,
                    CASE 
                        WHEN SUM(e.qtd) != 0 THEN SUM(e.Total) / SUM(e.qtd)
                        ELSE AVG(e.PrecoMedio)
                    END AS PrecoMedio,
                    e.unidade
                FROM estoque_com_preco_atualizado e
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
        if ($this->hasValue()) {
            $params = "WHERE p.oculto = false AND a.ativo = 1 AND p.ativo = 1 AND e.qtd<= e.qtd_minima";
            $cont = 1;

            if ($this->getAlmoxarifado()) {
	            $params = $this->param($params, $cont) . " e.id_almoxarifado = :idAlmoxarifado ";
	            $this->paramsExternos[':idAlmoxarifado'] = $this->getAlmoxarifado();
	            $cont++;
            }

            if ($this->getTipo()) {
	            $params = $this->param($params, $cont) . " p.id_categoria_produto = :idCategoriaProduto ";
	            $this->paramsExternos[':idCategoriaProduto'] = $this->getTipo();
	            $cont++;
            }

            $filtroPeriodoConsumo = "";

            if ($this->getPeriodo()['inicio']) {
                $filtroPeriodoConsumo .= " AND saida.data >= :dataInicio";

                $this->paramsExternos[':dataInicio']
                    = $this->getPeriodo()['inicio'];
            }

            if ($this->getPeriodo()['fim']) {
                $filtroPeriodoConsumo .= " AND saida.data <= :dataFim";

                $this->paramsExternos[':dataFim']
                    = $this->getPeriodo()['fim'];
            }

            $inicio = $this->getPeriodo()['inicio']
                ? ':dataInicio'
                : "COALESCE(
                    (
                        SELECT MIN(s2.data)
                        FROM saida s2
                        WHERE s2.ativo = 1
                        
                    ),
                    CURDATE()
                )";

            $fim = $this->getPeriodo()['fim']
                ? ':dataFim'
                : 'CURDATE()';

            $tipoMedia = $this->getTipoMedia();

            switch ($tipoMedia) {
                case 'mes':
                    $divisor = "
                        GREATEST(
                            ROUND(
                                (TIMESTAMPDIFF(DAY, $inicio, $fim) + 1) / 30
                            ),
                            1
                        )
                    ";
                    break;

                case 'ano':
                    $divisor = "
                        GREATEST(
                            ROUND(
                                (TIMESTAMPDIFF(DAY, $inicio, $fim) + 1) / 365
                            ),
                            1
                        )
                    ";
                    break;

                case 'dia':
                default:
                    $divisor = "
                        GREATEST(
                            TIMESTAMPDIFF(DAY, $inicio, $fim) + 1,
                            1
                        )
                    ";
                    break;
            }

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
                LEFT JOIN (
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
                    AND consumo.id_almoxarifado = e.id_almoxarifado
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
    }

    private function selecRelatorio()
    {
        switch ($this->getRelatorio()) {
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

    private function query()
    {
        $pdo = Conexao::connect();

        if ($this->getDDL_cmd()) {
            $pdo->exec($this->getDDL_cmd());
        }

        //echo $this->getQuery();exit();
        $res = $pdo->prepare($this->getQuery());

        foreach ($this->paramsExternos as $key => $value) {
            $res->bindValue($key, $value); // Bind seguro com chave e valor
        }

        $res->execute(); // Importante: executar a query após bind
        return $res->fetchAll(PDO::FETCH_ASSOC);
    }

    public function display()
    {
        $this->selecRelatorio();
        $query = $this->query(); //<-- execução ocorre aqui
        $tot_val = 0;

        foreach ($query as $item) {
            if ($this->getRelatorio() == 'estoque' || $this->getRelatorio() == 'itens_compra') {
                $class = '';
                if ($item['qtd_total'] < 0) {
                    $item['valor_total'] = 0;
                    $class = 'class="table-danger"';
                }

                $grupoTd = '';
                $minimaTd = '';
                $mediaTd = '';
                if ($this->getRelatorio() == 'itens_compra') {
                    $minimaTd = '<td>' . htmlspecialchars($item['qtd_minima']) . '</td>';
                    $mediaTd =  '<td>'. number_format($item['media_saida'], 2) .' /' . htmlspecialchars($this->getTipoMedia(), ENT_QUOTES, 'UTF-8') .'</td>';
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

                if($this->getRelatorio() == 'saida') {
                
                    echo ('
                    <tr>
                        <td scope="row" class="align-right">' . htmlspecialchars($item['qtd_total']) . '</td>
                        <td>'. number_format($item['media_saida'], 2) .' /' . htmlspecialchars($this->getTipoMedia(), ENT_QUOTES, 'UTF-8') .'</td>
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

        if ($this->getRelatorio() == 'estoque') {
            echo ('
                <tr class="table-info">
                    <td scope="row" colspan="5">Valor total:</td>
                    <td>R$ ' . number_format($tot_val, 2) . '</td>
                </tr>
            ');
        } else if ($this->getRelatorio() == 'saida') {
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

    private function requisicao()
    {
	    if ($this->getModoRequisicao() === 'completo') {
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

	    if ($this->getAlmoxarifado()) {
		    $params .= " AND saida.id_almoxarifado = :idAlmoxarifado";
		    $this->paramsExternos[':idAlmoxarifado'] = $this->getAlmoxarifado();
	    }

	    if ($this->getTipo()) {
		    $params .= " AND c.id_categoria_produto = :idCategoriaProduto";
		    $this->paramsExternos[':idCategoriaProduto'] = $this->getTipo();
	    }

	    if ($this->getPeriodo()['inicio']) {
		    $params .= " AND saida.data >= :dataInicio";
		    $this->paramsExternos[':dataInicio'] = $this->getPeriodo()['inicio'];
	    }

	    if ($this->getPeriodo()['fim']) {
		    $params .= " AND saida.data <= :dataFim";
		    $this->paramsExternos[':dataFim'] = $this->getPeriodo()['fim'];
	    }

	    if (!$this->getPeriodo()['inicio'] && !$this->getPeriodo()['fim']) {
		    $params .= " AND saida.data >= DATE_SUB(CURDATE(), INTERVAL 365 DAY)";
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

	    if ($this->getAlmoxarifado()) {
		    $params .= " AND e.id_almoxarifado = :idAlmoxarifado";
		    $this->paramsExternos[':idAlmoxarifado'] = $this->getAlmoxarifado();
	    }

	    if ($this->getTipo()) {
		    $params .= " AND c.id_categoria_produto = :idCategoriaProduto";
		    $this->paramsExternos[':idCategoriaProduto'] = $this->getTipo();
	    }

	    if (!$this->getMostrarZerado()) {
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

    public function displayRequisicao()
    {
        $this->selecRelatorio();
        $produtos = $this->query();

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
	        if ($this->getModoRequisicao() === 'movimentados') {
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


    // Getters e Setters

    public function getRelatorio()
    {
        return $this->relatorio;
    }

    public function setRelatorio($relatorio)
    {
        $this->relatorio = $relatorio;

        return $this;
    }

    public function getOrigem()
    {
        return $this->origem;
    }

    public function setOrigem($origem)
    {
        $this->origem = $origem;

        return $this;
    }

    public function getTipo()
    {
        return $this->tipo;
    }

    public function setTipo($tipo)
    {
        $this->tipo = $tipo;

        return $this;
    }

    public function getResponsavel()
    {
        return $this->responsavel;
    }

    public function setResponsavel($responsavel)
    {
        $this->responsavel = $responsavel;

        return $this;
    }

    public function getPeriodo()
    {
        return $this->periodo;
    }

    public function setPeriodo($periodo)
    {
        $this->periodo = $periodo;

        return $this;
    }

    public function getAlmoxarifado()
    {
        return $this->almoxarifado;
    }

    public function setAlmoxarifado($almoxarifado)
    {
        $this->almoxarifado = $almoxarifado;

        return $this;
    }

    public function getQuery()
    {
        return $this->query;
    }

    public function setQuery($query)
    {
        $this->query = $query;

        return $this;
    }

    public function getDestino()
    {
        return $this->destino;
    }

    public function setDestino($destino)
    {
        $this->destino = $destino;

        return $this;
    }

    public function getDDL_cmd()
    {
        return $this->DDL_cmd;
    }

    public function setDDL_cmd($DDL_cmd)
    {
        $this->DDL_cmd = $DDL_cmd;

        return $this;
    }

    public function getMostrarZerado()
    {
        return $this->mostrarZerado;
    }

    public function setMostrarZerado($mostrarZerado)
    {
        $this->mostrarZerado = $mostrarZerado;

        return $this;
    }

    public function getTipoMedia()
    {
        return $this->tipoMedia;
    }

    public function setTipoMedia($tipoMedia)
    {
        $tiposPermitidos = ['dia', 'mes', 'ano'];

        if (!in_array($tipoMedia, $tiposPermitidos)) {
            $tipoMedia = 'dia';
        }

        $this->tipoMedia = $tipoMedia;

        return $this;
    }

    public function getModoRequisicao()
    {
	    return $this->modoRequisicao;
    }

    public function setModoRequisicao($modoRequisicao)
    {
	    $modosPermitidos = ['movimentados', 'completo'];

	    if (!in_array($modoRequisicao, $modosPermitidos, true)) {
		    $modoRequisicao = 'movimentados';
	    }

	    $this->modoRequisicao = $modoRequisicao;

	    return $this;
    }

    public static function normalizarTipos($tipos)
    {
        if (!is_array($tipos)) {
            throw new InvalidArgumentException('Seleção de tipos inválida.');
        }

        $ids = [];
        foreach ($tipos as $tipo) {
            if ((!is_int($tipo) && !is_string($tipo))
                || filter_var($tipo, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                throw new InvalidArgumentException('Seleção de tipos inválida.');
            }
            $ids[] = (int) $tipo;
        }
        return array_values(array_unique($ids));
    }

    public function getTiposEntrada()
    {
        return $this->tiposEntrada;
    }

    public function setTiposEntrada($tiposEntrada)
    {
        $this->tiposEntrada = self::normalizarTipos($tiposEntrada);

        return $this;
    }

    public function getTiposSaida()
    {
        return $this->tiposSaida;
    }

    public function setTiposSaida($tiposSaida)
    {
        $this->tiposSaida = self::normalizarTipos($tiposSaida);

        return $this;
    }
}