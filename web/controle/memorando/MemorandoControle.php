<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';

$config_path = "config.php";
if (file_exists($config_path)) {
    require_once($config_path);
} else {
    while (true) {
        $config_path = "../" . $config_path;
        if (file_exists($config_path)) break;
    }
    require_once($config_path);
}

require_once ROOT . "/dao/memorando/MemorandoDAO.php";
require_once ROOT . "/classes/memorando/Memorando.php";
require_once ROOT . "/dao/memorando/UsuarioDAO.php";
require_once ROOT . "/classes/Util.php";



class MemorandoControle
{
    //Listar memorandos ativos (Caixa de entrada)
    public function listarTodos()
    {
        extract($_REQUEST);
        $memorandoDAO = new MemorandoDAO();
        $memorandos = $memorandoDAO->listarTodos();
        $_SESSION['memorando'] = $memorandos;
    }

    //Listar memorando pelo Id
    public function listarTodosId($id_memorando)
    {
        extract($_REQUEST);
        $memorandoDAO = new MemorandoDAO();
        $memorandos = $memorandoDAO->listarTodosId($id_memorando);
        $_SESSION['memorandoId'] = $memorandos;
    }

    //Listar memorandos inativos
    public function listarTodosInativos()
    {
        //extract($_REQUEST);
        $memorandoDAO = new MemorandoDAO();
        $memorandos = $memorandoDAO->listarTodosInativos();
        $_SESSION['memorandoInativo'] = $memorandos;
    }

    //Lista memorandos inativos pelo id
    public function listarIdTodosInativos()
    {
        extract($_REQUEST);
        $memorandoDAO = new MemorandoDAO();
        $memorandos = $memorandoDAO->listarIdTodosInativos();
        $_SESSION['memorandoIdInativo'] = $memorandos;
    }

    //Criar memorando
    public function incluir()
    {
        //impedir que XSS seja inserido no banco de dados
        try {
            $memorando = $this->verificarMemorando();
            $memorandoDAO = new MemorandoDAO();
            $lastId = $memorandoDAO->incluir($memorando);
            $msg = "success";
            $sccs = "Memorando criado com sucesso";
            header("Location: " . WWW . "html/memorando/insere_despacho.php?id_memorando=$lastId&msg=" . $msg . "&sccs=" . $sccs);
            exit;
        } catch (PDOException $e) {
            $msg = "Não foi possível criar o memorando" . "<br>" . $e->getMessage();
            echo $msg;
        }
    }

    //Verifica memorando
    public function verificarMemorando()
    {
        iniciarSessaoWeb();
        $cpf_usuario = filter_var($_SESSION["usuario"], FILTER_SANITIZE_SPECIAL_CHARS);
        $assunto = filter_input(INPUT_POST, 'assunto', FILTER_SANITIZE_SPECIAL_CHARS);
        if ((!isset($assunto)) || (empty($assunto))) {
            $msg = "Assunto do memorando não informado. Por favor, informe um assunto!";
            header("Location: ../html/memorando/novo_memorandoo.php?msg_e=$msg");
            exit();
        }
        $pessoa = new UsuarioDAO();
        $id_pessoa = $pessoa->obterUsuario($cpf_usuario)['id_pessoa'];
        $memorando = new Memorando($assunto);
        $memorando->setId_pessoa($id_pessoa);
        $memorando->setData();
        $memorando->setId_status_memorando(1);

        return $memorando;
    }

    //Alterar status do memorando
    public function alterarIdStatusMemorando()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            iniciarSessaoWeb();
        }

        extract($_REQUEST);

        // Este método é alcançável diretamente via
        // controle/control.php?nomeClasse=MemorandoControle, que só valida
        // permissão genérica no módulo (recurso 3), sem checar se o memorando
        // pertence ao usuário logado -- sem esta checagem, qualquer usuário
        // com acesso ao módulo conseguia alterar o status de um memorando de
        // terceiros (IDOR de escrita).
        $idMemorandoValidado = filter_var($id_memorando ?? null, FILTER_VALIDATE_INT);
        $idPessoaLogada = filter_var($_SESSION['id_pessoa'] ?? null, FILTER_VALIDATE_INT);

        if (!$idMemorandoValidado || $idMemorandoValidado < 1 || !$idPessoaLogada || $idPessoaLogada < 1) {
            Util::tratarException(new InvalidArgumentException('O id do memorando informado é inválido.', 400));
            return;
        }

        $memorandoDAO = new MemorandoDAO();
        $dadosMemorando = $memorandoDAO->listarTodosId($idMemorandoValidado);
        $ehCriador = !empty($dadosMemorando) && (int)$dadosMemorando[0]['id_pessoa'] === $idPessoaLogada;
        $ehParticipante = in_array($idMemorandoValidado, $memorandoDAO->listarIdTodosInativos() ?? []);

        if (!$ehCriador && !$ehParticipante) {
            Util::tratarException(new InvalidArgumentException('Você não tem acesso a este memorando.', 403));
            return;
        }

        $memorando = new Memorando('', '', $id_status_memorando, '', '');
        $memorando->setId_memorando($idMemorandoValidado);
        $memorando->setId_status_memorando($id_status_memorando);
        try {
            $memorandoDAO->alterarIdStatusMemorando($memorando);
            header("Location: " . WWW . "html/memorando/listar_memorandos_ativos.php");
            exit;
            //header("Location: ".WWW."html/memorando/DespachoControle.php");
        } catch (PDOException $e) {
            echo $e->getMessage();
        }
    }

    //Buscar último despacho de um memorando
    public function buscarUltimoDespacho($id_memorando)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            iniciarSessaoWeb();
        }
        $memorandoDAO = new MemorandoDAO();
        $despacho = $memorandoDAO->buscarUltimoDespacho($id_memorando);
        $_SESSION["ultimo_despacho"] = $despacho;
    }

    //Buscar id_status_memorando
    public function buscarIdStatusMemorando($id_memorando)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            iniciarSessaoWeb();
        }
        $memorandoDAO = new MemorandoDAO();
        $id = $memorandoDAO->buscarIdStatusMemorando($id_memorando);
        $_SESSION['id_status_memorando'] = $id;
    }

    //Verifica se o memorando existe
    public function issetMemorando($id_memorando)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            iniciarSessaoWeb();
        }
        $memorandoDAO = new MemorandoDAO();
        $isset = $memorandoDAO->issetMemorando($id_memorando);
        $_SESSION['isset_memorando'] = $isset;
    }
}
