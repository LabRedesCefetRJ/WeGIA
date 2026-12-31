<?php
require_once __DIR__ . '/../classes/Csrf.php';
require_once __DIR__ . '/../classes/SaudeEspecialidade.php';
require_once __DIR__ . '/../dao/SaudeEspecialidadeDAO.php';
require_once __DIR__ . '/../html/permissao/permissao.php';

class SaudeEspecialidadeControle
{
    private SaudeEspecialidadeDAO $dao;

    public function __construct(?PDO $pdo = null)
    {
        $this->dao = new SaudeEspecialidadeDAO($pdo);
    }

    private function validarRequisicao(bool $escrita): array
    {
        exigirPermissao($_SESSION['id_pessoa'], 9, $escrita ? 7 : 5);
        $dados = $GLOBALS['_REQUEST_JSON'] ?? null;
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_array($dados)) {
            throw new InvalidArgumentException('Requisição inválida.', 400);
        }
        if ($escrita) {
            Csrf::exigirToken(is_string($dados['csrf_token'] ?? null) ? $dados['csrf_token'] : null);
        }
        return $dados;
    }

    private function responder(array $dados, int $codigo = 200): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'sucesso'] + $dados, JSON_UNESCAPED_UNICODE);
    }

    private function obterRegistro(array $dados): array
    {
        $id = $dados['id'] ?? null;
        if (!is_int($id) || $id < 1) {
            throw new InvalidArgumentException('Especialidade inválida.', 400);
        }
        return $this->dao->buscarPorId($id) ?? throw new RuntimeException('Especialidade não encontrada.', 404);
    }

    private function impedimento(array $registro): ?string
    {
        return SaudeEspecialidade::impedimentoExclusao((int) $registro['funcionarios'], (bool) $registro['uso_clinico']);
    }

    public function listar(): void
    {
        $this->validarRequisicao(false);
        $itens = [];
        foreach ($this->dao->listarComVinculos() as $registro) {
            $itens[] = [
                'id' => (int) $registro['id'],
                'descricao' => (string) $registro['descricao'],
                'funcionarios' => (int) $registro['funcionarios'],
                'impedimento' => $this->impedimento($registro),
            ];
        }
        $this->responder(['especialidades' => $itens]);
    }

    public function cadastrar(): void
    {
        $this->salvar(false);
    }

    public function editar(): void
    {
        $this->salvar(true);
    }

    private function salvar(bool $edicao): void
    {
        $dados = $this->validarRequisicao(true);
        $id = $edicao ? (int) $this->obterRegistro($dados)['id'] : null;
        if (!is_string($dados['descricao'] ?? null)) {
            throw new InvalidArgumentException('Informe a descrição da especialidade.', 400);
        }
        $especialidade = new SaudeEspecialidade($dados['descricao'], $id);
        if ($this->dao->buscarPorDescricao($especialidade)) {
            throw new LogicException('Já existe uma especialidade com essa descrição.', 409);
        }
        if (!$edicao) {
            $id = $this->dao->inserir($especialidade);
        } elseif (!$this->dao->atualizar($especialidade)) {
            throw new RuntimeException('Especialidade não encontrada.', 404);
        }
        $this->responder([
            'id' => $id,
            'descricao' => $especialidade->getDescricao(),
            'mensagem' => $edicao ? 'Especialidade atualizada com sucesso.' : 'Especialidade cadastrada com sucesso.',
        ], $edicao ? 200 : 201);
    }

    public function excluir(): void
    {
        $registro = $this->obterRegistro($this->validarRequisicao(true));
        $motivo = $this->impedimento($registro);
        if ($motivo !== null) {
            throw new LogicException($motivo, 409);
        }
        try {
            if (!$this->dao->excluir((int) $registro['id'])) {
                throw new RuntimeException('Especialidade não encontrada.', 404);
            }
        } catch (PDOException $e) {
            // Uma referência pode ter sido criada depois da consulta.
            if (($e->errorInfo[1] ?? null) === 1451) {
                throw new LogicException('Não é possível excluir esta especialidade porque há registros vinculados.', 409);
            }
            throw $e;
        }
        $this->responder(['mensagem' => 'Especialidade excluída com sucesso.']);
    }
}
