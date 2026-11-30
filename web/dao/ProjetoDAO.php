<?php
require_once ROOT . "/dao/Conexao.php";

class ProjetoDAO
{
    private $pdo;

    public function __construct()
    {
        try {
            $this->pdo = Conexao::connect();
        } catch (Exception $e) {
            throw new Exception("Erro ao conectar ao banco de dados: " . $e->getMessage());
        }
    }

    /**
     * Escapa os caracteres coringa do LIKE ('%', '_') e o próprio caractere de escape ('\')
     * para que sejam tratados como texto literal, e não como coringas de padrão.
     *
     * Sem isso, um usuário poderia digitar "%" ou "_" em um campo de busca e obter
     * resultados muito mais amplos do que o pretendido (enumeração indevida de dados).
     *
     * Sempre usar em conjunto com a cláusula "ESCAPE '\\'" no SQL.
     */
    private function escaparCuringasLike(string $valor, string $escape = '\\'): string
    {
        return str_replace(
            [$escape, '%', '_'],
            [$escape . $escape, $escape . '%', $escape . '_'],
            $valor
        );
    }

    public function adicionarProjeto($nome, $descricao, $id_tipo, $id_local, $id_status, $data_inicio, $data_fim)
    {
        try {
            $sql = "INSERT INTO projeto (nome, descricao, id_tipo, id_local, id_status, data_inicio, data_fim) 
                    VALUES (:nome, :descricao, :id_tipo, :id_local, :id_status, :data_inicio, :data_fim)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':nome', $nome);
            $stmt->bindValue(':descricao', $descricao);
            $stmt->bindValue(':id_tipo', $id_tipo, PDO::PARAM_INT);
            $stmt->bindValue(':id_local', $id_local, PDO::PARAM_INT);
            $stmt->bindValue(':id_status', $id_status, PDO::PARAM_INT);
            $stmt->bindValue(':data_inicio', $data_inicio);

            if (empty($data_fim) || $data_fim === '' || $data_fim === null) {
                $stmt->bindValue(':data_fim', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':data_fim', $data_fim);
            }

            $resultado = $stmt->execute();

            if (!$resultado) {
                $errorInfo = $stmt->errorInfo();
                throw new Exception("Erro SQL: " . $errorInfo[2]);
            }

            return true;
        } catch (Exception $e) {
            throw new Exception("Erro ao inserir projeto: " . $e->getMessage());
        }
    }

    public function listarTodos()
    {
        try {
            $sql = "SELECT p.id_projeto, p.nome, p.descricao, 
                       p.id_status,
                       pt.descricao as tipo, 
                       pl.nome as local, 
                       ps.descricao as status, 
                       p.data_inicio, p.data_fim
                FROM projeto p
                INNER JOIN projeto_tipo pt ON p.id_tipo = pt.id_tipo
                INNER JOIN projeto_local pl ON p.id_local = pl.id_local
                INNER JOIN projeto_status ps ON p.id_status = ps.id_status
                ORDER BY p.data_inicio DESC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar projetos: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function listarUm($id_projeto)
    {
        try {
            $pd = $this->pdo->prepare("SELECT * FROM projeto WHERE id_projeto = :id");
            $pd->bindValue(":id", $id_projeto, PDO::PARAM_INT);
            $pd->execute();
            $projeto = $pd->fetch(PDO::FETCH_ASSOC);

            if ($projeto) {
                return array(
                    'nome'        => $projeto['nome'],
                    'descricao'   => $projeto['descricao'],
                    'id_tipo'     => $projeto['id_tipo'],
                    'id_local'    => $projeto['id_local'],
                    'id_status'   => $projeto['id_status'],
                    'data_inicio' => $projeto['data_inicio'],
                    'data_fim'    => $projeto['data_fim']
                );
            }

            return null;
        } catch (Exception $e) {
            throw new Exception("Erro ao buscar projeto: " . $e->getMessage());
        }
    }

    public function alterarProjeto($id_projeto, $nome, $descricao, $id_tipo, $id_local, $id_status, $data_inicio, $data_fim)
    {
        try {
            $projetoExistente = $this->listarUm($id_projeto);
            if (!$projetoExistente) {
                throw new Exception("Nenhum projeto encontrado com o ID informado.");
            }

            $pd = $this->pdo->prepare("UPDATE projeto SET 
            nome = :nome, 
            descricao = :descricao, 
            id_tipo = :id_tipo, 
            id_local = :id_local, 
            id_status = :id_status, 
            data_inicio = :data_inicio, 
            data_fim = :data_fim 
            WHERE id_projeto = :id_projeto");

            $pd->bindValue(':nome', $nome);
            $pd->bindValue(':descricao', $descricao);
            $pd->bindValue(':id_tipo', $id_tipo, PDO::PARAM_INT);
            $pd->bindValue(':id_local', $id_local, PDO::PARAM_INT);
            $pd->bindValue(':id_status', $id_status, PDO::PARAM_INT);
            $pd->bindValue(':data_inicio', $data_inicio);

            if (empty($data_fim) || $data_fim === '' || $data_fim === null) {
                $pd->bindValue(':data_fim', null, PDO::PARAM_NULL);
            } else {
                $pd->bindValue(':data_fim', $data_fim);
            }

            $pd->bindValue(':id_projeto', $id_projeto, PDO::PARAM_INT);
            $pd->execute();

            return true;
        } catch (Exception $e) {
            throw new Exception("Erro ao alterar projeto: " . $e->getMessage());
        }
    }

    public function listarTiposProjeto()
    {
        try {
            $sql = "SELECT * FROM projeto_tipo ORDER BY descricao";
            $stmt = $this->pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    public function listarLocaisProjeto()
    {
        try {
            $sql = "SELECT * FROM projeto_local ORDER BY nome";
            $stmt = $this->pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    public function listarStatusProjeto()
    {
        try {
            $sql = "SELECT * FROM projeto_status ORDER BY id_status";
            $stmt = $this->pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    public function adicionarTipoProjeto($descricao)
    {
        try {
            if (empty($descricao)) {
                throw new Exception("Tipo não informado.");
            }
            $stmt = $this->pdo->prepare("INSERT INTO projeto_tipo (descricao) VALUES (:descricao)");
            $stmt->bindValue(':descricao', $descricao);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            throw new Exception("Erro ao adicionar tipo: " . $e->getMessage());
        }
    }

    public function adicionarLocalProjeto($nome)
    {
        try {
            if (empty($nome)) {
                throw new Exception("Local não informado.");
            }
            $stmt = $this->pdo->prepare("INSERT INTO projeto_local (nome) VALUES (:nome)");
            $stmt->bindValue(':nome', $nome);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            throw new Exception("Erro ao adicionar local: " . $e->getMessage());
        }
    }

    public function adicionarStatusProjeto($descricao)
    {
        try {
            if (empty($descricao)) {
                throw new Exception("Status não informado.");
            }
            $stmt = $this->pdo->prepare("INSERT INTO projeto_status (descricao) VALUES (:descricao)");
            $stmt->bindValue(':descricao', $descricao);
            $stmt->execute();
            return (int) $this->pdo->lastInsertId();
        } catch (Exception $e) {
            throw new Exception("Erro ao adicionar status: " . $e->getMessage());
        }
    }

    /** Status com a quantidade de projetos em cada um (tela de gerenciamento). */
    public function listarStatusComUso(): array
    {
        $sql = "SELECT s.id_status, s.descricao, COUNT(p.id_projeto) AS qtd_projetos
                  FROM projeto_status s
                  LEFT JOIN projeto p ON p.id_status = s.id_status
                 GROUP BY s.id_status, s.descricao
                 ORDER BY s.descricao";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarStatusProjeto(int $id_status): ?array
    {
        $stmt = $this->pdo->prepare("SELECT id_status, descricao FROM projeto_status WHERE id_status = :id_status");
        $stmt->bindValue(':id_status', $id_status, PDO::PARAM_INT);
        $stmt->execute();
        $status = $stmt->fetch(PDO::FETCH_ASSOC);
        return $status ?: null;
    }

    /** Verifica se já existe um status com a descrição (opcionalmente ignorando um id). */
    public function existeStatusProjeto(string $descricao, ?int $ignorarId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM projeto_status WHERE descricao = :descricao";
        if ($ignorarId !== null) {
            $sql .= " AND id_status <> :ignorar";
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':descricao', $descricao);
        if ($ignorarId !== null) {
            $stmt->bindValue(':ignorar', $ignorarId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return (int) $stmt->fetchColumn() > 0;
    }

    public function atualizarStatusProjeto(int $id_status, string $descricao): void
    {
        $stmt = $this->pdo->prepare("UPDATE projeto_status SET descricao = :descricao WHERE id_status = :id_status");
        $stmt->bindValue(':descricao', $descricao);
        $stmt->bindValue(':id_status', $id_status, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function statusEmUso($id_status)
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM projeto WHERE id_status = :id_status");
        $stmt->bindValue(':id_status', $id_status, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn() > 0;
    }

    public function removerStatusProjeto($id_status)
    {
        $stmt = $this->pdo->prepare("DELETE FROM projeto_status WHERE id_status = :id_status");
        $stmt->bindValue(':id_status', $id_status, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function listarFuncionariosAtivos($termo = null)
    {
        try {
            if ($termo !== null && !is_string($termo)) {
                throw new InvalidArgumentException("O parâmetro 'termo' deve ser uma string ou nulo.");
            }

            $sql = "SELECT f.id_funcionario, p.id_pessoa, p.nome, p.sobrenome, p.cpf
                    FROM funcionario f
                    JOIN pessoa p ON f.id_pessoa = p.id_pessoa
                    JOIN situacao s ON f.id_situacao = s.id_situacao
                    WHERE s.id_situacao = 1";

            if (!empty($termo)) {
                $sql .= " AND (p.nome LIKE :termo ESCAPE '\\\\' OR p.sobrenome LIKE :termo ESCAPE '\\\\' OR p.cpf LIKE :termo ESCAPE '\\\\'"
                      . " OR CONCAT(p.nome, ' ', p.sobrenome) LIKE :termo ESCAPE '\\\\')";
            }

            $sql .= " ORDER BY p.nome ASC LIMIT 20";

            $stmt = $this->pdo->prepare($sql);
            if (!empty($termo)) {
                $stmt->bindValue(':termo', '%' . $this->escaparCuringasLike($termo) . '%');
            }
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar funcionários ativos: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function listarFuncoesProjeto()
    {
        try {
            $sql = "SELECT id_funcao, descricao FROM projeto_funcao ORDER BY descricao";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar funções: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function listarEquipeProjeto($projeto_id)
    {
        try {
            $sql = "SELECT pe.id, pe.id_projeto, pe.id_pessoa, pe.id_funcao,
                       p.nome, p.sobrenome, p.cpf,
                       pf.descricao as funcao_descricao
                FROM projeto_executante pe
                JOIN pessoa p ON pe.id_pessoa = p.id_pessoa
                LEFT JOIN projeto_funcao pf ON pe.id_funcao = pf.id_funcao
                WHERE pe.id_projeto = :projeto_id
                ORDER BY pe.id DESC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar equipe do projeto: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function buscarMembroEquipe($id)
    {
        try {
            $sql = "SELECT pe.id, pe.id_projeto, pe.id_pessoa, pe.id_funcao,
                       p.nome, p.sobrenome, p.cpf,
                       pf.descricao as funcao_descricao
                FROM projeto_executante pe
                JOIN pessoa p ON pe.id_pessoa = p.id_pessoa
                LEFT JOIN projeto_funcao pf ON pe.id_funcao = pf.id_funcao
                WHERE pe.id = :id";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $membro = $stmt->fetch(PDO::FETCH_ASSOC);
            return $membro ?: null;
        } catch (Exception $e) {
            error_log("Erro ao buscar membro da equipe: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return null;
        }
    }

    public function alterarFuncaoMembroEquipe($id, $projeto_id, $id_funcao)
    {
        try {
            $sql = "UPDATE projeto_executante SET id_funcao = :id_funcao
                    WHERE id = :id AND id_projeto = :projeto_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_funcao', $id_funcao, PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Erro ao alterar função do membro: " . $e->getMessage());
        }
    }

    public function listarEquipeProjetoPorTurmas($projeto_id, array $turma_ids)
    {
        try {
            $total        = count($turma_ids);
            $placeholders = implode(',', array_fill(0, $total, '?'));

            $sql = "SELECT pe.id, pe.id_projeto, pe.id_pessoa, pe.id_funcao,
                       p.nome, p.sobrenome, p.cpf,
                       pf.descricao as funcao_descricao
                FROM projeto_executante pe
                JOIN pessoa p ON pe.id_pessoa = p.id_pessoa
                LEFT JOIN projeto_funcao pf ON pe.id_funcao = pf.id_funcao
                WHERE pe.id_projeto = ?
                  AND (
                      SELECT COUNT(DISTINCT pte.id_turma)
                      FROM projeto_turma_executante pte
                      JOIN projeto_turma pt ON pte.id_turma = pt.id_turma
                      WHERE pte.id_pessoa = pe.id_pessoa
                        AND pte.id_turma IN ($placeholders)
                        AND pt.id_projeto = ?
                  ) = ?
                ORDER BY p.nome ASC";

            $stmt = $this->pdo->prepare($sql);
            $pos  = 1;
            $stmt->bindValue($pos++, $projeto_id, PDO::PARAM_INT);
            foreach ($turma_ids as $tid) {
                $stmt->bindValue($pos++, (int)$tid, PDO::PARAM_INT);
            }
            $stmt->bindValue($pos++, $projeto_id, PDO::PARAM_INT);
            $stmt->bindValue($pos,   $total,      PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar equipe por turmas: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function adicionarMembroEquipe($projeto_id, $id_pessoa, $id_funcao)
    {
        try {
            $check = $this->pdo->prepare("SELECT id FROM projeto_executante WHERE id_projeto = :projeto_id AND id_pessoa = :id_pessoa");
            $check->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            $check->bindValue(':id_pessoa', $id_pessoa, PDO::PARAM_INT);
            $check->execute();

            if ($check->fetch()) {
                throw new Exception('Pessoa já está na equipe deste projeto.');
            }

            $sql = "INSERT INTO projeto_executante (id_projeto, id_pessoa, id_funcao) 
                VALUES (:projeto_id, :id_pessoa, :id_funcao)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            $stmt->bindValue(':id_pessoa', $id_pessoa, PDO::PARAM_INT);
            $stmt->bindValue(':id_funcao', $id_funcao, PDO::PARAM_INT);
            $stmt->execute();

            return true;
        } catch (Exception $e) {
            throw new Exception("Erro ao adicionar membro: " . $e->getMessage());
        }
    }

    public function removerMembroEquipe($id, $projeto_id)
    {
        try {
            $sql = "DELETE FROM projeto_executante WHERE id = :id AND id_projeto = :projeto_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Erro ao remover membro: " . $e->getMessage());
        }
    }

    public function adicionarFuncaoProjeto($descricao)
    {
        try {
            if (empty($descricao)) {
                throw new Exception("Descrição não informada.");
            }

            $sql = "INSERT INTO projeto_funcao (descricao) VALUES (:descricao)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':descricao', $descricao);
            $stmt->execute();

            return true;
        } catch (Exception $e) {
            throw new Exception("Erro ao adicionar função: " . $e->getMessage());
        }
    }

    public function listarTodosAtendidos($termo = null)
    {
        try {
            if ($termo !== null && !is_string($termo)) {
                throw new InvalidArgumentException("O parâmetro 'termo' deve ser uma string ou nulo.");
            }

            // CPF excluído intencionalmente: atendidos podem ser cadastrados sem CPF
            $sql = "SELECT a.idatendido, a.pessoa_id_pessoa,
                           p.nome, p.sobrenome,
                           s.situacoes as status_descricao,
                           at.descricao as tipo_descricao
                    FROM atendido a
                    INNER JOIN pessoa p ON a.pessoa_id_pessoa = p.id_pessoa
                    LEFT JOIN situacao s ON a.atendido_status_idatendido_status = s.id_situacao
                    LEFT JOIN atendido_tipo at ON a.atendido_tipo_idatendido_tipo = at.idatendido_tipo";

            if (!empty($termo)) {
                $sql .= " WHERE p.nome LIKE :termo ESCAPE '\\\\' OR p.sobrenome LIKE :termo ESCAPE '\\\\'"
                      . " OR CONCAT(p.nome, ' ', p.sobrenome) LIKE :termo ESCAPE '\\\\'";
            }

            $sql .= " ORDER BY p.nome ASC LIMIT 20";

            $stmt = $this->pdo->prepare($sql);
            if (!empty($termo)) {
                $stmt->bindValue(':termo', '%' . $this->escaparCuringasLike($termo) . '%');
            }
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar atendidos: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function listarAtendidosProjeto($projeto_id)
    {
        try {
            $sql = "SELECT pa.id, pa.id_projeto, pa.id_atendido, pa.id_status,
                   p.nome, p.sobrenome, p.cpf, p.id_pessoa,
                   pas.descricao as status_descricao
            FROM projeto_atendido pa
            JOIN atendido a ON pa.id_atendido = a.idatendido
            JOIN pessoa p ON a.pessoa_id_pessoa = p.id_pessoa
            LEFT JOIN projeto_atendido_status pas ON pa.id_status = pas.id_status
            WHERE pa.id_projeto = :projeto_id
            ORDER BY pa.id DESC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar atendidos do projeto: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function buscarAtendidoProjeto($id)
    {
        try {
            $sql = "SELECT pa.id, pa.id_projeto, pa.id_atendido, pa.id_status,
                   p.nome, p.sobrenome, p.cpf, p.id_pessoa,
                   pas.descricao as status_descricao
            FROM projeto_atendido pa
            JOIN atendido a ON pa.id_atendido = a.idatendido
            JOIN pessoa p ON a.pessoa_id_pessoa = p.id_pessoa
            LEFT JOIN projeto_atendido_status pas ON pa.id_status = pas.id_status
            WHERE pa.id = :id";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $atendido = $stmt->fetch(PDO::FETCH_ASSOC);
            return $atendido ?: null;
        } catch (Exception $e) {
            error_log("Erro ao buscar atendido do projeto: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return null;
        }
    }

    public function listarAtendidosProjetoPorTurmas($projeto_id, array $turma_ids)
    {
        try {
            $total        = count($turma_ids);
            $placeholders = implode(',', array_fill(0, $total, '?'));

            $sql = "SELECT pa.id, pa.id_projeto, pa.id_atendido, pa.id_status,
                   p.nome, p.sobrenome, p.cpf, p.id_pessoa,
                   pas.descricao as status_descricao
            FROM projeto_atendido pa
            JOIN atendido a ON pa.id_atendido = a.idatendido
            JOIN pessoa p ON a.pessoa_id_pessoa = p.id_pessoa
            LEFT JOIN projeto_atendido_status pas ON pa.id_status = pas.id_status
            WHERE pa.id_projeto = ?
              AND (
                  SELECT COUNT(DISTINCT pta.id_turma)
                  FROM projeto_turma_atendido pta
                  JOIN projeto_turma pt ON pta.id_turma = pt.id_turma
                  WHERE pta.id_atendido = pa.id_atendido
                    AND pta.id_turma IN ($placeholders)
                    AND pt.id_projeto = ?
              ) = ?
            ORDER BY p.nome ASC";

            $stmt = $this->pdo->prepare($sql);
            $pos  = 1;
            $stmt->bindValue($pos++, $projeto_id, PDO::PARAM_INT);
            foreach ($turma_ids as $tid) {
                $stmt->bindValue($pos++, (int)$tid, PDO::PARAM_INT);
            }
            $stmt->bindValue($pos++, $projeto_id, PDO::PARAM_INT);
            $stmt->bindValue($pos,   $total,      PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar atendidos por turmas: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function listarStatusAtendidoProjeto()
    {
        try {
            $sql = "SELECT id_status, descricao FROM projeto_atendido_status ORDER BY id_status";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar status: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function adicionarAtendidoProjeto($projeto_id, $id_atendido, $id_status)
    {
        try {
            $check = $this->pdo->prepare("SELECT id FROM projeto_atendido WHERE id_projeto = :projeto_id AND id_atendido = :id_atendido");
            $check->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            $check->bindValue(':id_atendido', $id_atendido, PDO::PARAM_INT);
            $check->execute();

            if ($check->fetch()) {
                throw new Exception('Atendido já está vinculado a este projeto.');
            }

            $sql = "INSERT INTO projeto_atendido (id_projeto, id_atendido, id_status) 
                VALUES (:projeto_id, :id_atendido, :id_status)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            $stmt->bindValue(':id_atendido', $id_atendido, PDO::PARAM_INT);
            $stmt->bindValue(':id_status', $id_status, PDO::PARAM_INT);
            $stmt->execute();

            return true;
        } catch (Exception $e) {
            throw new Exception("Erro ao adicionar atendido: " . $e->getMessage());
        }
    }

    public function removerAtendidoProjeto($id, $projeto_id)
    {
        try {
            $sql = "DELETE FROM projeto_atendido WHERE id = :id AND id_projeto = :projeto_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Erro ao remover atendido: " . $e->getMessage());
        }
    }

    public function atualizarStatusAtendidoProjeto($id, $projeto_id, $id_status)
    {
        try {
            $sql = "UPDATE projeto_atendido SET id_status = :id_status WHERE id = :id AND id_projeto = :projeto_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_status', $id_status, PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Erro ao atualizar status: " . $e->getMessage());
        }
    }

    public function adicionarStatusAtendidoProjeto($descricao)
    {
        try {
            if (empty($descricao)) {
                throw new Exception("Descrição do status não informada.");
            }

            $sql = "INSERT INTO projeto_atendido_status (descricao) VALUES (:descricao)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':descricao', $descricao);
            $stmt->execute();

            return true;
        } catch (Exception $e) {
            throw new Exception("Erro ao adicionar status: " . $e->getMessage());
        }
    }

    // ================== TURMAS ==================

    public function listarExecutantesForaDaTurma($projeto_id, $turma_id)
    {
        try {
            $sql = "SELECT pe.id, pe.id_pessoa,
                       p.nome, p.sobrenome,
                       pf.descricao as funcao_descricao
                FROM projeto_executante pe
                JOIN pessoa p ON pe.id_pessoa = p.id_pessoa
                LEFT JOIN projeto_funcao pf ON pe.id_funcao = pf.id_funcao
                WHERE pe.id_projeto = :projeto_id
                  AND pe.id_pessoa NOT IN (
                      SELECT pte.id_pessoa
                      FROM projeto_turma_executante pte
                      WHERE pte.id_turma = :turma_id
                  )
                ORDER BY p.nome ASC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            $stmt->bindValue(':turma_id', $turma_id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar executantes fora da turma: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function listarAtendidosForaDaTurma($projeto_id, $turma_id)
    {
        try {
            $sql = "SELECT pa.id, pa.id_atendido,
                       p.nome, p.sobrenome,
                       pas.descricao as status_descricao
                FROM projeto_atendido pa
                JOIN atendido a ON pa.id_atendido = a.idatendido
                JOIN pessoa p ON a.pessoa_id_pessoa = p.id_pessoa
                LEFT JOIN projeto_atendido_status pas ON pa.id_status = pas.id_status
                WHERE pa.id_projeto = :projeto_id
                  AND pa.id_atendido NOT IN (
                      SELECT pta.id_atendido
                      FROM projeto_turma_atendido pta
                      WHERE pta.id_turma = :turma_id
                  )
                ORDER BY p.nome ASC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            $stmt->bindValue(':turma_id', $turma_id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar atendidos fora da turma: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function listarTurmasProjeto($projeto_id)
    {
        try {
            $sql = "SELECT id_turma, nome, descricao FROM projeto_turma
                    WHERE id_projeto = :projeto_id
                    ORDER BY nome ASC";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar turmas: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function listarUmaTurma($id_turma)
    {
        try {
            $sql = "SELECT id_turma, id_projeto, nome, descricao FROM projeto_turma WHERE id_turma = :id_turma";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_turma', $id_turma, PDO::PARAM_INT);
            $stmt->execute();
            $turma = $stmt->fetch(PDO::FETCH_ASSOC);
            return $turma ?: null;
        } catch (Exception $e) {
            error_log("Erro ao buscar turma: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return null;
        }
    }

    public function editarTurma($id_turma, $projeto_id, $nome, $descricao = null)
    {
        try {
            $check = $this->pdo->prepare(
                "SELECT id_turma FROM projeto_turma WHERE id_projeto = :projeto_id AND nome = :nome AND id_turma <> :id_turma"
            );
            $check->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            $check->bindValue(':nome', $nome);
            $check->bindValue(':id_turma', $id_turma, PDO::PARAM_INT);
            $check->execute();

            if ($check->fetch()) {
                throw new Exception('Já existe uma turma com este nome neste projeto.');
            }

            $sql = "UPDATE projeto_turma SET nome = :nome, descricao = :descricao
                    WHERE id_turma = :id_turma AND id_projeto = :projeto_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':nome', $nome);
            $stmt->bindValue(':descricao', $descricao);
            $stmt->bindValue(':id_turma', $id_turma, PDO::PARAM_INT);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Erro ao editar turma: " . $e->getMessage());
        }
    }

    public function listarExecutantesDaTurma($id_turma)
    {
        try {
            $sql = "SELECT pte.id, pte.id_pessoa,
                       p.nome, p.sobrenome, p.cpf
                FROM projeto_turma_executante pte
                JOIN pessoa p ON pte.id_pessoa = p.id_pessoa
                WHERE pte.id_turma = :id_turma
                ORDER BY p.nome ASC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_turma', $id_turma, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar executantes da turma: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function listarAtendidosDaTurma($id_turma)
    {
        try {
            $sql = "SELECT pta.id, pta.id_atendido,
                       p.nome, p.sobrenome, p.cpf
                FROM projeto_turma_atendido pta
                JOIN atendido a ON pta.id_atendido = a.idatendido
                JOIN pessoa p ON a.pessoa_id_pessoa = p.id_pessoa
                WHERE pta.id_turma = :id_turma
                ORDER BY p.nome ASC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_turma', $id_turma, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erro ao listar atendidos da turma: " . $e->getMessage() . " | Código: " . $e->getCode() . " | Arquivo: " . $e->getFile() . " | Linha: " . $e->getLine());
            return [];
        }
    }

    public function adicionarTurma($projeto_id, $nome, $descricao = null)
    {
        try {
            $check = $this->pdo->prepare(
                "SELECT id_turma FROM projeto_turma WHERE id_projeto = :projeto_id AND nome = :nome"
            );
            $check->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            $check->bindValue(':nome', $nome);
            $check->execute();

            if ($check->fetch()) {
                throw new Exception('Já existe uma turma com este nome neste projeto.');
            }

            $sql = "INSERT INTO projeto_turma (id_projeto, nome, descricao) VALUES (:projeto_id, :nome, :descricao)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            $stmt->bindValue(':nome', $nome);
            $stmt->bindValue(':descricao', $descricao);
            $stmt->execute();

            return (int) $this->pdo->lastInsertId();
        } catch (Exception $e) {
            throw new Exception("Erro ao adicionar turma: " . $e->getMessage());
        }
    }

    public function removerTurma($id_turma, $projeto_id)
    {
        try {
            $sql = "DELETE FROM projeto_turma WHERE id_turma = :id_turma AND id_projeto = :projeto_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_turma', $id_turma, PDO::PARAM_INT);
            $stmt->bindValue(':projeto_id', $projeto_id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Erro ao remover turma: " . $e->getMessage());
        }
    }

    public function adicionarExecutanteTurma($id_turma, $id_pessoa)
    {
        try {
            $check = $this->pdo->prepare(
                "SELECT id FROM projeto_turma_executante WHERE id_turma = :id_turma AND id_pessoa = :id_pessoa"
            );
            $check->bindValue(':id_turma', $id_turma, PDO::PARAM_INT);
            $check->bindValue(':id_pessoa', $id_pessoa, PDO::PARAM_INT);
            $check->execute();

            if ($check->fetch()) {
                throw new Exception('Executante já está nesta turma.');
            }

            $sql = "INSERT INTO projeto_turma_executante (id_turma, id_pessoa) VALUES (:id_turma, :id_pessoa)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_turma', $id_turma, PDO::PARAM_INT);
            $stmt->bindValue(':id_pessoa', $id_pessoa, PDO::PARAM_INT);
            $stmt->execute();

            return true;
        } catch (Exception $e) {
            throw new Exception("Erro ao adicionar executante à turma: " . $e->getMessage());
        }
    }

    public function removerExecutanteTurma($id_turma, $id_pessoa)
    {
        try {
            $sql = "DELETE FROM projeto_turma_executante WHERE id_turma = :id_turma AND id_pessoa = :id_pessoa";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_turma', $id_turma, PDO::PARAM_INT);
            $stmt->bindValue(':id_pessoa', $id_pessoa, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Erro ao remover executante da turma: " . $e->getMessage());
        }
    }

    public function adicionarAtendidoTurma($id_turma, $id_atendido)
    {
        try {
            $check = $this->pdo->prepare(
                "SELECT id FROM projeto_turma_atendido WHERE id_turma = :id_turma AND id_atendido = :id_atendido"
            );
            $check->bindValue(':id_turma', $id_turma, PDO::PARAM_INT);
            $check->bindValue(':id_atendido', $id_atendido, PDO::PARAM_INT);
            $check->execute();

            if ($check->fetch()) {
                throw new Exception('Atendido já está nesta turma.');
            }

            $sql = "INSERT INTO projeto_turma_atendido (id_turma, id_atendido) VALUES (:id_turma, :id_atendido)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_turma', $id_turma, PDO::PARAM_INT);
            $stmt->bindValue(':id_atendido', $id_atendido, PDO::PARAM_INT);
            $stmt->execute();

            return true;
        } catch (Exception $e) {
            throw new Exception("Erro ao adicionar atendido à turma: " . $e->getMessage());
        }
    }

    public function removerAtendidoTurma($id_turma, $id_atendido)
    {
        try {
            $sql = "DELETE FROM projeto_turma_atendido WHERE id_turma = :id_turma AND id_atendido = :id_atendido";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_turma', $id_turma, PDO::PARAM_INT);
            $stmt->bindValue(':id_atendido', $id_atendido, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Erro ao remover atendido da turma: " . $e->getMessage());
        }
    }
}