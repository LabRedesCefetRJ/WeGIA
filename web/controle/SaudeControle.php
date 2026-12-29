<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if (session_status() === PHP_SESSION_NONE)
    iniciarSessaoWeb();

require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'config.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';

require_once ROOT . '/classes/Saude.php';
require_once ROOT . '/dao/SaudeDAO.php';
require_once 'DescricaoControle.php';
require_once ROOT . '/classes/Documento.php';
require_once ROOT . '/dao/DocumentoDAO.php';
require_once 'DocumentoControle.php';
require_once ROOT . '/dao/MiddlewareDAO.php';
include_once ROOT . '/classes/Cache.php';
include_once ROOT . "/dao/Conexao.php";

class SaudeControle
{
    public function verificar()
    {
        extract($_REQUEST);

        if ((!isset($idPessoa)) || (empty($idPessoa))) {
            $idPessoa = "";
        }

        if ((!isset($texto)) || (empty($texto))) {
            $msg .= "Descricao do paciente não informada. Por favor, informe a descricao!";
            header('Location: ../html/saude/cadastro_ficha_medica.php?msg=' . $msg);
        }
        if ((!isset($cpf)) || (empty($cpf))) {
            $cpf = "";
        }
        if ((!isset($nome)) || (empty($nome))) {
            $nome = "";
        }
        if ((!isset($sobrenome)) || (empty($sobrenome))) {
            $sobrenome = "";
        }
        if ((!isset($sexo)) || (empty($sexo))) {
            $sexo = "";
        }
        if ((!isset($dataNascimento)) || (empty($dataNascimento))) {
            $dataNascimento = "";
        }
        if ((!isset($registroGeral)) || (empty($registroGeral))) {
            $registroGeral = "";
        }
        if ((!isset($orgaoEmissor)) || empty(($orgaoEmissor))) {
            $orgaoEmissor = "";
        }
        if ((!isset($dataExpedicao)) || (empty($dataExpedicao))) {
            $dataExpedicao = "";
        }
        if ((!isset($nomePai)) || (empty($nomePai))) {
            $nomePai = '';
        }
        if ((!isset($nomeMae)) || (empty($nomeMae))) {
            $nomeMae = '';
        }
        if ((!isset($tipoSanguineo)) || (empty($tipoSanguineo))) {
            $tipoSanguineo = '';
        }
        if ((!isset($cep)) || empty(($cep))) {
            $cep = '';
        }
        // if((!isset($uf)) || empty(($uf))){
        //     $uf = '';
        // }
        if ((!isset($cidade)) || empty(($cidade))) {
            $cidade = '';
        }
        if ((!isset($logradouro)) || empty(($logradouro))) {
            $logradouro = '';
        }
        if ((!isset($numeroEndereco)) || empty(($numeroEndereco))) {
            $numeroEndereco = '';
        }
        if ((!isset($bairro)) || empty(($bairro))) {
            $bairro = '';
        }
        if ((!isset($complemento)) || (empty($complemento))) {
            $complemento = '';
        }
        if ((!isset($ibge)) || (empty($ibge))) {
            $ibge = '';
        }
        if ((!isset($telefone)) || (empty($telefone))) {
            $telefone = 'null';
        }
        if ((!isset($estado)) || (empty($estado))) {
            $estado = 'null';
        }
        if ((!isset($_SESSION['imagem'])) || (empty($_SESSION['imagem']))) {
            $imagem = '';
        } else {
            $imagem = base64_encode($_SESSION['imagem']);
            unset($_SESSION['imagem']);
        }
        
        $saude = new Saude($cpf, $nome, $sobrenome, $sexo, $dataNascimento, $registroGeral, $orgaoEmissor, $dataExpedicao, $nomeMae, $nomePai, $tipoSanguineo, '', '', $telefone, $imagem, $cep, $estado, $cidade, $bairro, $logradouro, $numeroEndereco, $complemento, $ibge);

        // $saude->setNome($nome);
        $saude->setIdPessoa($idPessoa);
        $saude->setTexto($texto);
        return $saude;
    }

    /**
     * Atribui à chave 'saude' da sessão o resultado da pesquisa de todos os pacientes registrados no banco de dados da aplicação.
     */
    public function listarTodos()
    {
        try{
            $nextPage = trim(filter_input(INPUT_GET, 'nextPage', FILTER_SANITIZE_URL));

            $regex = '#^(\.\./html/saude/(administrar_medicamento|informacao_saude|listar_cadastro_intercorrencia|listar_sinais_vitais)\.php)$#';

            $SaudeDAO = new SaudeDAO();
            $pacientes = $SaudeDAO->listarTodos();

            $_SESSION['saude'] = $pacientes;

            preg_match($regex, $nextPage) ? header('Location:' . htmlspecialchars($nextPage)) : header('Location:' . WWW . 'html/home.php');
            exit;
        }catch(PDOException $e){
            Util::tratarException($e);
        }
    }

    

