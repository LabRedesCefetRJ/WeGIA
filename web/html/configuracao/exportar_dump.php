<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if(session_status() === PHP_SESSION_NONE)
    iniciarSessaoWeb();

if (!isset($_SESSION["usuario"])){
    header("Location: ../../index.php");
    exit();
}else{
    session_regenerate_id();
}

// Verifica Permissão do Usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 9);

require_once "../../config.php";


$filename = basename($_POST['file']);
$fullname = rtrim(BKP_DIR, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

$realPath = realpath($fullname);

if ($realPath === false || strpos($realPath, realpath(BKP_DIR)) !== 0) {
    die("Acesso negado!");
}


function _Download($f_location, $f_name){
    ob_clean();
    header('Content-Description: File Transfer');
    header('Content-Type: application/x-gzip');
    header('Content-Length: ' . filesize($f_location));
    header('Content-Disposition: attachment; filename=' . basename($f_name));
    readfile($f_location);
}

_Download($fullname, $filename);