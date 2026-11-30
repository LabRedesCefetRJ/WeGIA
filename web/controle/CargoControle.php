<?php

require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Cargo.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'CargoDAO.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Csrf.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';

class CargoControle
{
    /**
     * Inseri no sistema um novo cargo com as descrições informadas pelo post
     */
    public function incluir()
    {

        // Determina se os dados foram enviados via JSON
        // A exibição do cargo já escapa com htmlspecialchars() (cargos.php) e
        // .text() (cargos.js), então aqui só precisamos validar e normalizar
        // espaços — sem depender do FILTER_SANITIZE_STRING, depreciado desde
        // o PHP 8.1 e removido no PHP 9.
        if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
            // Recebe o JSON da requisição
            $json = file_get_contents('php://input');
            // Decodifica o JSON
            $data = json_decode($json, true);

            $token = is_array($data) ? ($data['csrf_token'] ?? null) : null;
            $cargoDescricao = trim((string) ($data['cargo'] ?? ''));
        } else {
            // Recebe os dados do formulário normalmente
            $token = $_POST['csrf_token'] ?? null;
            $cargoDescricao = trim((string) filter_input(INPUT_POST, 'cargo', FILTER_UNSAFE_RAW));
        }

        // Mesmas exigências de atualizar/excluir: token CSRF e permissão de gravar em Funcionário
        Csrf::validarOuLancar(is_string($token) ? $token : null);
        permissaoOuLancar($_SESSION['id_pessoa'], 11, 3);

        if ($cargoDescricao === '' || mb_strlen($cargoDescricao) > 30) {
            throw new InvalidArgumentException('Informe uma descrição com até 30 caracteres.', 400);
        }

        $cargoDAO = new CargoDAO();
        if ($cargoDAO->existeDescricao($cargoDescricao)) {
            throw new InvalidArgumentException('Já existe um cargo com essa descrição.', 400);
        }

        $id = $cargoDAO->incluir(new Cargo($cargoDescricao));

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['id_cargo' => $id, 'cargo' => $cargoDescricao]);
    }

    /**
     * Cargos que vêm com o sistema (1 = Administrador, 2 = Sem cargo definido):
     * não podem ser renomeados nem excluídos.
     */
    public const CARGOS_SISTEMA = [1, 2];

    private const PAGINA_LISTA = '../html/geral/cargos.php';

    private function validarRequisicaoDeEscrita(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            throw new InvalidArgumentException('Método não permitido.', 405);
        }
        if (!Csrf::validateToken($_POST['csrf_token'] ?? null)) {
            throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);
        }
        permissao($_SESSION['id_pessoa'], 11, 3);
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
     * Valida o id do POST e confere se é um cargo existente e editável.
     */
    private function idEditavel(CargoDAO $dao, string $acao): int
    {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            $this->voltarParaLista('Cargo inválido.');
        }
        if (in_array($id, self::CARGOS_SISTEMA, true)) {
            $this->voltarParaLista("Os cargos padrão do sistema não podem ser {$acao}.");
        }
        if ($dao->buscarPorId($id) === null) {
            $this->voltarParaLista('Cargo não encontrado.');
        }
        return $id;
    }

    public function atualizar()
    {
        $this->validarRequisicaoDeEscrita();
        $dao = new CargoDAO();
        $id = $this->idEditavel($dao, 'alterados');

        $descricao = trim((string)($_POST['descricao'] ?? ''));
        if ($descricao === '' || mb_strlen($descricao) > 30) {
            $this->voltarParaLista('Informe uma descrição com até 30 caracteres.');
        }
        if ($dao->existeDescricao($descricao, $id)) {
            $this->voltarParaLista('Já existe um cargo com essa descrição.');
        }

        $dao->atualizar($id, $descricao);

        $_SESSION['msg'] = 'Cargo atualizado com sucesso!';
        $this->voltarParaLista();
    }

    public function excluir()
    {
        $this->validarRequisicaoDeEscrita();
        $dao = new CargoDAO();
        $id = $this->idEditavel($dao, 'excluídos');

        if (!$dao->excluirSemUso($id)) {
            $usos = $dao->contarUsos($id);
            $this->voltarParaLista("Não é possível excluir: o cargo está em uso por {$usos} funcionário(s)/voluntário(s). Altere o cargo deles antes.");
        }

        $_SESSION['msg'] = 'Cargo excluído com sucesso!';
        $this->voltarParaLista();
    }

    /**
     * Retorna um JSON dos cargos registrados no BD da aplicação
     */
    public function listarTodos()
    {
        try {
            $cargoDAO = new CargoDAO();
            $cargos = $cargoDAO->listarTodos();

            echo json_encode($cargos);
        } catch (PDOException $e) {
            Util::tratarException($e);
        }
    }

    /**
     * Retorna um JSON dos recursos do cargo com id equivalente ao passado pela requisição get
     */
    public function listarRecursos()
    {
        $cargo = trim(filter_input(INPUT_GET, 'cargo', FILTER_SANITIZE_NUMBER_INT));

        try {
            if (!$cargo || $cargo < 1) {
                throw new InvalidArgumentException('O id de um cargo deve ser um inteiro positivo maior ou igual a 1.', 400);
            }

            $cargoDao = new CargoDAO();

            $recursos = $cargoDao->listarRecursos($cargo);

            echo json_encode($recursos);
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }
}
