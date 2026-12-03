<?php
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
require_once dirname(__DIR__, 3) . '/config.php';
require_once dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'FusoHorarioSistema.php';

FusoHorarioSistema::definir();

$inputJson = json_decode(file_get_contents('php://input'), true);

if (json_last_error() === JSON_ERROR_NONE && isset($inputJson['nomeClasse'], $inputJson['metodo'])) {
    $controller = trim($inputJson['nomeClasse']);
    $function = trim($inputJson['metodo']);
} else {
    $controller = trim($_REQUEST['nomeClasse'] ?? '');
    $function = trim($_REQUEST['metodo'] ?? '');
}

try {
    if (!$controller || !$function) {
        throw new InvalidArgumentException('Operação inválida, controladora e função não definidas');
    }

    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $controller)) {
        throw new InvalidArgumentException('Controladora inválida');
    }

    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $function)) {
        throw new InvalidArgumentException('Método inválido');
    }

    $rotasPublicas = [
        'SocioController' => [
            'criarSocio',
            'exibirBoletosPorCpf',
            'verificarCadastroSocio',
            'completarCadastroSocio'
        ],
        'ReciboController' => [
            'gerarRecibo',
            'download'
        ],
        'RecorrenciaController' => [
            'criarAssinatura'
        ],
        'ContribuicaoLogController' => [
            'criarBoleto',
            'criarCarne',
            'criarQRCode',
            'processarCartaoCredito',
            'downloadPdfPorId'
        ],
        'RegraPagamentoController' => [
            'buscaConjuntoRegrasPagamentoPorNomeMeioPagamento'
        ],
        'ContactController' => [
            'getSupportContact'
        ],
        'GatewayPagamentoController' => [
            'getGatewayInfoByMethodPayment'
        ]
    ];

    $rotasPrivadas = [
        'SocioController' => [
            'sincronizarStatusSocios',
            'deletarSocio',
            'buscarPorDocumento',
            'atualizarSocio'
        ],
        'GatewayPagamentoController' => [
            'cadastrar',
            'buscaTodos',
            'excluirPorId',
            'editarPorId',
            'alterarStatus'
        ],
        'ContribuicaoLogController' => [
            'pagarPorId',
            'sincronizarStatus',
            'getContribuicoesLogJSON',
            'getRelatorio',
            'registrarFaturas',
            'criarBoletoInterno',
            'criarCarneInterno'
        ],
        'MeioPagamentoController' => [
            'cadastrar',
            'buscaTodos',
            'excluirPorId',
            'editarPorId',
            'alterarStatus'
        ],
        'RegraPagamentoController' => [
            'buscaRegrasContribuicao',
            'buscaConjuntoRegrasPagamento',
            'cadastrar',
            'excluirPorId',
            'editarPorId',
            'alterarStatus'
        ]
    ];

    $isPublica = isset($rotasPublicas[$controller]) &&
        in_array($function, $rotasPublicas[$controller], true);

    $isPrivada = isset($rotasPrivadas[$controller]) &&
        in_array($function, $rotasPrivadas[$controller], true);

    if (!$isPublica && !$isPrivada) {
        throw new InvalidArgumentException('Rota não permitida');
    }

    if ($isPrivada) {
        if (session_status() === PHP_SESSION_NONE) {
            iniciarSessaoWeb();
        }

        if (!isset($_SESSION['id_pessoa'])) {
            throw new Exception('Violação de acesso');
        }

        switch ($controller) {
            case 'GatewayPagamentoController':
                // Recurso 9 (Configurações) — mesmo recurso já exigido pela
                // própria tela (view/gateway_pagamento.php). Não pode ficar
                // no recurso 7 (Contribuições): um operador com acesso apenas
                // a registrar boletos/sincronizar pagamentos (nível 3 do
                // recurso 7) conseguia repontar o endpoint do gateway e
                // capturar dados de cartão + a chave de API do provedor.
                $id_recurso = 9;
                break;
            case 'MeioPagamentoController':
            case 'RegraPagamentoController':
                $id_recurso = 7; // Recurso de contribuições
                break;
            default:
                $id_recurso = 4; // Recurso de sócios
        }

        require_once '../../permissao/permissao.php';
        permissao($_SESSION['id_pessoa'], $id_recurso, 3);
    }

    $baseDir = realpath(__DIR__);
    $controllerPath = realpath($baseDir . DIRECTORY_SEPARATOR . $controller . '.php');

    if ($controllerPath === false || strpos($controllerPath, $baseDir . DIRECTORY_SEPARATOR) !== 0) {
        throw new InvalidArgumentException('Controladora inválida');
    }

    require_once $controllerPath;

    if (!class_exists($controller)) {
        throw new InvalidArgumentException('Controladora inexistente');
    }

    $controllerObject = new $controller();

    if (!method_exists($controllerObject, $function)) {
        throw new InvalidArgumentException('Método inexistente');
    }

    $reflection = new ReflectionMethod($controllerObject, $function);

    if (!$reflection->isPublic()) {
        throw new InvalidArgumentException('Método não acessível');
    }

    $controllerObject->$function();
} catch (Throwable $e) {
    http_response_code(400);
    error_log('ERRO: ' . $e->getCode() . ' file: ' . $e->getFile() . ' line: ' . $e->getLine() . ' message: ' . $e->getMessage());
    exit('Requisição inválida');
}
