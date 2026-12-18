<?php
require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'Conexao.php';

/**
 * Situações de funcionários e voluntários (tabela situacao).
 */
class SituacaoDAO
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Conexao::connect();
    }

    public function inserir(string $descricao): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO situacao (situacoes) VALUES (:descricao)');
        $stmt->bindValue(':descricao', $descricao);
        $stmt->execute();
        return (int)$this->pdo->lastInsertId();
    }

    public function atualizar(int $id, string $descricao): bool
    {
        $stmt = $this->pdo->prepare('UPDATE situacao SET situacoes = :descricao WHERE id_situacao = :id');
        $stmt->bindValue(':descricao', $descricao);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function excluir(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM situacao WHERE id_situacao = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id_situacao, situacoes FROM situacao WHERE id_situacao = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        return $resultado ?: null;
    }

    public function listarTodos(): array
    {
        return $this->pdo->query('SELECT id_situacao, situacoes FROM situacao ORDER BY id_situacao')->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lista as situações com a quantidade de funcionários e voluntários em cada uma.
     */
    public function listarComUso(): array
    {
        $sql = 'SELECT s.id_situacao, s.situacoes,
                       (SELECT COUNT(*) FROM funcionario f WHERE f.id_situacao = s.id_situacao) AS qtd_funcionarios,
                       (SELECT COUNT(*) FROM voluntario v WHERE v.id_situacao = s.id_situacao) AS qtd_voluntarios
                FROM situacao s ORDER BY s.id_situacao';
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Quantos funcionários e voluntários usam a situação (as FKs impedem excluir uma situação em uso).
     */
    public function contarUsos(int $id): int
    {
        $stmt = $this->pdo->prepare('SELECT (SELECT COUNT(*) FROM funcionario WHERE id_situacao = :id1)
                                          + (SELECT COUNT(*) FROM voluntario WHERE id_situacao = :id2)');
        $stmt->bindValue(':id1', $id, PDO::PARAM_INT);
        $stmt->bindValue(':id2', $id, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function existeDescricao(string $descricao, int $ignorarId = 0): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM situacao
                                     WHERE LOWER(TRIM(situacoes)) = LOWER(TRIM(:descricao)) AND id_situacao <> :id');
        $stmt->bindValue(':descricao', $descricao);
        $stmt->bindValue(':id', $ignorarId, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn() > 0;
    }
}
