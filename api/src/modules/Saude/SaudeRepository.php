<?php

namespace api\modules\Saude;

use PDO;

class SaudeRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array{id:int, descricao:string}>
     */
    public function listarEspecialidades(): array
    {
        $query = "
            SELECT id, descricao
            FROM saude_especialidade
            ORDER BY descricao ASC, id ASC
        ";

        $stmt = $this->pdo->prepare($query);
        $stmt->execute();

        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $result === false ? [] : $result;
    }

    /**
     * @return array<int, array{id:int, descricao:string, extensao:string|null, created_at:string|null, updated_at:string|null}>
     */
    public function listarModelosParecer(): array
    {
        $query = "
            SELECT id, descricao, extensao, created_at, updated_at
            FROM modelo_documento
            ORDER BY created_at DESC, id DESC
        ";

        $stmt = $this->pdo->prepare($query);
        $stmt->execute();

        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $result === false ? [] : $result;
    }

    /**
     * @return array{id:int, documento:?string, extensao:?string}|null
     */
    public function buscarArquivoModeloParecer(int $id): ?array
    {
        $query = "
            SELECT id, documento, extensao
            FROM modelo_documento
            WHERE id = :id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result === false ? null : $result;
    }

    public function salvarModeloParecer(string $descricao, string $conteudoArquivo, string $extensao): int|false
    {
        $query = "
            INSERT INTO modelo_documento (descricao, documento, extensao)
            VALUES (:descricao, :documento, :extensao)
        ";

        $stmt = $this->pdo->prepare($query);
        $executou = $stmt->execute([
            ':descricao' => $descricao,
            ':documento' => $conteudoArquivo,
            ':extensao' => $extensao,
        ]);

        if (!$executou) {
            return false;
        }

        $id = $this->pdo->lastInsertId();

        return $id !== false ? (int) $id : false;
    }

    public function listarModelosAvaliacao(): array
    {
        $stmt = $this->pdo->prepare($this->sqlModelosAvaliacao() . ' ORDER BY m.created_at DESC, m.id DESC, q.id ASC, o.id ASC');
        $stmt->execute();

        return $this->agruparModelosAvaliacao($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    public function buscarModeloAvaliacao(int $id): ?array
    {
        $stmt = $this->pdo->prepare($this->sqlModelosAvaliacao() . ' WHERE m.id = :id ORDER BY q.id ASC, o.id ASC');
        $stmt->execute([':id' => $id]);
        $modelos = $this->agruparModelosAvaliacao($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);

        return $modelos[0] ?? null;
    }

    public function criarModeloAvaliacao(int $idFuncionario, array $modelo): int
    {
        return $this->transacionar(function () use ($idFuncionario, $modelo): int {
            $stmt = $this->pdo->prepare("
                INSERT INTO modelo_avaliacao_formulario (description, active, id_funcionario)
                VALUES (:description, :active, :id_funcionario)
            ");
            $stmt->execute([
                ':description' => $modelo['description'],
                ':active' => (int) $modelo['active'],
                ':id_funcionario' => $idFuncionario,
            ]);

            $id = (int) $this->pdo->lastInsertId();
            if ($id < 1) {
                throw new \RuntimeException('Não foi possível criar o modelo de avaliação.', 500);
            }

            $this->inserirPerguntasAvaliacao($id, $modelo['questions']);

            return $id;
        });
    }

    public function atualizarModeloAvaliacao(int $id, array $modelo): void
    {
        $this->transacionar(function () use ($id, $modelo): void {
            $stmt = $this->pdo->prepare('SELECT id FROM modelo_avaliacao_formulario WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            if ($stmt->fetchColumn() === false) {
                throw new \RuntimeException('Modelo de avaliação não encontrado.', 404);
            }

            $modeloAtual = $this->buscarModeloAvaliacao($id);
            if ($modeloAtual === null) {
                throw new \RuntimeException('Modelo de avaliação não encontrado.', 404);
            }

            $questionsAtuais = array_map(
                static fn (array $question): array => [
                    'description' => $question['description'],
                    'type' => $question['type'],
                    'options' => array_column($question['options'], 'description'),
                ],
                $modeloAtual['questions']
            );
            $questionsAlteradas = $questionsAtuais !== $modelo['questions'];

            if ($questionsAlteradas) {
                if ($this->modeloPossuiAvaliacoes($id) || $this->modeloPossuiRespostas($id)) {
                    throw new \RuntimeException(
                        'Não é possível substituir perguntas vinculadas a avaliações ou respostas existentes.',
                        409
                    );
                }

                $stmt = $this->pdo->prepare("
                    DELETE FROM avaliacao_formulario_option
                    WHERE id_avaliacao_formulario_question IN (
                        SELECT id FROM avaliacao_formulario_question
                        WHERE id_modelo_avaliacao_formulario = :id
                    )
                ");
                $stmt->execute([':id' => $id]);

                $stmt = $this->pdo->prepare('DELETE FROM avaliacao_formulario_question WHERE id_modelo_avaliacao_formulario = :id');
                $stmt->execute([':id' => $id]);
            }

            $stmt = $this->pdo->prepare("
                UPDATE modelo_avaliacao_formulario
                SET description = :description, active = :active
                WHERE id = :id
            ");
            $stmt->execute([
                ':description' => $modelo['description'],
                ':active' => (int) $modelo['active'],
                ':id' => $id,
            ]);

            if ($questionsAlteradas) {
                $this->inserirPerguntasAvaliacao($id, $modelo['questions']);
            }
        }, 'Não é possível alterar perguntas vinculadas a avaliações ou respostas existentes.');
    }

    public function atualizarStatusModeloAvaliacao(int $id, bool $active): bool
    {
        return $this->transacionar(function () use ($id, $active): bool {
            $stmt = $this->pdo->prepare('SELECT id FROM modelo_avaliacao_formulario WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            if ($stmt->fetchColumn() === false) {
                return false;
            }

            $stmt = $this->pdo->prepare('UPDATE modelo_avaliacao_formulario SET active = :active WHERE id = :id');
            $stmt->execute([
                ':active' => (int) $active,
                ':id' => $id,
            ]);

            return true;
        });
    }

    public function excluirModeloAvaliacao(int $id): void
    {
        $this->transacionar(function () use ($id): void {
            $stmt = $this->pdo->prepare('SELECT id FROM modelo_avaliacao_formulario WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            if ($stmt->fetchColumn() === false) {
                throw new \RuntimeException('Modelo de avaliação não encontrado.', 404);
            }

            if ($this->modeloPossuiAvaliacoes($id) || $this->modeloPossuiRespostas($id)) {
                throw new \RuntimeException(
                    'Não é possível excluir um modelo com avaliações ou respostas vinculadas.',
                    409
                );
            }

            $stmt = $this->pdo->prepare("
                DELETE FROM avaliacao_formulario_option
                WHERE id_avaliacao_formulario_question IN (
                    SELECT id FROM avaliacao_formulario_question
                    WHERE id_modelo_avaliacao_formulario = :id
                )
            ");
            $stmt->execute([':id' => $id]);

            $stmt = $this->pdo->prepare('DELETE FROM avaliacao_formulario_question WHERE id_modelo_avaliacao_formulario = :id');
            $stmt->execute([':id' => $id]);

            $stmt = $this->pdo->prepare('DELETE FROM modelo_avaliacao_formulario WHERE id = :id');
            $stmt->execute([':id' => $id]);
        }, 'Não é possível excluir um modelo referenciado por avaliações ou respostas.');
    }

    private function sqlModelosAvaliacao(): string
    {
        return "
            SELECT
                m.id AS modelo_id,
                m.description AS modelo_description,
                m.created_at AS modelo_created_at,
                m.updated_at AS modelo_updated_at,
                m.active AS modelo_active,
                m.id_funcionario AS modelo_id_funcionario,
                q.id AS question_id,
                q.description AS question_description,
                q.created_at AS question_created_at,
                q.updated_at AS question_updated_at,
                q.type AS question_type,
                o.id AS option_id,
                o.description AS option_description
            FROM modelo_avaliacao_formulario m
            LEFT JOIN avaliacao_formulario_question q
                ON q.id_modelo_avaliacao_formulario = m.id
            LEFT JOIN avaliacao_formulario_option o
                ON o.id_avaliacao_formulario_question = q.id
        ";
    }

    private function agruparModelosAvaliacao(array $rows): array
    {
        $modelos = [];
        foreach ($rows as $row) {
            $idModelo = (int) $row['modelo_id'];
            if (!isset($modelos[$idModelo])) {
                $modelos[$idModelo] = [
                    'id' => $idModelo,
                    'description' => $row['modelo_description'],
                    'created_at' => $row['modelo_created_at'],
                    'updated_at' => $row['modelo_updated_at'],
                    'active' => (bool) $row['modelo_active'],
                    'id_funcionario' => (int) $row['modelo_id_funcionario'],
                    'questions' => [],
                ];
            }

            if ($row['question_id'] === null) {
                continue;
            }

            $idQuestion = (int) $row['question_id'];
            if (!isset($modelos[$idModelo]['questions'][$idQuestion])) {
                $modelos[$idModelo]['questions'][$idQuestion] = [
                    'id' => $idQuestion,
                    'description' => $row['question_description'],
                    'created_at' => $row['question_created_at'],
                    'updated_at' => $row['question_updated_at'],
                    'type' => $row['question_type'],
                    'options' => [],
                ];
            }

            if ($row['option_id'] !== null) {
                $modelos[$idModelo]['questions'][$idQuestion]['options'][] = [
                    'id' => (int) $row['option_id'],
                    'description' => $row['option_description'],
                ];
            }
        }

        foreach ($modelos as &$modelo) {
            foreach ($modelo['questions'] as &$question) {
                $question['options'] = array_values($question['options']);
            }
            unset($question);
            $modelo['questions'] = array_values($modelo['questions']);
        }
        unset($modelo);

        return array_values($modelos);
    }

    private function inserirPerguntasAvaliacao(int $idModelo, array $questions): void
    {
        $stmtPergunta = $this->pdo->prepare("
            INSERT INTO avaliacao_formulario_question (id_modelo_avaliacao_formulario, description, type)
            VALUES (:id_modelo, :description, :type)
        ");
        $stmtOpcao = $this->pdo->prepare("
            INSERT INTO avaliacao_formulario_option (description, id_avaliacao_formulario_question)
            VALUES (:description, :id_question)
        ");

        foreach ($questions as $question) {
            $stmtPergunta->execute([
                ':id_modelo' => $idModelo,
                ':description' => $question['description'],
                ':type' => $question['type'],
            ]);
            $idQuestion = (int) $this->pdo->lastInsertId();
            if ($idQuestion < 1) {
                throw new \RuntimeException('Não foi possível criar uma pergunta do modelo de avaliação.', 500);
            }

            foreach ($question['options'] as $option) {
                $stmtOpcao->execute([
                    ':description' => $option,
                    ':id_question' => $idQuestion,
                ]);
            }
        }
    }

    private function modeloPossuiAvaliacoes(int $idModelo): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM avaliacao_formulario WHERE id_modelo_avaliacao_formulario = :id LIMIT 1');
        $stmt->execute([':id' => $idModelo]);

        return $stmt->fetchColumn() !== false;
    }

    private function modeloPossuiRespostas(int $idModelo): bool
    {
        $tabelasResposta = [
            'avaliacao_formulario_discursiva_response',
            'avaliacao_formulario_likert_response',
            'avaliacao_formulario_optativa_response',
        ];

        foreach ($tabelasResposta as $tabela) {
            $stmt = $this->pdo->prepare("
                SELECT 1
                FROM {$tabela} r
                INNER JOIN avaliacao_formulario_question q
                    ON q.id = r.id_avaliacao_formulario_question
                WHERE q.id_modelo_avaliacao_formulario = :id
                LIMIT 1
            ");
            $stmt->execute([':id' => $idModelo]);
            if ($stmt->fetchColumn() !== false) {
                return true;
            }
        }

        $stmt = $this->pdo->prepare("
            SELECT 1
            FROM avaliacao_formulario_optativa_response_has_option ro
            INNER JOIN avaliacao_formulario_option o
                ON o.id = ro.id_avaliacao_formulario_option
            INNER JOIN avaliacao_formulario_question q
                ON q.id = o.id_avaliacao_formulario_question
            WHERE q.id_modelo_avaliacao_formulario = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $idModelo]);

        return $stmt->fetchColumn() !== false;
    }

    private function transacionar(callable $operacao, ?string $mensagemConflito = null): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $resultado = $operacao();
            $this->pdo->commit();

            return $resultado;
        } catch (\PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $estadoSql = (string) ($e->errorInfo[0] ?? $e->getCode());
            if ($mensagemConflito !== null && $estadoSql === '23000') {
                throw new \RuntimeException($mensagemConflito, 409, $e);
            }

            throw $e;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    public function listarEspecialidadesDoUsuario(int $idPessoa): array
    {
        $stmt = $this->pdo->prepare("SELECT esp.id, esp.descricao FROM saude_especialista se JOIN funcionario f ON f.id_funcionario = se.id_funcionario JOIN saude_especialidade esp ON esp.id = se.id_saude_especialidade WHERE f.id_pessoa = :id_pessoa ORDER BY esp.descricao ASC, esp.id ASC");
        $stmt->execute([':id_pessoa' => $idPessoa]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function listarPareceresAtendido(int $idAtendido): array
    {
        $stmt = $this->pdo->prepare("SELECT p.id, p.data, pessoa.nome, pessoa.sobrenome, esp.descricao AS especialidade FROM saude_parecer p JOIN saude_especialista se ON se.id = p.id_especialista JOIN funcionario f ON f.id_funcionario = se.id_funcionario JOIN pessoa ON pessoa.id_pessoa = f.id_pessoa JOIN saude_especialidade esp ON esp.id = p.id_saude_especialidade WHERE p.id_atendido = :id_atendido AND p.documento IS NOT NULL ORDER BY p.data DESC, p.id DESC");
        $stmt->execute([':id_atendido' => $idAtendido]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function buscarArquivoParecer(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT documento, data FROM saude_parecer WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result === false ? null : $result;
    }

    public function usuarioPossuiEspecialidade(int $idPessoa, int $idEspecialidade): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM saude_especialista se JOIN funcionario f ON f.id_funcionario = se.id_funcionario WHERE f.id_pessoa = :id_pessoa AND se.id_saude_especialidade = :id_especialidade LIMIT 1');
        $stmt->execute([':id_pessoa' => $idPessoa, ':id_especialidade' => $idEspecialidade]);
        return $stmt->fetchColumn() !== false;
    }

    public function usuarioPodeUsarModelo(int $idPessoa, int $idModelo): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM modelo_documento md LEFT JOIN funcionario f ON f.id_funcionario = md.id_funcionario WHERE md.id = :id AND (f.id_pessoa = :id_pessoa OR md.global = 1) LIMIT 1');
        $stmt->execute([':id' => $idModelo, ':id_pessoa' => $idPessoa]);
        return $stmt->fetchColumn() !== false;
    }

    public function salvarParecer(int $idAtendido, int $idPessoa, int $idEspecialidade, ?int $idModelo, string $pdf): int|false
    {
        $sqlEspecialista = $this->pdo->prepare('SELECT se.id FROM saude_especialista se JOIN funcionario f ON f.id_funcionario = se.id_funcionario WHERE f.id_pessoa = :id_pessoa AND se.id_saude_especialidade = :id_especialidade LIMIT 1');
        $sqlEspecialista->execute([':id_pessoa' => $idPessoa, ':id_especialidade' => $idEspecialidade]);
        $idEspecialista = $sqlEspecialista->fetchColumn();
        if ($idEspecialista === false) {
            throw new \InvalidArgumentException('O usuário não possui a especialidade selecionada.', 403);
        }

        $stmt = $this->pdo->prepare("INSERT INTO saude_parecer (id_atendido, id_especialista, id_saude_especialidade, id_modelo_documento, data, documento, extensao) VALUES (:id_atendido, :id_especialista, :id_especialidade, :id_modelo, NOW(), :documento, 'pdf')");
        $stmt->bindValue(':id_atendido', $idAtendido, PDO::PARAM_INT);
        $stmt->bindValue(':id_especialista', (int) $idEspecialista, PDO::PARAM_INT);
        $stmt->bindValue(':id_especialidade', $idEspecialidade, PDO::PARAM_INT);
        $stmt->bindValue(':id_modelo', $idModelo, $idModelo === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':documento', $pdf, PDO::PARAM_LOB);
        if (!$stmt->execute()) {
            return false;
        }
        $id = $this->pdo->lastInsertId();
        return $id !== false ? (int) $id : false;
    }
}
