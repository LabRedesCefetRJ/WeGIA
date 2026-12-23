<?php
require_once __DIR__ . '/Conexao.php';

class SaudeEspecialidadeDAO
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Conexao::connect();
    }

    public function listarTodas(): array
    {
        $stmt = $this->pdo->query('SELECT id, descricao FROM saude_especialidade ORDER BY descricao ASC, id ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function listarOpcoesDoFuncionario(int $idFuncionario): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT especialidade.id, especialidade.descricao,
                    (especialista.id IS NOT NULL) AS selecionada,
                    EXISTS (
                        SELECT 1
                        FROM saude_parecer parecer
                        WHERE parecer.id_especialista = especialista.id
                    ) AS protegida
             FROM saude_especialidade especialidade
             LEFT JOIN saude_especialista especialista
               ON especialista.id_saude_especialidade = especialidade.id
              AND especialista.id_funcionario = :id_funcionario
             ORDER BY especialidade.descricao ASC, especialidade.id ASC'
        );
        $stmt->execute([':id_funcionario' => $idFuncionario]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** @return array{id:int, descricao:string, reutilizada:bool} */
    public function criarOuObter(string $descricao): array
    {
        $descricao = trim($descricao);
        if ($descricao === '') {
            throw new InvalidArgumentException('Informe a descrição da especialidade.', 400);
        }
        if (mb_strlen($descricao, 'UTF-8') > 128) {
            throw new InvalidArgumentException('A especialidade deve ter no máximo 128 caracteres.', 400);
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, descricao FROM saude_especialidade
             WHERE LOWER(TRIM(descricao)) = LOWER(:descricao)
             ORDER BY id ASC LIMIT 1'
        );
        $stmt->execute([':descricao' => $descricao]);
        $existente = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($existente !== false) {
            return [
                'id' => (int) $existente['id'],
                'descricao' => (string) $existente['descricao'],
                'reutilizada' => true,
            ];
        }

        $stmt = $this->pdo->prepare('INSERT INTO saude_especialidade (descricao) VALUES (:descricao)');
        $stmt->execute([':descricao' => $descricao]);

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'descricao' => $descricao,
            'reutilizada' => false,
        ];
    }

    public function sincronizarFuncionario(int $idFuncionario, $idsEspecialidades): void
    {
        if ($idFuncionario < 1) {
            throw new InvalidArgumentException('O funcionário informado é inválido.', 400);
        }
        if (!is_array($idsEspecialidades)) {
            throw new InvalidArgumentException('A lista de especialidades é inválida.', 400);
        }

        $ids = [];
        foreach ($idsEspecialidades as $id) {
            if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
                throw new InvalidArgumentException('Uma das especialidades selecionadas é inválida.', 400);
            }
            $ids[] = (int) $id;
        }
        $ids = array_values(array_unique($ids));

        if ($ids !== []) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $validar = $this->pdo->prepare("SELECT COUNT(*) FROM saude_especialidade WHERE id IN ($placeholders)");
            $validar->execute($ids);
            if ((int) $validar->fetchColumn() !== count($ids)) {
                throw new InvalidArgumentException('Uma das especialidades selecionadas não existe.', 400);
            }
        }

        $inTransaction = $this->pdo->inTransaction();
        if (!$inTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            if ($ids === []) {
                $remover = $this->pdo->prepare(
                    'DELETE especialista FROM saude_especialista especialista
                     WHERE especialista.id_funcionario = :id_funcionario
                       AND NOT EXISTS (
                           SELECT 1 FROM saude_parecer parecer
                           WHERE parecer.id_especialista = especialista.id
                       )'
                );
                $remover->execute([':id_funcionario' => $idFuncionario]);
            } else {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $remover = $this->pdo->prepare(
                    "DELETE especialista FROM saude_especialista especialista
                     WHERE especialista.id_funcionario = ?
                       AND especialista.id_saude_especialidade NOT IN ($placeholders)
                       AND NOT EXISTS (
                           SELECT 1 FROM saude_parecer parecer
                           WHERE parecer.id_especialista = especialista.id
                       )"
                );
                $remover->execute(array_merge([$idFuncionario], $ids));
            }

            $inserir = $this->pdo->prepare(
                'INSERT IGNORE INTO saude_especialista (id_funcionario, id_saude_especialidade)
                 VALUES (:id_funcionario, :id_especialidade)'
            );
            foreach ($ids as $id) {
                $inserir->execute([
                    ':id_funcionario' => $idFuncionario,
                    ':id_especialidade' => $id,
                ]);
            }

            if (!$inTransaction) {
                $this->pdo->commit();
            }
        } catch (Throwable $e) {
            if (!$inTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
