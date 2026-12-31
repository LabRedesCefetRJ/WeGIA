<?php

require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'PaymentServiceException.php';

class Util
{
    public const MENSAGEM_NOME_INVALIDO = 'O nome informado deve conter letras e não pode ser composto apenas por caracteres especiais.';
    public const MENSAGEM_SOBRENOME_INVALIDO = 'O sobrenome informado deve conter letras e não pode ser composto apenas por caracteres especiais.';

    /** Normaliza os dias de pagamento; a condição usa avista, aprazo ou parcelado. */
    public static function validarVencimentosPagamento(string $condicao, $prazo): string
    {
        if (!in_array($condicao, ['avista', 'aprazo', 'parcelado'], true)) {
            throw new InvalidArgumentException('Condição de pagamento inválida.', 400);
        }
        if (!is_string($prazo) || strlen($prazo) > 255) {
            throw new InvalidArgumentException('Informe vencimentos válidos, como 30/60/90.', 400);
        }
        $vencimentos = '';
        if ($condicao !== 'avista') {
            $prazo = preg_replace('/\s+/', '', $prazo);
            if (!preg_match('/^[0-9]{1,4}(\/[0-9]{1,4})*$/D', $prazo)) {
                throw new InvalidArgumentException('Informe os dias: 30 para a prazo ou 30/60/90 para parcelado.', 400);
            }
            $dias = array_map('intval', explode('/', $prazo));
            if (($condicao === 'aprazo' && count($dias) !== 1)
                || ($condicao === 'parcelado' && count($dias) < 2)) {
                throw new InvalidArgumentException('A prazo exige um vencimento; parcelado exige pelo menos dois.', 400);
            }
            $anterior = -1;
            foreach ($dias as $dia) {
                if ($dia <= $anterior || ($condicao === 'aprazo' && $dia === 0)) {
                    throw new InvalidArgumentException('Informe dias em ordem crescente, sem repetir. Use À vista para pagamento imediato.', 400);
                }
                $anterior = $dia;
            }
            $vencimentos = implode('/', $dias);
        }
        return $vencimentos;
    }

    public static function definirFusoHorario(?string $fusoHorario = null): string
    {
        require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'FusoHorarioSistema.php';

        return FusoHorarioSistema::definir($fusoHorario);
    }

    public static function validarData(string $data): bool
    {
        $partes = explode('-', $data);

        if (count($partes) !== 3) {
            return false;
        }

        [$ano, $mes, $dia] = array_map('intval', $partes);

        return checkdate($mes, $dia, $ano)
            && $data === sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
    }

    public static function validarNomePessoa(?string $nome): bool
    {
        if (!is_string($nome)) {
            return false;
        }

        $nome = trim($nome);
        if ($nome === '') {
            return false;
        }

        return preg_match('/\p{L}/u', $nome) === 1
            && preg_match("/^[\p{L}\p{M}]+(?:[ '’`-][\p{L}\p{M}]+)*$/u", $nome) === 1;
    }

    public static function validarNomePessoaOuLancar(?string $nome, string $campo = 'nome', int $codigo = 400): void
    {
        if (self::validarNomePessoa($nome)) {
            return;
        }

        $mensagem = $campo === 'sobrenome'
            ? self::MENSAGEM_SOBRENOME_INVALIDO
            : 'O ' . $campo . ' informado deve conter letras e não pode ser composto apenas por caracteres especiais.';

        throw new InvalidArgumentException($mensagem, $codigo);
    }

