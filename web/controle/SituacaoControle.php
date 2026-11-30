<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'config.php';
require_once ROOT . '/dao/SituacaoDAO.php';
require_once ROOT . '/classes/Csrf.php';
require_once ROOT . '/html/permissao/permissao.php';

/**
 * Gerenciamento das situações de funcionários e voluntários
 * (tela html/geral/situacoes.php).
 */
class SituacaoControle
{
    /**
     * Situações que vêm com o sistema. O código depende delas (1 = Ativo,
     * 2 = Inativo bloqueia o login, entre outros), então não podem ser
     * renomeadas nem excluídas.
     */
    public const SITUACOES_SISTEMA = [1, 2];

    /** Tamanho da coluna situacao.situacoes */
    private const TAMANHO_MAXIMO = 30;

    private const PAGINA_LISTA = '../html/geral/situacoes.php';

    /**
     * $json: na requisição AJAX (incluir) a falta de permissão responde 403 em JSON;
     * nos formulários (atualizar/excluir) redireciona para a home, como permissao().
     */
    private function validarRequisicaoDeEscrita(?string $token, bool $json = false): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            throw new InvalidArgumentException('Método não permitido.', 405);
        }
        if (!Csrf::validateToken($token)) {
            throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);
        }
        if ($json) {
            permissaoOuLancar($_SESSION['id_pessoa'], 11, 3);
        } else {
            permissao($_SESSION['id_pessoa'], 11, 3);
        }
    }

    private function validarDescricao(string $descricao): ?string
    {
        if ($descricao === '' || mb_strlen($descricao) > self::TAMANHO_MAXIMO) {
            return 'Informe uma descrição com até ' . self::TAMANHO_MAXIMO . ' caracteres.';
        }
        return null;
    }

    private function voltarParaLista(?string $erro = null): void
    {
        if ($erro !== null) {
            $_SESSION['mensagem_erro'] = $erro;
        }
        header('Location: ' . self::PAGINA_LISTA);
        exit();
    }

    /**
     * Cadastra uma situação. Recebe JSON (descricao, csrf_token) e responde JSON.
     */
    public function incluir()
    {
        $dados = json_decode(file_get_contents('php://input'), true);
        if (!is_array($dados)) {
            throw new InvalidArgumentException('JSON inválido.', 400);
        }

        $this->validarRequisicaoDeEscrita(is_string($dados['csrf_token'] ?? null) ? $dados['csrf_token'] : null, true);

        $descricao = trim((string)($dados['descricao'] ?? ''));
        $erro = $this->validarDescricao($descricao);
        if ($erro !== null) {
            throw new InvalidArgumentException($erro, 400);
        }

        $dao = new SituacaoDAO();
        if ($dao->existeDescricao($descricao)) {
            throw new InvalidArgumentException('Já existe uma situação com essa descrição.', 400);
        }

        $id = $dao->inserir($descricao);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['id_situacao' => $id, 'situacoes' => $descricao]);
    }

    public function atualizar()
    {
        $this->validarRequisicaoDeEscrita($_POST['csrf_token'] ?? null);

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $descricao = trim((string)($_POST['descricao'] ?? ''));

        if (!$id || $id < 1) {
            $this->voltarParaLista('Situação inválida.');
        }
        $erro = $this->validarDescricao($descricao);
        if ($erro !== null) {
            $this->voltarParaLista($erro);
        }
        if (in_array($id, self::SITUACOES_SISTEMA, true)) {
            $this->voltarParaLista('As situações padrão do sistema não podem ser alteradas.');
        }

        $dao = new SituacaoDAO();
        if ($dao->buscarPorId($id) === null) {
            $this->voltarParaLista('Situação não encontrada.');
        }
        if ($dao->existeDescricao($descricao, $id)) {
            $this->voltarParaLista('Já existe uma situação com essa descrição.');
        }

        $dao->atualizar($id, $descricao);

        $_SESSION['msg'] = 'Situação atualizada com sucesso!';
        $this->voltarParaLista();
    }

    public function excluir()
    {
        $this->validarRequisicaoDeEscrita($_POST['csrf_token'] ?? null);

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            $this->voltarParaLista('Situação inválida.');
        }
        if (in_array($id, self::SITUACOES_SISTEMA, true)) {
            $this->voltarParaLista('As situações padrão do sistema não podem ser excluídas.');
        }

        $dao = new SituacaoDAO();
        if ($dao->buscarPorId($id) === null) {
            $this->voltarParaLista('Situação não encontrada.');
        }

        $usos = $dao->contarUsos($id);
        if ($usos > 0) {
            $this->voltarParaLista("Não é possível excluir: a situação está em uso por {$usos} funcionário(s)/voluntário(s). Altere a situação deles antes.");
        }

        $dao->excluir($id);

        $_SESSION['msg'] = 'Situação excluída com sucesso!';
        $this->voltarParaLista();
    }
}
