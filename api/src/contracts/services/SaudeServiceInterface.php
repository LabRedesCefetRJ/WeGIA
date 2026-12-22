<?php

namespace api\contracts\services;

use api\contracts\entities\SaudeEspecialidadeInterface;
use Psr\Http\Message\UploadedFileInterface;

interface SaudeServiceInterface
{
    /**
     * @return SaudeEspecialidadeInterface[]
     */
    public function listarEspecialidades(): array;

    /**
     * @return array<int, array{id:int, descricao:string, extensao:string|null, created_at:string|null, updated_at:string|null}>
     */
    public function listarModelosParecer(): array;

    /**
     * @return array{conteudo:string, extensao:string, mime_type:string}
     */
    public function obterArquivoModeloParecer(int $id): array;

    public function salvarModeloParecer(string $descricao, UploadedFileInterface $arquivo): int;

    public function listarModelosAvaliacao(): array;

    public function obterModeloAvaliacao(int $id): array;

    public function criarModeloAvaliacao(int $idFuncionario, array $dados): array;

    public function atualizarModeloAvaliacao(int $id, array $dados): array;

    public function atualizarStatusModeloAvaliacao(int $id, bool $active): void;

    public function excluirModeloAvaliacao(int $id): void;
}
