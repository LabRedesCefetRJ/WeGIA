<?php
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if (session_status() === PHP_SESSION_NONE)
    iniciarSessaoWeb();
//requisições necessárias
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'RecorrenciaDAO.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'SocioDAO.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'MeioPagamentoDAO.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'RegraPagamentoDAO.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'GatewayPagamentoDAO.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'ConexaoDAO.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'model' . DIRECTORY_SEPARATOR . 'Recorrencia.php';
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Csrf.php';
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'service' . DIRECTORY_SEPARATOR . 'CaptchaGoogleService.php';

class RecorrenciaController
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        isset($pdo) ? $this->pdo = $pdo : $this->pdo = ConexaoDAO::conectar();
    }

    /**
     * Cria um objeto do tipo ContribuicaoLog, chama o serviço de cartão de crédito recorrente registrado no banco de dados
     * e insere a operação na tabela de contribuicao_log caso o serviço seja executado com sucesso.
     */
    public function criarAssinatura() 
    {
        $valor = filter_input(INPUT_POST, 'valor', FILTER_VALIDATE_FLOAT);
        $documento = filter_input(INPUT_POST, 'documento_socio');
        $formaPagamento = 'Recorrencia';

        try {
            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado não é válido.', 412);
          
            //captcha
            if (!isset($_SESSION['usuario'])) {
                $captchaGoogle = new CaptchaGoogleService();
                if (!$captchaGoogle->validate($documento))
                    throw new InvalidArgumentException('O token do captcha não é válido.', 412);
            }

            $this->pdo->beginTransaction();

            // Buscar sócio
            $socioDao = new SocioDAO($this->pdo);
            $socio = $socioDao->buscarPorDocumento($documento);

            if (is_null($socio)) {
                throw new Exception('Sócio não encontrado', 400);
            }

            // Sem e-mail cadastrado: usa o do formulário só pra este pagamento.
            $socio = Util::aplicarEmailEnvio($socio);

            // Buscar meio de pagamento
            $meioPagamentoDao = new MeioPagamentoDAO();
            $meioPagamento = $meioPagamentoDao->buscarPorNome($formaPagamento);

            if (is_null($meioPagamento)) {
                throw new Exception('Meio de pagamento não encontrado', 400);
            }

            // Verificar se o meio de pagamento está ativo
            if (!$meioPagamento->getStatus()) {
                throw new Exception('Meio de pagamento indisponível', 400);
            }

            // Verificar regras de pagamento
            $regraPagamentoDao = new RegraPagamentoDAO();
            $conjuntoRegrasPagamento = $regraPagamentoDao->buscaConjuntoRegrasPagamentoPorIdMeioPagamento(
                $meioPagamento->getId()
            );

            Util::verificarRegras($valor, $conjuntoRegrasPagamento);

            // Buscar gateway de pagamento
            $gatewayPagamentoDao = new GatewayPagamentoDAO();
            $gatewayPagamentoArray = $gatewayPagamentoDao->buscarPorId($meioPagamento->getGatewayId());

            if (!$gatewayPagamentoArray) {
                throw new Exception('Gateway de pagamento não encontrado', 400);
            }

            $gatewayPagamento = new GatewayPagamento(
                $gatewayPagamentoArray['plataforma'],
                $gatewayPagamentoArray['endPoint'],
                $gatewayPagamentoArray['private_token'],
                $gatewayPagamentoArray['public_token'],
                $gatewayPagamentoArray['status']
            );
            $gatewayPagamento->setId($meioPagamento->getGatewayId());

            // Carregar serviço de pagamento
            $requisicaoServico = '../service/' . $gatewayPagamento->getNome() . $formaPagamento . 'Service.php';

            if (!file_exists($requisicaoServico)) {
                throw new Exception('Serviço de pagamento não encontrado', 400);
            }

            require_once $requisicaoServico;

            $classeService = $gatewayPagamento->getNome() . $formaPagamento . 'Service';

            if (!class_exists($classeService)) {
                throw new Exception('Classe do serviço não encontrada', 400);
            }

            $servicoPagamento = new $classeService();

            //começar a alterar daqui para baixo
            $contribuicaoLog = new ContribuicaoLog();

            //Criar registro de recorrência
            require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'RecorrenciaDAO.php';
            $recorrenciaDao = new RecorrenciaDAO($this->pdo);
            $recorrencia = new Recorrencia($recorrenciaDao);
            $recorrencia
                ->setValor($valor)
                ->setCodigo($contribuicaoLog->gerarCodigo())
                ->setInicio(new DateTime('now'))
                ->setSocio($socio)
                ->setGatewayPagamento($gatewayPagamento)
                ->setStatus(true);

            $recorrencia->create();

            // Criar assinatura
            $resultadoAssinatura = $servicoPagamento->criarAssinatura($recorrencia);

            if (empty($resultadoAssinatura['transacao_id'])) {
                throw new Exception('Falha ao criar assinatura', 500);
            }

            $codigoAssinatura = $resultadoAssinatura['transacao_id'];
            $statusAssinatura = $resultadoAssinatura['status'] ?? 'em_analise';

            // Atualizar registro com código da assinatura
            $recorrenciaDao->alterarCodigoPorId($codigoAssinatura, $this->pdo->lastInsertId());

            // Registrar log do sócio
            $mensagem = 'Assinatura mensal criada - ID:' . htmlspecialchars($codigoAssinatura) . ' - status: ' . $statusAssinatura;
            $socioDao->registrarLog($socio, $mensagem, Util::getUserIp(), Util::getUserAgent());
            $socioDao->atualizarModalidadeContribuicao($documento, 'mensal', 'cartao');

            $this->pdo->commit();

            // 'em_analise': o gateway ainda não autorizou a assinatura de fato —
            // não afirmar que já está criada/cobrando (ver ContribuicaoLogController).
            $diaCobranca = date('d');
            echo json_encode([
                'sucesso' => true,
                'status' => $statusAssinatura,
                'mensagem' => $statusAssinatura === 'aprovado'
                    ? "Assinatura criada com sucesso! Cobranças mensais no dia $diaCobranca."
                    : 'Assinatura em análise pelo gateway de pagamento. Você receberá a confirmação por e-mail em breve.',
                'assinatura_id' => htmlspecialchars($codigoAssinatura)
            ]);
        } catch (Exception $e) {
            if ($this->pdo->inTransaction())
                $this->pdo->rollBack();

            Util::tratarException($e);
        }
    }
}
