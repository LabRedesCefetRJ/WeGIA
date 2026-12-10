<?php

require_once dirname(__DIR__) . '/web/html/contribuicao/dao/ContribuicaoLogDAO.php';
require_once dirname(__DIR__) . '/web/html/contribuicao/dao/SocioDAO.php';
require_once dirname(__DIR__) . '/web/html/contribuicao/dao/MeioPagamentoDAO.php';
require_once dirname(__DIR__) . '/web/html/contribuicao/model/GatewayPagamento.php';
require_once dirname(__DIR__) . '/web/html/contribuicao/model/MeioPagamento.php';
require_once dirname(__DIR__) . '/web/html/contribuicao/model/ContribuicaoLogCollection.php';
require_once dirname(__DIR__) . '/web/html/contribuicao/service/PagarMeCarneService.php';
require_once dirname(__DIR__) . '/web/classes/PaymentServiceException.php';
require_once dirname(__DIR__) . '/web/controle/EmailControle.php';

use Ramsey\Uuid\Uuid;

final class CarnetRenewalQueueProcessor
{
    private const PAGE_SIZE = 100;
    private const MAX_ATTEMPTS = 5;

    private int $paymentIntervalMilliseconds;
    private int $emailIntervalMilliseconds;
    private $log;
    private PDO $pdo;
    private string $contributionDirectory;
    private array $summary = [
        'eligible' => 0,
        'queued' => 0,
        'sent' => 0,
        'manual_review' => 0,
        'failed' => 0,
        'skipped' => 0,
    ];

    public function __construct(PDO $pdo, callable $logger, string $contributionDirectory)
    {
        $this->pdo = $pdo;
        $this->log = $logger;
        $this->contributionDirectory = $contributionDirectory;
        $this->paymentIntervalMilliseconds = $this->positiveConfigurationInteger('WEGIA_CARNE_PAGARME_INTERVAL_MS', 1000);
        $this->emailIntervalMilliseconds = $this->positiveConfigurationInteger('WEGIA_CARNE_SMTP_INTERVAL_MS', 1000);
    }

    public function run(bool $dryRun = false): array
    {
        $this->assertQueueSchema();
        $medium = $this->getActiveCarnetMedium();
        $this->validatePagarMeConfiguration();
        $this->validateEmailConfiguration($dryRun);
        $this->inspectEligibleMembers($medium['id'], $dryRun);

        if ($dryRun) {
            return $this->summary;
        }

        $lock = $this->pdo->query("SELECT GET_LOCK('wegia-renovacao-carne', 0)")->fetchColumn();
        if ((int) $lock !== 1) {
            throw new RuntimeException('Já existe outra execução da fila de renovação.');
        }

        try {
            $this->recoverStaleWork();
            $this->enqueueEligibleMembers($medium);
            $this->drainQueue();
        } finally {
            $this->pdo->query("SELECT RELEASE_LOCK('wegia-renovacao-carne')");
        }

        return $this->summary;
    }

    private function assertQueueSchema(): void
    {
        $table = $this->pdo->query("SHOW TABLES LIKE 'socio_carnet_renewal_item'")->fetchColumn();
        if ($table === false) {
            throw new RuntimeException('A fila de renovação ainda não foi migrada. Aplique BD/add_carnet_renewal_queue.sql antes de habilitar o CRON.');
        }

        $columns = $this->pdo->query('SHOW COLUMNS FROM socio_carnet_renewal')->fetchAll(PDO::FETCH_COLUMN);
        foreach (['email_status', 'email_attempts', 'email_next_attempt_at', 'email_last_error', 'email_message_id', 'last_error'] as $requiredColumn) {
            if (!in_array($requiredColumn, $columns, true)) {
                throw new RuntimeException('A tabela socio_carnet_renewal está desatualizada; aplique a migração da fila.');
            }
        }
    }

    private function getActiveCarnetMedium(): array
    {
        $row = $this->pdo->query("SELECT id, meio FROM contribuicao_meioPagamento WHERE LOWER(TRIM(meio)) LIKE 'carn%' AND status=1 ORDER BY id LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException('Nenhum meio de pagamento de carnê ativo foi encontrado.');
        }
        return ['id' => (int) $row['id'], 'name' => (string) $row['meio']];
    }

    private function validateEmailConfiguration(bool $dryRun): void
    {
        $email = new EmailControle($this->pdo);
        if (!$email->isEnabled() || !$email->isConfigured()) {
            if (!$dryRun) {
                throw new RuntimeException('SMTP precisa estar habilitado e configurado antes de criar carnês na fila.');
            }
            ($this->log)('DRY-RUN: SMTP não está habilitado/configurado; nenhum envio foi realizado.');
        }
    }

