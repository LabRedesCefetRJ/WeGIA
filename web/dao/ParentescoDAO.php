<?php
class ParentescoDAO
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function listarParentescos()
    {
        $stmt = $this->pdo->prepare("SELECT id_parentesco, descricao FROM parentesco ORDER BY descricao");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function adicionarParentesco($descricao)
    {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO parentesco (descricao) VALUES (:descricao)");
            $stmt->bindParam(':descricao', $descricao);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            error_log("Erro: Falha ao adicionar parentesco: {$e->getMessage()} em {$e->getFile()} na linha {$e->getLine()}");
            return false;
        }
    }
    public function buscarParentescoPorId($id_parentesco)
    {
        try {
            $stmt = $this->pdo->prepare("SELECT id_parentesco, descricao FROM parentesco WHERE id_parentesco = :id_parentesco");
            $stmt->bindParam(':id_parentesco', $id_parentesco);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erro: Falha ao buscar parentesco por ID: {$e->getMessage()} em {$e->getFile()} na linha {$e->getLine()}");
            return null;
        }
    }
    public function atualizarParentesco($id_parentesco, $descricao)
    {
        try {
            $stmt = $this->pdo->prepare("UPDATE parentesco SET descricao = :descricao WHERE id_parentesco = :id_parentesco");
            $stmt->bindParam(':descricao', $descricao);
            $stmt->bindParam(':id_parentesco', $id_parentesco);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Erro: Falha ao atualizar parentesco: {$e->getMessage()} em {$e->getFile()} na linha {$e->getLine()}");
            return false;
        }
    }
    public function deletarParentesco($id_parentesco)
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM parentesco WHERE id_parentesco = :id_parentesco");
            $stmt->bindParam(':id_parentesco', $id_parentesco);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Erro: Falha ao deletar parentesco: {$e->getMessage()} em {$e->getFile()} na linha {$e->getLine()}");
            return false;
        }
    }
}