    public static function filtrarNomesInvalidosEmDadosLegados(
        $dados,
        array $campos = ['nome' => 'nome', 'sobrenome' => 'sobrenome'],
        bool $valoresHtmlEscapados = false,
        bool $sobrenomeOpcional = false
    ) {
        $dadosEmJson = is_string($dados);
        if ($dadosEmJson) {
            $dados = json_decode($dados, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new UnexpectedValueException('O DAO retornou dados JSON inválidos.');
            }
        }

        if (!is_array($dados)) {
            throw new UnexpectedValueException('O DAO retornou dados em formato inválido.');
        }

        $registroAssociativo = false;
        foreach (array_keys($campos) as $campo) {
            if (array_key_exists($campo, $dados)) {
                $registroAssociativo = true;
                break;
            }
        }

        $registros = $registroAssociativo ? [0 => $dados] : $dados;
        foreach ($registros as $indice => $registro) {
            if (!is_array($registro)) {
                error_log('Registro legado omitido por conter nome ou sobrenome inválido.');
                unset($registros[$indice]);
                continue;
            }

            try {
                foreach ($campos as $campo => $nomeCampo) {
                    $nome = $registro[$campo] ?? null;

                    if ($valoresHtmlEscapados && is_string($nome)) {
                        $nome = html_entity_decode($nome, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    }
                    
                    // Permite sobrenome vazio quando este for opcional.
                    if ($sobrenomeOpcional && $campo === 'sobrenome' && ($nome === null || (is_string($nome) && trim($nome) === ''))
                    ) {
                        continue;
                    }
                    self::validarNomePessoaOuLancar(is_string($nome) ? $nome : null, $nomeCampo);
                }
            } catch (InvalidArgumentException $e) {
                error_log('Registro legado omitido por conter nome ou sobrenome inválido.');
                unset($registros[$indice]);
            }
        }

        if (!$dadosEmJson) {
            return $registroAssociativo
                ? ($registros[0] ?? [])
                : $registros;
        }

        $dados = $registroAssociativo ? ($registros[0] ?? []) : array_values($registros);
        $json = json_encode($dados, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        if ($json === false) {
            throw new UnexpectedValueException('Não foi possível codificar os dados retornados pelo DAO.');
        }

        return $json;
    }

    public static function validarNomePessoaOpcionalOuLancar(?string $nome, string $campo, int $codigo = 400): void
    {
        if ($nome === null || trim($nome) === '') {
            return;
        }

        self::validarNomePessoaOuLancar($nome, $campo, $codigo);
    }

    /**
     * Retorna o valor como id inteiro positivo ou lança InvalidArgumentException com a mensagem informada.
     * Ex.: $id = Util::exigirId($_POST['id'] ?? null, 'Turma inválida');
     */
    public static function exigirId($valor, string $mensagem, int $codigo = 422): int
    {
        $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false) {
            throw new InvalidArgumentException($mensagem, $codigo);
        }

        return $id;
    }

    /**
     * Retorna o texto sem espaços nas pontas ou lança InvalidArgumentException se ele estiver vazio.
     */
    public static function exigirTexto($valor, string $mensagem, int $codigo = 422): string
    {
        $texto = is_string($valor) ? trim($valor) : '';

        if ($texto === '') {
            throw new InvalidArgumentException($mensagem, $codigo);
        }

        return $texto;
    }

    /** Tipos aceitos por exigirImagem (MIME detectado pelo conteúdo, não pela extensão). */
    public const TIPOS_IMAGEM = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    /** Tamanho máximo padrão de exigirImagem, em bytes. */
    public const TAMANHO_MAXIMO_IMAGEM = 5 * 1024 * 1024;

    /**
     * Valida um arquivo de $_FILES como imagem e retorna o conteúdo binário.
     * Confere o erro do upload, o tamanho e o tipo real (finfo + getimagesize).
     * Lança InvalidArgumentException (422, ou 413 para tamanho) com uma mensagem para o usuário.
     * Ex.: $img = Util::exigirImagem($_FILES['imgperfil'] ?? null);
     */
    public static function exigirImagem($arquivo, ?int $tamanhoMaximo = null): string
    {
        $tamanhoMaximo = min($tamanhoMaximo ?? self::TAMANHO_MAXIMO_IMAGEM, self::tamanhoMaximoUpload());
        $limiteTexto = self::formatarBytes($tamanhoMaximo);

        if (!is_array($arquivo) || !isset($arquivo['error']) || is_array($arquivo['error'])) {
            throw new InvalidArgumentException('Selecione uma imagem para enviar.', 422);
        }

        switch ($arquivo['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                throw new InvalidArgumentException('Selecione uma imagem para enviar.', 422);
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new InvalidArgumentException("A imagem passa do tamanho máximo permitido ($limiteTexto).", 413);
            case UPLOAD_ERR_PARTIAL:
                throw new InvalidArgumentException('O envio da imagem não foi concluído. Tente novamente.', 422);
            default:
                throw new RuntimeException('Falha no upload da imagem (código ' . (int) $arquivo['error'] . ').', 500);
        }

        if (!is_uploaded_file($arquivo['tmp_name'])) {
            throw new InvalidArgumentException('Selecione uma imagem para enviar.', 422);
        }

        $tamanho = (int) filesize($arquivo['tmp_name']);
        if ($tamanho === 0) {
            throw new InvalidArgumentException('O arquivo enviado está vazio.', 422);
        }
        if ($tamanho > $tamanhoMaximo) {
            throw new InvalidArgumentException("A imagem passa do tamanho máximo permitido ($limiteTexto).", 413);
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
        if (!in_array($mime, self::TIPOS_IMAGEM, true) || @getimagesize($arquivo['tmp_name']) === false) {
            throw new InvalidArgumentException('O arquivo enviado não é uma imagem válida. Formatos aceitos: JPG, PNG, GIF e WEBP.', 422);
        }

        $conteudo = file_get_contents($arquivo['tmp_name']);
        if ($conteudo === false) {
            throw new RuntimeException('Não foi possível ler a imagem enviada.', 500);
        }

        return $conteudo;
    }

    /** Menor limite de upload do PHP (upload_max_filesize e post_max_size), em bytes. */
    public static function tamanhoMaximoUpload(): int
    {
        $limites = array_filter([
            self::bytesDoIni((string) ini_get('upload_max_filesize')),
            self::bytesDoIni((string) ini_get('post_max_size')),
        ]);

        return $limites ? min($limites) : PHP_INT_MAX;
    }

    /** Converte valores do php.ini como "2M" ou "512K" em bytes (0 = sem limite). */
    private static function bytesDoIni(string $valor): int
    {
        $valor = trim($valor);
        if ($valor === '') {
            return 0;
        }

        $numero = (int) $valor;
        switch (strtoupper(substr($valor, -1))) {
            case 'G':
                $numero *= 1024;
                // no break
            case 'M':
                $numero *= 1024;
                // no break
            case 'K':
                $numero *= 1024;
        }

        return max(0, $numero);
    }

    /** Ex.: 2097152 → "2 MB". */
    public static function formatarBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return rtrim(rtrim(number_format($bytes / (1024 * 1024), 1, ',', ''), '0'), ',') . ' MB';
        }

        return max(1, (int) round($bytes / 1024)) . ' KB';
    }

    /**
     * Converte entidades HTML de volta em texto (ex.: "&#10;" vira quebra de linha, "&#34;" vira aspas).
     *
     * Para valores gravados com FILTER_SANITIZE_SPECIAL_CHARS. Decodifica até o texto parar
     * de mudar, o que também corrige valores que acumularam várias camadas a cada edição.
     * O resultado é texto puro: escape com htmlspecialchars() ao imprimir em HTML.
     */
    public static function decodificarEntidades(?string $texto): string
    {
        $texto = (string) $texto;

        for ($i = 0; $i < 10; $i++) {
            $decodificado = html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($decodificado === $texto) {
                break;
            }
            $texto = $decodificado;
        }

        return $texto;
    }

    /**
     * Envia uma resposta JSON com o código HTTP informado.
     */
    public static function responderJson(array $corpo, int $codigoHttp = 200): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        http_response_code($codigoHttp);
        echo json_encode($corpo);
    }

