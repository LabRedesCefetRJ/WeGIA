<?php

namespace api\modules\matPat\requisicao;

use PDO;
use InvalidArgumentException;

class ItemRequisicaoRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function incluir(ItemRequisicao $item, int $idSolicitante): ?int
    {
        $quantidade = $this->validarQuantidade($item->getQtd_solicitada());
        $sql = "INSERT INTO item_requisicao (id_requisicao, id_produto, qtd_solicitada)
                SELECT id_requisicao, :id_produto, :qtd_solicitada
                FROM requisicao
                WHERE id_requisicao = :id_requisicao
                  AND id_solicitante = :id_solicitante
                  AND status = 'pendente'
                FOR UPDATE";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_produto' => $item->getId_produto(),
            ':qtd_solicitada' => $quantidade,
            ':id_requisicao' => $item->getId_requisicao(),
            ':id_solicitante' => $idSolicitante,
        ]);

        return $stmt->rowCount() > 0 ? (int) $this->pdo->lastInsertId() : null;
    }

    public function listarPorRequisicao(int $idRequisicao): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_item_requisicao, id_requisicao, id_produto, qtd_solicitada, qtd_entregue
             FROM item_requisicao
             WHERE id_requisicao = :id_requisicao
             ORDER BY id_item_requisicao'
        );
        $stmt->execute([':id_requisicao' => $idRequisicao]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function removerItensDaRequisicao(int $idRequisicao): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM item_requisicao WHERE id_requisicao = ?');
        $stmt->execute([$idRequisicao]);
    }

    public function listarParaAtendimento(int $idRequisicao, int $idAlmoxarifado, ?int $idDestino = null): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.id_item_requisicao, i.id_produto, p.descricao, p.codigo, i.qtd_solicitada,
                    i.qtd_entregue, u.descricao_unidade, COALESCE(e.qtd, 0) AS qtd_disponivel,
                    CASE WHEN ? IS NULL THEN NULL ELSE COALESCE(ed.qtd, 0) END AS qtd_estoque_destino
             FROM item_requisicao i
             JOIN produto p ON p.id_produto = i.id_produto
             LEFT JOIN unidade u ON u.id_unidade = p.id_unidade
             LEFT JOIN estoque e ON e.id_produto = i.id_produto AND e.id_almoxarifado = ?
             LEFT JOIN estoque ed ON ed.id_produto = i.id_produto AND ed.id_almoxarifado = ?
             WHERE i.id_requisicao = ?
             ORDER BY i.id_item_requisicao'
        );
        $stmt->execute([$idDestino, $idAlmoxarifado, $idDestino, $idRequisicao]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function registrarEntrega(int $idSaida, array $item, int $quantidade): void
    {
        $stmt = $this->pdo->prepare('UPDATE item_requisicao SET qtd_entregue = ? WHERE id_item_requisicao = ?');
        $stmt->execute([$quantidade, $item['id_item_requisicao']]);

        if ($quantidade > 0) {
            $stmt = $this->pdo->prepare('INSERT INTO isaida (id_saida, id_produto, qtd) VALUES (?, ?, ?)');
            $stmt->execute([$idSaida, $item['id_produto'], $quantidade]);
        }
    }

    public function registrarItemEntrada(int $idEntrada, int $idAlmoxarifado, int $idProduto, int $quantidade): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE estoque SET qtd = 0 WHERE id_almoxarifado = ? AND id_produto = ? AND qtd IS NULL'
        );
        $stmt->execute([$idAlmoxarifado, $idProduto]);

        $stmt = $this->pdo->prepare('INSERT INTO ientrada (id_entrada, id_produto, qtd) VALUES (?, ?, ?)');
        $stmt->execute([$idEntrada, $idProduto, $quantidade]);
    }

    public function atualizarQuantidade(int $idItemRequisicao, $quantidade, int $idSolicitante): bool
    {
        $quantidade = $this->validarQuantidade($quantidade);
        $sql = "UPDATE item_requisicao i
                INNER JOIN requisicao r ON r.id_requisicao = i.id_requisicao
                SET i.qtd_solicitada = :qtd_solicitada
                WHERE i.id_item_requisicao = :id_item_requisicao
                  AND r.id_solicitante = :id_solicitante
                  AND r.status = 'pendente'";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':qtd_solicitada' => $quantidade,
            ':id_item_requisicao' => $idItemRequisicao,
            ':id_solicitante' => $idSolicitante,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function remover(int $idItemRequisicao, int $idSolicitante): bool
    {
        $sql = "DELETE i FROM item_requisicao i
                INNER JOIN requisicao r ON r.id_requisicao = i.id_requisicao
                WHERE i.id_item_requisicao = :id_item_requisicao
                  AND r.id_solicitante = :id_solicitante
                  AND r.status = 'pendente'";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_item_requisicao' => $idItemRequisicao,
            ':id_solicitante' => $idSolicitante,
        ]);

        return $stmt->rowCount() > 0;
    }

    private function validarQuantidade($quantidade): int
    {
        if (!is_int($quantidade) && !is_string($quantidade)) {
            throw new InvalidArgumentException('A quantidade solicitada deve ser um inteiro positivo.');
        }

        $valor = filter_var($quantidade, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647],
        ]);

        if ($valor === false) {
            throw new InvalidArgumentException('A quantidade solicitada deve ser um inteiro positivo válido.');
        }

        return $valor;
    }
}