    private function validatePagarMeConfiguration(): void
    {
        $gateway = $this->pdo->query("SELECT id, endPoint, private_token FROM contribuicao_gatewayPagamento WHERE LOWER(TRIM(plataforma))='pagarme' AND status=1 ORDER BY id LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$gateway || !filter_var($gateway['endPoint'], FILTER_VALIDATE_URL) || trim((string) $gateway['private_token']) === '') {
            throw new RuntimeException('Não há gateway Pagar.me ativo com endpoint e token configurados.');
        }

        $path = strtolower((string) parse_url((string) $gateway['endPoint'], PHP_URL_PATH));
        if (!str_contains($path, '/core/v5')) {
            throw new RuntimeException('A fila exige endpoint Pagar.me v5 para usar idempotência nas criações de pedidos.');
        }

    }

    private function inspectEligibleMembers(int $mediumId, bool $dryRun): void
    {
        $lastSocioId = 0;
        do {
            $members = $this->loadEligiblePage($mediumId, $lastSocioId);
            foreach ($members as $member) {
                $lastSocioId = (int) $member['id_socio'];
                $this->summary['eligible']++;
                try {
                    $context = $this->prepareMember($member);
                    if ($dryRun) {
                        ($this->log)(sprintf('DRY-RUN elegível: socio=%d periodicidade=%s parcelas=%d vencimento_base=%s.', $member['id_socio'], $member['socio_tipo'], $context['installments'], $member['final_due']));
                    }
                } catch (Throwable $exception) {
                    $this->summary['skipped']++;
                    ($this->log)(sprintf('Sócio %d ignorado na pré-validação: %s', $member['id_socio'], $exception->getMessage()));
                }
            }
        } while (count($members) === self::PAGE_SIZE);

        ($this->log)(sprintf('Pré-validação concluída: elegíveis=%d, ignorados=%d%s.', $this->summary['eligible'], $this->summary['skipped'], $dryRun ? ' (nenhuma alteração foi gravada)' : ''));
    }

