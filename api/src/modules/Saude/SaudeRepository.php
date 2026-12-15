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
