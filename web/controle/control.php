<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
require_once __DIR__ . '/../config.php';
//declaração de util
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';

Util::definirFusoHorario();

header('Content-Type: text/html; charset=utf-8');

if (session_status() === PHP_SESSION_NONE)
    iniciarSessaoWeb();

function processaRequisicao($nomeClasse, $metodo, $modulo = null)
{
    if ($nomeClasse && $metodo) {
        //Controladoras permitidas
        $controladorasRecursos = [
            'AdocaoControle' => [6, 64],
            'AgendaControle' => [10, 101, 102, 103],
            'AlergiaControle' => [5],
            'AlmoxarifadoControle' => [2, 21, 22, 23, 24, 91],
            'AlmoxarifeControle' => [91],
            'ArquivoEtapaControle' => [1, 12, 14],
            'Atendido_ocorrenciaControle' => [12],
            'Atendido_ocorrenciaDocControle' => [12],
            'AtendidoControle' => [12],
            'AtendidoVisitaControle' => [12],
            'AtendidoDocumentacaoControle' => [12],
            'AtendimentoPacienteControle' => [5],
            'AvisoControle' => [5],
            'AvisoNotificacaoControle' => [5],
            'CaptchaController' => [7, 9],
            'CargoControle' => [11],
            'CategoriaControle' => [21, 2, 22],
            'ContatoInstituicaoControle' => [9],
            'CotacaoControle' => [26],
            'controleSaudePet' => [6, 61, 62, 63],
            'DestinoControle' => [21, 2],
            'DependenteControle' => [1, 11],
            'DocumentoControle' => [5],
            'EnderecoControle' => [9, 12],
            'EnfermidadeControle' => [5, 54],
            'EtapaProcessoControle' => [12, 14],
            'MedicamentoPacienteControle' => [5],
            'ExameControle' => [5],
            'MedicoControle' => [5],
            'EntradaControle' => [23],
            'EstoqueControle' => [21, 22, 25],
            'FuncionarioControle' => [11, 91],
            'GrupoProdutoControle' => [22, 23, 24],
            'RelatorioGrupoControle' => [25],
            'IentradaControle' => [23],
            'IdentificadorRegistroProfissionalControle' => [11, 91],
            'InformacaoAdicionalControle' => [11],
            'InternoControle' => [],
            'IsaidaControle' => [24],
            'ModuloControle' => [91],
            'MedicamentoControle' => [6, 61, 62, 63],
            'OrigemControle' => [23, 26],
            'OrcamentoControle' => [26],
            'PaArquivoControle' => [1, 12, 14],
            'PaStatusControle' => [12, 14],
            'PessoaArquivoControle' => [1, 11, 12, 13],
            'PessoaControle' => [1, 4, 11, 12, 13],
            'ProdutoControle' => [22, 23, 24, 25],
            'ProcessoAceitacaoControle' => [1, 12, 14],
            'ProjetoControle' => [8, 81, 82],
            'PetControle' => [6, 61, 62, 63],
            'AtendimentoControle' => [6, 61, 62, 63],
            'QuadroHorarioControle' => [11],
            'ReleaseControle' => [],
            'SaidaControle' => [22, 24],
            'SaudeControle' => [5, 12],
            'SaudeEspecialidadeControle' => [9],
            'SinaisVitaisControle' => [5],
            'SituacaoControle' => [11],
            'SocioBenefitControle' => [4],
            'SocioTagController' => [4],
            'TipoEntradaControle' => [23],
            'TipoRegistroProfissionalControle' => [11],
            'TipoSaidaControle' => [22, 24],
            'UnidadeControle' => [22],
            'MemorandoControle' => [3],
            'DespachoControle' => [3],
            'VoluntarioControle' => [13],
            'NotificacaoControle' => [2, 5, 21, 22, 23, 24],
            'VisitanteControle' => [20],
            'VisitaControle' => [20],
            'VisitadoControle' => [20],
            'RegistroVisitaControle' => [20],
            'SetorControle' => [20]
        ];

        /*Por padrão o control.php irá recusar qualquer controladora informada,
        * adicione as controladoras que serão permitidas a lista branca $controladorasRecursos*/
        if (!array_key_exists($nomeClasse, $controladorasRecursos))
            throw new InvalidArgumentException('Controladora inválida', 400);

        $marcandoNotificacaoPropria = $nomeClasse === 'NotificacaoControle'
            && !$modulo
            && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
            && in_array($metodo, ['marcarComoVisualizada', 'marcarTodasComoVisualizadas'], true);

        if ($metodo != 'alterarSenha' && !$marcandoNotificacaoPropria) {
            require_once(__DIR__ . '/../dao/MiddlewareDAO.php');
            $middleware = new MiddlewareDAO();

            //Verifica se a pessoa possui o recurso necessário para acessar a funcionalidade desejada
            if (!$middleware->verificarPermissao($_SESSION['id_pessoa'], $nomeClasse, $controladorasRecursos))
                throw new LogicException('Acesso não autorizado', 403); // Considerar fazer uma exception de autorização para o projeto
        }

        $pathRequire = dirname(__FILE__) . DIRECTORY_SEPARATOR;

        if ($modulo)
            $pathRequire = $modulo . DIRECTORY_SEPARATOR;

        $pathRequire .= $nomeClasse . ".php";

        if (!file_exists($pathRequire))
            throw new InvalidArgumentException('O arquivo para requisição da classe não existe.', 400);

        require_once($pathRequire);

        if (!class_exists($nomeClasse))
            throw new InvalidArgumentException('A classe informada não existe no sistema.', 400);

        $objeto = new $nomeClasse();

        if (!is_callable([$objeto, $metodo]))
            throw new InvalidArgumentException('O método informado não existe na classe.', 400);

        $objeto->$metodo();
    } else {
        throw new InvalidArgumentException('O método e a controladora não podem ser vazios', 400);
    }
}

