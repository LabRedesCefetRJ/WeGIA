<?php
/**
 * Renova carnês vencidos para execução diária via PHP CLI.
 *
 * Crontab:
 * CRON_TZ=America/Sao_Paulo
 * 0 3 * * * /usr/bin/php /home/gabriel/public_html/WeGIA/scripts/renovar_carne_automaticamente.php
 *
 * O diretório /var/log/wegia deve existir e ser gravável pelo usuário do CRON.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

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
$summary = [
    'eligible' => 0,
    'sent' => 0,
    'generated_without_email' => 0,
    'skipped' => 0,
    'failed' => 0,
];
$exitCode = 0;

try {
    require_once $webDirectory . DIRECTORY_SEPARATOR . 'config.php';
    require_once $webDirectory . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'FusoHorarioSistema.php';
    $timezone = FusoHorarioSistema::definir();

    if (!chdir($webDirectory)) {
        throw new RuntimeException('Não foi possível preparar o diretório da aplicação web.');
    }

    require_once $contributionDirectory . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'ConexaoDAO.php';
    require_once $contributionDirectory . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'ContribuicaoLogDAO.php';
    require_once $contributionDirectory . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'SocioDAO.php';
    require_once $contributionDirectory . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'GatewayPagamentoDAO.php';
    require_once $contributionDirectory . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'MeioPagamentoDAO.php';
    require_once $contributionDirectory . DIRECTORY_SEPARATOR . 'model' . DIRECTORY_SEPARATOR . 'ContribuicaoLogCollection.php';
    require_once $contributionDirectory . DIRECTORY_SEPARATOR . 'service' . DIRECTORY_SEPARATOR . 'PagarMeCarneService.php';
    require_once $webDirectory . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
    require_once $webDirectory . DIRECTORY_SEPARATOR . 'controle' . DIRECTORY_SEPARATOR . 'EmailControle.php';

    $log('Iniciando renovação automática de carnês.');
    $pdo = ConexaoDAO::conectar();

    // Locate the configured boleto book medium instead of assuming its database ID.
    $medium = $pdo->query("SELECT id FROM contribuicao_meioPagamento WHERE LOWER(meio) LIKE 'carn%' AND status = 1 ORDER BY id LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if (!$medium) {
        throw new RuntimeException('Nenhum meio de pagamento de carnê ativo encontrado.');
    }
    $mediumId = (int) $medium['id'];

    $stmtMembers = $pdo->prepare("SELECT s.id_socio, p.email, st.tipo AS socio_tipo, c.final_due,
            (SELECT c2.valor FROM contribuicao_log c2 WHERE c2.id_socio=s.id_socio AND c2.id_meio_pagamento=:medium AND c2.data_vencimento <= c.final_due ORDER BY c2.data_vencimento DESC, c2.id DESC LIMIT 1) AS amount,
            (SELECT c3.id_gateway FROM contribuicao_log c3 WHERE c3.id_socio=s.id_socio AND c3.id_meio_pagamento=:medium2 AND c3.data_vencimento <= c.final_due ORDER BY c3.data_vencimento DESC, c3.id DESC LIMIT 1) AS gateway_id
        FROM socio s JOIN pessoa p ON p.id_pessoa=s.id_pessoa
        JOIN socio_tipo st ON st.id_sociotipo=s.id_sociotipo
        JOIN (SELECT id_socio, MAX(data_vencimento) AS final_due FROM contribuicao_log WHERE id_meio_pagamento=:medium3 GROUP BY id_socio) c ON c.id_socio=s.id_socio
        JOIN socio_status ss ON ss.id_sociostatus=s.id_sociostatus AND LOWER(TRIM(ss.status))='ativo'
        WHERE s.deletado=0 AND s.auto_renovation=1
          AND c.final_due < CURDATE() AND p.email IS NOT NULL AND p.email <> ''");
    $stmtMembers->execute([':medium' => $mediumId, ':medium2' => $mediumId, ':medium3' => $mediumId]);
    $members = $stmtMembers->fetchAll(PDO::FETCH_ASSOC);
    $summary['eligible'] = count($members);
    $log(sprintf('Sócios elegíveis encontrados: %d.', $summary['eligible']));

    foreach ($members as $member) {
        $socioId = (int) $member['id_socio'];
        $endedDate = (string) $member['final_due'];
        $auditContext = sprintf('socio %d, vencimento %s', $socioId, $endedDate);
        $memberStartedAt = microtime(true);
        $socioType = mb_strtolower((string) $member['socio_tipo'], 'UTF-8');

        if (str_contains($socioType, 'casual')) {
            $summary['skipped']++;
            $log("Renovação ignorada para {$auditContext}: tipo casual.");
            continue;
        }

        $intervalMonths = match (true) {
            str_contains($socioType, 'mensal') => 1,
            str_contains($socioType, 'bimestral') => 2,
            str_contains($socioType, 'trimestral') => 3,
            str_contains($socioType, 'semestral') => 6,
            default => 0,
        };

        if ($intervalMonths === 0) {
            $summary['failed']++;
            $log("Falha para {$auditContext}: periodicidade não reconhecida ({$member['socio_tipo']}).");
            continue;
        }

        try {
            $log("Iniciando processamento de {$auditContext}.");
            // Unique key makes concurrent or repeated daily runs safe per ended carnet.
            $claim = $pdo->prepare("INSERT IGNORE INTO socio_carnet_renewal (id_socio, carnet_final_due_date, status) VALUES (?, ?, 'processing')");
            $claim->execute([$socioId, $endedDate]);
            if ($claim->rowCount() === 0) {
                $summary['skipped']++;
                $log("Renovação ignorada para {$auditContext}: já reivindicada por outra execução ou já processada.");
                continue;
            }

            $socio = (new SocioDAO($pdo))->buscarPorId($socioId);
            $gatewayId = (int) ($member['gateway_id'] ?? 0);
            if ($gatewayId < 1) {
                $gatewayFallback = $pdo->query("SELECT id FROM contribuicao_gatewayPagamento WHERE LOWER(TRIM(plataforma))='pagarme' AND status=1 ORDER BY id LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                $gatewayId = (int) ($gatewayFallback['id'] ?? 0);
            }
            $gatewayRow = $pdo->prepare('SELECT id, plataforma, endPoint, private_token, public_token, status FROM contribuicao_gatewayPagamento WHERE id=?');
            $gatewayRow->execute([$gatewayId]);
            $gatewayData = $gatewayRow->fetch(PDO::FETCH_ASSOC);
            $mediumObject = (new MeioPagamentoDAO())->buscarPorId($mediumId);
            if (!$socio || !$gatewayData || !$mediumObject || !filter_var($member['email'], FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Dados do sócio, e-mail ou gateway inválidos.');
            }
            $socio->setEmail($member['email']);
            $pdo->beginTransaction();
            $gateway = new GatewayPagamento($gatewayData['plataforma'], $gatewayData['endPoint'], $gatewayData['private_token'], $gatewayData['public_token'], $gatewayData['status'], $gatewayId);
            $logs = new ContribuicaoLogCollection();
            $firstDue = new DateTimeImmutable($endedDate);
            $firstDue = $firstDue->modify('first day of next month');
            $day = (int) (new DateTimeImmutable($endedDate))->format('d');
            $generationDate = (new DateTimeImmutable('today'))->format('Y-m-d');
            $dao = new ContribuicaoLogDAO($pdo);
            for ($i = 0; $i < 12; $i += $intervalMonths) {
                $date = $firstDue->modify('+' . $i . ' months');
                $date = $date->setDate((int) $date->format('Y'), (int) $date->format('m'), min($day, (int) $date->format('t')));
                $contribution = (new ContribuicaoLog())
                    ->setValor((float) $member['amount']) // Futuramente considerar o valor atribuído à tabela socio.
                    ->setCodigo(bin2hex(random_bytes(8)))
                    ->setDataGeracao($generationDate)
                    ->setDataVencimento($date->format('Y-m-d'))
                    ->setSocio($socio)
                    ->setGatewayPagamento($gateway)
                    ->setMeioPagamento($mediumObject)
                    ->setAgradecimento('Agradecemos por continuar contribuindo com nossa instituição.');
                $dao->criar($contribution);
                $logs->add($contribution);
            }

            // This application currently implements carnet generation for Pagar.me.
            if (strcasecmp((string) $gatewayData['plataforma'], 'PagarMe') !== 0) {
                throw new RuntimeException('Serviço de carnê não encontrado para o gateway.');
            }
            $result = (new PagarMeCarneService($pdo))->gerarCarne($logs);
            if (!$result || empty($result['contribuicoes'])) {
                throw new RuntimeException('O serviço não retornou o carnê.');
            }
            foreach ($result['contribuicoes'] as $contribution) {
                $dao->alterarCodigoPorId($contribution->getCodigo(), $contribution->getId());
            }
            $pdo->commit();

            $first = $result['contribuicoes']->getIterator()->current();
            $link = WWW . 'html/contribuicao/controller/control.php?nomeClasse=ContribuicaoLogController&metodo=downloadPdfPorId&id=' . rawurlencode($first->getUuid());
            $email = new EmailControle($pdo);
            $name = htmlspecialchars($socio->getNome(), ENT_QUOTES, 'UTF-8');
            $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
            $installments = (int) ceil(12 / $intervalMonths);
            $messageQuery = $pdo->prepare("SELECT paragrafo FROM selecao_paragrafo WHERE nome_campo = 'MensagemRenovacaoCarne' LIMIT 1");
            $messageQuery->execute();
            $message = $messageQuery->fetchColumn();
            if ($message === false) {
                $message = "Olá, {nome}.\n\nAgradecemos por sua contribuição e por apoiar nossa instituição. Seu novo carnê de {parcelas} parcelas está disponível no link abaixo.\n\n{link}\n\nEsperamos contar com você nesta nova etapa. Muito obrigado!";
            }
            $message = str_replace(
                ['&amp;#13;&amp;#10;', '&amp;#13;', '&amp;#10;', '&#13;&#10;', '&#13;', '&#10;'],
                "\n",
                (string) $message
            );
            $message = html_entity_decode($message, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $safeMessage = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));
            $body = strtr($safeMessage, [
                '{nome}' => $name,
                '{parcelas}' => (string) $installments,
                '{link}' => '<a href="' . $safeLink . '">Acessar meu carnê</a>',
            ]);
            $sent = $email->enviarEmail($member['email'], 'Seu novo carnê de contribuições', $body, $socio->getNome());
            $status = !empty($sent['success']) ? 'sent' : 'generated';
            $pdo->prepare('UPDATE socio_carnet_renewal SET status=? WHERE id_socio=? AND carnet_final_due_date=?')->execute([$status, $socioId, $endedDate]);

            $duration = microtime(true) - $memberStartedAt;
            if ($status === 'sent') {
                $summary['sent']++;
                $log(sprintf('Renovação concluída para %s: carnê gerado e e-mail enviado (%.3f s).', $auditContext, $duration));
            } else {
                $summary['generated_without_email']++;
                $summary['failed']++;
                $log(sprintf('Carnê gerado para %s, mas o e-mail não foi enviado: %s (%.3f s).', $auditContext, (string) ($sent['message'] ?? 'erro desconhecido'), $duration));
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            try {
                $pdo->prepare("UPDATE socio_carnet_renewal SET status='failed' WHERE id_socio=? AND carnet_final_due_date=? AND status='processing'")->execute([$socioId, $endedDate]);
            } catch (Throwable $statusException) {
                $log("Não foi possível atualizar o status da renovação para {$auditContext}: " . $statusException->getMessage());
            }
            $summary['failed']++;
            $duration = microtime(true) - $memberStartedAt;
            $log(sprintf('Falha no processamento de %s (%.3f s): %s', $auditContext, $duration, $exception->getMessage()));
        }
    }
} catch (Throwable $exception) {
    $exitCode = 1;
    $summary['failed']++;
    $log('Falha na inicialização ou execução da renovação: ' . $exception->getMessage());
}

$duration = microtime(true) - $startedAt;
if ($summary['failed'] > 0 || $logWriteFailed) {
    $exitCode = 1;
}
$log(sprintf(
    'Renovação finalizada em %.3f s: elegíveis=%d, enviados=%d, gerados_sem_envio=%d, ignorados=%d, falhas=%d%s.',
    $duration,
    $summary['eligible'],
    $summary['sent'],
    $summary['generated_without_email'],
    $summary['skipped'],
    $summary['failed'],
    $exitCode === 0 ? ' (sucesso)' : ' (com falhas)'
));
if ($logWriteFailed) {
    $exitCode = 1;
}

if (is_resource($logFile)) {
    fclose($logFile);
}

exit($exitCode);
