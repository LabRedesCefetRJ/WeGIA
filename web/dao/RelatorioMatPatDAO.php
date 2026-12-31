<?php
require_once __DIR__ . '/Conexao.php';

class RelatorioMatPatDAO
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function divisorMediaConsumoSql(array $periodo, string $tipoMedia, array &$params): string
    {
        $inicio = 'COALESCE((SELECT MIN(data) FROM saida WHERE ativo = 1), CURDATE())';
        $fim = 'CURDATE()';
        if (!empty($periodo['inicio'])) {
            $inicio = ':inicioDivisor';
            $params[$inicio] = $periodo['inicio'];
        }
        if (!empty($periodo['fim'])) {
            $fim = ':fimDivisor';
            $params[$fim] = $periodo['fim'];
        }
        $dias = "(TIMESTAMPDIFF(DAY, $inicio, $fim) + 1)";

        switch ($tipoMedia) {
            case 'mes':
                return "GREATEST(ROUND($dias / 30), 1)";
            case 'ano':
                return "GREATEST(ROUND($dias / 365), 1)";
            default:
                return "GREATEST($dias, 1)";
        }
    }

    private function descricao(string $sql, $id): ?string
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetchColumn() ?: null;
    }

    public function origem($id): ?string
    {
        return $this->descricao('SELECT nome_origem FROM origem WHERE id_origem = :id', $id);
    }

    public function destino($id): ?string
    {
        return $this->descricao('SELECT nome_destino FROM destino WHERE id_destino = :id', $id);
    }

    public function tipo($entrada, $id): ?string
    {
        return $this->descricao('SELECT descricao FROM ' . ($entrada ? 'tipo_entrada' : 'tipo_saida') . ' WHERE id_tipo = :id', $id);
    }

    public function responsavel($id): ?string
    {
        return $this->descricao('SELECT nome FROM pessoa WHERE id_pessoa = :id', $id);
    }

    public function almoxarifado($id): ?string
    {
        return $this->descricao('SELECT descricao_almoxarifado FROM almoxarifado WHERE id_almoxarifado = :id', $id);
    }

    public function categoria($id): ?string
    {
        return $this->descricao('SELECT descricao_categoria FROM categoria_produto WHERE id_categoria_produto = :id', $id);
    }

    public function entradas($idProduto, $idAlmoxarifado, $dataInicio, $dataFim): array
    {
        $query = "
                SELECT
                    entrada.data AS data_entrada,
                    entrada.hora AS hora_entrada,
                    almoxarifado.descricao_almoxarifado,
                    produto.descricao,
                    categoria_produto.descricao_categoria,
                    unidade.descricao_unidade as unidade,
                    ientrada.qtd AS quantidade_entrada,
                    tipo_entrada.descricao AS descricao_tipo_entrada,
                    estoque.qtd AS estoque_atual
                FROM
                    ientrada
                JOIN
                    entrada ON ientrada.id_entrada = entrada.id_entrada
                JOIN
                    almoxarifado ON entrada.id_almoxarifado = almoxarifado.id_almoxarifado
                JOIN
                    produto ON ientrada.id_produto = produto.id_produto
                LEFT JOIN
                    categoria_produto ON produto.id_categoria_produto = categoria_produto.id_categoria_produto
                LEFT JOIN
                    unidade ON unidade.id_unidade = produto.id_unidade
                LEFT JOIN
                    tipo_entrada ON entrada.id_tipo = tipo_entrada.id_tipo
                LEFT JOIN
                    estoque ON estoque.id_produto = produto.id_produto
                    AND estoque.id_almoxarifado = almoxarifado.id_almoxarifado
                WHERE
                almoxarifado.id_almoxarifado = :idAlmoxarifado
                AND produto.id_produto = :idProduto
                AND produto.ativo = 1
                AND produto.oculto = false
                AND ientrada.oculto = false
                AND entrada.ativo = 1
                AND almoxarifado.ativo = 1";
        $params = [':idProduto' => $idProduto, ':idAlmoxarifado' => $idAlmoxarifado];
        if ($dataInicio) {
            $query .= " AND entrada.data >= :data_inicio";
            $params[':data_inicio'] = $dataInicio;
        }
        if ($dataFim) {
            $query .= " AND entrada.data <= :data_fim";
            $params[':data_fim'] = $dataFim;
        }

        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saidas($idProduto, $idAlmoxarifado, $dataInicio, $dataFim): array
    {
        $query = "
                SELECT
                    saida.data AS data_saida,
                    saida.hora AS hora_saida,
                    almoxarifado.descricao_almoxarifado,
                    produto.descricao,
                    categoria_produto.descricao_categoria,
                    unidade.descricao_unidade as unidade,
                    isaida.qtd AS quantidade_saida,
                    tipo_saida.descricao AS descricao_tipo_saida
                FROM
                    isaida
                JOIN
                    saida ON isaida.id_saida = saida.id_saida
                JOIN
                    almoxarifado ON saida.id_almoxarifado = almoxarifado.id_almoxarifado
                JOIN
                    produto ON isaida.id_produto = produto.id_produto
                LEFT JOIN
                    categoria_produto ON produto.id_categoria_produto = categoria_produto.id_categoria_produto
                LEFT JOIN
                    unidade ON unidade.id_unidade = produto.id_unidade
                LEFT JOIN
                    tipo_saida ON saida.id_tipo = tipo_saida.id_tipo
                WHERE
                almoxarifado.id_almoxarifado = :idAlmoxarifado
                AND produto.id_produto = :idProduto
                AND produto.ativo = 1
                AND produto.oculto = false
                AND isaida.oculto = false
                AND saida.ativo = 1
                AND almoxarifado.ativo = 1";
        $params = [':idProduto' => $idProduto, ':idAlmoxarifado' => $idAlmoxarifado];
        if ($dataInicio) {
            $query .= " AND saida.data >= :data_inicio";
            $params[':data_inicio'] = $dataInicio;
        }
        if ($dataFim) {
            $query .= " AND saida.data <= :data_fim";
            $params[':data_fim'] = $dataFim;
        }

        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function resumoProduto($idProduto, $idAlmoxarifado, $dataInicio, $dataFim, $tipoMedia): array
    {
        $paramsProduto = [':id' => $idProduto, ':almox' => $idAlmoxarifado];
        $divisorSql = self::divisorMediaConsumoSql(
            ['inicio' => $dataInicio, 'fim' => $dataFim], $tipoMedia, $paramsProduto
        );
        $consultaResumo = $this->pdo->prepare("SELECT p.descricao, c.descricao_categoria, u.descricao_unidade AS unidade,
            e.qtd AS estoque_atual, $divisorSql AS divisor
            FROM produto p
            LEFT JOIN categoria_produto c ON c.id_categoria_produto = p.id_categoria_produto
            LEFT JOIN unidade u ON u.id_unidade = p.id_unidade
            LEFT JOIN estoque e ON e.id_produto = p.id_produto AND e.id_almoxarifado = :almox
            WHERE p.id_produto = :id");
        $consultaResumo->execute($paramsProduto);
        return $consultaResumo->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}
