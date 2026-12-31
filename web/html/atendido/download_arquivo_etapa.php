<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if (session_status() === PHP_SESSION_NONE) {
    iniciarSessaoWeb();
}

if (!isset($_SESSION['usuario'])) {
    header("Location: " . "../../index.php");
    exit(401);
} else {
    session_regenerate_id();
}

//verificação da permissão do usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'],14 );

require_once '../../dao/Conexao.php';
require_once '../../dao/EtapaArquivoDAO.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo 'ID inválido.';
    exit;
}

$pdo = Conexao::connect();
$dao = new EtapaArquivoDAO($pdo);
$arquivo = $dao->buscarArquivo($id);   

if (!$arquivo) {
    http_response_code(404);
    echo 'Arquivo não encontrado.';
    exit;
}

$nome = $arquivo['arquivo_nome'];
$ext  = strtolower($arquivo['arquivo_extensao']);
$blob = $arquivo['arquivo'];

$tipos = [
    'pdf'  => 'application/pdf',
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'odp'  => 'application/vnd.oasis.opendocument.presentation',
];

$mime = $tipos[$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . basename($nome) . '"');
header('Content-Length: ' . strlen($blob));

echo $blob;
exit;
