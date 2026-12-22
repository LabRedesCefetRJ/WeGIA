<?php
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if (session_status() === PHP_SESSION_NONE)
    iniciarSessaoWeb();
//Requisições necessárias
require_once '../model/ContribuicaoLog.php';
require_once '../dao/ContribuicaoLogDAO.php';
require_once '../model/Socio.php';
require_once '../dao/SocioDAO.php';
require_once '../dao/MeioPagamentoDAO.php';
require_once '../dao/GatewayPagamentoDAO.php';
require_once '../dao/RegraPagamentoDAO.php';
require_once '../model/GatewayPagamento.php';
require_once '../model/ContribuicaoLogCollection.php';
require_once '../model/StatusPagamento.php';
require_once '../../../config.php';
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Csrf.php';
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'service' . DIRECTORY_SEPARATOR . 'CaptchaGoogleService.php';
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'controle' . DIRECTORY_SEPARATOR . 'EmailControle.php';

class ContribuicaoLogController
{

    private $pdo;

    public function __construct()
    {
        $this->pdo = ConexaoDAO::conectar(); //Considerar implementar injeção de dependência caso a aplicação precise de mais flexibilidade
    }

    /**
     * Cria um objeto do tipo ContribuicaoLog, chama o serviço de boleto registrado no banco de dados
     * e insere a operação na tabela de contribuicao_log caso o serviço seja executado com sucesso.
     */
    public function criarBoleto(bool $porEmail = true) //Talvez seja melhor separar em: criarBoleto, criarCarne e criarPix
    {
        $valor = filter_input(INPUT_POST, 'valor');
        $documento = filter_input(INPUT_POST, 'documento_socio');
        $formaPagamento = 'Boleto';

        //Verificar se existe um sócio que possua de fato o documento
        try {
            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado não é válido.', 412);
          
            //captcha
            if (!isset($_SESSION['usuario'])) {
                $captchaGoogle = new CaptchaGoogleService();
                if (!$captchaGoogle->validate($documento))
                    throw new InvalidArgumentException('O token do captcha não é válido.', 412);
            }

            $socioDao = new SocioDAO($this->pdo);
            $socio = $socioDao->buscarPorDocumento($documento);

            if (is_null($socio)) {
                echo json_encode(['erro' => 'Sócio não encontrado']);
                exit();
            }

            // Sem e-mail cadastrado: usa o do formulário só pra este pagamento.
            $socio = Util::aplicarEmailEnvio($socio);

            // Rota pública: o link só é entregue por e-mail. Confere antes de
            // emitir a cobrança no gateway, pra não criar um pagamento que o
            // sócio nunca vai receber.
            if ($porEmail && ($motivo = Util::motivoImpedimentoEnvioLink($socio, $this->pdo)) !== null)
                throw new LogicException($motivo, 422);

            $meioPagamentoDao = new MeioPagamentoDAO();
            $meioPagamento = $meioPagamentoDao->buscarPorNome($formaPagamento);

            if (is_null($meioPagamento)) {
                echo json_encode(['erro' => 'Meio de pagamento não encontrado']);
                exit();
            }

            //Verificar regras
            $regraPagamentoDao = new RegraPagamentoDAO();
            $conjuntoRegrasPagamento = $regraPagamentoDao->buscaConjuntoRegrasPagamentoPorIdMeioPagamento($meioPagamento->getId());

            Util::verificarRegras($valor, $conjuntoRegrasPagamento);

            //Procura pelo serviço de pagamento através do id do gateway de pagamento
            $gatewayPagamentoDao = new GatewayPagamentoDAO();
            $gatewayPagamentoArray = $gatewayPagamentoDao->buscarPorId($meioPagamento->getGatewayId());

            if (!$gatewayPagamentoArray || count($gatewayPagamentoArray) < 1) {
                echo json_encode(['erro' => 'Gateway de pagamento não encontrado']);
                exit();
            }

            $gatewayPagamento = new GatewayPagamento($gatewayPagamentoArray['plataforma'], $gatewayPagamentoArray['endPoint'], $gatewayPagamentoArray['private_token'], $gatewayPagamentoArray['public_token'], $gatewayPagamentoArray['status']);
            $gatewayPagamento->setId($meioPagamento->getGatewayId());

            //Requisição dinâmica e instanciação da classe com base no nome do gateway de pagamento
            $requisicaoServico = '../service/' . $gatewayPagamento->getNome() . $formaPagamento . 'Service' . '.php';

            if (!file_exists($requisicaoServico)) {
                echo json_encode(['erro' => 'Arquivo não encontrado']);
                exit();
            }

            require_once $requisicaoServico;

            $classeService = $gatewayPagamento->getNome() . $formaPagamento . 'Service';

            if (!class_exists($classeService)) {
                echo json_encode(['erro' => 'Classe não encontrada']);
                exit();
            }

            $servicoPagamento = new $classeService($this->pdo);

            //Verificar qual fuso horário será utilizado posteriormente

            if (isset($_POST['dia']) && !empty($_POST['dia'])) {
                require_once '../../permissao/permissao.php';
                permissao($_SESSION['id_pessoa'], 4);

                $dataGeracao = date('Y-m-d');
                $dataVencimento = $_POST['dia'];
            } else {
                $dataGeracao = date('Y-m-d');
                $dataVencimento = date_modify(new DateTime(), '+7 day')->format('Y-m-d');
            }

            $contribuicaoLog = new ContribuicaoLog();
            $contribuicaoLog
                ->setValor($valor)
                ->setCodigo($contribuicaoLog->gerarCodigo())
                ->setDataGeracao($dataGeracao)
                ->setDataVencimento($dataVencimento)
                ->setSocio($socio)
                ->setGatewayPagamento($gatewayPagamento)
                ->setMeioPagamento($meioPagamento);

            /*Controle de transação para que o log só seja registrado
            caso o serviço de pagamento tenha sido executado*/
            $this->pdo->beginTransaction();
            $contribuicaoLogDao = new ContribuicaoLogDAO($this->pdo);
            $contribuicaoLog = $contribuicaoLogDao->criar($contribuicaoLog);

            //Adicionar mensagem de agradecimento
            $agradecimento = $contribuicaoLogDao->getAgradecimento();
            $contribuicaoLog->setAgradecimento($agradecimento);

            //Registrar na tabela de socio_log
            $mensagem = "Boleto gerado recentemente";
            $socioDao->registrarLog($contribuicaoLog->getSocio(), $mensagem, Util::getUserIp(), Util::getUserAgent());

            $codigoApi = $servicoPagamento->gerarBoleto($contribuicaoLog, $porEmail);

            //Chamada do método de serviço de pagamento requisitado
            if (!$codigoApi) {
                $this->pdo->rollBack();
            } else {
                $contribuicaoLogDao->alterarCodigoPorId($codigoApi, $contribuicaoLog->getId());
                if ($porEmail) {
                    $socioDao->atualizarModalidadeContribuicao($documento, 'casual', 'boleto');
                } elseif (($_POST['tipoGeracao'] ?? null) === '0' && filter_var($_POST['atualizarTipoSocio'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    $socioDao->atualizarModalidadeContribuicao($documento, 'casual', 'boleto');
                }
                $this->pdo->commit();
            }
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    /**
     * Ponto de entrada da rota privada: mesma geração de boleto de
     * criarBoleto(), usada pela ferramenta de geração da equipe
     * (socio/sistema/psocio_geracao.php) — mostra o link direto na
     * resposta em vez de mandar por email.
     */
    public function criarBoletoInterno()
    {
        $this->criarBoleto(false);
    }

    /**
     * Cria um objeto do tipo ContribuicaoLog, chama o serviço de carne registrado no banco de dados
     * e insere a operação na tabela de contribuicao_log caso o serviço seja executado com sucesso.
     */
    public function criarCarne(bool $porEmail = true)
    {
        $valor = filter_input(INPUT_POST, 'valor', FILTER_VALIDATE_FLOAT);
        $documento = filter_input(INPUT_POST, 'documento_socio');
        $qtdParcelas = filter_input(INPUT_POST, 'parcelas', FILTER_VALIDATE_INT);
        $diaVencimento = filter_input(INPUT_POST, 'dia', FILTER_VALIDATE_INT);
        $formaPagamento = 'Carne';

        //Verificar se existe um sócio que possua de fato o documento
        try {
            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado não é válido.', 412);
          
            //captcha
            if (!isset($_SESSION['usuario'])) {
                $captchaGoogle = new CaptchaGoogleService();
                if (!$captchaGoogle->validate($documento))
                    throw new InvalidArgumentException('O token do captcha não é válido.', 412);
            }

            $socioDao = new SocioDAO($this->pdo);
            $socio = $socioDao->buscarPorDocumento($documento);

            if (is_null($socio)) {
                echo json_encode(['erro' => 'Sócio não encontrado']);
                exit();
            }

            // Sem e-mail cadastrado: usa o do formulário só pra este pagamento.
            $socio = Util::aplicarEmailEnvio($socio);

            // Rota pública: o link só é entregue por e-mail. Confere antes de
            // emitir a cobrança no gateway, pra não criar um pagamento que o
            // sócio nunca vai receber.
            if ($porEmail && ($motivo = Util::motivoImpedimentoEnvioLink($socio, $this->pdo)) !== null)
                throw new LogicException($motivo, 422);

            $meioPagamentoDao = new MeioPagamentoDAO();
            $meioPagamento = $meioPagamentoDao->buscarPorNome($formaPagamento);

            if (is_null($meioPagamento)) {
                echo json_encode(['erro' => 'Meio de pagamento não encontrado']);
                exit();
            }

            //Verificar regras
            $regraPagamentoDao = new RegraPagamentoDAO();
            $conjuntoRegrasPagamento = $regraPagamentoDao->buscaConjuntoRegrasPagamentoPorIdMeioPagamento($meioPagamento->getId());

            Util::verificarRegras($valor, $conjuntoRegrasPagamento);

            //Procura pelo serviço de pagamento através do id do gateway de pagamento
            $gatewayPagamentoDao = new GatewayPagamentoDAO();
            $gatewayPagamentoArray = $gatewayPagamentoDao->buscarPorId($meioPagamento->getGatewayId());

            if (!$gatewayPagamentoArray || count($gatewayPagamentoArray) < 1) {
                echo json_encode(['erro' => 'Gateway de pagamento não encontrado']);
                exit();
            }

            $gatewayPagamento = new GatewayPagamento($gatewayPagamentoArray['plataforma'], $gatewayPagamentoArray['endPoint'], $gatewayPagamentoArray['private_token'], $gatewayPagamentoArray['public_token'], $gatewayPagamentoArray['status']);
            $gatewayPagamento->setId($meioPagamento->getGatewayId());

            //Requisição dinâmica e instanciação da classe com base no nome do gateway de pagamento
            $requisicaoServico = '../service/' . $gatewayPagamento->getNome() . $formaPagamento . 'Service' . '.php';

            if (!file_exists($requisicaoServico)) {
                echo json_encode(['erro' => 'Arquivo não encontrado']);
                exit();
            }

            require_once $requisicaoServico;

            $classeService = $gatewayPagamento->getNome() . $formaPagamento . 'Service';

            if (!class_exists($classeService)) {
                echo json_encode(['erro' => 'Classe não encontrada']);
                exit();
            }

            $servicoPagamento = new $classeService($this->pdo);

            /*Controle de transação para que o log só seja registrado
            caso o serviço de pagamento tenha sido executado*/
            $this->pdo->beginTransaction();

            $contribuicaoLogDao = new ContribuicaoLogDAO($this->pdo);

            //Adicionar mensagem de agradecimento
            $agradecimento = $contribuicaoLogDao->getAgradecimento();

            //Criar coleção de contribuições
            $contribuicaoLogCollection = new ContribuicaoLogCollection();

            if (!$qtdParcelas || $qtdParcelas < 2) {
                //implementar mensagem de erro
                echo json_encode(['erro' => 'O mínimo de parcelas deve ser 2']);
                exit();
            }

            // Pegar a data atual
            $dataAtual = new DateTime();

            if (isset($_POST['tipoGeracao']) && !empty($_POST['tipoGeracao'])) {
                //verificar autenticação do funcionário
                require_once '../../permissao/permissao.php';

                iniciarSessaoWeb();
                permissao($_SESSION['id_pessoa'], 4);

                //escolher qual ação tomar
                $tipoGeracao = $_POST['tipoGeracao'];

                //chamar funções
                require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';

                $datasVencimento;

                $diaVencimento = ($_POST['dia']);

                $qtd_p = intval($_POST['parcelas']);

                switch ($tipoGeracao) {
                    case '1':
                        $datasVencimento = Util::mensalidadeInterna(1, $qtd_p, $diaVencimento);
                        break;
                    case '2':
                        $datasVencimento = Util::mensalidadeInterna(2, $qtd_p, $diaVencimento);
                        break;
                    case '3':
                        $datasVencimento = Util::mensalidadeInterna(3, $qtd_p, $diaVencimento);
                        break;
                    case '6':
                        $datasVencimento = Util::mensalidadeInterna(6, $qtd_p, $diaVencimento);
                        break;
                    default:
                        echo json_encode(['erro' => 'O tipo de geração é inválido.']);
                        exit();
                }

                foreach ($datasVencimento as $dataVencimento) {
                    $contribuicaoLog = new ContribuicaoLog();
                    $contribuicaoLog
                        ->setValor($valor)
                        ->setCodigo($contribuicaoLog->gerarCodigo())
                        ->setDataGeracao($dataAtual->format('Y-m-d'))
                        ->setDataVencimento($dataVencimento)
                        ->setSocio($socio)
                        ->setGatewayPagamento($gatewayPagamento)
                        ->setMeioPagamento($meioPagamento)
                        ->setAgradecimento($agradecimento);

                    //inserir na collection o resultado do método criar de contribuicaoDao 
                    $contribuicaoLog = $contribuicaoLogDao->criar($contribuicaoLog);

                    $contribuicaoLogCollection->add($contribuicaoLog);
                }
            } else {

                $diasPermitidos = [1, 5, 10, 15, 20, 25];

                if (!in_array($diaVencimento, $diasPermitidos)) {
                    http_response_code(400);
                    echo json_encode(['erro' => 'Dia de vencimento inválido']);
                    exit();
                }

                // Verificar se o dia informado já passou neste mês
                if ($diaVencimento <= $dataAtual->format('d')) {
                    // Se o dia informado já passou, começar a partir do próximo mês
                    $dataGeracao = $dataAtual->format('Y-m-d');
                    $dataAtual->modify('first day of next month');
                } else {
                    $dataGeracao = $dataAtual->format('Y-m-d');
                }

                for ($i = 0; $i < $qtdParcelas; $i++) {
                    // Clonar a data atual para evitar modificar o objeto original
                    $dataVencimento = clone $dataAtual;

                    // Adicionar os meses de acordo com o índice da parcela
                    $dataVencimento->modify("+{$i} month");

                    // Definir o dia do vencimento para o dia informado
                    $dataVencimento->setDate($dataVencimento->format('Y'), $dataVencimento->format('m'), $diaVencimento);

                    // Ajustar a data caso o mês não tenha o dia informado (por exemplo, 30 de fevereiro)
                    if ($dataVencimento->format('d') != $diaVencimento) {
                        $dataVencimento->modify('last day of previous month');
                    }

                    $contribuicaoLog = new ContribuicaoLog();
                    $contribuicaoLog
                        ->setValor($valor)
                        ->setCodigo($contribuicaoLog->gerarCodigo())
                        ->setDataGeracao($dataGeracao)
                        ->setDataVencimento($dataVencimento->format('Y-m-d'))
                        ->setSocio($socio)
                        ->setGatewayPagamento($gatewayPagamento)
                        ->setMeioPagamento($meioPagamento)
                        ->setAgradecimento($agradecimento);

                    //inserir na collection o resultado do método criar de contribuicaoDao 
                    $contribuicaoLog = $contribuicaoLogDao->criar($contribuicaoLog);

                    $contribuicaoLogCollection->add($contribuicaoLog);
                }
            }

            //Registrar na tabela de socio_log
            $mensagem = "Carnê gerado recentemente";
            $socioDao->registrarLog($contribuicaoLog->getSocio(), $mensagem, Util::getUserIp(), Util::getUserAgent());

            //Chamada do método de serviço de pagamento requisitado

            //Método deverá retornar o caminho do carne e um array de contribuicões log
            $resultado = $servicoPagamento->gerarCarne($contribuicaoLogCollection);
            if (!$resultado || empty($resultado)) {
                $this->pdo->rollBack();
            } else {
                //loop foreach para alterar o código no banco de dados das respectivas contribuições recebidas
                foreach ($resultado['contribuicoes'] as $contribuicao) {
                    $contribuicaoLogDao->alterarCodigoPorId($contribuicao->getCodigo(), $contribuicao->getId());
                }

                $modalidadeGerada = $porEmail ? 'mensal' : match ((string) ($_POST['tipoGeracao'] ?? '')) {
                    '1' => 'mensal',
                    '2' => 'bimestral',
                    '3' => 'trimestral',
                    '6' => 'semestral',
                    default => null,
                };
                if ($modalidadeGerada !== null && ($porEmail || filter_var($_POST['atualizarTipoSocio'] ?? false, FILTER_VALIDATE_BOOLEAN))) {
                    $socioDao->atualizarModalidadeContribuicao($documento, $modalidadeGerada, 'boleto');
                }

                $this->pdo->commit();

                $primeiraContribuicao = $resultado['contribuicoes']->getIterator()->current();
                $uuidPrimeiraContribuicao = $primeiraContribuicao instanceof ContribuicaoLog
                    ? $primeiraContribuicao->getUuid()
                    : null;
                $linkPdf = $uuidPrimeiraContribuicao !== null
                    ? WWW . 'html/contribuicao/controller/control.php?nomeClasse=ContribuicaoLogController&metodo=downloadPdfPorId&id=' . rawurlencode($uuidPrimeiraContribuicao)
                    : WWW . 'html/contribuicao/' . $resultado['link'];

                $respostaGeracao = $porEmail
                    ? Util::responderLinkGerado($linkPdf, $socio, 'carnê', $this->pdo)
                    : ['link' => $linkPdf];

                if (array_key_exists('auto_renovation', $_POST) && ($porEmail || in_array((string) ($_POST['tipoGeracao'] ?? ''), ['1', '2', '3', '6'], true))) {
                    try {
                        $autoRenovation = filter_var($_POST['auto_renovation'], FILTER_VALIDATE_INT);
                        if (!in_array($autoRenovation, [0, 1], true) || !$socioDao->atualizarRenovacaoAutomatica((int) $socio->getId(), $autoRenovation)) {
                            throw new RuntimeException('Não foi possível persistir a preferência de renovação automática.');
                        }
                    } catch (Throwable $e) {
                        error_log('Falha ao persistir auto_renovation do sócio ' . $socio->getId() . ': ' . $e->getMessage());
                        $respostaGeracao['aviso'] = 'O carnê foi gerado, mas não foi possível salvar a preferência de renovação automática.';
                    }
                }

                //$porEmail vem de qual rota chamou (pública vs interna da
                //equipe), não de sessão
                echo json_encode($respostaGeracao);
            }
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function downloadPdfPorId()
    {
        $identificador = trim((string) ($_GET['id'] ?? ''));
        if ($identificador === '') {
            http_response_code(400);
            echo json_encode(['erro' => 'Identificador da contribuição inválido']);
            return;
        }

        $daoContribuicao = new ContribuicaoLogDAO($this->pdo);
        $uuid = \api\utils\UuidGenerator::parseV7($identificador);
        if ($uuid !== null) {
            $documento = $daoContribuicao->buscarDocumentoPorUuid($uuid->toString());
            if (!is_array($documento) || empty($documento['documento'])) {
                http_response_code(404);
                echo json_encode(['erro' => 'Arquivo PDF não encontrado']);
                return;
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="contribuicao_' . $uuid->toString() . '.pdf"');
            echo $documento['documento'];
            exit;
        }

        $nomeArquivo = trim((string) ($_GET['nomeArquivo'] ?? $identificador));
        $nomeArquivoSeguro = basename($nomeArquivo);
        if ($nomeArquivoSeguro !== $nomeArquivo || !preg_match('/\.pdf$/i', $nomeArquivoSeguro)) {
            http_response_code(400);
            echo json_encode(['erro' => 'Nome de arquivo inválido']);
            return;
        }

        $caminhoArquivo = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'pdfs' . DIRECTORY_SEPARATOR . $nomeArquivoSeguro;
        if (is_file($caminhoArquivo) && is_readable($caminhoArquivo)) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $nomeArquivoSeguro . '"');
            readfile($caminhoArquivo);
            exit;
        }

        http_response_code(404);
        echo json_encode(['erro' => 'Arquivo PDF não encontrado']);
    }

    /**
     * Ponto de entrada da rota privada: mesma geração de carnê de
     * criarCarne(), usada pela ferramenta de geração da equipe
     * (socio/sistema/psocio_geracao.php) — mostra o link direto na
     * resposta em vez de mandar por email.
     */
    public function criarCarneInterno()
    {
        $this->criarCarne(false);
    }

    /**
     * Cria um objeto do tipo ContribuicaoLog, chama o serviço de pix registrado no banco de dados
     * e insere a operação na tabela de contribuicao_log caso o serviço seja executado com sucesso.
     */
    public function criarQRCode()
    {
        $valor = filter_input(INPUT_POST, 'valor');
        $documento = filter_input(INPUT_POST, 'documento_socio');
        $formaPagamento = 'Pix';

        //Verificar se existe um sócio que possua de fato o documento
        try {
            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado não é válido.', 412);
          
            //captcha
            if (!isset($_SESSION['usuario'])) {
                $captchaGoogle = new CaptchaGoogleService();
                if (!$captchaGoogle->validate($documento))
                    throw new InvalidArgumentException('O token do captcha não é válido.', 412);
            }

            $socioDao = new SocioDAO($this->pdo);
            $socio = $socioDao->buscarPorDocumento($documento);

            if (is_null($socio)) {
                //Colocar uma mensagem para informar que o sócio não existe
                exit('Sócio não encontrado');
            }

            // Sem e-mail cadastrado: usa o do formulário só pra este pagamento.
            $socio = Util::aplicarEmailEnvio($socio);

            $meioPagamentoDao = new MeioPagamentoDAO();
            $meioPagamento = $meioPagamentoDao->buscarPorNome($formaPagamento);

            if (is_null($meioPagamento)) {
                //Colocar uma mensagem para informar que o meio de pagamento não existe
                exit('Meio de pagamento não encontrado');
            }

            //Verificar regras
            $regraPagamentoDao = new RegraPagamentoDAO();
            $conjuntoRegrasPagamento = $regraPagamentoDao->buscaConjuntoRegrasPagamentoPorIdMeioPagamento($meioPagamento->getId());

            Util::verificarRegras($valor, $conjuntoRegrasPagamento);

            //Procura pelo serviço de pagamento através do id do gateway de pagamento
            $gatewayPagamentoDao = new GatewayPagamentoDAO();
            $gatewayPagamentoArray = $gatewayPagamentoDao->buscarPorId($meioPagamento->getGatewayId());

            if (!$gatewayPagamentoArray || count($gatewayPagamentoArray) < 1) {
                echo json_encode(['erro' => 'Gateway de pagamento não encontrado']);
                exit();
            }

            $gatewayPagamento = new GatewayPagamento($gatewayPagamentoArray['plataforma'], $gatewayPagamentoArray['endPoint'], $gatewayPagamentoArray['private_token'], $gatewayPagamentoArray['public_token'], $gatewayPagamentoArray['status']);
            $gatewayPagamento->setId($meioPagamento->getGatewayId());

            //Requisição dinâmica e instanciação da classe com base no nome do gateway de pagamento
            $requisicaoServico = '../service/' . $gatewayPagamento->getNome() . $formaPagamento . 'Service' . '.php';

            if (!file_exists($requisicaoServico)) {
                //implementar feedback
                exit('Arquivo não encontrado');
            }

            require_once $requisicaoServico;

            $classeService = $gatewayPagamento->getNome() . $formaPagamento . 'Service';

            if (!class_exists($classeService)) {
                //implementar feedback
                exit('Classe não encontrada');
            }

            $servicoPagamento = new $classeService($this->pdo);

            //Verificar qual fuso horário será utilizado posteriormente
            $dataGeracao = date('Y-m-d');
            $dataVencimento = date_modify(new DateTime(), '+1 day')->format('Y-m-d');

            $contribuicaoLog = new ContribuicaoLog();
            $contribuicaoLog
                ->setValor($valor)
                ->setCodigo($contribuicaoLog->gerarCodigo())
                ->setDataGeracao($dataGeracao)
                ->setDataVencimento($dataVencimento)
                ->setSocio($socio)
                ->setGatewayPagamento($gatewayPagamento)
                ->setMeioPagamento($meioPagamento);

            /*Controle de transação para que o log só seja registrado
            caso o serviço de pagamento tenha sido executado*/
            $this->pdo->beginTransaction();
            $contribuicaoLogDao = new ContribuicaoLogDAO($this->pdo);
            $contribuicaoLog = $contribuicaoLogDao->criar($contribuicaoLog);

            //Adicionar mensagem de agradecimento
            $agradecimento = $contribuicaoLogDao->getAgradecimento();
            $contribuicaoLog->setAgradecimento($agradecimento);

            //Registrar na tabela de socio_log
            $mensagem = "Pix gerado recentemente";
            $socioDao->registrarLog($contribuicaoLog->getSocio(), $mensagem, Util::getUserIp(), Util::getUserAgent());

            //Chamada do método de serviço de pagamento requisitado

            $codigoApi = $servicoPagamento->gerarQrCode($contribuicaoLog);

            if (!$codigoApi) {
                $this->pdo->rollBack();
            } else {
                $contribuicaoLogDao->alterarCodigoPorId($codigoApi, $contribuicaoLog->getId());
                $socioDao->atualizarModalidadeContribuicao($documento, 'casual', 'outros');
                $this->pdo->commit();
            }
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    /**
     * Cria um objeto do tipo ContribuicaoLog, chama o serviço de cartão de crédito registrado no banco de dados
     * e insere a operação na tabela de contribuicao_log caso o serviço seja executado com sucesso.
     */
    public function processarCartaoCredito()
    {
        $valor = filter_input(INPUT_POST, 'valor', FILTER_VALIDATE_FLOAT);
        $documento = filter_input(INPUT_POST, 'documento_socio');
        $formaPagamento = 'CartaoCredito';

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

            // Criar registro de contribuição
            $contribuicaoLogDao = new ContribuicaoLogDAO($this->pdo);
            $contribuicaoLog = new ContribuicaoLog();
            $contribuicaoLog
                ->setValor($valor)
                ->setCodigo($contribuicaoLog->gerarCodigo())
                ->setDataGeracao(date('Y-m-d'))
                ->setDataVencimento(date('Y-m-d'))
                ->setSocio($socio)
                ->setGatewayPagamento($gatewayPagamento)
                ->setMeioPagamento($meioPagamento);

            $contribuicaoLog = $contribuicaoLogDao->criar($contribuicaoLog);
            $contribuicaoLog->setAgradecimento($contribuicaoLogDao->getAgradecimento());

            // Processar pagamento
            $resultadoPagamento = $servicoPagamento->processarCartaoCredito($contribuicaoLog);

            if (empty($resultadoPagamento['transacao_id'])) {
                throw new Exception('Falha no processamento do cartão', 500);
            }

            $codigoTransacao = $resultadoPagamento['transacao_id'];
            $statusPagamento = $resultadoPagamento['status'] ?? 'em_analise';

            // Atualizar registro com código da transação
            $contribuicaoLogDao->alterarCodigoPorId($codigoTransacao, $contribuicaoLog->getId());

            // Registrar log do sócio
            $mensagem = 'Pagamento com cartão processado - ID: ' . htmlspecialchars($codigoTransacao) . ' - status: ' . $statusPagamento;
            $socioDao->registrarLog($socio, $mensagem, Util::getUserIp(), Util::getUserAgent());
            $socioDao->atualizarModalidadeContribuicao($documento, 'casual', 'cartao');

            $this->pdo->commit();

            // 'em_analise': o gateway ainda não confirmou a cobrança (pode virar
            // aprovada ou recusada depois) — NUNCA dizer "aprovado" nesse caso,
            // senão o pagador acha que pagou e depois recebe e-mail do gateway
            // dizendo que foi recusado.
            echo json_encode([
                'sucesso' => true,
                'status' => $statusPagamento,
                'mensagem' => $statusPagamento === 'aprovado'
                    ? 'Pagamento aprovado com sucesso!'
                    : 'Pagamento em análise. Você receberá a confirmação por e-mail assim que o gateway concluir a verificação.',
                'transacao_id' => htmlspecialchars($codigoTransacao)
            ]);
        } catch (Exception $e) {
            if ($this->pdo->inTransaction())
                $this->pdo->rollBack();

            Util::tratarException($e);
        }
    }


    /**
     * Extrai o id da requisição POST e muda o status de pagamento da contribuição correspondente.
     */
    public function pagarPorId()
    {
        $idContribuicaoLog = filter_input(INPUT_POST, 'id_contribuicao', FILTER_SANITIZE_NUMBER_INT);

        try {
            if (!$idContribuicaoLog || $idContribuicaoLog < 1)
                throw new InvalidArgumentException('O id fornecido não é válido', 400);

            $contribuicaoLogDao = new ContribuicaoLogDAO();
            $contribuicaoLogDao->pagarPorId($idContribuicaoLog);
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    /**
     * Realiza a sincronização entre os status das contribuições no BD da aplicação e os status nos gateways de pagamentos
     */
    public function sincronizarStatus(): void
    {
        try {
            // Pegar gateways de pagamentos
            $gatewayPagamentoDao = new GatewayPagamentoDAO($this->pdo);
            $gatewaysArray = $gatewayPagamentoDao->buscaTodos();

            // Buscar contribuições internas pendentes
            $contribuicaoLogDao = new ContribuicaoLogDAO($this->pdo);
            $contribuicoesPendentesArray = $contribuicaoLogDao->getContribuicoes(StatusPagamento::Pending);

            // Buscar contribuições de APIs externas pagas
            $contribuicoesExternas = new ContribuicaoLogCollection();
            foreach ($gatewaysArray as $gateway) {
                $api = $gateway['plataforma'] . 'ContribuicoesService';
                $caminhoArquivo = dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'service' . DIRECTORY_SEPARATOR . $api . '.php';

                if (file_exists($caminhoArquivo)) {
                    require_once $caminhoArquivo;
                }

                if (class_exists($api)) {
                    $apiContribuicoesService = new $api;

                    if ($apiContribuicoesService instanceof $api && method_exists($apiContribuicoesService, 'getContribuicoes')) {
                        foreach ($apiContribuicoesService->getContribuicoes('paid') as $contribuicao) {
                            $contribuicoesExternas->add($contribuicao);
                        }
                    }
                }
            }

            // Identificar contribuições pagas
            $this->pdo->beginTransaction();

            foreach ($contribuicoesPendentesArray as $contribuicaoPendente) { //Otimizar esse trecho de código
                $contribuicaoLog = $contribuicoesExternas->findByCodigo($contribuicaoPendente['codigo']);

                if (!is_null($contribuicaoLog)) {
                    // Atualizar status
                    $contribuicaoLogDao->pagarPorCodigo(
                        $contribuicaoLog->getCodigo(),
                        $contribuicaoLog->getDataPagamento()
                    );
                }
            }

            if (session_status() === PHP_SESSION_NONE) {
                iniciarSessaoWeb();
            }

            require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'SistemaLogDAO.php';

            $sistemaLogDao = new SistemaLogDAO($this->pdo);
            $sistemaLog = new SistemaLog($_SESSION['id_pessoa'], 71, 3, new DateTime('now', new DateTimeZone(date_default_timezone_get())), 'Sincronização da tabela de contribuições com os gateways de pagamento');

            if (!$sistemaLogDao->registrar($sistemaLog)) {
                throw new Exception('Falha ao registrar log do sistema', 500);
            }

            //atualizar status dos sócios com base nos status das contribuições

            $this->pdo->commit();

            if (PHP_SAPI !== 'cli') {
                echo json_encode(['sucesso' => 'Sincronização realizada com sucesso']);
            }
        } catch (Exception $e) {
            if ($this->pdo->inTransaction())
                $this->pdo->rollBack();

            $this->tratarExcecao($e);
        }
    }

    /**
     * Retorna um JSON das contribuições registradas no banco de dados da aplicação
     */
    public function getContribuicoesLogJSON()
    {
        try {
            $contribuicaoLogDao = new ContribuicaoLogDAO();
            $contribuicoes = $contribuicaoLogDao->getContribuicoes();

            echo json_encode(["data" => $contribuicoes]);
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    /**
     * Retorna o JSON do relatório de contribuições solicitado
     */
    public function getRelatorio(): void
    {
        $periodo = (filter_input(INPUT_GET, 'periodo', FILTER_SANITIZE_NUMBER_INT));
        $socioId = (filter_input(INPUT_GET, 'socio', FILTER_SANITIZE_NUMBER_INT));
        $status = (filter_input(INPUT_GET, 'status', FILTER_SANITIZE_NUMBER_INT));

        try {

            if (is_null($periodo)) {
                throw new InvalidArgumentException('O período não pode ser nulo.', 400);
            }

            if (is_null($socioId)) {
                throw new InvalidArgumentException('O id de um sócio não pode ser nulo.', 400);
            }

            if (is_null($status)) {
                throw new InvalidArgumentException('O status não pode ser nulo.', 400);
            }

            $configuracaoRelatorio = new ConfiguracaoRelatorioContribuicoes();
            $configuracaoRelatorio
                ->setSocioId($socioId)
                ->setStatus($status);

            if(intval($periodo) === 9){
                $dataInicio = filter_input(INPUT_GET, 'data-inicio', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $dataFim = filter_input(INPUT_GET, 'data-fim', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

                $configuracaoRelatorio->setPeriodo(['inicio' => $dataInicio, 'fim' => $dataFim]);
            }else{
                $configuracaoRelatorio->setPeriodo($periodo);
            }

            $contribuicaoLogDao = new ContribuicaoLogDAO($this->pdo);
            $relatorio = $contribuicaoLogDao->getRelatorio($configuracaoRelatorio);

            echo json_encode($relatorio);
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    /**
     * Chama o serviço de pagamento adequado, pegando suas faturas e inserindo novos elementos no banco de dados da aplicação
     */
    public function registrarFaturas()
    {
        try {
            //chamar gateway de pagamento associado ao método de pagamento de recorrências
            $meioPagamentoDao = new MeioPagamentoDAO($this->pdo);
            $meioPagamento = $meioPagamentoDao->buscarPorNome('Recorrencia');

            $gatewayPagamentoDao = new GatewayPagamentoDAO($this->pdo);
            $gatewayPagamento = $gatewayPagamentoDao->buscarPorId($meioPagamento->getGatewayId());

            //tem que de alguma forma enviar os parâmetros da URL
            $gatewayPagamentoObject = new GatewayPagamento($gatewayPagamento['plataforma'], $gatewayPagamento['endPoint'], $gatewayPagamento['private_token'], $gatewayPagamento['public_token'], $gatewayPagamento['status']);
            $gatewayPagamentoObject->setId($gatewayPagamento['id']);

            //instanciar serviço do gateway de pagamento
            $api = $gatewayPagamento['plataforma'] . 'ContribuicoesService';
            $caminhoArquivo = dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'service' . DIRECTORY_SEPARATOR . $api . '.php';

            if (!file_exists($caminhoArquivo)) {
                throw new InvalidArgumentException('O arquivo informado não existe', 400);
            }

            require_once $caminhoArquivo;

            if (!class_exists($api)) {
                throw new InvalidArgumentException('A API de pagamento informada não existe no sistema', 400);
            }

            $apiContribuicoesService = new $api;

            if (!($apiContribuicoesService instanceof $api) || !method_exists($apiContribuicoesService, 'getInvoices')) {
                throw new InvalidArgumentException('O método de busca de faturas não existe na classe de serviços da API', 400);
            }

            //chamar método do serviço que retorna as faturas
            $faturasExternas = $apiContribuicoesService->getInvoices($gatewayPagamentoObject, true);

            //instanciar RecorrenciaDAO
            require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'RecorrenciaDAO.php';
            $recorrenciaDao = new RecorrenciaDAO();

            //chamar método que busca as faturas recorrências salvas no sistema
            $faturasInternas = $recorrenciaDao->getContribuicoesPorRecorrencia();

            //comparar códigos das faturas externas com as contribuições internas para evitar inserir repetidas
            $contribuicaoLogDao = new ContribuicaoLogDAO($this->pdo);
            $this->pdo->beginTransaction();

            $registrou = false;
            foreach ($faturasExternas as $externa) {
                $busca = $faturasInternas->findByCodigo($externa->getCodigo());

                //registrar no sistema as novas faturas como contribuições
                if (is_null($busca)) {

                    $recorrenciaDTO = $externa->getRecorrenciaDTO();
                    $socio = new Socio();
                    $recorrenciaDao = new RecorrenciaDAO($this->pdo);

                    $recorrenciaDTO = $recorrenciaDao->getRecorrenciaPorCodigo($recorrenciaDTO->codigo);

                    if (!is_null($recorrenciaDTO)) {
                        $socio->setId($recorrenciaDTO->idSocio);

                        $externa->setRecorrenciaDTO($recorrenciaDTO);
                        $externa->setSocio($socio);
                        $externa->setGatewayPagamento($gatewayPagamentoObject);
                        $externa->setMeioPagamento($meioPagamento);

                        $contribuicaoLogDao->criar($externa);
                        $registrou = true;
                    }
                }
            }

            if (!$registrou) {
                $this->pdo->rollBack();
                if (PHP_SAPI !== 'cli') {
                    echo json_encode(['sucesso' => 'Nenhuma nova fatura encontrada.', 200]);
                }
            }else{
                $this->pdo->commit();
                if (PHP_SAPI !== 'cli') {
                    echo json_encode(['sucesso' => 'Faturas registradas com sucesso.', 200]);
                }
            }
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            $this->tratarExcecao($e);
        } finally {
            if (session_status() === PHP_SESSION_NONE) {
                iniciarSessaoWeb();
            }

            try {
                require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'SistemaLogDAO.php';

                $sistemaLogDao = new SistemaLogDAO($this->pdo);
                $sistemaLog = new SistemaLog($_SESSION['id_pessoa'], 71, 3, new DateTime('now', new DateTimeZone(date_default_timezone_get())), 'Sincronização da tabela de contribuições com os gateways de pagamento');

                if (!$sistemaLogDao->registrar($sistemaLog)) {
                    throw new Exception('Falha ao registrar log do sistema');
                }
            } catch (Exception $e) {
                $this->tratarExcecao($e);
            }
        }
    }

    private function tratarExcecao(Throwable $e): void
    {
        if (PHP_SAPI === 'cli') {
            throw $e;
        }

        Util::tratarException($e);
    }
}
