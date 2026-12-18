<?php
class FamiliarDAO
{
    public function __construct(private PDO $pdo) {}

    public function listar(int $idAtendido): array
    {
        $stmt = $this->pdo->prepare('SELECT af.id_familiar AS id_dependente, p.nome, p.sobrenome,
                p.cpf, p.telefone, par.descricao AS parentesco
            FROM atendido_familiares af
            JOIN pessoa p ON p.id_pessoa = af.id_pessoa
            JOIN parentesco par ON par.id_parentesco = af.id_parentesco
            WHERE af.id_atendido = :id_atendido');
        $stmt->execute([':id_atendido' => $idAtendido]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarPorId(int $idFamiliar): ?array
    {
        $stmt = $this->pdo->prepare('SELECT af.*, par.descricao AS parentesco,
                p.nome, p.sobrenome, p.cpf, p.sexo, p.telefone, p.email, p.data_nascimento,
                p.cep, p.estado, p.cidade, p.bairro, p.logradouro, p.numero_endereco,
                p.complemento, p.ibge, p.registro_geral, p.orgao_emissor, p.data_expedicao,
                titular.nome AS nome_atendido, titular.sobrenome AS sobrenome_atendido
            FROM atendido_familiares af
            JOIN pessoa p ON p.id_pessoa = af.id_pessoa
            JOIN parentesco par ON par.id_parentesco = af.id_parentesco
            JOIN atendido a ON a.idatendido = af.id_atendido
            JOIN pessoa titular ON titular.id_pessoa = a.pessoa_id_pessoa
            WHERE af.id_familiar = :id_familiar');
        $stmt->execute([':id_familiar' => $idFamiliar]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