    public function listarUm()
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
        $nextPage = trim(filter_input(INPUT_GET, 'nextPage', FILTER_SANITIZE_URL));

        $regex = '#^(\.\./html/saude/(aplicar_medicamento|sinais_vitais|cadastrar_intercorrencias|profile_paciente)\.php(\?id_fichamedica=\d+)?)$#';

        try {
            // Sem cache: a chave era só o id, compartilhada entre usuários e com
            // o atendido e a ocorrência (issue #1601). As páginas de saúde também
            // buscam do banco ao carregar.
            $SaudeDAO = new SaudeDAO();
            $_SESSION['id_fichamedica'] = $SaudeDAO->listar($id);

            preg_match($regex, $nextPage) ? header('Location:' . htmlspecialchars($nextPage)) : header('Location:' . '../html/home.php');
            exit;
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function alterarImagem()
    {
        $id_fichamedica = filter_input(INPUT_POST, 'id_fichamedica', FILTER_SANITIZE_NUMBER_INT);
        try {
            if (!$id_fichamedica || $id_fichamedica < 1)
                throw new InvalidArgumentException('O id da ficha médica informado é inválido.', 422);

            $imagem = file_get_contents($_FILES['imgperfil']['tmp_name']);
            $SaudeDAO = new SaudeDAO();

            $SaudeDAO->alterarImagem($id_fichamedica, $imagem);
            header("Location: ../html/saude/profile_paciente.php?id_fichamedica=" . htmlspecialchars($id_fichamedica));
            exit;
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function verificaPermissaoPessoa(int $idPessoaLogada): bool
    {
        $middlewareDAO = new MiddlewareDAO();
        return $middlewareDAO->verificarPermissao($idPessoaLogada, 'AtendidoControle', ['AtendidoControle' => [12]]);
    }

    public function buscarIdAtendidoPorFichaMedica(int $idFichaMedica): ?int
    {
        $saudeDAO = new SaudeDAO();
        return $saudeDAO->obterIdAtendidoPorFichaMedica($idFichaMedica);
    }

    /**
     * Instancia um objeto do tipo Saude que recebe informações do formulário de cadastro e chama os métodos de DAO e Controller necessários para que uma ficha médica nova seja criada.
     */
    public function incluir()
    {
        try {
            $saude = $this->verificar();
            $texto_descricao = $saude->getTexto();

            $saudeDao = new SaudeDAO();
            $descricao = new DescricaoControle();

            $saudeDao->incluir($saude);
            $descricao->incluir($texto_descricao);

            // Recupera o id da ficha médica recém criada para vincular as medicações.
            $idFichaMedica = (int)$saudeDao->getPdo()->lastInsertId();

            // Medicações que o paciente já fazia uso antes de entrar na instituição.
            $medicacoesAnteriores = json_decode($_POST['medicacoes_anteriores'] ?? '[]', true);

            if (json_last_error() !== JSON_ERROR_NONE || !is_array($medicacoesAnteriores)) {
                throw new InvalidArgumentException('Formato inválido nas medicações de uso anterior.', 422);
            }

            if (!empty($medicacoesAnteriores)) {
                // Resolve o id_funcionario do usuário logado (a sessão é obrigatória:
                // o acesso é barrado antes de chegar aqui).
                $idFuncionario = $saudeDao->obterIdFuncionarioPorPessoaId((int)$_SESSION['id_pessoa']);

                if ($idFuncionario === null) {
                    throw new RuntimeException('Funcionário logado não encontrado no banco de dados.', 422);
                }

                $idAtendimento = $saudeDao->incluirAtendimentoVazio($idFichaMedica, $idFuncionario);

                foreach ($medicacoesAnteriores as $medicacao) {
                    if (!is_array($medicacao)) {
                        throw new InvalidArgumentException('Formato de medicação inválido.', 422);
                    }

                    $idTipoMedicacao = (int)($medicacao['id_tipo_medicacao'] ?? 0);
                    $medicamento = trim((string)($medicacao['nome_medicacao'] ?? ''));
                    $dosagem = trim((string)($medicacao['dosagem'] ?? ''));
                    $duracao = trim((string)($medicacao['tempo'] ?? ''));
                    $idTipoUso = filter_var($medicacao['id_tipo_uso'] ?? null, FILTER_VALIDATE_INT);
                    $dataTermino = trim((string)($medicacao['data_termino'] ?? ''));
                    $horarios = $medicacao['horarios'] ?? [];

                    if (is_string($horarios)) {
                        $horarios = array_filter(array_map('trim', explode(',', $horarios)));
                    }

                    // Normaliza, valida o formato e rejeita horários duplicados.
                    $horarios = array_values(array_filter(array_map('trim', (array)$horarios), fn($h) => $h !== ''));

                    foreach ($horarios as $horario) {
                        $horarioObj = DateTime::createFromFormat('!H:i', $horario);

                        if (!$horarioObj || $horarioObj->format('H:i') !== $horario) {
                            throw new InvalidArgumentException('Horário da medicação inválido.', 422);
                        }
                    }

                    if (count($horarios) !== count(array_unique($horarios))) {
                        throw new InvalidArgumentException('A medicação possui horários duplicados.', 422);
                    }

                    if ($idTipoMedicacao < 1 || $medicamento === '' || $dosagem === '') {
                        throw new InvalidArgumentException('Dados básicos da medicação incompletos.', 422);
                    }

                    // Tipo SOS (1) não usa os campos comuns.
                    if ($idTipoMedicacao === 1) {
                        $duracao = '';
                        $idTipoUso = null;
                        $dataTermino = '';
                        $horarios = [];
                    } else {
                        if ($idTipoUso === false || $idTipoUso < 1 || empty($horarios)) {
                            throw new InvalidArgumentException('Campos da medicação prescrita incompletos.', 422);
                        }

                        if ($idTipoUso === 2 && $dataTermino === '') {
                            throw new InvalidArgumentException('Informe a data de término da medicação temporária.', 422);
                        }

                        if ($idTipoUso === 1) {
                            $dataTermino = '';
                        }
                    }

                    if ($dataTermino !== '') {
                        $dataObj = DateTime::createFromFormat('!Y-m-d', $dataTermino);

                        if (!$dataObj || $dataObj->format('Y-m-d') !== $dataTermino) {
                            throw new InvalidArgumentException('Data de término inválida.', 422);
                        }
                    }

                    $saudeDao->incluirMedicacaoUsoAnterior(
                        $idAtendimento,
                        $idTipoMedicacao,
                        $medicamento,
                        $dosagem,
                        $duracao,
                        $idTipoUso !== false ? $idTipoUso : null,
                        $dataTermino !== '' ? $dataTermino : null,
                        $horarios
                    );
                }
            }

            $_SESSION['msg'] = "Ficha médica cadastrada com sucesso!";
            $_SESSION['proxima'] = "Cadastrar outra ficha.";
            $_SESSION['link'] = "../html/saude/cadastro_ficha_medica.php";
            header("Location: ../html/saude/informacao_saude.php");
            exit;
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function alterarInfPessoal()
    {
        $tipoSanguineo = filter_input(INPUT_POST, 'tipoSanguineo', FILTER_SANITIZE_SPECIAL_CHARS);
        $idFichamedica = filter_input(INPUT_POST, 'id_fichamedica', FILTER_SANITIZE_SPECIAL_CHARS);

        try {
            if (!$idFichamedica || $idFichamedica < 1)
                throw new InvalidArgumentException('O id da ficha médica fornecido é inválido.', 422);

            $paciente = new Saude('', '', '', '', '', '', '', '', '', '', $tipoSanguineo, '', '','', '', '', '', '', '', '', '', '', '');
            $paciente->setId_pessoa($idFichamedica);
            $SaudeDAO = new SaudeDAO();

            $SaudeDAO->alterarInfPessoal($paciente);
            header("Location: ../html/saude/profile_paciente.php?id_fichamedica=" . htmlspecialchars($idFichamedica));
            exit;
        } catch (PDOException $e) {
            Util::tratarException($e);
        }
    }

    /**
     * Pega as informações do formulário de edição do prontuário e instancia um objeto do tipo DescricaoControle, chamando o método alterarProntuario e passando as informações necessárias, caso a alteração seja bem sucedida redireciona o usuário para a página de exibição das informações do paciente.
     */
    public function alterarProntuario()
    {
        $idFichamedica = filter_input(INPUT_POST, 'id_fichamedica', FILTER_SANITIZE_NUMBER_INT);
        $textoProntuario = trim($_POST['textoProntuario']);

        try {
            if (!$idFichamedica || $idFichamedica < 1)
                throw new InvalidArgumentException('O id da ficha médica fornecido é inválido.', 422);

            $descricao = new DescricaoControle();

            $descricao->alterarProntuario($idFichamedica, $textoProntuario);
            header("Location: ../html/saude/profile_paciente.php?id_fichamedica=" . htmlspecialchars($idFichamedica));
            exit;
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    /**
     * Extraí os dados da requisição e instancia um objeto SaudeDAO, em seguida chama a função adicionarProntuarioAoHistorico passando os parâmetros $id_fichamedica e $id_paciente, redireciona o usuário para a página profile_paciente.php e atribuí uma string para a varivável msg da sessão.
     */
    public function adicionarProntuarioAoHistorico()
    {
        $idFichamedica = filter_input(INPUT_POST, 'id_fichamedica', FILTER_SANITIZE_NUMBER_INT);
        $idPaciente = filter_input(INPUT_POST, 'id_paciente', FILTER_SANITIZE_NUMBER_INT);

        try {
            if (!$idFichamedica || $idFichamedica < 1)
                throw new InvalidArgumentException('O id da ficha médica fornecido é inválido.', 422);

            if (!$idPaciente || $idPaciente < 1)
                throw new InvalidArgumentException('O id do paciente fornecido é inválido.', 422);

            $saudeDao = new SaudeDAO();
            $saudeDao->adicionarProntuarioAoHistorico($idFichamedica, $idPaciente);
            $_SESSION['msg'] = "Prontuário público adicionado ao histórico com sucesso";
        } catch (Exception $e) {
            Util::tratarException($e);
            $e instanceof PDOException ? $_SESSION['msg'] = 'Erro ao manipular o banco de dados da aplicação.' : $_SESSION['msg'] = "Ops! Ocorreu o seguinte erro ao tentar inserir o prontuário público: $e";
        }

        header("Location: ../html/saude/profile_paciente.php?id_fichamedica=" . htmlspecialchars($idFichamedica));
        exit;
    }

    /**
     * Recebe como parâmetro o id de um paciente, instancia um objeto do tipo SaudeDAO e chama o método listarProntuariosDoHistorico passando o id do paciente informado, em caso de sucesso retorna os prontuários do histórico e em caso de falha da um echo na mensagem do erro.
     */
    public function listarProntuariosDoHistorico(int $idPaciente)
    {
        try {
            if (!$idPaciente || $idPaciente < 1)
                throw new InvalidArgumentException('O id do paciente fornecido é inválido.', 422);

            $saudeDao = new SaudeDAO();
            $prontuariosHistorico = $saudeDao->listarProntuariosDoHistorico($idPaciente);
            return $prontuariosHistorico;
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    /**
     * Pode receber ou não o id de uma ficha médica do histórico, em caso negativo pega a informação do 'idHistorico' da requisição do tipo GET que o chamou. 
     * 
     * Instancia um objeto do tipo SaudeDAO e chama o método listarDescricoesHistoricoPorId passando o id da ficha médica do histórico, em caso de sucesso faz um echo do JSON das descrições, em caso de falha da um echo na mensagem do erro.
     */
    public function listarProntuarioHistoricoPorId(?int $idHistorico = null)
    {
        header('Content-Type: application/json');

        if(is_null($idHistorico))
            $idHistorico = filter_input(INPUT_GET, 'idHistorico', FILTER_SANITIZE_NUMBER_INT);

        try {
            if(!$idHistorico || $idHistorico < 1)
                throw new InvalidArgumentException('O id do histórico fornecido é inválido.', 422);

            $saudeDao = new SaudeDAO();
            $descricoes = $saudeDao->listarDescricoesHistoricoPorId($idHistorico);

            // A tela exibe o prontuário como HTML: junta os pedaços de 1000 caracteres e limpa o HTML.
            $descricao = Util::sanitizarHtmlRico(implode('', array_column($descricoes, 'descricao')));
            echo json_encode($descricoes ? [['descricao' => $descricao]] : []);
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function listarDocumentosDownloadPorFichaMedica(): void
    {
        header('Content-Type: application/json');
        $idFichamedica = filter_input(INPUT_GET, 'id_fichamedica', FILTER_VALIDATE_INT);

        try {
            if (!$idFichamedica || $idFichamedica < 1) {
                throw new InvalidArgumentException('O id da ficha médica informado é inválido.', 422);
            }

            $saudeDao = new SaudeDAO();
            $documentosDownload = $saudeDao->listarDocumentosDownloadPorFichaMedica($idFichamedica);

            echo json_encode([
                'status' => 'sucesso',
                'documentos' => $documentosDownload
            ]);
        } catch (Throwable $e) {
            Util::tratarException($e);
        }
    }
}
