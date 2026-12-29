<?php

require_once dirname(__FILE__) . '/Conexao.php';

class PaStatusDAO
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Conexao::connect();
    }

    public function inserir(string $descricao): int
    {
        $sql = "INSERT INTO pa_status (descricao) VALUES (:descricao)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':descricao', $descricao);
        if (!$stmt->execute()) {
            throw new PDOException("Erro ao inserir status.");
        }
        return (int)$this->pdo->lastInsertId();
    }

    public function atualizar(int $id, string $descricao): bool
    {
        $sql = "UPDATE pa_status SET descricao = :descricao WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':descricao', $descricao);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function excluir(int $id): bool
    {
        $sql = "DELETE FROM pa_status WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Quantos processos e etapas usam o status (as FKs de processo_aceitacao
     * e pa_etapa impedem excluir um status em uso).
     */
    public function contarUsos(int $id): int
    {
        $sql = "SELECT (SELECT COUNT(*) FROM processo_aceitacao WHERE id_status = :id1)
                     + (SELECT COUNT(*) FROM pa_etapa WHERE id_status = :id2)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id1', $id, PDO::PARAM_INT);
        $stmt->bindValue(':id2', $id, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    /**
     * Lista os status com a quantidade de processos e etapas que usam cada um.
     */
    public function listarComUso(): array
    {
        $sql = "SELECT s.id, s.descricao,
                       (SELECT COUNT(*) FROM processo_aceitacao p WHERE p.id_status = s.id) AS qtd_processos,
                       (SELECT COUNT(*) FROM pa_etapa e WHERE e.id_status = s.id) AS qtd_etapas
                FROM pa_status s ORDER BY s.id ASC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function existeDescricao(string $descricao, int $ignorarId = 0): bool
    {
        $sql = "SELECT COUNT(*) FROM pa_status WHERE LOWER(TRIM(descricao)) = LOWER(TRIM(:descricao)) AND id <> :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':descricao', $descricao);
        $stmt->bindValue(':id', $ignorarId, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn() > 0;
    }

    public function listarTodos(): array
    {
        $sql = "SELECT id, descricao FROM pa_status ORDER BY id ASC";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarPorId(int $id): ?array
    {
        $sql = "SELECT id, descricao FROM pa_status WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }
}
