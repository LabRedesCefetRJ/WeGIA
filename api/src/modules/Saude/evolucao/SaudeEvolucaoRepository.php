<?php

namespace api\modules\Saude\evolucao;

use PDO;

/**
 * Persistência da evolução. Os métodos de leitura retornam entidades
 * SaudeEvolucao já hidratadas; os de escrita recebem/recebem a entidade
 * quando a regra de negócio faz parte da operação.
 */

class SaudeEvolucaoRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function cadastrarEvolucao(SaudeEvolucao $evolucao): int|false
    {
        $query = "
            INSERT INTO saude_evolucao (id_fichamedica, id_especialista, data_registro, descricao)
            VALUES (:id_fichamedica, :id_especialista, :data_registro, :descricao)
        ";
        $stmt = $this->pdo->prepare($query);
        if (!$stmt->execute([
            ':id_fichamedica' => $evolucao->getIdFichamedica(),
            ':id_especialista' => $evolucao->getIdEspecialista(),
            ':data_registro' => $evolucao->getDataRegistro()->format('Y-m-d H:i:s'),
            ':descricao' => $evolucao->getDescricao(),
        ])) {
            return false;
        }

        $id = $this->pdo->lastInsertId();
        return $id !== false ? (int) $id : false;
    }

    public function buscarIdEspecialista(int $idPessoa, int $idEspecialidade): ?int
    {
        $query = "
            SELECT se.id
            FROM saude_especialista se
            INNER JOIN funcionario f ON f.id_funcionario = se.id_funcionario
            WHERE f.id_pessoa = :id_pessoa
              AND se.id_saude_especialidade = :id_especialidade
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id_pessoa', $idPessoa, PDO::PARAM_INT);
        $stmt->bindValue(':id_especialidade', $idEspecialidade, PDO::PARAM_INT);
        $stmt->execute();
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function listarEspecialidadesDoEspecialista(int $idPessoa): array
    {
        $query = "
            SELECT DISTINCT esp.id, esp.descricao
            FROM saude_especialista se
            INNER JOIN funcionario f ON f.id_funcionario = se.id_funcionario
            INNER JOIN saude_especialidade esp ON esp.id = se.id_saude_especialidade
            WHERE f.id_pessoa = :id_pessoa
            ORDER BY esp.descricao, esp.id
        ";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id_pessoa', $idPessoa, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function buscarIdFuncionarioPorPessoa(int $idPessoa): ?int
    {
        $stmt = $this->pdo->prepare('SELECT id_funcionario FROM funcionario WHERE id_pessoa = :id_pessoa LIMIT 1');
        $stmt->bindValue(':id_pessoa', $idPessoa, PDO::PARAM_INT);
        $stmt->execute();
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** Lista todas as evoluções de uma ficha, incluindo as anuladas. @return SaudeEvolucao[] */
    public function listarEvolucoesPaciente(int $idFichamedica): array
    {
        return $this->hidratarTodos($this->buscarEvolucoesPaciente($idFichamedica, null));
    }

    /** Lista somente evoluções ativas (anulado = 0). @return SaudeEvolucao[] */
    public function listarEvolucoesAtivasPaciente(int $idFichamedica): array
    {
        return $this->hidratarTodos($this->buscarEvolucoesPaciente($idFichamedica, 0));
    }

    /** Lista somente evoluções anuladas (anulado = 1). @return SaudeEvolucao[] */
    public function listarEvolucoesAnuladasPaciente(int $idFichamedica): array
    {
        return $this->hidratarTodos($this->buscarEvolucoesPaciente($idFichamedica, 1));
    }

    /** @param array<int,array> $linhas @return SaudeEvolucao[] */
    private function hidratarTodos(array $linhas): array
    {
        return array_map(fn(array $linha) => SaudeEvolucao::hidratar($linha), $linhas);
    }

    private function buscarEvolucoesPaciente(int $idFichamedica, ?int $anulado): array
    {
        $query = "
            SELECT e.id, e.id_fichamedica, e.id_especialista, e.data_registro, e.descricao,
                   e.anulado, e.data_anulacao, e.motivo_anulacao, e.id_funcionario_anulacao,
                   CONCAT_WS(' ', p.nome, p.sobrenome) AS nome_especialista,
                   sep.descricao AS especialidade, f.id_pessoa AS id_pessoa_especialista
            FROM saude_evolucao e
            INNER JOIN saude_especialista se ON se.id = e.id_especialista
            INNER JOIN funcionario f ON f.id_funcionario = se.id_funcionario
            INNER JOIN pessoa p ON p.id_pessoa = f.id_pessoa
            LEFT JOIN saude_especialidade sep ON sep.id = se.id_saude_especialidade
            WHERE e.id_fichamedica = :id_fichamedica
        ";
        if ($anulado !== null) {
            $query .= " AND e.anulado = :anulado";
        }
        $query .= " ORDER BY e.data_registro DESC, e.id DESC";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id_fichamedica', $idFichamedica, PDO::PARAM_INT);
        if ($anulado !== null) {
            $stmt->bindValue(':anulado', $anulado, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function listarEvolucao(int $idEvolucao): ?SaudeEvolucao
    {
        $query = "
            SELECT e.id, e.id_fichamedica, e.id_especialista, e.data_registro, e.descricao,
                   e.anulado, e.data_anulacao, e.motivo_anulacao, e.id_funcionario_anulacao,
                   sep.id AS id_especialidade, sep.descricao AS especialidade,
                   CONCAT_WS(' ', p.nome, p.sobrenome) AS nome_especialista,
                   TRIM(CONCAT(COALESCE(pa.nome, ''), ' ', COALESCE(pa.sobrenome, ''))) AS nome_funcionario_anulacao,
                   f.id_pessoa AS id_pessoa_especialista
            FROM saude_evolucao e
            INNER JOIN saude_especialista se ON se.id = e.id_especialista
            INNER JOIN funcionario f ON f.id_funcionario = se.id_funcionario
            INNER JOIN pessoa p ON p.id_pessoa = f.id_pessoa
            LEFT JOIN saude_especialidade sep ON sep.id = se.id_saude_especialidade
            LEFT JOIN funcionario fa ON fa.id_funcionario = e.id_funcionario_anulacao
            LEFT JOIN pessoa pa ON pa.id_pessoa = fa.id_pessoa
            WHERE e.id = :id
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id', $idEvolucao, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result === false ? null : SaudeEvolucao::hidratar($result);
    }

    /** @return SaudeEvolucao[] */
    public function listarEvolucaoPorEspecialidade(int $idFichaMedica, int $idEspecialidade): array
    {
        $query = "
            SELECT e.id, e.id_fichamedica, e.id_especialista, e.data_registro, e.descricao,
                   e.anulado, e.data_anulacao, e.motivo_anulacao, e.id_funcionario_anulacao,
                   CONCAT_WS(' ', p.nome, p.sobrenome) AS nome_especialista,
                   sep.id AS id_especialidade, sep.descricao AS especialidade,
                   f.id_pessoa AS id_pessoa_especialista
            FROM saude_evolucao e
            INNER JOIN saude_especialista se ON se.id = e.id_especialista
            INNER JOIN funcionario f ON f.id_funcionario = se.id_funcionario
            INNER JOIN pessoa p ON p.id_pessoa = f.id_pessoa
            INNER JOIN saude_especialidade sep ON sep.id = se.id_saude_especialidade
            WHERE e.id_fichamedica = :id_fichamedica
              AND se.id_saude_especialidade = :id_especialidade
            ORDER BY e.data_registro DESC, e.id DESC
        ";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id_fichamedica', $idFichaMedica, PDO::PARAM_INT);
        $stmt->bindValue(':id_especialidade', $idEspecialidade, PDO::PARAM_INT);
        $stmt->execute();
        return $this->hidratarTodos($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    public function editarDescricao(int $idEvolucao, string $descricao, int $idPessoa): bool
    {
        $query = "
            UPDATE saude_evolucao e
            INNER JOIN saude_especialista se ON se.id = e.id_especialista
            INNER JOIN funcionario f ON f.id_funcionario = se.id_funcionario
            SET e.descricao = :descricao
            WHERE e.id = :id AND e.anulado = 0 AND f.id_pessoa = :id_pessoa
        ";
        $stmt = $this->pdo->prepare($query);
        return $stmt->execute([
            ':id' => $idEvolucao,
            ':descricao' => $descricao,
            ':id_pessoa' => $idPessoa,
        ]);
    }

    public function desativarEvolucao(int $idEvolucao, string $motivoAnulacao, int $idFuncionarioAnulacao): bool
    {
        $query = "
            UPDATE saude_evolucao
            SET anulado = 1,
                data_anulacao = CURRENT_TIMESTAMP,
                motivo_anulacao = :motivo_anulacao,
                id_funcionario_anulacao = :id_funcionario_anulacao
            WHERE id = :id AND anulado = 0
        ";
        $stmt = $this->pdo->prepare($query);
        return $stmt->execute([
            ':id' => $idEvolucao,
            ':motivo_anulacao' => $motivoAnulacao,
            ':id_funcionario_anulacao' => $idFuncionarioAnulacao,
        ]);
    }
}
