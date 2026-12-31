<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if (session_status() === PHP_SESSION_NONE)
    iniciarSessaoWeb();

require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'config.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Csrf.php';
include_once ROOT . "/dao/Conexao.php";
include_once ROOT . '/classes/Voluntario.php';
include_once ROOT . '/dao/VoluntarioDAO.php';
include_once ROOT . '/dao/PessoaDAO.php';
require_once ROOT . '/classes/Util.php';
require_once ROOT . '/html/geral/msg.php';

class VoluntarioControle
{
    /**
     * Valida o cargo informado e o devolve como inteiro, barrando a concessão
     * do cargo de Administrador (id 1) por quem não é o administrador do sistema.
     *
     * A checagem e a gravação precisam usar este mesmo valor.
     */
    private function validarCargoConcedido($cargo): int
    {
        $idCargo = filter_var($cargo, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($idCargo === false) {
            throw new InvalidArgumentException('O cargo informado é inválido.', 412);
        }

        if ($idCargo === 1 && (new PessoaDAO())->verificaAdmConfigurado((int) ($_SESSION['id_pessoa'] ?? 0)) !== 1) {
            throw new InvalidArgumentException('Acesso negado: Apenas administradores podem conceder o cargo de Administrador.', 403);
        }

        return $idCargo;
    }

    /** Extrai os dados de uma requisição e retorna um objeto do tipo Voluntario */
    public function verificarVoluntario()
    {
        extract($_REQUEST);

        $cpf = $_REQUEST['cpf'] ?? '';
        $resultado = 'NOVO_CADASTRO';
        if (!empty($cpf)) {
            try {
                $voluntarioDAO = new VoluntarioDAO();
                $resultado = $voluntarioDAO->selecionarCadastro($cpf);
            } catch (Exception $e) {
                // Caso ocorra alguma exceção (ex: voluntário já cadastrado), mantém o fallback seguro
            }
        }

        $camposObrigatorios = ['nome', 'sobrenome', 'gender', 'nascimento', 'cpf', 'data_admissao', 'situacao', 'cargo'];


        foreach ($camposObrigatorios as $campo) {
            if (!isset($$campo) || empty($$campo)) {
                http_response_code(412);
                $msg = 'O campo ' . $campo . ' é obrigatório.';
                if ($resultado === 'PESSOA_EXISTENTE') {
                    header('Location: ../html/voluntario/cadastro_voluntario_pessoa_existente.php?cpf=' . urlencode($cpf) . '&msg=' . urlencode($msg));
                    exit;
                } else {
                    header('Location: ../html/voluntario/cadastro_voluntario.php?cpf=' . urlencode($cpf) . '&msg=' . urlencode($msg));
                    exit;
                }
            }
        }

        if (!Util::validarCPF($cpf)) {
            http_response_code(412);
            $msg = 'O CPF informado é inválido.';
            if ($resultado === 'PESSOA_EXISTENTE') {
                header('Location: ../html/voluntario/cadastro_voluntario_pessoa_existente.php?cpf=' . urlencode($cpf) . '&msg=' . urlencode($msg));
            } else {
                header('Location: ../html/voluntario/cadastro_voluntario.php?cpf=' . urlencode($cpf) . '&msg=' . urlencode($msg));
            }
            exit();
        }

        $telefone = Util::validarTelefoneOpcionalOuLancar($telefone ?? null, 412);
        $voluntario = new Voluntario($cpf, $nome, $sobrenome, $gender, $nascimento, null, null, null, $nome_mae ?? '', $nome_pai ?? '', $sangue ?? '', '', '', $telefone, $imgperfil ?? '', $cep ?? '', $uf ?? '', $cidade ?? '', $bairro ?? '', $rua ?? '', $numero_residencia ?? '', $complemento ?? '', $ibge ?? '');
        $voluntario->setData_admissao($data_admissao);
        $voluntario->setId_situacao($situacao);
        $voluntario->setId_cargo($this->validarCargoConcedido($cargo));

        return $voluntario;
    }

    public function selecionarCadastro()
    {
        try {
            $cpf = filter_input(INPUT_GET, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS);

            if (!Util::validarCPF($cpf))
                throw new InvalidArgumentException("O CPF informado não é válido.", 412);

            $voluntarioDAO = new VoluntarioDAO();
            $resultado = $voluntarioDAO->selecionarCadastro($cpf);

            if ($resultado === 'PESSOA_EXISTENTE') {
                header('Location: ../html/voluntario/cadastro_voluntario_pessoa_existente.php?cpf=' . htmlspecialchars($cpf));
                exit;
            } else if ($resultado === 'NOVO_CADASTRO') {
                header('Location: ../html/voluntario/cadastro_voluntario.php?cpf=' . htmlspecialchars($cpf));
                exit;
            }
        } catch (Exception $e) {
            if ($e->getMessage() === 'Erro, Voluntário já cadastrado no sistema.') {
                header("Location: ../html/voluntario/pre_cadastro_voluntario.php?msg_e=" . urlencode($e->getMessage()));
                exit;
            }
            Util::tratarException($e);
        }
    }

    public function incluir()
    {
        try {
            $voluntario = $this->verificarVoluntario();
            $cpf = filter_input(INPUT_POST, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            $voluntarioDAO = new VoluntarioDAO();
            $idVoluntario = $voluntarioDAO->incluir($voluntario, $cpf);

            if (!isset($idVoluntario))
                throw new PDOException('Erro ao cadastrar o voluntário.', 500);

            $_SESSION['msg'] = "Voluntário cadastrado com sucesso";
            $_SESSION['tipo'] = "success";

            header("Location: ../controle/control.php?metodo=listarTodos&nomeClasse=VoluntarioControle&nextPage=../html/voluntario/informacao_voluntario.php");
            exit();
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function incluirExistente()
    {
        try {
            $cpf = filter_input(INPUT_POST, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS);
            $data_admissao = filter_input(INPUT_POST, 'data_admissao', FILTER_SANITIZE_SPECIAL_CHARS);
            $situacao = filter_input(INPUT_POST, 'situacao', FILTER_SANITIZE_NUMBER_INT);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            $cargo = $this->validarCargoConcedido($_POST['cargo'] ?? null);

            $voluntarioDAO = new VoluntarioDAO();
            $idVoluntario = $voluntarioDAO->incluirExistente($cpf, $situacao, $data_admissao, $cargo);

            if (!isset($idVoluntario))
                throw new PDOException('Erro ao cadastrar o voluntário existente.', 500);

            $_SESSION['msg'] = "Voluntário cadastrado com sucesso";
            $_SESSION['tipo'] = "success";

            header("Location: ../controle/control.php?metodo=listarTodos&nomeClasse=VoluntarioControle&nextPage=../html/voluntario/informacao_voluntario.php");
            exit();
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function listarTodos()
    {
        try {
            extract($_REQUEST);

            $situacao_selecionada = isset($_GET['select_situacao']) ? $_GET['select_situacao'] : 1;

            $voluntariosDAO = new VoluntarioDAO();
            $voluntarios = $voluntariosDAO->listarTodos($situacao_selecionada);
            $voluntarios = Util::filtrarNomesInvalidosEmDadosLegados($voluntarios);

            $_SESSION['voluntarios'] = json_encode(array_values($voluntarios), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

            $nextPage = isset($nextPage) ? $nextPage : WWW . 'html/home.php';
            // Validar o Open Redirect: não permitir rotas externas (que comecem com http:// ou https://) a menos que sejam do próprio domínio
            if (preg_match('/^https?:\/\//i', $nextPage) && strpos($nextPage, WWW) !== 0) {
                $nextPage = WWW . 'html/home.php'; // Força rota segura caso tentem injetar URL externa
            }
            header('Location: ' . $nextPage);
            exit();
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function listarUm()
    {
        try {
            $id = filter_input(INPUT_GET, 'id_voluntario', FILTER_SANITIZE_NUMBER_INT);

            if (!$id || $id <= 0)
                throw new InvalidArgumentException("ID Inválido.", 412);

            $voluntarioDAO = new VoluntarioDAO();
            $resultado = $voluntarioDAO->listarUm($id);
            $voluntario = [$resultado];
            if (is_array($resultado)) {
                $resultado = Util::filtrarNomesInvalidosEmDadosLegados($resultado);
                $voluntario = $resultado === [] ? [] : [$resultado];
            }

            $_SESSION['voluntario'] = json_encode($voluntario, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

            header('Location: ../html/voluntario/profile_voluntario.php?id_voluntario=' . urlencode($id));
            exit();
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function alterarInfPessoal()
    {
        try {
            extract($_REQUEST);
            $id_voluntario = filter_var($id_voluntario, FILTER_VALIDATE_INT);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            if (!$id_voluntario || $id_voluntario < 1)
                throw new InvalidArgumentException('O id do voluntário não está dentro dos limites permitidos.', 412);

            if (!empty($nascimento) && ($nascimento > Voluntario::getDataNascimentoMaxima() || $nascimento < Voluntario::getDataNascimentoMinima()))
                throw new InvalidArgumentException('A data de nascimento não está dentro dos limites permitidos.', 412);

            $erros = [];
            try {
                $telefone = Util::validarTelefoneOpcionalOuLancar($telefone ?? null);
            } catch (InvalidArgumentException $e) {
                $erros[] = $e->getMessage();
            }

            $nome = $_POST['nome'] ?? null;
            $sobrenome = $_POST['sobrenome'] ?? null;

            if (!is_string($nome) || trim($nome) === '') {
                $erros[] = "Nome do voluntário não pode ser vazio.";
            } elseif (!Util::validarNomePessoa($nome)) {
                $erros[] = Util::MENSAGEM_NOME_INVALIDO;
            }

            if (!is_string($sobrenome) || trim($sobrenome) === '') {
                $erros[] = "Sobrenome do voluntário não pode ser vazio.";
            } elseif (!Util::validarNomePessoa($sobrenome)) {
                $erros[] = Util::MENSAGEM_SOBRENOME_INVALIDO;
            }

            if (!empty($erros)) {
                setSessionMsg(implode(' ', $erros), 'err');

                header("Location: ../html/voluntario/profile_voluntario.php?id_voluntario=" . urlencode($id_voluntario));
                exit();
            }
    
            $voluntario = new Voluntario('', $nome, $sobrenome, $gender, $nascimento, null, null, null, $nome_mae, $nome_pai, $sangue, '', '', $telefone, '', '', '', '', '', '', '', '', '');
            $voluntario->setId_voluntario($id_voluntario);

            $voluntarioDAO = new VoluntarioDAO();
            $voluntarioDAO->alterarInfPessoal($voluntario);

            header("Location: ../html/voluntario/profile_voluntario.php?id_voluntario=" . urlencode($id_voluntario));
            exit;
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function alterarEndereco()
    {
        try {
            extract($_REQUEST);
            $id_voluntario = filter_var($_REQUEST['id_voluntario'] ?? null, FILTER_SANITIZE_NUMBER_INT);
            $numero_residencia = filter_var($_REQUEST['numero_residencia'] ?? null, FILTER_SANITIZE_NUMBER_INT);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            if (!$id_voluntario || $id_voluntario < 1)
                throw new InvalidArgumentException('O id do voluntário informado não é válido.', 412);

            if ((!isset($numero_residencia)) || empty(($numero_residencia))) {
                $numero_residencia = null;
            }

            $voluntario = new Voluntario('', '', '', '', '', null, null, null, '', '', '', '', '', '', '', $cep, $uf, $cidade, $bairro, $rua, $numero_residencia, $complemento, $ibge);
            $voluntario->setId_voluntario($id_voluntario);

            $voluntarioDAO = new VoluntarioDAO();
            $voluntarioDAO->alterarEndereco($voluntario);

            header("Location: ../html/voluntario/profile_voluntario.php?id_voluntario=" . urlencode($id_voluntario));
            exit();
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function alterarDetalhes()
    {
        try {
            extract($_REQUEST);
            $idPessoa = filter_var($_SESSION['id_pessoa'], FILTER_SANITIZE_NUMBER_INT);
            $id_voluntario = filter_var($_REQUEST['id_voluntario'] ?? null, FILTER_SANITIZE_NUMBER_INT);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            if (!$id_voluntario || $id_voluntario < 1)
                throw new InvalidArgumentException('O id do voluntário informado não é válido.', 412);

            $pdo = Conexao::connect();

            $stmt = $pdo->prepare('SELECT adm_configurado FROM pessoa WHERE id_pessoa=:idPessoa');
            $stmt->bindValue(':idPessoa', $idPessoa, PDO::PARAM_INT);
            $stmt->execute();
            $adm_configurado = $stmt->fetch(PDO::FETCH_ASSOC)['adm_configurado'];

            $stmtAlvo = $pdo->prepare('SELECT p.id_pessoa, p.adm_configurado, v.id_cargo FROM pessoa p JOIN voluntario v ON p.id_pessoa = v.id_pessoa WHERE v.id_voluntario=:idVoluntario');
            $stmtAlvo->bindValue(':idVoluntario', $id_voluntario, PDO::PARAM_INT);
            $stmtAlvo->execute();
            $alvo = $stmtAlvo->fetch(PDO::FETCH_ASSOC);

            if (!$alvo)
                throw new InvalidArgumentException('Voluntário não encontrado.', 404);

            $cargoAtual = $alvo['id_cargo'] === null ? null : (int) $alvo['id_cargo'];

            // Verificações de alteração de cargo
            if ($alvo['adm_configurado'] == 1 && $adm_configurado != 1) {
                throw new InvalidArgumentException("Acesso negado: Apenas administradores podem alterar os dados de outro administrador.", 403);
            }

            // Campo de cargo bloqueado na tela (próprio perfil, por exemplo) não é
            // enviado: nesse caso o cargo atual é mantido
            $novoCargo = (isset($cargo) && $cargo !== '') ? $this->validarCargoConcedido($cargo) : $cargoAtual;

            if ($alvo['id_pessoa'] == $idPessoa && $cargoAtual !== $novoCargo) {
                throw new InvalidArgumentException("Acesso negado: Você não pode alterar o seu próprio cargo.", 403);
            }

            $voluntario = new Voluntario('', '', '', '', '', null, null, null, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '');
            $voluntario->setId_voluntario($id_voluntario);
            $voluntario->setData_admissao($data_admissao);
            $voluntario->setId_situacao($situacao);
            $voluntario->setId_cargo($novoCargo);

            $voluntarioDAO = new VoluntarioDAO();
            $voluntarioDAO->alterarDetalhes($voluntario);

            header("Location: ../html/voluntario/profile_voluntario.php?id_voluntario=" . urlencode($id_voluntario));
            exit();
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function alterarImagem()
    {
        try {
            $id_voluntario = filter_var($_REQUEST['id_voluntario'], FILTER_SANITIZE_NUMBER_INT);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            if (!$id_voluntario || $id_voluntario < 1)
                throw new InvalidArgumentException('O id fornecido é inválido.', 412);

            $img = file_get_contents($_FILES['imgperfil']['tmp_name']);
            $voluntarioDAO = new VoluntarioDAO();

            $voluntarioDAO->alterarImagem($id_voluntario, $img);
            header("Location: ../html/voluntario/profile_voluntario.php?id_voluntario=" . urlencode($id_voluntario));
            exit();
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function listarCpf()
    {
        try {
            $voluntarioDAO = new VoluntarioDAO();
            $cpfs = $voluntarioDAO->listarCPF();
            header('Content-Type: application/json');
            echo json_encode($cpfs ?: []);
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }
}