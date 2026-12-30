<?php

class SaudeEspecialidade
{
    private ?int $id;
    private string $descricao;

    public function __construct(string $descricao, ?int $id = null)
    {
        if ($id !== null && $id < 1) {
            throw new InvalidArgumentException('Especialidade inválida.', 400);
        }
        $this->id = $id;
        $this->setDescricao($descricao);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }

    public function setDescricao(string $descricao): void
    {
        $descricao = trim(preg_replace('/\s+/u', ' ', $descricao) ?? '', ' ');
        if ($descricao === '') {
            throw new InvalidArgumentException('Informe a descrição da especialidade.', 400);
        }
        if (mb_strlen($descricao, 'UTF-8') > 128) {
            throw new InvalidArgumentException('A especialidade deve ter no máximo 128 caracteres.', 400);
        }
        if (!preg_match('/\A(?:\p{L}\p{M}*)+(?:[ -](?:\p{L}\p{M}*)+)*\z/u', $descricao)) {
            throw new InvalidArgumentException('O nome da especialidade deve conter apenas letras, espaços e hífens entre palavras.', 400);
        }

        $this->descricao = $descricao;
    }

    public static function impedimentoExclusao(int $funcionarios, bool $usoClinico): ?string
    {
        if ($usoClinico) {
            return 'Não é possível excluir esta especialidade porque existem pareceres ou evoluções vinculados a ela.';
        }
        if ($funcionarios > 0) {
            return 'Não é possível excluir esta especialidade porque existem funcionários vinculados a ela.';
        }
        return null;
    }
}
