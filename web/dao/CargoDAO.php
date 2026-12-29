<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Cargo.php';
require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'Conexao.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'Functions' . DIRECTORY_SEPARATOR . 'funcoes.php';

class CargoDAO
{
    private $pdo;

    public function __construct()
    {
        try {
            $this->pdo = Conexao::connect();
        } catch (PDOException $e) {
            echo 'Erro ao instanciar objeto do tipo CargoDAO: ' . $e->getMessage();
        }
    }

    /**
     * Insere o cargo e retorna o id gerado. Erros de banco sobem como
     * PDOException (antes eram impressos na resposta com HTTP 200).
     */
    public function incluir(Cargo $cargo): int
    {
        $sql = 'INSERT cargo(cargo) VALUES(:cargo)';
        $stmt = $this->pdo->prepare($sql);
        $descricao = $cargo->getCargo();
        $stmt->bindParam(':cargo', $descricao);
        $stmt->execute();
        return (int)$this->pdo->lastInsertId();
    }

    public function existeDescricao(string $descricao, int $ignorarId = 0): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM cargo WHERE LOWER(TRIM(cargo)) = LOWER(TRIM(:cargo)) AND id_cargo <> :id');
        $stmt->bindValue(':cargo', $descricao);
        $stmt->bindValue(':id', $ignorarId, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn() > 0;
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id_cargo, cargo FROM cargo WHERE id_cargo = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        return $resultado ?: null;
    }

    public function atualizar(int $id, string $descricao): bool
    {
        $stmt = $this->pdo->prepare('UPDATE cargo SET cargo = :cargo WHERE id_cargo = :id');
        $stmt->bindValue(':cargo', $descricao);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Cargos com a quantidade de funcionários, voluntários e permissões de cada um.
     */
    public function listarComUso(): array
    {
        $sql = 'SELECT c.id_cargo, c.cargo,
                       (SELECT COUNT(*) FROM funcionario f WHERE f.id_cargo = c.id_cargo) AS qtd_funcionarios,
                       (SELECT COUNT(*) FROM voluntario v WHERE v.id_cargo = c.id_cargo) AS qtd_voluntarios,
                       (SELECT COUNT(*) FROM permissao p WHERE p.id_cargo = c.id_cargo) AS qtd_permissoes
                FROM cargo c ORDER BY c.id_cargo';
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Quantos funcionários e voluntários estão no cargo.
     */
    public function contarUsos(int $id): int
    {
        $total = 0;
        foreach (['funcionario', 'voluntario'] as $tabela) {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM $tabela WHERE id_cargo = :id");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $total += (int)$stmt->fetchColumn();
        }
        return $total;
    }

    /**
     * Exclui o cargo e as permissões dele (a FK de permissao é RESTRICT) numa
     * transação, só se ninguém estiver no cargo. Atenção: a FK de funcionario
     * é ON DELETE CASCADE, então excluir um cargo em uso apagaria funcionários.
     *
     * @return bool false se o cargo estiver em uso (nada é excluído)
     */
    public function excluirSemUso(int $id): bool
    {
        $this->pdo->beginTransaction();
        try {
            if ($this->contarUsos($id) > 0) {
                $this->pdo->rollBack();
                return false;
            }
            foreach (['DELETE FROM permissao WHERE id_cargo = :id', 'DELETE FROM cargo WHERE id_cargo = :id'] as $sql) {
                $stmt = $this->pdo->prepare($sql);
                $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                $stmt->execute();
            }
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    public function listarUm($id_cargo)
    {
        try {
            $sql = "SELECT id_cargo, cargo  FROM cargo WHERE id_cargo = :id_cargo";
            $consulta = $this->pdo->prepare($sql);
            $consulta->execute(array(
                'id_cargo' => $id_cargo,
            ));
            try {
                $linha = $consulta->fetch(PDO::FETCH_ASSOC);
                $cargo = new Cargo($linha['cargo'], $linha['id_cargo']);
                return $cargo;
            } catch (InvalidArgumentException $e) {
                exit('Ocorreu um erro ao tentar listar o cargo solicitado: ' . $e->getMessage());
            }
        } catch (PDOException $e) {
            throw $e;
        }
    }
    public function excluir($id_cargo)
    {
        try {
            $sql = 'DELETE FROM cargo WHERE id_cargo = :id_cargo';
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':id_cargo', $id_cargo);
            $stmt->execute();
        } catch (PDOException $e) {
            echo 'Error: <b>  na tabela cargo = ' . $sql . '</b> <br /><br />' . $e->getMessage();
        }
    }
    public function listarTodos()
    {
        $cargos = array();
        $consulta = $this->pdo->query("SELECT id_cargo, cargo FROM cargo");
        $resultados = $consulta->fetchAll(PDO::FETCH_ASSOC);
        if ($resultados) {
            foreach ($resultados as $resultado) {
                $cargo = new Cargo($resultado['cargo'], $resultado['id_cargo']);
                $cargos[] = $cargo;
            }
        }
        return $cargos;
    }

    public function listarRecursos(int $cargo): array
    {
        $sql = 'SELECT id_recurso FROM permissao WHERE id_cargo=:cargo';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':cargo', $cargo, PDO::PARAM_INT);

        $stmt->execute();

        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $recursos = [];

        foreach ($resultados as $resultado) {
            $recursos[] = $resultado['id_recurso'];
        }

        return $recursos;
    }
}