    private function loadEligiblePage(int $mediumId, int $lastSocioId): array
    {
        $sql = "SELECT s.id_socio, s.id_sociotipo, p.email, st.tipo AS socio_tipo, c.final_due,
                    (SELECT c2.valor FROM contribuicao_log c2 WHERE c2.id_socio=s.id_socio AND c2.id_meio_pagamento=:medium_amount AND c2.data_vencimento<=c.final_due ORDER BY c2.data_vencimento DESC,c2.id DESC LIMIT 1) AS amount,
                    (SELECT c3.id_gateway FROM contribuicao_log c3 WHERE c3.id_socio=s.id_socio AND c3.id_meio_pagamento=:medium_gateway AND c3.data_vencimento<=c.final_due ORDER BY c3.data_vencimento DESC,c3.id DESC LIMIT 1) AS gateway_id
                FROM socio s
                JOIN pessoa p ON p.id_pessoa=s.id_pessoa
                JOIN socio_tipo st ON st.id_sociotipo=s.id_sociotipo
                JOIN (SELECT id_socio,MAX(data_vencimento) AS final_due FROM contribuicao_log WHERE id_meio_pagamento=:medium_latest GROUP BY id_socio) c ON c.id_socio=s.id_socio
                JOIN socio_status ss ON ss.id_sociostatus=s.id_sociostatus AND LOWER(TRIM(ss.status))='ativo'
                WHERE s.id_socio>:last_id AND s.deletado=0 AND s.auto_renovation=1
                    AND c.final_due<CURDATE() AND p.email IS NOT NULL AND TRIM(p.email)<>''
                ORDER BY s.id_socio LIMIT " . self::PAGE_SIZE;
        $statement = $this->pdo->prepare($sql);
        $statement->execute([
            ':medium_amount' => $mediumId,
            ':medium_gateway' => $mediumId,
            ':medium_latest' => $mediumId,
            ':last_id' => $lastSocioId,
        ]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function prepareMember(array $member): array
    {
        $period = mb_strtolower((string) $member['socio_tipo'], 'UTF-8');
        $intervalMonths = match (true) {
            str_contains($period, 'mensal') => 1,
            str_contains($period, 'bimestral') => 2,
            str_contains($period, 'trimestral') => 3,
            str_contains($period, 'semestral') => 6,
            default => 0,
        };
        if ($intervalMonths === 0) {
            throw new InvalidArgumentException('Periodicidade não suportada.');
        }

        $baseDueDate = new DateTimeImmutable((string) $member['final_due']);
        $firstDue = $baseDueDate->modify('first day of next month');
        $dueDay = (int) $baseDueDate->format('j');
        $firstDue = $firstDue->setDate(
            (int) $firstDue->format('Y'),
            (int) $firstDue->format('m'),
            min($dueDay, (int) $firstDue->format('t'))
        );
        if ($firstDue < new DateTimeImmutable('today')) {
            throw new InvalidArgumentException('A contribuição-base é antiga demais; a próxima parcela calculada venceria no passado.');
        }

        $socio = (new SocioDAO($this->pdo))->buscarPorId((int) $member['id_socio']);
        if (!$socio) {
            throw new RuntimeException('Cadastro do sócio não foi encontrado.');
        }
        $socio->setEmail((string) $member['email']);
        $amount = (float) $member['amount'];
        $service = new PagarMeCarneService($this->pdo);
        $service->validarClienteRenovacao($socio, $amount);

        $gatewayId = (int) ($member['gateway_id'] ?? 0);
        if ($gatewayId > 0) {
            $gatewayQuery = $this->pdo->prepare("SELECT id,plataforma,endPoint,private_token,public_token,status FROM contribuicao_gatewayPagamento WHERE id=? AND status=1 AND LOWER(TRIM(plataforma))='pagarme'");
            $gatewayQuery->execute([$gatewayId]);
            $gatewayData = $gatewayQuery->fetch(PDO::FETCH_ASSOC);
            if (!$gatewayData) {
                throw new RuntimeException('O gateway vinculado ao carnê está inativo ou não é Pagar.me.');
            }
        } else {
            $gatewayData = $this->pdo->query("SELECT id,plataforma,endPoint,private_token,public_token,status FROM contribuicao_gatewayPagamento WHERE LOWER(TRIM(plataforma))='pagarme' AND status=1 ORDER BY id LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if (!$gatewayData) {
                throw new RuntimeException('Gateway Pagar.me ativo não encontrado.');
            }
        }
        $gatewayPath = strtolower((string) parse_url((string) $gatewayData['endPoint'], PHP_URL_PATH));
        if (!str_contains($gatewayPath, '/core/v5')) {
            throw new RuntimeException('Gateway vinculado não aponta para a API Pagar.me v5.');
        }

        return [
            'socio' => $socio,
            'gateway' => $gatewayData,
            'amount' => $amount,
            'interval_months' => $intervalMonths,
            'installments' => (int) ceil(12 / $intervalMonths),
        ];
    }

    private function enqueueEligibleMembers(array $medium): void
    {
        $lastSocioId = 0;
        $logDao = new ContribuicaoLogDAO($this->pdo);
        $mediumObject = (new MeioPagamento($medium['name'], 1, 1))->setId($medium['id']);

        do {
            $members = $this->loadEligiblePage($medium['id'], $lastSocioId);
            foreach ($members as $member) {
                $lastSocioId = (int) $member['id_socio'];
                try {
                    $context = $this->prepareMember($member);
                    $this->pdo->beginTransaction();
                    $existing = $this->pdo->prepare('SELECT id FROM socio_carnet_renewal WHERE id_socio=? AND carnet_final_due_date=? FOR UPDATE');
                    $existing->execute([(int) $member['id_socio'], $member['final_due']]);
                    if ($existing->fetchColumn() !== false) {
                        $this->pdo->rollBack();
                        continue;
                    }
                    $claim = $this->pdo->prepare("INSERT INTO socio_carnet_renewal (id_socio,carnet_final_due_date,status,email_status) VALUES (?,?,'queued','pending')");
                    $claim->execute([(int) $member['id_socio'], $member['final_due']]);
                    $renewalId = (int) $this->pdo->lastInsertId();
                    $gatewayRow = $context['gateway'];
                    $gateway = new GatewayPagamento($gatewayRow['plataforma'], $gatewayRow['endPoint'], $gatewayRow['private_token'], $gatewayRow['public_token'], $gatewayRow['status'], (int) $gatewayRow['id']);
                    $firstDue = (new DateTimeImmutable((string) $member['final_due']))->modify('first day of next month');
                    $day = (int) (new DateTimeImmutable((string) $member['final_due']))->format('d');
                    $generationDate = (new DateTimeImmutable('today'))->format('Y-m-d');
                    $itemStatement = $this->pdo->prepare("INSERT INTO socio_carnet_renewal_item (id_renewal,id_contribuicao,installment_number,data_vencimento,valor,idempotency_key,status) VALUES (?,?,?,?,?,?,'pending')");

                    for ($index = 0, $installment = 1; $index < 12; $index += $context['interval_months'], $installment++) {
                        $due = $firstDue->modify('+' . $index . ' months');
                        $due = $due->setDate((int) $due->format('Y'), (int) $due->format('m'), min($day, (int) $due->format('t')));
                        $contribution = (new ContribuicaoLog())
                            ->setValor($context['amount'])
                            ->setCodigo('renewal-' . bin2hex(random_bytes(16)))
                            ->setDataGeracao($generationDate)
                            ->setDataVencimento($due->format('Y-m-d'))
                            ->setSocio($context['socio'])
                            ->setGatewayPagamento($gateway)
                            ->setMeioPagamento($mediumObject)
                            ->setAgradecimento('Agradecemos por continuar contribuindo com nossa instituição.');
                        $logDao->criar($contribution);
                        $idempotencyKey = hash('sha256', 'wegia-carnet:' . $renewalId . ':' . $installment);
                        $itemStatement->execute([$renewalId, $contribution->getId(), $installment, $due->format('Y-m-d'), $context['amount'], $idempotencyKey]);
                    }
                    $this->pdo->commit();
                    $this->summary['queued']++;
                    ($this->log)(sprintf('Fila criada para socio=%d vencimento=%s parcelas=%d.', $member['id_socio'], $member['final_due'], $context['installments']));
                } catch (Throwable $exception) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    $this->summary['skipped']++;
                    ($this->log)(sprintf('Não foi possível enfileirar socio=%d vencimento=%s: %s', $member['id_socio'], $member['final_due'], $exception->getMessage()));
                }
            }
        } while (count($members) === self::PAGE_SIZE);
    }

    private function recoverStaleWork(): void
    {
        $this->pdo->exec("UPDATE socio_carnet_renewal_item SET status='retry_wait',next_attempt_at=NOW(),last_error='Execução anterior interrompida; retomando com a mesma chave de idempotência.' WHERE status='processing' AND updated_at<DATE_SUB(NOW(),INTERVAL 30 MINUTE) AND (first_attempt_at IS NULL OR first_attempt_at>DATE_SUB(NOW(),INTERVAL 23 HOUR))");
        $this->pdo->exec("UPDATE socio_carnet_renewal_item SET status='manual_review',last_error='Execução interrompida fora da janela de idempotência; verificar pedido no gateway.' WHERE status='processing' AND updated_at<DATE_SUB(NOW(),INTERVAL 30 MINUTE) AND first_attempt_at<=DATE_SUB(NOW(),INTERVAL 23 HOUR)");
        $this->pdo->exec("UPDATE socio_carnet_renewal r JOIN socio_carnet_renewal_item i ON i.id_renewal=r.id SET r.status='manual_review',r.last_error=i.last_error WHERE i.status='manual_review' AND r.status IN ('queued','email_pending')");
        $this->pdo->exec("UPDATE socio_carnet_renewal SET email_status='uncertain',status='manual_review',email_last_error='Execução interrompida durante envio SMTP; não reenviar sem revisão.' WHERE email_status='sending' AND updated_at<DATE_SUB(NOW(),INTERVAL 30 MINUTE)");
    }

    private function drainQueue(): void
    {
        while (true) {
            $item = $this->nextRunnableItem();
            if ($item) {
                $this->processItem($item);
                continue;
            }

            $renewal = $this->nextRenewalForPdfOrEmail();
            if ($renewal) {
                $this->finishRenewal($renewal);
                continue;
            }

            $nextAttempt = $this->pdo->query("SELECT MIN(next_at) FROM (SELECT next_attempt_at AS next_at FROM socio_carnet_renewal_item WHERE status='retry_wait' UNION ALL SELECT email_next_attempt_at FROM socio_carnet_renewal WHERE email_status='retry_wait') retry_queue WHERE next_at IS NOT NULL")->fetchColumn();
            if ($nextAttempt !== false && $nextAttempt !== null) {
                $wait = max(1, min(900, (new DateTimeImmutable((string) $nextAttempt))->getTimestamp() - time()));
                ($this->log)(sprintf('Fila aguardando retentativa; próxima tentativa em %d s.', $wait));
                sleep($wait);
                continue;
            }
            break;
        }
    }

    private function nextRunnableItem(): ?array
    {
        $row = $this->pdo->query("SELECT i.*,r.id_socio,r.carnet_final_due_date FROM socio_carnet_renewal_item i JOIN socio_carnet_renewal r ON r.id=i.id_renewal WHERE r.status='queued' AND i.status IN ('pending','retry_wait') AND (i.next_attempt_at IS NULL OR i.next_attempt_at<=NOW()) ORDER BY i.id LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function processItem(array $item): void
    {
        $claim = $this->pdo->prepare("UPDATE socio_carnet_renewal_item SET status='processing',attempts=attempts+1,first_attempt_at=COALESCE(first_attempt_at,NOW()),next_attempt_at=NULL WHERE id=? AND status IN ('pending','retry_wait')");
        $claim->execute([(int) $item['id']]);
        if ($claim->rowCount() !== 1) {
            return;
        }
        $attempt = (int) $item['attempts'] + 1;

        try {
            $memberQuery = $this->pdo->prepare("SELECT s.id_socio,p.email,st.tipo AS socio_tipo,c.valor,c.id_gateway,ss.status AS socio_status,s.auto_renovation,s.deletado,(SELECT MAX(c2.data_vencimento) FROM contribuicao_log c2 WHERE c2.id_socio=s.id_socio AND c2.id_meio_pagamento=c.id_meio_pagamento) AS final_due FROM socio s JOIN pessoa p ON p.id_pessoa=s.id_pessoa JOIN socio_tipo st ON st.id_sociotipo=s.id_sociotipo JOIN socio_status ss ON ss.id_sociostatus=s.id_sociostatus JOIN contribuicao_log c ON c.id_socio=s.id_socio WHERE s.id_socio=? AND c.id=?");
            $memberQuery->execute([(int) $item['id_socio'], (int) $item['id_contribuicao']]);
            $member = $memberQuery->fetch(PDO::FETCH_ASSOC);
            if (
                !$member
                || strtolower(trim((string) ($member['socio_status'] ?? ''))) !== 'ativo'
                || (int) ($member['auto_renovation'] ?? 0) !== 1
                || (int) ($member['deletado'] ?? 1) !== 0
            ) {
                $generated = $this->pdo->prepare("SELECT COUNT(*) FROM socio_carnet_renewal_item WHERE id_renewal=? AND status='generated'");
                $generated->execute([(int) $item['id_renewal']]);
                $hasRemoteOrders = (int) $generated->fetchColumn() > 0;
                $terminalStatus = $hasRemoteOrders ? 'manual_review' : 'cancelled';
                $this->pdo->prepare("UPDATE socio_carnet_renewal_item SET status='cancelled',last_error='Elegibilidade do sócio mudou antes da criação da parcela.' WHERE id_renewal=? AND status IN ('pending','retry_wait','processing')")->execute([(int) $item['id_renewal']]);
                $this->pdo->prepare('UPDATE socio_carnet_renewal SET status=?,last_error=? WHERE id=?')->execute([$terminalStatus, 'Elegibilidade mudou durante o processamento; verificar pedidos já aceitos.', (int) $item['id_renewal']]);
                $this->summary[$terminalStatus === 'manual_review' ? 'manual_review' : 'skipped']++;
                ($this->log)(sprintf('Fila interrompida porque a elegibilidade mudou: socio=%d estado=%s.', $item['id_socio'], $terminalStatus));
                return;
            }
            $context = $this->prepareMember([
                'id_socio' => $member['id_socio'],
                'email' => $member['email'],
                'socio_tipo' => $member['socio_tipo'],
                'amount' => $item['valor'],
                'gateway_id' => $member['id_gateway'],
                'final_due' => $item['carnet_final_due_date'],
            ]);
            $contributionQuery = $this->pdo->prepare('SELECT codigo,data_geracao,data_vencimento FROM contribuicao_log WHERE id=?');
            $contributionQuery->execute([(int) $item['id_contribuicao']]);
            $stored = $contributionQuery->fetch(PDO::FETCH_ASSOC);
            $contribution = (new ContribuicaoLog())
                ->setId((int) $item['id_contribuicao'])
                ->setCodigo((string) $stored['codigo'])
                ->setValor((float) $item['valor'])
                ->setDataGeracao($stored['data_geracao'])
                ->setDataVencimento($item['data_vencimento'])
                ->setSocio($context['socio'])
                ->setGatewayPagamento(new GatewayPagamento($context['gateway']['plataforma'], $context['gateway']['endPoint'], $context['gateway']['private_token'], $context['gateway']['public_token'], $context['gateway']['status'], (int) $context['gateway']['id']))
                ->setAgradecimento('Agradecemos por continuar contribuindo com nossa instituição.');

            $result = (new PagarMeCarneService($this->pdo))->gerarParcela($contribution, (string) $item['idempotency_key']);
            $this->pace($this->paymentIntervalMilliseconds);
            if ($result['pdf_url'] === null) {
                $this->pdo->beginTransaction();
                $this->pdo->prepare('UPDATE contribuicao_log SET codigo=? WHERE id=?')->execute([$result['order_id'], (int) $item['id_contribuicao']]);
                $this->pdo->prepare("UPDATE socio_carnet_renewal_item SET gateway_order_id=?,status='manual_review',last_error='Gateway aceitou o pedido, mas não retornou URL válida do PDF.' WHERE id=?")->execute([$result['order_id'], (int) $item['id']]);
                $this->pdo->prepare("UPDATE socio_carnet_renewal SET status='manual_review',last_error='Pedido criado no gateway sem PDF recuperável.' WHERE id=?")->execute([(int) $item['id_renewal']]);
                $this->pdo->commit();
                $this->summary['manual_review']++;
                ($this->log)(sprintf('Pedido do gateway precisa de revisão: socio=%d parcela=%d.', $item['id_socio'], $item['installment_number']));
                return;
            }

            $this->pdo->beginTransaction();
            $this->pdo->prepare('UPDATE contribuicao_log SET codigo=? WHERE id=?')->execute([$result['order_id'], (int) $item['id_contribuicao']]);
            $this->pdo->prepare("UPDATE socio_carnet_renewal_item SET gateway_order_id=?,pdf_url=?,status='generated',last_error=NULL WHERE id=?")->execute([$result['order_id'], $result['pdf_url'], (int) $item['id']]);
            $this->pdo->commit();
            ($this->log)(sprintf('Parcela criada no gateway: socio=%d parcela=%d vencimento=%s.', $item['id_socio'], $item['installment_number'], $item['data_vencimento']));
        } catch (Throwable $exception) {
            $this->pace($this->paymentIntervalMilliseconds);
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->recordPaymentFailure($item, $exception, $attempt);
        }
    }

    private function recordPaymentFailure(array $item, Throwable $exception, int $attempt): void
    {
        $code = $exception instanceof PaymentServiceException ? $exception->getCode() : 0;
        $retryable = $exception instanceof PaymentServiceException && ($code === 429 || $code >= 500);
        $firstAttemptAt = $item['first_attempt_at'] !== null ? new DateTimeImmutable((string) $item['first_attempt_at']) : new DateTimeImmutable();
        $withinIdempotencyWindow = $firstAttemptAt > new DateTimeImmutable('-23 hours');
        if ($retryable && $attempt < self::MAX_ATTEMPTS && $withinIdempotencyWindow) {
            $retryAfter = $exception instanceof PaymentServiceException ? $exception->getRetryAfterSeconds() : null;
            $delay = $retryAfter ?? min(900, (2 ** ($attempt - 1)) + random_int(0, 3));
            $statement = $this->pdo->prepare("UPDATE socio_carnet_renewal_item SET status='retry_wait',next_attempt_at=DATE_ADD(NOW(),INTERVAL ? SECOND),last_error=? WHERE id=?");
            $statement->execute([$delay, $this->sanitizeFailure($exception->getMessage(), ''), (int) $item['id']]);
            ($this->log)(sprintf('Falha temporária no gateway: socio=%d parcela=%d tentativa=%d próxima_em=%ds.', $item['id_socio'], $item['installment_number'], $attempt, $delay));
            return;
        }

        $status = $retryable && !$withinIdempotencyWindow ? 'manual_review' : 'failed';
        $safeError = $this->sanitizeFailure($exception->getMessage(), '');
        $this->pdo->prepare('UPDATE socio_carnet_renewal_item SET status=?,last_error=? WHERE id=?')->execute([$status, $safeError, (int) $item['id']]);
        $this->pdo->prepare('UPDATE socio_carnet_renewal SET status=?,last_error=? WHERE id=?')->execute([$status, $safeError, (int) $item['id_renewal']]);
        $this->summary[$status === 'manual_review' ? 'manual_review' : 'failed']++;
        ($this->log)(sprintf('Falha terminal no gateway: socio=%d parcela=%d HTTP=%d estado=%s.', $item['id_socio'], $item['installment_number'], $code, $status));
    }

    private function nextRenewalForPdfOrEmail(): ?array
    {
        $sql = "SELECT r.* FROM socio_carnet_renewal r
                WHERE r.status IN ('queued','email_pending')
                    AND r.email_status IN ('pending','retry_wait')
                    AND (r.email_next_attempt_at IS NULL OR r.email_next_attempt_at<=NOW())
                    AND NOT EXISTS (SELECT 1 FROM socio_carnet_renewal_item i WHERE i.id_renewal=r.id AND i.status NOT IN ('generated'))
                ORDER BY r.id LIMIT 1";
        $row = $this->pdo->query($sql)->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function finishRenewal(array $renewal): void
    {
        $itemsQuery = $this->pdo->prepare('SELECT i.*,c.uuid,c.codigo,c.data_geracao,c.id_contribuicao_documento FROM socio_carnet_renewal_item i JOIN contribuicao_log c ON c.id=i.id_contribuicao WHERE i.id_renewal=? ORDER BY i.installment_number');
        $itemsQuery->execute([(int) $renewal['id']]);
        $rows = $itemsQuery->fetchAll(PDO::FETCH_ASSOC);
        if ($rows === []) {
            $this->pdo->prepare("UPDATE socio_carnet_renewal SET status='failed',last_error='Fila sem parcelas associadas.' WHERE id=?")->execute([(int) $renewal['id']]);
            $this->summary['failed']++;
            return;
        }

        $documentIds = array_unique(array_map(static fn (array $row) => $row['id_contribuicao_documento'], $rows));
        if (count($documentIds) !== 1 || $rows[0]['id_contribuicao_documento'] === null) {
            try {
                $socio = (new SocioDAO($this->pdo))->buscarPorId((int) $renewal['id_socio']);
                if (!$socio) {
                    throw new RuntimeException('Cadastro do sócio não encontrado durante a montagem do PDF.');
                }
                $socioQuery = $this->pdo->prepare('SELECT email FROM pessoa WHERE id_pessoa=(SELECT id_pessoa FROM socio WHERE id_socio=?)');
                $socioQuery->execute([(int) $renewal['id_socio']]);
                $socio->setEmail((string) $socioQuery->fetchColumn());
                $collection = new ContribuicaoLogCollection();
                foreach ($rows as $row) {
                    $contribution = (new ContribuicaoLog())
                        ->setId((int) $row['id_contribuicao'])
                        ->setUuid(Uuid::fromBytes($row['uuid'])->toString())
                        ->setCodigo((string) $row['codigo'])
                        ->setValor((float) $row['valor'])
                        ->setDataGeracao($row['data_geracao'])
                        ->setDataVencimento($row['data_vencimento'])
                        ->setSocio($socio);
                    $collection->add($contribution);
                }
                $urls = array_map(static fn (array $row): string => (string) $row['pdf_url'], $rows);
                (new PagarMeCarneService($this->pdo))->montarPdfRenovacao($collection, $urls);
            } catch (Throwable $exception) {
                $this->pdo->prepare("UPDATE socio_carnet_renewal SET status='manual_review',last_error=? WHERE id=?")->execute([mb_substr($exception->getMessage(), 0, 1000), (int) $renewal['id']]);
                $this->summary['manual_review']++;
                ($this->log)(sprintf('Falha ao montar PDF do carnê: socio=%d motivo=%s.', $renewal['id_socio'], $exception->getMessage()));
                return;
            }
        }

        if ($renewal['email_status'] === 'sent') {
            $this->pdo->prepare("UPDATE socio_carnet_renewal SET status='sent' WHERE id=?")->execute([(int) $renewal['id']]);
            return;
        }
        $this->sendRenewalEmail($renewal, $rows);
    }

    private function sendRenewalEmail(array $renewal, array $rows): void
    {
        $eligibility = $this->pdo->prepare("SELECT LOWER(TRIM(ss.status))='ativo' AND s.deletado=0 AND s.auto_renovation=1 FROM socio s JOIN socio_status ss ON ss.id_sociostatus=s.id_sociostatus WHERE s.id_socio=?");
        $eligibility->execute([(int) $renewal['id_socio']]);
        if ((int) $eligibility->fetchColumn() !== 1) {
            $this->pdo->prepare("UPDATE socio_carnet_renewal SET status='manual_review',email_status='not_started',last_error='Sócio deixou de ser elegível após a criação do carnê; e-mail não enviado.' WHERE id=?")->execute([(int) $renewal['id']]);
            $this->summary['manual_review']++;
            ($this->log)(sprintf('E-mail retido porque o sócio deixou de ser elegível: socio=%d.', $renewal['id_socio']));
            return;
        }

        $claim = $this->pdo->prepare("UPDATE socio_carnet_renewal SET email_status='sending',email_attempts=email_attempts+1,email_next_attempt_at=NULL WHERE id=? AND email_status IN ('pending','retry_wait')");
        $claim->execute([(int) $renewal['id']]);
        if ($claim->rowCount() !== 1) {
            return;
        }
        $attempt = (int) $renewal['email_attempts'] + 1;
        $socio = (new SocioDAO($this->pdo))->buscarPorId((int) $renewal['id_socio']);
        if (!$socio) {
            throw new RuntimeException('Cadastro do sócio não encontrado para envio do carnê.');
        }
        $emailQuery = $this->pdo->prepare('SELECT email FROM pessoa WHERE id_pessoa=(SELECT id_pessoa FROM socio WHERE id_socio=?)');
        $emailQuery->execute([(int) $renewal['id_socio']]);
        $emailAddress = (string) $emailQuery->fetchColumn();
        $socio->setEmail($emailAddress);
        $first = Uuid::fromBytes($rows[0]['uuid'])->toString();
        $link = WWW . 'html/contribuicao/controller/control.php?nomeClasse=ContribuicaoLogController&metodo=downloadPdfPorId&id=' . rawurlencode($first);
        $name = htmlspecialchars($socio->getNome(), ENT_QUOTES, 'UTF-8');
        $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
        $messageQuery = $this->pdo->prepare("SELECT paragrafo FROM selecao_paragrafo WHERE nome_campo='MensagemRenovacaoCarne' LIMIT 1");
        $messageQuery->execute();
        $message = $messageQuery->fetchColumn();
        if ($message === false) {
            $message = "Olá, {nome}.\n\nAgradecemos por sua contribuição. Seu novo carnê de {parcelas} parcelas está disponível no link abaixo.\n\n{link}";
        }
        $message = str_replace(['&amp;#13;&amp;#10;', '&amp;#13;', '&amp;#10;', '&#13;&#10;', '&#13;', '&#10;'], "\n", (string) $message);
        $message = html_entity_decode($message, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $body = strtr(nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')), [
            '{nome}' => $name,
            '{parcelas}' => (string) count($rows),
            '{link}' => '<a href="' . $safeLink . '">Acessar meu carnê</a>',
        ]);
        $host = parse_url(WWW, PHP_URL_HOST) ?: 'wegia.local';
        $messageId = 'renovacao-' . hash('sha256', $renewal['id_socio'] . ':' . $renewal['carnet_final_due_date']) . '@' . $host;
        $this->pdo->prepare('UPDATE socio_carnet_renewal SET email_message_id=? WHERE id=?')->execute([$messageId, (int) $renewal['id']]);

        $result = (new EmailControle($this->pdo))->enviarEmail($emailAddress, 'Seu novo carnê de contribuições', $body, $socio->getNome(), [], $messageId);
        $this->pace($this->emailIntervalMilliseconds);
        if (!empty($result['success'])) {
            $this->pdo->prepare("UPDATE socio_carnet_renewal SET status='sent',email_status='sent',email_last_error=NULL WHERE id=?")->execute([(int) $renewal['id']]);
            $this->summary['sent']++;
            ($this->log)(sprintf('Carnê enviado: socio=%d parcelas=%d.', $renewal['id_socio'], count($rows)));
            return;
        }

        $smtpCode = isset($result['smtp_code']) ? (int) $result['smtp_code'] : 0;
        $message = $this->sanitizeFailure((string) ($result['message'] ?? 'Falha SMTP sem detalhes.'), $emailAddress);
        if (!empty($result['retryable']) && $attempt < self::MAX_ATTEMPTS) {
            $delay = min(900, (2 ** ($attempt - 1)) + random_int(0, 3));
            $this->pdo->prepare("UPDATE socio_carnet_renewal SET status='email_pending',email_status='retry_wait',email_next_attempt_at=DATE_ADD(NOW(),INTERVAL ? SECOND),email_last_error=? WHERE id=?")->execute([$delay, $message, (int) $renewal['id']]);
            ($this->log)(sprintf('SMTP recusou temporariamente o e-mail: socio=%d código=%d próxima_em=%ds.', $renewal['id_socio'], $smtpCode, $delay));
            return;
        }
        $status = !empty($result['ambiguous']) ? 'manual_review' : 'generated';
        $emailStatus = !empty($result['ambiguous']) ? 'uncertain' : 'failed';
        $this->pdo->prepare('UPDATE socio_carnet_renewal SET status=?,email_status=?,email_last_error=? WHERE id=?')->execute([$status, $emailStatus, $message, (int) $renewal['id']]);
        $this->summary[!empty($result['ambiguous']) ? 'manual_review' : 'failed']++;
        ($this->log)(sprintf('E-mail não concluído: socio=%d código_smtp=%d estado=%s.', $renewal['id_socio'], $smtpCode, $emailStatus));
    }

    private function pace(int $milliseconds): void
    {
        if ($milliseconds > 0) {
            usleep($milliseconds * 1000);
        }
    }

    private function sanitizeFailure(string $message, string $email): string
    {
        if ($email !== '') {
            $message = str_replace($email, '[email ocultado]', $message);
        }
        $message = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email ocultado]', $message) ?? $message;
        return mb_substr($message, 0, 1000);
    }

    private function positiveConfigurationInteger(string $name, int $default): int
    {
        $value = defined($name) ? constant($name) : $default;
        $integer = filter_var($value, FILTER_VALIDATE_INT);
        if ($integer === false || $integer < 1 || $integer > 60000) {
            throw new InvalidArgumentException("Configuração inválida para {$name}; use uma constante inteira entre 1 e 60000 em web/config.php.");
        }
        return $integer;
    }
}
