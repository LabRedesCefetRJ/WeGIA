<?php
require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'model' . DIRECTORY_SEPARATOR . 'ContribuicaoLogCollection.php';
require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'model' . DIRECTORY_SEPARATOR . 'ContribuicaoLog.php';
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'ApiCarneServiceInterface.php';
require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'PdfDownloadService.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'GatewayPagamentoDAO.php';
require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'ContribuicaoLogDAO.php';
require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'ConexaoDAO.php';
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'PaymentServiceException.php';

use setasign\Fpdi\Fpdi;

class PagarMeCarneService implements ApiCarneServiceInterface
{
    private PDO $pdo;
    private $contribuicaoLogCollection;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? ConexaoDAO::conectar();
    }

    public function validarClienteRenovacao(Socio $socio, float $amount): void
    {
        $name = trim((string) $socio->getFullName());
        $email = trim((string) $socio->getEmail());
        $document = preg_replace('/\D/', '', (string) $socio->getDocumento()) ?? '';
        $addressLine = implode(', ', array_filter([
            trim((string) $socio->getLogradouro()),
            trim((string) $socio->getNumeroEndereco()),
            trim((string) $socio->getBairro()),
        ], static fn (string $part): bool => $part !== ''));
        $zipCode = preg_replace('/\D/', '', (string) $socio->getCep()) ?? '';
        $documentValid = match (strlen($document)) {
            11 => self::validarCpf($document),
            14 => self::validarCnpj($document),
            default => false,
        };

        if (
            $name === ''
            || mb_strlen($name, 'UTF-8') > 64
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 64
            || !$documentValid
            || $addressLine === ''
            || strlen($zipCode) !== 8
            || trim((string) $socio->getCidade()) === ''
            || strlen(trim((string) $socio->getEstado())) !== 2
            || !is_finite($amount)
            || round($amount * 100) < 1
        ) {
            throw new InvalidArgumentException('Dados obrigatórios do cliente ou da parcela estão ausentes ou inválidos.');
        }
    }

    private static function validarCpf(string $cpf): bool
    {
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }
        for ($position = 9; $position < 11; $position++) {
            $sum = 0;
            for ($index = 0; $index < $position; $index++) {
                $sum += (int) $cpf[$index] * (($position + 1) - $index);
            }
            $digit = ($sum * 10) % 11;
            $digit = $digit === 10 ? 0 : $digit;
            if ((int) $cpf[$position] !== $digit) {
                return false;
            }
        }
        return true;
    }

    private static function validarCnpj(string $cnpj): bool
    {
        if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }
        for ($position = 12; $position < 14; $position++) {
            $weights = $position === 12
                ? [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]
                : [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
            $sum = 0;
            for ($index = 0; $index < $position; $index++) {
                $sum += (int) $cnpj[$index] * $weights[$index];
            }
            $remainder = $sum % 11;
            $digit = $remainder < 2 ? 0 : 11 - $remainder;
            if ((int) $cnpj[$position] !== $digit) {
                return false;
            }
        }
        return true;
    }

    /** Creates one order with a stable idempotency key for the renewal queue. */
    public function gerarParcela(ContribuicaoLog $contribuicao, string $idempotencyKey): array
    {
        $socio = $contribuicao->getSocio();
        $name = trim((string) $socio->getFullName());
        $email = trim((string) $socio->getEmail());
        $document = preg_replace('/\D/', '', (string) $socio->getDocumento()) ?? '';
        $documentType = match (strlen($document)) {
            11 => 'CPF',
            14 => 'CNPJ',
            default => '',
        };
        $addressParts = [
            trim((string) $socio->getLogradouro()),
            trim((string) $socio->getNumeroEndereco()),
            trim((string) $socio->getBairro()),
        ];
        $addressLine = implode(', ', array_filter($addressParts, static fn (string $part): bool => $part !== ''));
        $zipCode = preg_replace('/\D/', '', (string) $socio->getCep()) ?? '';
        $amount = (float) $contribuicao->getValor();

        $this->validarClienteRenovacao($socio, $amount);
        if (!preg_match('/^[A-Za-z0-9._:-]{1,64}$/', $idempotencyKey)) {
            throw new InvalidArgumentException('Chave de idempotência inválida.');
        }

        $gatewayId = (int) $contribuicao->getGatewayPagamento()->getId();
        $gatewayQuery = $this->pdo->prepare("SELECT endPoint, private_token FROM contribuicao_gatewayPagamento WHERE id=? AND status=1 AND LOWER(TRIM(plataforma))='pagarme'");
        $gatewayQuery->execute([$gatewayId]);
        $gateway = $gatewayQuery->fetch(PDO::FETCH_ASSOC);
        if (!$gateway || !filter_var($gateway['endPoint'], FILTER_VALIDATE_URL) || trim((string) $gateway['private_token']) === '') {
            throw new RuntimeException('Gateway Pagar.me ativo ou endpoint válido não encontrado.');
        }

        $amountInCents = (int) round($amount * 100);
        if ($amountInCents < 1) {
            throw new InvalidArgumentException('O valor da parcela deve corresponder a pelo menos R$ 0,01.');
        }

        $payload = [
            'items' => [[
                'amount' => $amountInCents,
                'description' => 'Donation',
                'quantity' => 1,
                'code' => (string) $contribuicao->getCodigo(),
            ]],
            'customer' => [
                'name' => $name,
                'email' => $email,
                'document_type' => $documentType,
                'document' => $document,
                'type' => $documentType === 'CNPJ' ? 'company' : 'individual',
                'address' => [
                    'line_1' => $addressLine,
                    'line_2' => trim((string) $socio->getComplemento()),
                    'zip_code' => $zipCode,
                    'city' => trim((string) $socio->getCidade()),
                    'state' => trim((string) $socio->getEstado()),
                    'country' => 'BR',
                ],
            ],
            'payments' => [[
                'payment_method' => 'boleto',
                'boleto' => [
                    'instructions' => $contribuicao->getAgradecimento(),
                    'document_number' => Util::gerarNumeroDocumento(16),
                    'due_at' => $contribuicao->getDataVencimento(),
                    'type' => 'DM',
                ],
            ]],
        ];

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $responseHeaders = [];
        $curl = curl_init((string) $gateway['endPoint']);
        if ($curl === false) {
            throw new RuntimeException('Não foi possível inicializar a conexão com o gateway.');
        }
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => [
                'Authorization: Basic ' . base64_encode($gateway['private_token'] . ':'),
                'Content-Type: application/json;charset=utf-8',
                'Idempotency-Key: ' . $idempotencyKey,
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HEADERFUNCTION => static function ($handle, string $headerLine) use (&$responseHeaders): int {
                $length = strlen($headerLine);
                if (str_contains($headerLine, ':')) {
                    [$name, $value] = explode(':', $headerLine, 2);
                    $responseHeaders[strtolower(trim($name))] = trim($value);
                }
                return $length;
            },
        ]);

        $response = curl_exec($curl);
        $curlError = curl_error($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($response === false) {
            throw new PaymentServiceException('Não foi possível gerar o carnê no momento.', 'Falha de transporte ao enviar parcela ao Pagar.me: ' . $curlError, 502);
        }

        $responseData = json_decode($response, true);
        if ($httpCode === 200 || $httpCode === 201) {
            if (!is_array($responseData)) {
                throw new PaymentServiceException('Resposta inválida do gateway.', 'O Pagar.me retornou JSON inválido após a requisição.', 502);
            }
            $orderId = $responseData['id'] ?? null;
            $pdfUrl = $responseData['charges'][0]['last_transaction']['pdf'] ?? null;
            if (!is_string($orderId) || $orderId === '') {
                throw new PaymentServiceException('Resposta incompleta do gateway.', 'A resposta de sucesso do Pagar.me não incluiu o ID do pedido.', 502);
            }
            return [
                'order_id' => $orderId,
                'pdf_url' => is_string($pdfUrl) && filter_var($pdfUrl, FILTER_VALIDATE_URL) ? $pdfUrl : null,
            ];
        }

        $apiMessage = is_array($responseData) ? ($responseData['message'] ?? ($responseData['errors'][0]['message'] ?? null)) : null;
        $details = "A API Pagar.me retornou HTTP {$httpCode}.";
        if (is_string($apiMessage) && $apiMessage !== '') {
            $details .= ' ' . $apiMessage;
        }
        $retryAfterHeader = $responseHeaders['retry-after'] ?? null;
        $retryAfter = is_string($retryAfterHeader) && ctype_digit($retryAfterHeader)
            ? (int) $retryAfterHeader
            : (is_string($retryAfterHeader) && strtotime($retryAfterHeader) !== false ? max(1, strtotime($retryAfterHeader) - time()) : null);
        throw new PaymentServiceException('Não foi possível gerar o carnê no momento.', $details, $httpCode > 0 ? $httpCode : 502, null, $retryAfter);
    }

    /** Persists the combined carnet PDF after all external orders have been recorded. */
    public function montarPdfRenovacao(ContribuicaoLogCollection $collection, array $pdfUrls): string
    {
        $items = iterator_to_array($collection);
        if ($items === [] || count($items) !== count($pdfUrls)) {
            throw new InvalidArgumentException('O carnê não possui PDFs para todas as parcelas.');
        }
        $this->contribuicaoLogCollection = $collection;
        $documento = Util::limpaCpf($items[0]->getSocio()->getDocumento());
        $configuredInterval = defined('WEGIA_CARNE_PAGARME_INTERVAL_MS')
            ? constant('WEGIA_CARNE_PAGARME_INTERVAL_MS')
            : 1000;
        $intervalMilliseconds = filter_var($configuredInterval, FILTER_VALIDATE_INT);
        if ($intervalMilliseconds === false || $intervalMilliseconds < 1 || $intervalMilliseconds > 60000) {
            throw new InvalidArgumentException('WEGIA_CARNE_PAGARME_INTERVAL_MS deve ser uma constante inteira entre 1 e 60000.');
        }
        $arquivos = $this->salvarTemp($pdfUrls, $intervalMilliseconds);
        try {
            $path = $this->guardarSegundaVia($arquivos, $documento, end($items));
            if ($path === '') {
                throw new RuntimeException('Não foi possível persistir o PDF consolidado do carnê.');
            }
            return $path;
        } finally {
            $this->removerTemp($arquivos);
        }
    }

    public function gerarCarne(ContribuicaoLogCollection $contribuicaoLogCollection)
    {
        //definir constantes que serão usadas em todas as parcelas

        $cpfSemMascara = Util::limpaCpf($contribuicaoLogCollection->getIterator()->current()->getSocio()->getDocumento()); //Ignorar erro do VSCode para método não definida em ->current() caso esteja utilizando intelephense

        //Tipo do boleto
        $type = 'DM';

        //Validar regras

        //Buscar Url da API e token no BD
        try {
            $this->contribuicaoLogCollection = $contribuicaoLogCollection;

            $gatewayPagamentoDao = new GatewayPagamentoDAO();
            $gatewayId = $contribuicaoLogCollection->getIterator()->current()->getGatewayPagamento()->getId();
            $gatewayPagamento = $gatewayPagamentoDao->buscarPorId($gatewayId);

            //Configurar cabeçalho da requisição
            $headers = [
                'Authorization: Basic ' . base64_encode($gatewayPagamento['private_token'] . ':'),
                'Content-Type: application/json;charset=utf-8',
            ];

            //Montar array de parcelas
            $parcelas = [];

            foreach ($contribuicaoLogCollection as $contribuicaoLog) {
                //gerar um número para o documento
                $numeroDocumento = Util::gerarNumeroDocumento(16);
                $boleto = [
                    "items" => [
                        [
                            "amount" => $contribuicaoLog->getValor() * 100,
                            "description" => "Donation",
                            "quantity" => 1,
                            "code" => $contribuicaoLog->getCodigo()
                        ]
                    ],
                    "customer" => [
                        "name" => $contribuicaoLog->getSocio()->getFullName(),
                        "email" => $contribuicaoLog->getSocio()->getEmail(),
                        "document_type" => "CPF",
                        "document" => $cpfSemMascara,
                        "type" => "Individual",
                        "address" => [
                            "line_1" => $contribuicaoLog->getSocio()->getLogradouro() . ", n°" . $contribuicaoLog->getSocio()->getNumeroEndereco() . ", " . $contribuicaoLog->getSocio()->getBairro(),
                            "line_2" => $contribuicaoLog->getSocio()->getComplemento(),
                            "zip_code" => $contribuicaoLog->getSocio()->getCep(),
                            "city" => $contribuicaoLog->getSocio()->getCidade(),
                            "state" => $contribuicaoLog->getSocio()->getEstado(),
                            "country" => "BR"
                        ],
                    ],
                    "payments" => [
                        [
                            "payment_method" => "boleto",
                            "boleto" => [
                                "instructions" => $contribuicaoLog->getAgradecimento(),
                                "document_number" => $numeroDocumento,
                                "due_at" => $contribuicaoLog->getDataVencimento(),
                                "type" => $type
                            ]
                        ]
                    ]
                ];

                // Transformar o boleto em JSON e inserir no array de parcelas
                $parcelas[] = json_encode($boleto);
            }

            //Implementar requisição para API
            $pdf_links = [];
            $codigosAPI = [];

            // Iniciar a requisição cURL
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $gatewayPagamento['endPoint']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

            foreach ($parcelas as $boleto_json) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $boleto_json);

                // Executar a requisição cURL
                $response = curl_exec($ch);

                // Verifica por erros no cURL
                if (curl_errno($ch)) {
                    $curlError = curl_error($ch);
                    curl_close($ch);
                    throw new PaymentServiceException(
                        'Não foi possível gerar o carnê no momento. Tente novamente mais tarde.',
                        'Erro cURL ao gerar carnê na API Pagar.me: ' . $curlError,
                        502
                    );
                }

                // Obtém o código de status HTTP
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

                // Fecha a conexão cURL
                curl_close($ch);

                // Verifica o código de status HTTP
                if ($httpCode === 200 || $httpCode === 201) {
                    $responseData = json_decode($response, true);
                    if (!is_array($responseData)) {
                        throw new PaymentServiceException(
                            'Não foi possível gerar o carnê no momento. Tente novamente mais tarde.',
                            "A API Pagar.me retornou JSON inválido (HTTP {$httpCode}).",
                            502
                        );
                    }

                    $orderId = $responseData['id'] ?? null;
                    $pdfUrl = $responseData['charges'][0]['last_transaction']['pdf'] ?? null;
                    if (!is_string($orderId) || $orderId === '' || !is_string($pdfUrl) || !filter_var($pdfUrl, FILTER_VALIDATE_URL)) {
                        $apiMessage = $responseData['message'] ?? ($responseData['errors'][0]['message'] ?? null);
                        $details = "A API Pagar.me não retornou os dados esperados do carnê (HTTP {$httpCode}).";
                        if (is_string($orderId) && $orderId !== '') {
                            $details .= " Pedido: {$orderId}.";
                        }
                        if (is_string($apiMessage) && $apiMessage !== '') {
                            $details .= ' Resposta da API: ' . $apiMessage;
                        }

                        throw new PaymentServiceException(
                            'Não foi possível gerar o carnê no momento. Tente novamente mais tarde.',
                            $details,
                            502
                        );
                    }

                    $pdf_links[] = $pdfUrl;
                    $codigosAPI[] = $orderId;
                } else {
                    $responseData = json_decode($response, true);
                    $apiMessage = is_array($responseData)
                        ? ($responseData['message'] ?? ($responseData['errors'][0]['message'] ?? null))
                        : null;
                    $details = "A API Pagar.me retornou o código de status HTTP {$httpCode}.";
                    if (is_string($apiMessage) && $apiMessage !== '') {
                        $details .= ' Resposta da API: ' . $apiMessage;
                    }
                    throw new PaymentServiceException(
                        'Não foi possível gerar o carnê no momento. Tente novamente mais tarde.',
                        $details,
                        $httpCode
                    );
                }
            }

            //Pega os códigos retornados pela API e atribui na propriedade codigo das contribuicoes de contribuicaoLogCollection
            foreach ($contribuicaoLogCollection as $index => $contribuicaoLog) {
                $contribuicaoLog->setCodigo($codigosAPI[$index]);
            }

            $arquivos = $this->salvarTemp($pdf_links);

            //guardar segunda via
            $logArray = $contribuicaoLogCollection->getIterator()->getArrayCopy();
            $ultimaParcela = end($logArray);
            $caminho = $this->guardarSegundaVia($arquivos, $cpfSemMascara, $ultimaParcela);
            $this->removerTemp($arquivos);

            if (!$caminho || empty($caminho)) {
                return false;
            }

            //Retorna o link e a coleção de contribuições
            return ['link' => $caminho, 'contribuicoes' => $contribuicaoLogCollection];
        } catch (Throwable $e) {
            if ($e instanceof PaymentServiceException) {
                throw $e;
            }

            throw new PaymentServiceException(
                'Não foi possível gerar o carnê no momento. Tente novamente mais tarde.',
                'Falha inesperada ao gerar carnê na API Pagar.me: ' . $e->getMessage(),
                502,
                $e
            );
        }
    }

    public function salvarTemp($pdf_links, int $intervalMilliseconds = 0)
    {
        $tempRoot = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR);
        if ($tempRoot === '' || !is_dir($tempRoot) || !is_writable($tempRoot)) {
            throw new PaymentServiceException(
                'Não foi possível concluir a geração do carnê no momento.',
                'O diretório temporário do sistema não existe ou não permite gravação.',
                500
            );
        }

        $saveDirTemp = $tempRoot . DIRECTORY_SEPARATOR . 'wegia-carne-' . bin2hex(random_bytes(8));
        if (!@mkdir($saveDirTemp, 0700) || !is_dir($saveDirTemp)) {
            throw new PaymentServiceException(
                'Não foi possível concluir a geração do carnê no momento.',
                'Não foi possível criar um diretório temporário para os PDFs do carnê.',
                500
            );
        }

        $arquivos = [];
        try {
            foreach ($pdf_links as $indice => $url) {
                if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
                    throw new PaymentServiceException(
                        'Não foi possível concluir a geração do carnê no momento.',
                        'A API Pagar.me não retornou uma URL válida para o PDF do carnê.',
                        502
                    );
                }

                $path = parse_url($url, PHP_URL_PATH) ?: '';
                $fileBase = basename($path);
                if (strtolower($fileBase) === 'pdf') {
                    $fileBase = basename(dirname($path));
                }
                $fileBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', $fileBase);
                if ($fileBase === '' || $fileBase === '.' || $fileBase === '..') {
                    $fileBase = 'carne_' . $indice;
                }

                $savePath = $saveDirTemp . DIRECTORY_SEPARATOR . $indice . '_' . $fileBase . '.pdf';
                $fileContent = PdfDownloadService::baixarConteudo($url, 'carnê');
                $bytesWritten = @file_put_contents($savePath, $fileContent, LOCK_EX);
                if ($bytesWritten !== strlen($fileContent)) {
                    @unlink($savePath);
                    throw new PaymentServiceException(
                        'Não foi possível concluir a geração do carnê no momento.',
                        'Não foi possível gravar integralmente um PDF temporário do carnê.',
                        500
                    );
                }
                $arquivos[] = $savePath;
                if ($intervalMilliseconds > 0 && $indice < count($pdf_links) - 1) {
                    usleep($intervalMilliseconds * 1000);
                }
            }

            return $arquivos;
        } catch (Throwable $e) {
            foreach ($arquivos as $arquivo) {
                if (is_file($arquivo)) {
                    @unlink($arquivo);
                }
            }
            @rmdir($saveDirTemp);
            throw $e;
        }
    }

    public function removerTemp(array $arquivos = [])
    {
        $directories = [];
        foreach ($arquivos as $arquivo) {
            if (is_string($arquivo) && is_file($arquivo)) {
                unlink($arquivo);
                $directories[dirname($arquivo)] = true;
            }
        }
        foreach (array_keys($directories) as $directory) {
            @rmdir($directory);
        }
        return true;
    }

    public function guardarSegundaVia($arquivos, $cpfSemMascara, $ultimaParcela)
    {
        $pdf = new Fpdi();

        // Itera sobre cada arquivo PDF
        foreach ($arquivos as $file) {
            $pageCount = $pdf->setSourceFile($file);
            // Itera sobre cada página do PDF atual
            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $templateId = $pdf->importPage($pageNo);
                $size = $pdf->getTemplateSize($templateId);

                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($templateId);
            }
        }


        $numeroAleatorio = str_replace('_', '-', $ultimaParcela->getCodigo());
        $ultimaDataVencimento = $ultimaParcela->getDataVencimento();
        $ultimaDataVencimento = str_replace('-', '', $ultimaDataVencimento);
        $caminhoArquivo = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'pdfs' . DIRECTORY_SEPARATOR . $numeroAleatorio . '_' . $cpfSemMascara . '_' . $ultimaDataVencimento . '_' . $ultimaParcela->getValor() . '.pdf';

        // Salva o arquivo PDF unido
        $pdf->Output('F', $caminhoArquivo);

        $pdfContent = file_get_contents($caminhoArquivo);
        if ($pdfContent !== false) {
            $contribuicaoLogDao = new ContribuicaoLogDAO($this->pdo);
            $idDocumento = $contribuicaoLogDao->salvarDocumentoPdf($pdfContent, 'pdf');

            foreach ($arquivos as $arquivo) {
                if (is_file($arquivo)) {
                    unlink($arquivo);
                }
            }

            // O carnê é um PDF único com todas as parcelas, portanto todas as parcelas do mesmo processo compartilham o mesmo documento.
            if ($this->contribuicaoLogCollection instanceof ContribuicaoLogCollection) {
                foreach ($this->contribuicaoLogCollection as $contribuicaoLog) {
                    if ($contribuicaoLog instanceof ContribuicaoLog) {
                        $contribuicaoLogDao->vincularDocumento((int) $contribuicaoLog->getId(), $idDocumento);
                    }
                }
            }
        } else {
            throw new RuntimeException('Não foi possível ler o PDF consolidado do carnê.');
        }

        return 'pdfs/' . $numeroAleatorio . '_' . $cpfSemMascara . '_' . $ultimaDataVencimento . '_' . $ultimaParcela->getValor() . '.pdf';
    }
}