    /**
     * CPF no formato ***.123.456-** (padrão usado pelo governo para exibição parcial).
     * Devolve null quando não há um CPF de 11 dígitos.
     */
    public static function mascararCpf(?string $cpf): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $cpf);

        if (strlen($digitos) !== 11) {
            return null;
        }

        return '***.' . substr($digitos, 3, 3) . '.' . substr($digitos, 6, 3) . '-**';
    }

    /**
     * RG mostrando apenas os 3 últimos caracteres. Devolve null quando não informado.
     */
    public static function mascararRg(?string $rg): ?string
    {
        $caracteres = preg_replace('/[^0-9A-Za-z]/', '', (string) $rg);

        if ($caracteres === '') {
            return null;
        }

        $visiveis = min(3, max(strlen($caracteres) - 3, 1));

        return str_repeat('*', strlen($caracteres) - $visiveis) . substr($caracteres, -$visiveis);
    }

    public static function primeiroSobrenome(?string $sobrenome): string
    {
        if ($sobrenome === null || trim($sobrenome) === '') {
            return "";
        }

        $partes = explode(" ", trim($sobrenome));
        $preposicoes = ["de", "da", "do", "dos", "das"];

        if (in_array(strtolower($partes[0]), $preposicoes) && count($partes) > 1) {
            return $partes[0] . " " . $partes[1];
        }

        return $partes[0];
    }

    /**
     * Valida se a ESTRUTURA de um CNPJ é válido
     */
    public static function validaEstruturaCnpj($cnpj)
    {
        if (strlen($cnpj) === 18 && strpos($cnpj, ".") === 2 && strpos($cnpj, ".", 3) === 6 && strpos($cnpj, "/") === 10 && strpos($cnpj, "-") === 15) {
            return true;
        }
        return false;
    }

    /**
     * Verifica se um CNPJ é válido
     */
    public static function validaCNPJ($cnpj)
    {
        // Remove caracteres não numéricos
        $cnpjLimpo = preg_replace('/[^0-9]/', '', $cnpj);

        // Verifica se tem 14 dígitos
        if (strlen($cnpjLimpo) != 14) {
            return false;
        }

        // Elimina CNPJs com todos os dígitos iguais (ex: 11111111111111)
        if (preg_match('/(\d)\1{13}/', $cnpjLimpo)) {
            return false;
        }

        // Calcula o primeiro dígito verificador
        $peso1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $soma = 0;
        for ($i = 0; $i < 12; $i++) {
            $soma += $cnpjLimpo[$i] * $peso1[$i];
        }
        $resto = $soma % 11;
        $digito1 = ($resto < 2) ? 0 : 11 - $resto;

        // Calcula o segundo dígito verificador
        $peso2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $soma = 0;
        for ($i = 0; $i < 13; $i++) {
            $soma += $cnpjLimpo[$i] * $peso2[$i];
        }
        $resto = $soma % 11;
        $digito2 = ($resto < 2) ? 0 : 11 - $resto;

        // Verifica se os dígitos calculados conferem com os do CNPJ informado
        return ($cnpjLimpo[12] == $digito1 && $cnpjLimpo[13] == $digito2);
    }

    /**
     * Valida número de Cartão SUS (Sistema Único de Saúde)
     * O SUS deve conter exatamente 15 dígitos numéricos
     */
    public static function validaCNS(?string $cns): bool
    {
        if ($cns === null || empty($cns)) {
            return true;
        }

        // Remove caracteres não numéricos
        $cnsLimpo = preg_replace('/[^0-9]/', '', $cns);

        // Verifica se tem exatamente 15 dígitos
        if (strlen($cnsLimpo) != 15) {
            return false;
        }

        // Valida se não são todos dígitos iguais
        if (preg_match('/(\d)\1{14}/', $cnsLimpo)) {
            return false;
        }

        return true;
    }

    /**
     * Registra o log de erro e emite um JSON para o cliente.
     *
     * Com $mensagemErroInterno, erros 5xx respondem essa mensagem genérica em vez
     * da mensagem da exceção, que pode trazer detalhes internos (o log fica completo).
     */
    public static function tratarException(Throwable $e, ?string $mensagemErroInterno = null): void
    {
        // Log interno com o rastreio completo da exceção
        error_log($e->__toString());

        // Garante JSON SEMPRE
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        // Código HTTP seguro. getCode() nem sempre é um int utilizável como HTTP
        // status — PDOException, por exemplo, usa o SQLSTATE (ex: "42S22"), uma
        // string não numérica que quebraria a comparação abaixo e faria
        // http_response_code() lançar TypeError.
        $httpCode = (int) $e->getCode();
        if ($httpCode < 400 || $httpCode > 599) {
            $httpCode = 500;
        }
        http_response_code($httpCode);

        // Mensagem para o cliente
        if ($e instanceof PaymentServiceException) {
            echo json_encode([
                'erro' => $e->getMensagemCliente()
            ]);
        } elseif ($httpCode >= 500 && $mensagemErroInterno !== null) {
            echo json_encode([
                'erro' => $mensagemErroInterno
            ]);
        } elseif ($e instanceof PDOException) {
            echo json_encode([
                'erro' => 'Erro interno ao acessar o banco de dados'
            ]);
        } else {
            echo json_encode([
                'erro' => $e->getMessage()
            ]);
        }

        exit;
    }

    public static function verificarRegras($valor, array $conjuntoRegrasPagamento)
    {
        if ($conjuntoRegrasPagamento && count($conjuntoRegrasPagamento) > 0) {
            foreach ($conjuntoRegrasPagamento as $regraPagamento) {
                if ($regraPagamento['id_regra'] == 1) {
                    if ($valor < $regraPagamento['valor']) {
                        echo json_encode(['erro' => "O valor informado está abaixo do permitido (R\${$regraPagamento['valor']})."]);
                        exit;
                    }
                } else if ($regraPagamento['id_regra'] == 2) {
                    if ($valor > $regraPagamento['valor']) {
                        echo json_encode(['erro' => "O valor informado está acima do permitido (R\${$regraPagamento['valor']})."]);
                        exit;
                    }
                }
            }
        }
    }

    /**
     * Retorna apenas os números de um CPF
     */
    public static function limpaCpf($cpf)
    {
        return preg_replace('/\D/', '', $cpf);
    }

    // esta função formata para o bd
    public function formatoDataYMD($data)
    {
        $data_arr = explode("/", $data);

        $datac = $data_arr[2] . '-' . $data_arr[1] . '-' . $data_arr[0];

        return $datac;
    }

    // esta função formata para exibir no view
    public function formatoDataDMY($data)
    {
        if (empty($data) || !is_string($data)) {
            return '';
        }
        $data = trim($data);
        if ($data === '0000-00-00') {
            return '';
        }
        $dataBase = explode(' ', $data)[0] ?? '';
        $data_arr = explode("-", $dataBase);
        if (count($data_arr) !== 3 || empty($data_arr[0]) || empty($data_arr[1]) || empty($data_arr[2])) {
            return '';
        }

        $datad = explode(' ', $data_arr[2])[0] . '/' . $data_arr[1] . '/' . $data_arr[0];

        return $datad;
    }

    // converte para real
    public function virgula($valor)
    {
        $conta = strlen($valor);

        switch ($conta) {

            case "1":

                $retorna = "0,0$valor";

                break;

            case "2":

                $retorna = "0,$valor";

                break;

            case "3":

                $d1 = substr("$valor", 0, 1);

                $d2 = substr("$valor", -2, 2);

                $retorna = "$d1,$d2";

                break;

            case "4":

                $d1 = substr("$valor", 0, 2);

                $d2 = substr("$valor", -2, 2);

                $retorna = "$d1,$d2";

                break;

            case "5":

                $d1 = substr("$valor", 0, 3);

                $d2 = substr("$valor", -2, 2);

                $retorna = "$d1,$d2";

                break;

            case "6":

                $d1 = substr("$valor", 1, 3);

                $d2 = substr("$valor", -2, 2);

                $d3 = substr("$valor", 0, 1);

                $retorna = "$d3.$d1,$d2";

                break;

            case "7":

                $d1 = substr("$valor", 2, 3);

                $d2 = substr("$valor", -2, 2);

                $d3 = substr("$valor", 0, 2);

                $retorna = "$d3.$d1,$d2";

                break;

            case "8":

                $d1 = substr("$valor", 3, 3);

                $d2 = substr("$valor", -2, 2);

                $d3 = substr("$valor", 0, 3);

                $retorna = "$d3.$d1,$d2";

                break;
        }

        return $retorna;
    }

    public function trataDataExtenso($data)
    {
        $data_arr = explode("-", $data);

        // leitura das datas

        $dia = $data_arr[2];

        $mes = $data_arr[1];

        $ano = $data_arr[0];

        // $semana = date('w');

        // configuração mes

        switch ($mes) {

            case 1:
                $mes = "Janeiro";

                break;

            case 2:
                $mes = "Fevereiro";

                break;

            case 3:
                $mes = "Março";

                break;

            case 4:
                $mes = "Abril";

                break;

            case 5:
                $mes = "Maio";

                break;

            case 6:
                $mes = "Junho";

                break;

            case 7:
                $mes = "Julho";

                break;

            case 8:
                $mes = "Agosto";

                break;

            case 9:
                $mes = "Setembro";

                break;

            case 10:
                $mes = "Outubro";

                break;

            case 11:
                $mes = "Novembro";

                break;

            case 12:
                $mes = "Dezembro";

                break;
        }

        // configura??o semana

        /*switch ($semana) {

            case 0:
                $semana = "DOMINGO";

                break;

            case 1:
                $semana = "SEGUNDA FEIRA";

                break;

            case 2:
                $semana = "TER?A-FEIRA";

                break;

            case 3:
                $semana = "QUARTA-FEIRA";

                break;

            case 4:
                $semana = "QUINTA-FEIRA";

                break;

            case 5:
                $semana = "SEXTA-FEIRA";

                break;

            case 6:
                $semana = "S?BADO";

                break;
        }*/

        // Agora basta imprimir na tela...

        // print ("$semana, $dia DE $mes DE $ano");

        $data = $dia . ' de ' . $mes . ' de ' . $ano;

        return $data;
    }

    // retorna o intervalo em dias
    public function Intervalo_data($data_inicio, $data_termino)
    {

        // data inicial
        $data_arr = explode("-", $data_inicio);

        $datac = $data_arr[2] . '-' . $data_arr[1] . '-' . $data_arr[0];

        $d = $data_arr[2];

        $m = $data_arr[1];

        $A = $data_arr[0];

        $data_arr2 = explode("-", $data_termino);

        $d2 = $data_arr2[2];

        $m2 = $data_arr2[1];

        $A2 = $data_arr2[0];

        $diaI = $d;

        $mesI = $m;

        $anoI = $A;

        $diaF = $d2;

        $mesF = $m2;

        $anoF = $A2;

        $dataI = $A . "/" . $m . "/" . $d;

        $dataF = $A2 . "/" . $m2 . "/" . $d2;

        $secI = strtotime($dataI);

        $secF = strtotime($dataF);
        $intervalo = $secF - $secI;

        $dias = $intervalo / 3600 / 24;
        return $dias;
    }

    public function anuenio($dias)
    {
        $quantidadeAnos = $dias / 365;

        return $quantidadeAnos;
    }

    public function trienio($dias)
    {
        $quantidadeAnos = $dias / (365 * 3);

        return $quantidadeAnos;
    }

    public function msgbox($msn)
    {
        echo '<script>alert("' . $msn . '");</script>';
    }

    public function redirecionamentopage($caminho)
    {
        echo '<script>window.location="' . $caminho . '";</script>';
    }

    public function MsgboxSimNaoNovoCad($msn, $caminhopagesim)
    {

        // $d='default.php?pg=view/home/home.php';
        echo '<script>



						



						if (confirm("' . $msn . '")){



							window.location="' . $caminhopagesim . '";



						}else{



							window.location="' . $caminhopagesim . '";



						}



						</script>';
    }

    public function seguranca($idusuario, $caminhopage)
    {
        if ($idusuario == '') {

            echo '<script>window.location="' . $caminhopage . '";</script>';
        }
    }

    public function dias_mes($mes, $ano)
    {
        if (fmod($ano, 4) == 0) {

            $dias[2] = 28;
        } else {

            $dias[2] = 29;
        }

        $dias[1] = 31;

        $dias[3] = 31;

        $dias[4] = 30;

        $dias[5] = 31;

        $dias[6] = 30;

        $dias[7] = 31;

        $dias[8] = 31;

        $dias[9] = 30;

        $dias[10] = 31;

        $dias[11] = 30;

        $dias[12] = 31;

        return $dias[$mes];
    }

    public function mes_extenso($nmes)
    {
        $meses = [
            '1' => 'Janeiro',
            '2' => 'Fevereiro',
            '3' => 'Março',
            '4' => 'Abril',
            '5' => 'Maio',
            '6' => 'Junho',
            '7' => 'Julho',
            '8' => 'Agosto',
            '9' => 'Setembro',
            '10' => 'Outubro',
            '11' => 'Novembro',
            '12' => 'Dezembro'
        ];

        return $meses[$nmes];
    }

    public function codigoRadomico()
    {
        $aux = time();

        $codigo = date('Ymd') . "_" . date('his') . "_" . substr(md5($aux), 0, 7);

        return $codigo;
    }

    /*public function anti_injection($sql)
    {

        // remove palavras que contenham sintaxe sql
        $sql = preg_replace(sql_regcase("/(from|select|insert|delete|where|drop table|show tables|#|\*|--|\\\\)/"), "", $sql);

        $sql = trim($sql); // limpa espaços vazio

        $sql = strip_tags($sql); // tira tags html e php

        $sql = addslashes($sql); // Adiciona barras invertidas a uma string

        return $sql;
    }*/ //Utilizar prepared statments

    /* ---------------------------------------------Métodos de mensagens em css---------------------- */
    public function msgSucess($msg)
    {
        $alert = "<div class = \"alert alert-success\">

        <button class = \"close\" data-dismiss = \"alert\">&times;

        </button>

        <strong>Sucesso!</strong>$msg</div>";

        return $alert;
    }

    public function diaSemanaExtenso($data)
    {
        $ano = substr("$data", 0, 4);

        $mes = substr("$data", 5, -3);

        $dia = substr("$data", 8, 9);

        $diasemana = date("w", mktime(0, 0, 0, $mes, $dia, $ano));

        switch ($diasemana) {

            case "0":
                $diasemana = "Domingo";

                break;

            case "1":
                $diasemana = "Segunda-Feira";

                break;

            case "2":
                $diasemana = "Terça-Feira";

                break;

            case "3":
                $diasemana = "Quarta-Feira";

                break;

            case "4":
                $diasemana = "Quinta-Feira";

                break;

            case "5":
                $diasemana = "Sexta-Feira";

                break;

            case "6":
                $diasemana = "Sábado";

                break;
        }

        return "$diasemana";
    }

    public function diaSemanaAbreviado($data)
    {
        $ano = $this->obterAno($data);

        $mes = $this->obterMes($data);

        $dia = $this->obterDia($data);

        $diasemana = date("w", mktime(0, 0, 0, $mes, $dia, $ano));

        switch ($diasemana) {

            case "0":
                $diasemana = "DOM";

                break;

            case "1":
                $diasemana = "SEG";

                break;

            case "2":
                $diasemana = "TER";

                break;

            case "3":
                $diasemana = "QUA";

                break;

            case "4":
                $diasemana = "QUI";

                break;

            case "5":
                $diasemana = "SEX";

                break;

            case "6":
                $diasemana = "SAB";

                break;
        }

        return $diasemana;
    }

    public function diaSemanaAbreviadoIndice($indice)
    {
        switch ($indice) {

            case "0":
                $indice = "DOM";

                break;

            case "1":
                $indice = "SEG";

                break;

            case "2":
                $indice = "TER";

                break;

            case "3":
                $indice = "QUA";

                break;

            case "4":
                $indice = "QUI";

                break;

            case "5":
                $indice = "SEX";

                break;

            case "6":
                $indice = "SAB";

                break;
        }

        return $indice;
    }

    public function ultimoDia($ano, $mes)
    {
        if (((fmod($ano, 4) == 0) && (fmod($ano, 100) != 0)) || (fmod($ano, 400) == 0)) {

            $dias_fevereiro = 29;
        } else {

            $dias_fevereiro = 28;
        }

        switch ($mes) {

            case 1:
                return 31;

                break;

            case 2:
                return $dias_fevereiro;

                break;

            case 3:
                return 31;

                break;

            case 4:
                return 30;

                break;

            case 5:
                return 31;

                break;

            case 6:
                return 30;

                break;

            case 7:
                return 31;

                break;

            case 8:
                return 31;

                break;

            case 9:
                return 30;

                break;

            case 10:
                return 31;

                break;

            case 11:
                return 30;

                break;

            case 12:
                return 31;

                break;
        }
    }

    public function obterMes($data)
    {
        $array = explode('-', $data);

        $ano = $array[0];

        $mes = $array[1];

        $dia = $array[2];

        return $mes;
    }

    public function obterAno($data)
    {
        $array = explode('-', $data);

        $ano = $array[0];

        $mes = $array[1];

        $dia = $array[2];

        return $ano;
    }

    public function obterDia($data)
    {
        $array = explode('-', $data);

        $ano = $array[0];

        $mes = $array[1];

        $dia = $array[2];

        return $dia;
    }

    public function obterDiasFeriado($ano = null)
    {
        if ($ano === null) {

            $ano = intval(date('Y'));
        }

        $pascoa = easter_date($ano); // Limite de 1970 ou ap�s 2037 da easter_date PHP consulta http://www.php.net/manual/pt_BR/function.easter-date.php

        $dia_pascoa = date('j', $pascoa);

        $mes_pascoa = date('n', $pascoa);

        $ano_pascoa = date('Y', $pascoa);

        $feriados = array(

            // Tatas Fixas dos feriados Nacionail Basileiras

            mktime(0, 0, 0, 1, 1, $ano), // Confraterniza��o Universal - Lei n� 662, de 06/04/49

            mktime(0, 0, 0, 4, 21, $ano), // Tiradentes - Lei n� 662, de 06/04/49

            mktime(0, 0, 0, 5, 1, $ano), // Dia do Trabalhador - Lei n� 662, de 06/04/49

            mktime(0, 0, 0, 9, 7, $ano), // Dia da Independ�ncia - Lei n� 662, de 06/04/49

            mktime(0, 0, 0, 10, 12, $ano), // N. S. Aparecida - Lei n� 6802, de 30/06/80

            mktime(0, 0, 0, 11, 2, $ano), // Todos os santos - Lei n� 662, de 06/04/49

            mktime(0, 0, 0, 11, 15, $ano), // Proclama��o da republica - Lei n� 662, de 06/04/49

            mktime(0, 0, 0, 12, 25, $ano), // Natal - Lei n� 662, de 06/04/49

            // These days have a date depending on easter

            mktime(0, 0, 0, $mes_pascoa, $dia_pascoa - 48, $ano_pascoa), // 2�feria Carnaval

            mktime(0, 0, 0, $mes_pascoa, $dia_pascoa - 47, $ano_pascoa), // 3�feria Carnaval

            mktime(0, 0, 0, $mes_pascoa, $dia_pascoa - 2, $ano_pascoa), // 6�feira Santa

            mktime(0, 0, 0, $mes_pascoa, $dia_pascoa, $ano_pascoa), // Pascoa

            mktime(0, 0, 0, $mes_pascoa, $dia_pascoa + 60, $ano_pascoa) // Corpus Cirist

        );

        sort($feriados);

        return $feriados;
    }

    public function verificarDataFeriado($data)
    {
        $ano = $this->obterAno($data);

        foreach ($this->obterDiasFeriado($ano) as $a) {

            if ($data == date("Y-m-d", $a)) {

                $feriado = 1;
            }
        }

        return $feriado;
    }

    /**
     * Recebe uma string como parâmetro e realiza os procedimentos necessários para validar o cpf informado
     * @return boolean
     */
    public static function validarCPF(string $cpf)
    {
        //Limpar formatação
        $cpfLimpo = self::limpaCpf($cpf);

        //Validação do tamanho da string informada
        if (strlen($cpfLimpo) != 11) {
            return false;
        }

        // Validação de CPFs conhecidos como inválidos
        if (preg_match('/(\d)\1{10}/', $cpfLimpo)) {
            return false;
        }

        //Validação do primeiro dígito verificador
        $soma = 0;
        $resto = 0;

        for ($i = 0; $i < 9; $i++) { // Cálculo da soma
            $soma += $cpfLimpo[$i] * (10 - $i);
        }

        $resto = $soma % 11;

        $digitoVerificador1 = $resto < 2 ? 0 : 11 - $resto;

        if ($digitoVerificador1 != $cpfLimpo[9]) {
            return false;
        }

        //Validação do segundo dígito verificador
        $soma = 0;
        $resto = 0;
        //$digitoVerificador2 = 0;

        for ($i = 0; $i < 10; $i++) { // Cálculo da soma
            $soma += $cpfLimpo[$i] * (11 - $i);
        }

        $resto = $soma % 11;

        $digitoVerificador2 = $resto < 2 ? 0 : 11 - $resto;

        if ($digitoVerificador2 != $cpfLimpo[10]) {
            return false;
        }

        //Retornar resultado
        return true;
    }

    public static function validarTelefoneOpcionalOuLancar(?string $telefone, int $codigo = 400): ?string
    {
        if ($telefone === null || trim($telefone) === '') {
            return null;
        }

        $formatado = self::validarTelefone($telefone, $erro);
        if ($formatado === false) {
            throw new InvalidArgumentException($erro, $codigo);
        }

        return $formatado;
    }

    /**
     * Valida e formata números de telefone brasileiros.
     * 
     * Aceita números com ou sem máscara e retorna no formato:
     * (XX)91234-5678 para celular ou (XX)1234-5678 para fixo.
     * 
     * @param string $telefone
     * @param string|null $erro Motivo da rejeição, quando houver.
     * @return string|false Telefone formatado ou false se inválido.
     */
    public static function validarTelefone(string $telefone, ?string &$erro = null)
    {
        $erro = null;
        $numero = self::limpaTelefone($telefone);
        $tamanho = strlen($numero);
        if ($tamanho < 2) {
            $erro = $tamanho === 0
                ? 'Informe o telefone com DDD.'
                : 'DDD incompleto. Informe os dois dígitos do DDD antes do telefone.';
            return false;
        }

        // Lista de DDDs brasileiros válidos (ANATEL)
        $dddsValidos = [
            '11',
            '12',
            '13',
            '14',
            '15',
            '16',
            '17',
            '18',
            '19',
            '21',
            '22',
            '24',
            '27',
            '28',
            '31',
            '32',
            '33',
            '34',
            '35',
            '37',
            '38',
            '41',
            '42',
            '43',
            '44',
            '45',
            '46',
            '47',
            '48',
            '49',
            '51',
            '53',
            '54',
            '55',
            '61',
            '62',
            '64',
            '65',
            '66',
            '67',
            '68',
            '69',
            '71',
            '73',
            '74',
            '75',
            '77',
            '79',
            '81',
            '82',
            '83',
            '84',
            '85',
            '86',
            '87',
            '88',
            '89',
            '91',
            '92',
            '93',
            '94',
            '95',
            '96',
            '97',
            '98',
            '99'
        ];

        $ddd = substr($numero, 0, 2);
        $local = substr($numero, 2);
        if (!in_array($ddd, $dddsValidos, true)) {
            $erro = "O DDD $ddd não é válido. Confira o DDD do telefone.";
        } elseif ($tamanho === 2) {
            $erro = 'Falta o número do telefone. Após o DDD, digite 8 dígitos para fixo ou 9 para celular.';
        } elseif ($tamanho > 11) {
            $erro = 'O telefone deve ter no máximo 11 dígitos, incluindo o DDD.';
        } elseif ($local[0] === '9' && $tamanho < 11) {
            $erro = 'Telefone celular incompleto. Digite 9 dígitos após o DDD, contando o 9 inicial.';
        } elseif ($tamanho < 10) {
            $erro = 'Telefone incompleto. Digite 8 dígitos após o DDD para fixo ou 9 para celular.';
        } elseif ($tamanho === 10 && !in_array($local[0], ['2', '3', '4', '5'], true)) {
            $erro = 'O telefone fixo deve começar com 2, 3, 4 ou 5 após o DDD.';
        } elseif ($tamanho === 11 && $local[0] !== '9') {
            $erro = 'O telefone celular deve começar com 9 após o DDD. Se for fixo, informe apenas 8 dígitos após o DDD.';
        }

        if ($erro !== null) {
            return false;
        }

        return sprintf('(%s)%s-%s', $ddd, substr($local, 0, -4), substr($local, -4));
    }

    /**
     * Pega o IP da requisição do usuário.
     */
    public static function getUserIp(): ?string
    {
        $headers = [
            'HTTP_CF_CONNECTING_IP', // Cloudflare
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR'
        ];

        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ips = explode(',', $_SERVER[$header]);

                foreach ($ips as $ip) {
                    $ip = trim($ip);

                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_IPV6))
                        return $ip;
                }
            }
        }

        return null;
    }

    /**
     * Pega o user agent da requisição do usuário
     */
    public static function getUserAgent(): ?string
    {
        if (!isset($_SERVER['HTTP_USER_AGENT'])) {
            return null;
        }

        $userAgent = trim($_SERVER['HTTP_USER_AGENT']);

        // Evita strings vazias ou absurdamente longas
        if ($userAgent === '' || strlen($userAgent) > 512) {
            return null;
        }

        return $userAgent;
    }

    public static function getClassePorTipo($tipo)
    {
        switch ($tipo) {
            case 'Compra':
                return 'bg-secondary';
            case 'Doação':
                return 'bg-success';
            case 'Troca':
                return 'bg-warning';
            case 'Vencido':
                return 'bg-secondary';
            case 'Consumo':
                return 'bg-success';
            default:
                return 'bg-info';
        }
    }

    /**
     * Lista os arquivos de um diretório específico
     * Remove os diretórios '.' e '..' e o arquivo 'index.php' da lista
     * 
     * @param string $diretorio Caminho do diretório a ser listado
     * @return array|bool Array com os nomes dos arquivos ou false se o diretório não existe
     */
    public static function listarArquivos(string $diretorio)
    {
        // Verifica se o diretório existe
        if (!is_dir($diretorio)) {
            return false;
        }

        // Abre o diretório
        $arquivos = scandir($diretorio);

        // Remove os diretórios '.' e '..' e o arquivo index.php da lista de arquivos
        $arquivos = array_diff($arquivos, array('.', '..', 'index.php'));

        return $arquivos;
    }

    /**
     * Retorna um número com a quantidade de algarismos informada no parâmetro
     */
    public static function gerarNumeroDocumento($tamanho)
    {
        $numeroDocumento = '';

        for ($i = 0; $i < $tamanho; $i++) {
            $numeroDocumento .= rand(0, 9);
        }

        return intval($numeroDocumento);
    }

    /**
     * Gera um código completamente aleatório
     */
    public static function gerarCodigoAleatorio()
    {
        $numeroDePartes = rand(2, 5); // entre 2 e 5 partes
        $codigo = [];

        for ($i = 0; $i < $numeroDePartes; $i++) {
            $tamanho = rand(8, 20); // cada parte terá entre 8 e 20 caracteres
            $codigo[] = bin2hex(random_bytes(intval($tamanho / 2)));
        }

        return implode('-', $codigo);
    }

    /**
     * Retorna apenas os números de um telefone
     */
    public static function limpaTelefone(string $telefone)
    {
        return preg_replace('/\D/', '', $telefone);
    }

    /**
     * Diz por que o link de pagamento não poderá ser enviado por email ao
     * sócio (null = pode enviar). As rotas públicas de boleto/carnê checam
     * isso ANTES de emitir a cobrança no gateway: sem a checagem prévia, a
     * cobrança era criada e o sócio nunca recebia o link.
     */
    public static function motivoImpedimentoEnvioLink(Socio $socio, ?PDO $pdo = null): ?string
    {
        require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'controle' . DIRECTORY_SEPARATOR . 'EmailControle.php';

        if (!$socio->getEmail()) {
            return 'Não há um e-mail cadastrado para este CPF/CNPJ. Informe um e-mail para receber o pagamento.';
        }

        $emailControle = new EmailControle($pdo);

        if (!$emailControle->isEnabled() || !$emailControle->isConfigured()) {
            return 'O envio de pagamentos por e-mail não está disponível no momento. Entre em contato com a instituição.';
        }

        return null;
    }

    /**
     * Sócio sem e-mail cadastrado informa um e-mail no formulário de
     * contribuição só pra receber este pagamento: ele é aplicado no objeto
     * em memória (envio do link e dados do pagador no gateway) e nunca é
     * gravado no cadastro. Quem já tem e-mail cadastrado não consegue
     * trocar o destino por aqui — o campo do formulário é ignorado.
     */
    public static function aplicarEmailEnvio(Socio $socio): Socio
    {
        if ($socio->getEmail()) {
            return $socio;
        }

        $email = trim((string) filter_input(INPUT_POST, 'email'));

        if ($email === '') {
            return $socio;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('O e-mail informado não é válido.', 400);
        }

        return $socio->setEmail($email);
    }

    /**
     * Monta a resposta enviada ao front-end quando um link de pagamento é
     * gerado pelo fluxo de contribuição pública: o link nunca aparece na
     * resposta, é sempre enviado por email pro sócio. Usado por
     * ContribuicaoLogController e pelos services de boleto (Mercado Pago,
     * Pagar.me) — centralizado aqui pra não duplicar a mesma lógica de
     * envio nos três lugares.
     */
    public static function responderLinkGerado(string $link, Socio $socio, string $tipoDocumento, ?PDO $pdo = null): array
    {
        require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'controle' . DIRECTORY_SEPARATOR . 'EmailControle.php';

        $emailControle = new EmailControle($pdo);

        if (self::motivoImpedimentoEnvioLink($socio, $pdo) !== null) {
            return ['erro' => "O $tipoDocumento foi gerado, mas não foi possível enviá-lo por email. Entre em contato com o suporte."];
        }

        $mensagem = sprintf(
            '<p>Prezado(a) %s,</p><p>Seu %s foi gerado com sucesso, agradecemos pelo interesse em contribuir com nossa instituição. Acesse pelo link abaixo:</p><p><a href="%s">%s</a></p></p><p>Caso você não tenha solicitado este documento, ignore este email.</p>',
            htmlspecialchars($socio->getNome()),
            $tipoDocumento,
            htmlspecialchars($link),
            htmlspecialchars($link)
        );

        $resultadoEmail = $emailControle->enviarEmail(
            $socio->getEmail(),
            'Seu ' . $tipoDocumento . ' está pronto',
            $mensagem,
            $socio->getNome()
        );

        if (!$resultadoEmail['success']) {
            return ['erro' => "O $tipoDocumento foi gerado, mas houve um erro ao enviar o email: " . $resultadoEmail['message']];
        }

        return ['mensagem' => ucfirst($tipoDocumento) . ' gerado! Enviamos o link de acesso para o seu email.'];
    }

    /**
     * Calcula as datas de vencimento de parcelas com intervalo específico
     * 
     * @param int $intervalo Intervalo em meses entre as parcelas
     * @param int $qtd_p Quantidade de parcelas
     * @param string $diaVencimento Data inicial no formato Y-m-d
     * @return array Array com as datas de vencimento em formato Y-m-d
     */
    public static function mensalidadeInterna(int $intervalo, int $qtd_p, string $diaVencimento)
    {
        $datasVencimento = [];

        if (empty($diaVencimento)) {
            echo json_encode('O dia de vencimento de uma parcela não pode ser vazio');
            exit();
        }

        $dia = explode('-', $diaVencimento)[2];

        // Pegar a data informada
        $dataAtual = new DateTime($diaVencimento);

        // Iterar sobre a quantidade de parcelas
        for ($i = 0; $i < $qtd_p; $i++) {
            // Clonar a data atual para evitar modificar o objeto original
            $dataVencimento = clone $dataAtual;

            //incremento de meses
            $incremento = $intervalo * $i;

            // Adicionar os meses de acordo com o índice da parcela
            $dataVencimento->modify("+{$incremento} month");

            //verificar se o dia de dataVencimento é diferente de $dia, se forem diferentes
            //subtrair um mês e modificar para o último dia
            if ($dataVencimento->format('d') != $dia) {
                $dataVencimento->modify('last day of previous month');
            }

            // Adicionar a data formatada ao array
            $datasVencimento[] = $dataVencimento->format('Y-m-d');
        }
        return $datasVencimento;
    }

    /**
     * Sanitiza HTML de conteúdo rico (ex: texto de despacho vindo do CKEditor),
     * mantendo apenas tags de formatação em uma allowlist e removendo todos os
     * atributos (inclusive style e event handlers). Tags fora da allowlist são
     * desembrulhadas (mantém o conteúdo/texto), exceto tags perigosas
     * (script, style, iframe, object, embed), que são removidas por completo.
     *
     * Faz um html_entity_decode() antes de sanitizar para recuperar registros
     * gravados entre 2026-04-06 e a correção deste método, quando o texto do
     * despacho era erroneamente gravado já com "<" e ">" convertidos em
     * entidades numéricas (ex.: "&#60;p&#62;"), fazendo com que a formatação
     * original aparecesse como texto literal em vez de ser renderizada.
     */
    public static function sanitizarHtmlRico(?string $html): string
    {
        if (!is_string($html) || $html === '') {
            return '';
        }

        $html = html_entity_decode($html, ENT_QUOTES, 'UTF-8');

        $tagsPermitidas = ['p', 'span', 'a', 'br', 'b', 'strong', 'i', 'em', 'u', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote'];
        $tagsRemoverConteudo = ['script', 'style', 'iframe', 'object', 'embed', 'noscript'];

        $dom = new DOMDocument();
        $erroAnterior = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div>' . $html . '</div>',
            LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED
        );
        libxml_clear_errors();
        libxml_use_internal_errors($erroAnterior);

        $raiz = $dom->getElementsByTagName('div')->item(0);

        if (!$raiz) {
            return '';
        }

        self::sanitizarNoHtml($raiz, $tagsPermitidas, $tagsRemoverConteudo);

        $resultado = '';
        foreach (iterator_to_array($raiz->childNodes) as $filho) {
            $resultado .= $dom->saveHTML($filho);
        }

        return $resultado;
    }

    private static function sanitizarNoHtml(DOMNode $no, array $tagsPermitidas, array $tagsRemoverConteudo): void
    {
        foreach (iterator_to_array($no->childNodes) as $filho) {
            if ($filho->nodeType === XML_COMMENT_NODE) {
                $no->removeChild($filho);
                continue;
            }

            if ($filho->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            $tag = strtolower($filho->nodeName);

            if (in_array($tag, $tagsRemoverConteudo, true)) {
                $no->removeChild($filho);
                continue;
            }

            if ($filho->hasAttributes()) {
                foreach (iterator_to_array($filho->attributes) as $atributo) {
                    if ($atributo->nodeName === 'style') {
                        $styleSeguro = self::sanitizarAtributoStyle($atributo->nodeValue);

                        if ($styleSeguro !== null) {
                            $filho->setAttribute('style', $styleSeguro);
                            continue;
                        }
                    }

                    if ($tag === 'a' && $atributo->nodeName === 'href') {
                        $hrefSeguro = self::sanitizarAtributoHref($atributo->nodeValue);

                        if ($hrefSeguro !== null) {
                            $filho->setAttribute('href', $hrefSeguro);
                            continue;
                        }
                    }

                    if ($tag === 'a' && $atributo->nodeName === 'target') {
                        $targetsPermitidos = ['_blank', '_self', '_parent', '_top'];

                        if (in_array($atributo->nodeValue, $targetsPermitidos, true)) {
                            $filho->setAttribute('target', $atributo->nodeValue);
                            continue;
                        }
                    }

                    $filho->removeAttribute($atributo->nodeName);
                }
            }

            if ($tag === 'a' && $filho->getAttribute('target') === '_blank') {
                // Evita reverse tabnabbing: a página aberta em nova aba não deve
                // conseguir controlar window.opener da página original.
                $filho->setAttribute('rel', 'noopener noreferrer');
            }

            self::sanitizarNoHtml($filho, $tagsPermitidas, $tagsRemoverConteudo);

            if (!in_array($tag, $tagsPermitidas, true)) {
                while ($filho->firstChild) {
                    $no->insertBefore($filho->firstChild, $filho);
                }
                $no->removeChild($filho);
            }
        }
    }

    /**
     * Valida o href de um link, permitindo apenas URLs relativas (sem scheme)
     * ou com scheme http/https/mailto. Bloqueia javascript:, data:, vbscript:
     * e qualquer outro scheme, inclusive variantes ofuscadas com caracteres de
     * controle embutidos (ex.: "java\tscript:"), que navegadores ignoram ao
     * interpretar o scheme. Retorna null se o valor não for seguro.
     */
    private static function sanitizarAtributoHref(string $href): ?string
    {
        $href = preg_replace('/[\x00-\x1F\x7F]+/', '', $href);
        $href = trim($href);

        if ($href === '') {
            return null;
        }

        $scheme = parse_url($href, PHP_URL_SCHEME);

        if ($scheme === null) {
            // Sem scheme: URL relativa (ex.: "pagina.php", "/caminho", "#ancora") — segura
            return $href;
        }

        $schemesPermitidos = ['http', 'https', 'mailto'];

        if (!in_array(strtolower($scheme), $schemesPermitidos, true)) {
            return null;
        }

        return $href;
    }

    /**
     * Filtra um atributo style, mantendo apenas as declarações de color e
     * background-color cujo valor bate com um formato seguro conhecido
     * (nome de cor, hexadecimal ou rgb()/rgba()). Qualquer outra propriedade
     * ou valor fora desse formato é descartado — nunca copia o valor bruto
     * do cliente para a saída. Retorna null se nenhuma declaração sobrar.
     */
    private static function sanitizarAtributoStyle(string $style): ?string
    {
        $propriedadesPermitidas = ['color', 'background-color'];
        $declaracoesSeguras = [];

        foreach (explode(';', $style) as $declaracao) {
            $partes = explode(':', $declaracao, 2);

            if (count($partes) !== 2) {
                continue;
            }

            $propriedade = strtolower(trim($partes[0]));
            $valor = trim($partes[1]);

            if (!in_array($propriedade, $propriedadesPermitidas, true) || !self::valorCssDeCorEhSeguro($valor)) {
                continue;
            }

            $declaracoesSeguras[] = "$propriedade: $valor";
        }

        if (empty($declaracoesSeguras)) {
            return null;
        }

        return implode('; ', $declaracoesSeguras);
    }

    private static function valorCssDeCorEhSeguro(string $valor): bool
    {
        // Nome de cor (ex.: red, cornflowerblue) — só letras, sem parênteses/dois-pontos/barras
        if (preg_match('/^[a-zA-Z]+$/', $valor)) {
            return true;
        }

        // Hexadecimal (#fff ou #ffffff)
        if (preg_match('/^#[0-9a-fA-F]{3}(?:[0-9a-fA-F]{3})?$/', $valor)) {
            return true;
        }

        // rgb()/rgba()
        if (preg_match('/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(?:,\s*(?:0|1|0?\.\d+)\s*)?\)$/', $valor)) {
            return true;
        }

        return false;

    }
}
