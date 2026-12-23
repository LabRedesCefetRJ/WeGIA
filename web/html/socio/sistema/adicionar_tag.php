<?php
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if (session_status() === PHP_SESSION_NONE)
	iniciarSessaoWeb();

if (!isset($_SESSION['usuario'])) {
	header("Location: " . "../../index.php");
	exit(401);
} else {
	session_regenerate_id();
}

//verificação da permissão do usuário
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';
permissao($_SESSION['id_pessoa'], 4, 3);

require_once('../conexao.php');
$tag = trim((string) filter_input(INPUT_POST, 'tag', FILTER_SANITIZE_SPECIAL_CHARS));
if ($tag === '') {
	http_response_code(400);
	header('Content-Type: application/json; charset=utf-8');
	exit(json_encode(['erro' => 'A descrição do grupo é obrigatória.']));
}

$sql = "INSERT into socio_tag(tag) values(?)";
$stmt = mysqli_prepare($conexao, $sql);

if (!$stmt) {
	http_response_code(500);
	exit('Erro ao preparar consulta');
}

$stmt->bind_param('s', $tag);
if (!$stmt->execute()) {
	http_response_code(500);
	exit('Erro ao realizar consulta');
}

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
exit(json_encode(['id_sociotag' => (int) $stmt->insert_id]));
