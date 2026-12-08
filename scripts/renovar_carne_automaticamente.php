<?php
/** Daily CLI job for safe automatic carnet renewal. */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$unknownArguments = array_values(array_diff(array_slice($argv, 1), ['--dry-run']));
if ($unknownArguments !== []) {
    fwrite(STDERR, "Uso: php scripts/renovar_carne_automaticamente.php [--dry-run]\n");
    exit(2);
}
$dryRun = in_array('--dry-run', $argv, true);

$repositoryDirectory = dirname(__DIR__);
$webDirectory = $repositoryDirectory . DIRECTORY_SEPARATOR . 'web';
$contributionDirectory = $webDirectory . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'contribuicao';
$logPath = '/var/log/wegia/renovacao-carne-cron.log';
$logFile = @fopen($logPath, 'ab');
if ($logFile === false) {
    fwrite(STDERR, sprintf("[%s] Não foi possível abrir o arquivo de log %s.\n", date('Y-m-d H:i:sP'), $logPath));
    exit(1);
}

$timezone = date_default_timezone_get();
$logWriteFailed = false;
$log = static function (string $message) use (&$logFile, &$logWriteFailed, &$timezone): void {
    $timestamp = (new DateTimeImmutable('now', new DateTimeZone($timezone)))->format('Y-m-d H:i:sP');
    $line = sprintf('[%s] %s%s', $timestamp, $message, PHP_EOL);
    fwrite(STDERR, $line);

    if (!is_resource($logFile) || !flock($logFile, LOCK_EX)) {
        $logWriteFailed = true;
        fwrite(STDERR, sprintf('[%s] Falha ao bloquear o arquivo de auditoria.%s', $timestamp, PHP_EOL));
        return;
    }
    $written = fwrite($logFile, $line);
    fflush($logFile);
    flock($logFile, LOCK_UN);
    if ($written !== strlen($line)) {
        $logWriteFailed = true;
        fwrite(STDERR, sprintf('[%s] Falha ao gravar completamente no arquivo de auditoria.%s', $timestamp, PHP_EOL));
    }
};

$startedAt = microtime(true);
$exitCode = 0;
$summary = ['eligible' => 0, 'queued' => 0, 'sent' => 0, 'manual_review' => 0, 'failed' => 0, 'skipped' => 0];

try {
    require_once $webDirectory . DIRECTORY_SEPARATOR . 'config.php';
    require_once $webDirectory . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'FusoHorarioSistema.php';
    $timezone = FusoHorarioSistema::definir();
    if (!chdir($webDirectory)) {
        throw new RuntimeException('Não foi possível preparar o diretório da aplicação web.');
    }

    require_once $contributionDirectory . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'ConexaoDAO.php';
    require_once $repositoryDirectory . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'CarnetRenewalQueueProcessor.php';

    $log($dryRun ? 'Iniciando pré-validação sem alterações (--dry-run).' : 'Iniciando a fila de renovação automática de carnês.');
    $pdo = ConexaoDAO::conectar();
    $processor = new CarnetRenewalQueueProcessor($pdo, $log, $contributionDirectory);
    $summary = $processor->run($dryRun);
    if ($summary['failed'] > 0 || $summary['manual_review'] > 0 || $summary['skipped'] > 0) {
        $exitCode = 1;
    }
} catch (Throwable $exception) {
    $exitCode = 1;
    $summary['failed']++;
    $log('Falha na inicialização ou execução da renovação: ' . $exception->getMessage());
}

$duration = microtime(true) - $startedAt;
$log(sprintf(
    'Renovação finalizada em %.3f s: elegíveis=%d, enfileirados=%d, e-mails_enviados=%d, revisão_manual=%d, ignorados=%d, falhas=%d%s.',
    $duration,
    $summary['eligible'],
    $summary['queued'],
    $summary['sent'],
    $summary['manual_review'],
    $summary['skipped'],
    $summary['failed'],
    $exitCode === 0 ? ' (sucesso)' : ' (com pendências/falhas)'
));
if ($logWriteFailed) {
    $exitCode = 1;
}

if (is_resource($logFile)) {
    fclose($logFile);
}
exit($exitCode);