$is_json_request = false;

try {
    //Pessoas desautenticadas não devem ter acesso as funcionalidades do control.php
    if (!isset($_SESSION['id_pessoa']))
        throw new LogicException('Operação negada: Cliente não autorizado', 401); // Considerar fazer uma exception de autorização para o projeto

    $nomeClasse = '';
    $metodo = '';
    $modulo = '';

    if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {

        $is_json_request = true;

        $json = file_get_contents('php://input');
        $data = json_decode($json, true);

        if (!is_array($data)) {
            throw new InvalidArgumentException(
                'JSON inválido.',
                400
            );
        }

        // Preserve the decoded body for controller methods that need its payload.
        $GLOBALS['_REQUEST_JSON'] = $data;

        // Extrai as variáveis do array $data
        $nomeClasse = isset($data['nomeClasse']) ? filter_var($data['nomeClasse'], FILTER_SANITIZE_SPECIAL_CHARS) : null;
        $metodo = isset($data['metodo']) ? filter_var($data['metodo'], FILTER_SANITIZE_SPECIAL_CHARS) : null;
        $modulo = isset($data['modulo']) ? filter_var($data['modulo'], FILTER_SANITIZE_SPECIAL_CHARS) : null;
    } else {
        // Recebe os dados do formulário normalmente
        $nomeClasse = isset($_REQUEST['nomeClasse']) ? filter_var($_REQUEST['nomeClasse'], FILTER_SANITIZE_SPECIAL_CHARS) : null;
        $metodo = isset($_REQUEST['metodo']) ? filter_var($_REQUEST['metodo'], FILTER_SANITIZE_SPECIAL_CHARS) : null;
        $modulo = isset($_REQUEST['modulo']) ? filter_var($_REQUEST['modulo'], FILTER_SANITIZE_SPECIAL_CHARS) : null;
    }
    // Formulários de cotações enviam multipart e recebem erros sem perder os campos.
    if (in_array($nomeClasse, ['CotacaoControle', 'OrcamentoControle'], true)
        && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
        && ($_SERVER['HTTP_X_COTACAO_FORM'] ?? '') === '1') {
        $is_json_request = true;
    }
    if ($modulo) {
        // Rejeita stream wrappers (phar://, file://, etc)
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $modulo)) {
            throw new Exception('Stream wrappers não são permitidos.', 400);
        }

        // Rejeita path traversal (../ ou ..\)
        if (preg_match('#\.\.[/\\\\]#', $modulo)) {
            throw new InvalidArgumentException(
                'Path traversal não é permitido.',
                400
            );
        }

        // Rejeita caminhos absolutos
        if (preg_match('#^[/\\\\]#', $modulo)) {
            throw new Exception('Caminho absoluto não é permitido.', 400);
        }
    }
    processaRequisicao($nomeClasse, $metodo, $modulo);
} catch (PDOException $e) {
    error_log('Falha de banco de dados em control.php: ' . $e->getMessage());
    http_response_code(500);

    if ($is_json_request) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'erro',
            'mensagem' => 'Não foi possível concluir a operação.'
        ]);
    } else {
        require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
        Util::tratarException(
            new Exception('Não foi possível concluir a operação.', 500)
        );
    }
} catch (Exception $e) {
    $codigo = $e->getCode() >= 400 && $e->getCode() < 600 ? intval($e->getCode()) : 500;
    $mensagemCliente = $codigo < 500
        ? $e->getMessage()
        : 'Não foi possível concluir a operação.';

    if ($codigo >= 500) {
        error_log('Erro interno em control.php: ' . $e->__toString());
    }

    http_response_code($codigo);

    if ($is_json_request) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'erro',
            'mensagem' => $mensagemCliente
        ]);
    } else {
        require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
        require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'config.php';

        if ($e->getCode() === 403) {
            header("Location: " . WWW . "html/home.php?msg_c=" . urlencode("Você não tem as permissões necessárias para essa página."));
            exit();
        }

        Util::tratarException(
            $codigo >= 500
                ? new Exception($mensagemCliente, $codigo)
                : $e
        );
    }
}