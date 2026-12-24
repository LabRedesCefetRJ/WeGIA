<?php

namespace api\contracts\services;

interface RequisicaoServiceInterface
{
    /** Lista as requisições mais recentes primeiro. */
    public function listarDoAlmoxarife(int $idPessoa): array;

    public function listarDoSolicitante(int $idPessoa): array;

    public function detalharDoSolicitante(int $idRequisicao, int $idPessoa): ?array;

    public function editar(int $idRequisicao, int $idPessoa, array $dados): ?int;

    public function excluir(int $idRequisicao, int $idPessoa): bool;

    public function detalharAtendimento(int $idRequisicao, int $idPessoa): ?array;

    public function atender(int $idRequisicao, int $idPessoa, array $dados): ?array;

    public function listarEstoqueDestino(int $idAlmoxarifado): array;

    public function listarOpcoes(?int $idAlmoxarifado = null): array;

    /** Cadastra a requisição e seus itens e retorna o identificador. */
    public function incluir(int $idSolicitante, array $dados): int;
}
