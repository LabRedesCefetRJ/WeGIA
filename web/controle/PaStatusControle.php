<?php

require_once ROOT . '/dao/PaStatusDAO.php';
require_once ROOT . '/classes/Util.php';

class PaStatusControle
{
    public function incluir()
    {
        try {
            // Lê o corpo da requisição (JSON)
            $rawInput = file_get_contents('php://input');
            $data = json_decode($rawInput, true);

            if (!is_array($data)) {
                throw new InvalidArgumentException('JSON inválido.', 400);
            }

            // Token CSRF e permissão de gravar em Processo de Aceitação
            require_once ROOT . '/classes/Csrf.php';
            require_once ROOT . '/html/permissao/permissao.php';
            $token = $data['csrf_token'] ?? null;
            Csrf::validarOuLancar(is_string($token) ? $token : null);
            permissaoOuLancar($_SESSION['id_pessoa'], 14, 3);

            $descricao = trim((string)($data['descricao'] ?? ''));

            if ($descricao === '' || mb_strlen($descricao) > 512)
                throw new InvalidArgumentException('Informe uma descrição com até 512 caracteres.', 400);

            $dao = new PaStatusDAO();

            if ($dao->existeDescricao($descricao))
                throw new InvalidArgumentException('Já existe um status com essa descrição.', 400);

            if (!$dao->inserir($descricao))
                throw new Exception('Erro ao inserir nova descrição', 500);

            // Retorna a lista completa
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($dao->listarTodos());
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    /**
     * Status que vêm com o sistema. O código depende deles (1 é o status
     * inicial de um processo e 2, "Concluído", libera o cadastro do atendido),
     * então não podem ser renomeados nem excluídos.
     */
    public const STATUS_SISTEMA = [1, 2, 3, 4];

    private const PAGINA_LISTA = '../html/atendido/lista_pa_status.php';

    /**
     * Valida método, token CSRF e permissão de gravação em Processo de Aceitação.
     */
    private function validarRequisicaoDeEscrita(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            throw new InvalidArgumentException('Método não permitido.', 405);
        }

        require_once ROOT . '/classes/Csrf.php';
        if (!Csrf::validateToken($_POST['csrf_token'] ?? null)) {
            throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);
        }

        require_once ROOT . '/html/permissao/permissao.php';
        permissao($_SESSION['id_pessoa'], 14, 7);
    }

    private function voltarParaLista(?string $erro = null): void
    {
        if ($erro !== null) {
            $_SESSION['mensagem_erro'] = $erro;
        }
        header('Location: ' . self::PAGINA_LISTA);
        exit();
    }

    public function atualizar()
    {
        $this->validarRequisicaoDeEscrita();

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $descricao = trim((string)($_POST['descricao'] ?? ''));

        if (!$id || $id < 1) {
            $this->voltarParaLista('Status inválido.');
        }
        if ($descricao === '' || mb_strlen($descricao) > 512) {
            $this->voltarParaLista('Informe uma descrição com até 512 caracteres.');
        }
        if (in_array($id, self::STATUS_SISTEMA, true)) {
            $this->voltarParaLista('Os status padrão do sistema não podem ser alterados.');
        }

        $dao = new PaStatusDAO();
        if ($dao->buscarPorId($id) === null) {
            $this->voltarParaLista('Status não encontrado.');
        }
        if ($dao->existeDescricao($descricao, $id)) {
            $this->voltarParaLista('Já existe um status com essa descrição.');
        }

        $dao->atualizar($id, $descricao);

        $_SESSION['msg'] = 'Status atualizado com sucesso!';
        $this->voltarParaLista();
    }

    public function excluir()
    {
        $this->validarRequisicaoDeEscrita();

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            $this->voltarParaLista('Status inválido.');
        }
        if (in_array($id, self::STATUS_SISTEMA, true)) {
            $this->voltarParaLista('Os status padrão do sistema não podem ser excluídos.');
        }

        $dao = new PaStatusDAO();
        if ($dao->buscarPorId($id) === null) {
            $this->voltarParaLista('Status não encontrado.');
        }

        $usos = $dao->contarUsos($id);
        if ($usos > 0) {
            $this->voltarParaLista("Não é possível excluir: o status está em uso em {$usos} processo(s)/etapa(s). Altere o status deles antes.");
        }

        $dao->excluir($id);

        $_SESSION['msg'] = 'Status excluído com sucesso!';
        $this->voltarParaLista();
    }

    public function listar(): array
    {
        $dao = new PaStatusDAO();
        return $dao->listarTodos();
    }

    public function buscarPorId(int $id): ?array
    {
        $dao = new PaStatusDAO();
        return $dao->buscarPorId($id);
    }
}
