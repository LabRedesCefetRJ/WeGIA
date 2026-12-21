<?php
require_once __DIR__ . '/Util.php';
class DependenteDTO
{
    public ?int $id = null;
    public ?string $nome = null;
    public ?string $sobrenome = null;
    public ?string $sexo = null;
    public ?DateTime $nascimento = null;
    public ?string $email = null;
    public ?string $telefone = null; 

    public function __construct(array $data)
    {
        if (key_exists('id_dependente', $data))
            $this->id = $data['id_dependente'];

        if (key_exists('nome', $data))
            $this->nome = $data['nome'];

        if (key_exists('sobrenome', $data))
            $this->sobrenome = $data['sobrenome'];

        if (key_exists('sexo', $data))
            $this->sexo = $data['sexo'];

        $nascimento = $data['nascimento'] ?? $data['data_nascimento'] ?? '';
        if ($nascimento !== '') {
            if (!Util::validarData($nascimento)) {
                throw new InvalidArgumentException('Data de nascimento inválida.', 412);
            }
            $this->nascimento = new DateTime($nascimento);
        }

        if(key_exists('email', $data))
            $this->email = $data['email']; 

        if(key_exists('telefone', $data))
            $this->telefone = $data['telefone'];
    }
}
