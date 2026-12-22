<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if (session_status() === PHP_SESSION_NONE) {
    iniciarSessaoWeb();
}

if (!isset($_SESSION['usuario'])) {
    header("Location: ../../index.php");
    exit();
}

require_once "./config_funcoes.php";
require_once "../../config.php";
// Permissão
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 9);

// Restrição de SO
if (PHP_OS !== 'Linux') {
    header("Location: ./listar_backup.php?msg=error&err=" . urlencode(
        "Função de backup compatível apenas com Linux. Seu Sistema Operacional: " . PHP_OS
    ));
    exit();
}

// Remover/restaurar backup altera estado: só por POST e com token CSRF.
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Csrf.php';
$csrfToken = $_POST['csrf_token'] ?? null;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($csrfToken) || !Csrf::validateToken($csrfToken)) {
    header("Location: ./listar_backup.php?msg=error&err=" . urlencode("Requisição inválida. Recarregue a página e tente novamente."));
    exit();
}

$file   = $_POST['file']   ?? null;
$action = $_POST['action'] ?? null;

if (!$file || !$action) {
    header("Location: ./listar_backup.php?msg=warning&warn=" . urlencode("Parâmetros inválidos."));
    exit();
}

try {
    //Validação do nome
    if (!preg_match('/^[a-zA-Z0-9_-]+\.dump\.tar\.gz$/', $file)) {
        throw new RuntimeException('Nome de arquivo inválido.');
    }

    $backupDir = realpath(BKP_DIR);
    if ($backupDir === false) {
        throw new RuntimeException('Diretório de backup inválido.');
    }

    $filePath = realpath($backupDir . DIRECTORY_SEPARATOR . $file);

    if (
        $filePath === false ||
        !str_starts_with($filePath, $backupDir . DIRECTORY_SEPARATOR) ||
        !is_file($filePath)
    ) {
        throw new RuntimeException('Arquivo não encontrado.');
    }

    if (is_link($filePath)) {
        throw new RuntimeException('Arquivo inválido.');
    }

    // =========================
    // AÇÕES
    // =========================

    if ($action === "remove") {

        rmBackupBD($file);

        header("Location: ./listar_backup.php?msg=success&sccs=" . urlencode("Backup removido com sucesso!"));
        exit();
    }

    if ($action === "restore") {

        //autosave antes de restaurar
        try {
            autosaveBD();
        } catch (Throwable $e) {
            header("Location: ./listar_backup.php?msg=error&err=" . urlencode(
                "Falha ao gerar autosave antes da restauração: " . $e->getMessage()
            ));
            exit();
        }

        //restore
        try {
            if (!loadBackupDB($file)) {
                throw new RuntimeException("Falha ao carregar backup.");
            }
        } catch (Throwable $e) {
            header("Location: ./listar_backup.php?msg=error&err=" . urlencode(
                "Falha ao restaurar backup: " . $e->getMessage()
            ));
            exit();
        }

        //destrói sessão após restore
        session_destroy();

        header("Location: ../../index.php");
        exit();
    }

    // ação inválida
    header("Location: ./listar_backup.php?msg=warning&warn=" . urlencode("Ação inválida."));
    exit();
} catch (Throwable $e) {

    header("Location: ./listar_backup.php?msg=error&err=" . urlencode($e->getMessage()));
    exit();
}
