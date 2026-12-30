<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . "html" . DIRECTORY_SEPARATOR . "seguranca" . DIRECTORY_SEPARATOR . "sessaoCookie.php";
if (session_status() === PHP_SESSION_NONE) {
    iniciarSessaoWeb();
}

require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'config.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Csrf.php';
require_once ROOT . '/classes/LoginHelper.php';
include_once ROOT . "/dao/Conexao.php";
include_once ROOT . '/classes/Funcionario.php';
include_once ROOT . '/classes/QuadroHorario.php';
include_once ROOT . '/dao/FuncionarioDAO.php';
include_once ROOT . '/dao/IdentificadorRegistroProfissionalDAO.php';
require_once ROOT . '/classes/SaudeEspecialidade.php';
include_once ROOT . '/dao/SaudeEspecialidadeDAO.php';
include_once ROOT . '/dao/QuadroHorarioDAO.php';
include_once ROOT . '/dao/PermissaoDAO.php';
require_once ROOT . '/classes/Util.php';
require_once dirname(__FILE__, 2) . '/html/geral/msg.php';


class FuncionarioControle
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        isset($pdo) ? $this->pdo = $pdo : $this->pdo = Conexao::connect();
    }

    public function incluirEspecialidadeSaude(): void
    {
        $dados = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($dados)) {
            throw new InvalidArgumentException('Requisição inválida.', 400);
        }
        if (!Csrf::validateToken($dados['csrf_token'] ?? '')) {
            throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);
        }

        $descricao = $dados['descricao'] ?? '';
        if (!is_string($descricao)) {
            throw new InvalidArgumentException('A descrição da especialidade deve ser um texto.', 400);
        }

        $especialidade = new SaudeEspecialidade($descricao);
        $resultado = (new SaudeEspecialidadeDAO($this->pdo))->criarOuObter($especialidade);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'sucesso',
            'id' => $resultado['id'],
            'descricao' => $resultado['descricao'],
            'reutilizada' => $resultado['reutilizada'],
        ], JSON_UNESCAPED_UNICODE);
    }
    /**
     * Recebe uma data no formato dd/mm/yyyy e retorna no formato yyyy/mm/dd
     */
    public function formatoDataYMD($data): string // <-- Deveria estar em uma classe modelo de data, ou mesmo usar as funções nativas do PHP para essa funcionalidade

    {
        $dataArray = explode("/", $data);

        $dataAmericana = $dataArray[2] . '-' . $dataArray[1] . '-' . $dataArray[0];

        return $dataAmericana;
    }

    private function validarDataAdmissao(string $dataNascimento, string $dataAdmissao): void
    {
        $nascimento = new DateTime($dataNascimento);
        $admissao = new DateTime($dataAdmissao);

        if ($admissao <= $nascimento) {
            throw new InvalidArgumentException('Data de admissão deve ser posterior à data de nascimento.', 412);
        }

        $nascimentoMais14 = (clone $nascimento)->add(new DateInterval('P14Y'));
        if ($admissao < $nascimentoMais14) {
            throw new InvalidArgumentException('A data de admissão deve respeitar a idade mínima de 14 anos do funcionário.', 412);
        }
    }

    private function validarIdQuadroHorario($valor, string $campo): int
    {
        $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $mensagem = $campo === 'escala'
                ? 'Selecione uma escala válida para a carga horária.'
                : 'Selecione um tipo válido para a carga horária.';
            throw new InvalidArgumentException($mensagem, 400);
        }

        return $id;
    }

    /**
     * Recebe dois parâmetros no formato HH:mm e retorna a soma deles de acordo com o sistema sexagesimal.
     */
    function somarHoras($subtotal1, $subtotal2)
    {
        $hora1 = explode(":", $subtotal1);
        $hora2 = explode(":", $subtotal2);

        if (sizeof($hora1) > 1 && sizeof($hora2) > 1) {
            $tempoTotal = (intval($hora1[0]) * 60) + (intval($hora2[0]) * 60) + intval($hora1[1]) + intval($hora2[1]);

            $horaTotal = floor($tempoTotal / 60);
            $minutoTotal = $tempoTotal % 60;

            if (strlen($minutoTotal) == 1) {
                $minutoTotal = "0" . $minutoTotal;
            }

            if (strlen($horaTotal) == 1) {
                $horaTotal = "0" . $horaTotal;
            }

            $final = $horaTotal . ":" . $minutoTotal;

            return $final;
        }
        return '';
    }

    /**
     * Recebe como parâmetros as horas de entrada e saida do expediente no formato HH:mm e retorna o total de tempo entre elas.
     * Suporta turnos noturnos (quando a saída é menor que a entrada, considera próximo dia).
     * 
     * @param string $entrada Hora em formato HH:mm
     * @param string $saida Hora em formato HH:mm
     * @param bool $permitirTurnoNoturno Se true, permite turnos noturnos; se false, valida horário direto
     * @return string Tempo em formato HH:mm ou mensagem de erro
     */
    function calcularHora($entrada, $saida, $permitirTurnoNoturno = true)
    {
        // Se ambas as horas estão vazias, retorna vazio (intervalo opcional)
        if (empty($entrada) && empty($saida)) {
            return '00:00';
        }

        // Se só uma está preenchida, é inválido
        if ((empty($entrada) && !empty($saida)) || (!empty($entrada) && empty($saida))) {
            throw new InvalidArgumentException('Entrada e saída devem ser preenchidas juntas.');
        }

        $hora1 = explode(":", $entrada);
        $hora2 = explode(":", $saida);

        if (sizeof($hora1) < 2 || sizeof($hora2) < 2) {
            throw new InvalidArgumentException('Formato de hora inválido. Use HH:mm.');
        }

        $entrada_minutos = intval($hora1[0]) * 60 + intval($hora1[1]);
        $saida_minutos = intval($hora2[0]) * 60 + intval($hora2[1]);

        // Validar intervalo válido de minutos (0-1439)
        if ($entrada_minutos < 0 || $entrada_minutos > 1439 || $saida_minutos < 0 || $saida_minutos > 1439) {
            throw new InvalidArgumentException('Horas inválidas. Use valores entre 00:00 e 23:59.');
        }

        $horaTotal = $saida_minutos - $entrada_minutos;

        // Se for negativo, é um turno noturno (passa de um dia para outro)
        if ($horaTotal < 0) {
            if (!$permitirTurnoNoturno) {
                throw new InvalidArgumentException('Horário de saída não pode ser anterior ao de entrada.');
            }
            // Adiciona 24 horas para turnos noturnos
            $horaTotal += 1440; // 24 * 60 minutos
        }

        // Validação extra: se a carga horária calculada é 0, é inválido
        if ($horaTotal == 0) {
            throw new InvalidArgumentException('Entrada e saída não podem ser iguais.');
        }

        $horaTotalHoras = floor($horaTotal / 60);
        $minutoTotal = $horaTotal % 60;

        if (strlen($minutoTotal) == 1) {
            $minutoTotal = "0" . $minutoTotal;
        }

        if (strlen($horaTotalHoras) == 1) {
            $horaTotalHoras = "0" . $horaTotalHoras;
        }

        return $horaTotalHoras . ":" . $minutoTotal;
    }

    public function verificarHorario()
    {
        extract($_REQUEST);

        $horarioCampos = [
            'escala',
            'tipoCargaHoraria',
            'entrada1',
            'saida1',
            'entrada2',
            'saida2',
            'folgaSeg',
            'folgaTer',
            'folgaQua',
            'folgaQui',
            'folgaSex',
            'folgaSab',
            'folgaDom',
            'folgaAlternado',
            'trabSeg',
            'trabTer',
            'trabQua',
            'trabQui',
            'trabSex',
            'trabSab',
            'trabDom',
            'plantao'
        ];

        $temHorario = false;
        foreach ($horarioCampos as $campo) {
            if (array_key_exists($campo, $_REQUEST) && $_REQUEST[$campo] !== null && $_REQUEST[$campo] !== '') {
                $temHorario = true;
                break;
            }
        }

        if (!$temHorario) {
            throw new InvalidArgumentException('Informe uma escala e um tipo para a carga horária.', 400);
        }

        $escala = $this->validarIdQuadroHorario($escala ?? null, 'escala');
        $tipoCargaHoraria = $this->validarIdQuadroHorario($tipoCargaHoraria ?? null, 'tipo');

        if ((!isset($entrada1)) || (empty($entrada1))) {
            $entrada1 = '';
        }
        if ((!isset($saida1)) || (empty($saida1))) {
            $saida1 = '';
        }
        if ((!isset($entrada2)) || (empty($entrada2))) {
            $entrada2 = '';
        }
        if ((!isset($saida2)) || (empty($saida2))) {
            $saida2 = '';
        }

        $hasHorarioData = !empty($entrada1) || !empty($saida1) || !empty($entrada2) || !empty($saida2);
        $hasDiaTrabalhado = isset($trabSeg) || isset($trabTer) || isset($trabQua) || isset($trabQui) || isset($trabSex) || isset($trabSab) || isset($trabDom);
        $hasFolga = isset($folgaSeg) || isset($folgaTer) || isset($folgaQua) || isset($folgaQui) || isset($folgaSex) || isset($folgaSab) || isset($folgaDom) || isset($folgaAlternado);

        // If only schedule type/escala were provided without actual period/day details, accept an empty schedule.
        if (!$hasHorarioData && !$hasDiaTrabalhado && !$hasFolga && !isset($plantao)) {
            $horario = new QuadroHorario();
            $horario->setEscala($escala);
            $horario->setTipo($tipoCargaHoraria);
            $horario->setCarga_horaria(null);
            $horario->setEntrada1('');
            $horario->setSaida1('');
            $horario->setEntrada2('');
            $horario->setSaida2('');
            $horario->setTotal('');
            $horario->setDias_trabalhados(null);
            $horario->setFolga('');
            return $horario;
        }

        // Calcula as horas com validação de turnos noturnos
        try {
            $subtotal1 = $this->calcularHora($entrada1, $saida1);
            $subtotal2 = $this->calcularHora($entrada2, $saida2);
            $total = $this->somarHoras($subtotal1, $subtotal2);
        } catch (InvalidArgumentException $e) {
            throw new InvalidArgumentException('Erro na validação de horários: ' . $e->getMessage(), 400);
        }

        // Se não houver nenhuma hora preenchida, valida que existe formação de horário
        if (empty($total) || $total === '00:00') {
            if (isset($plantao)) {
                $total = '00:00';
            } else {
                throw new InvalidArgumentException('É necessário informar pelo menos um período de trabalho (entrada e saída).', 400);
            }
        }

        $diasTrabalhados = array();
        $folgas = array();

        // Coleta dias de folga
        if (isset($folgaSeg)) {
            array_push($folgas, $folgaSeg);
        }
        if (isset($folgaTer)) {
            array_push($folgas, $folgaTer);
        }
        if (isset($folgaQua)) {
            array_push($folgas, $folgaQua);
        }
        if (isset($folgaQui)) {
            array_push($folgas, $folgaQui);
        }
        if (isset($folgaSex)) {
            array_push($folgas, $folgaSex);
        }
        if (isset($folgaSab)) {
            array_push($folgas, $folgaSab);
        }
        if (isset($folgaDom)) {
            array_push($folgas, $folgaDom);
        }
        if (isset($folgaAlternado)) {
            array_push($folgas, $folgaAlternado);
        }

        $folga = implode(",", $folgas);

        // Coleta dias trabalhados
        if (isset($trabSeg)) {
            array_push($diasTrabalhados, $trabSeg);
        }
        if (isset($trabTer)) {
            array_push($diasTrabalhados, $trabTer);
        }
        if (isset($trabQua)) {
            array_push($diasTrabalhados, $trabQua);
        }
        if (isset($trabQui)) {
            array_push($diasTrabalhados, $trabQui);
        }
        if (isset($trabSex)) {
            array_push($diasTrabalhados, $trabSex);
        }
        if (isset($trabSab)) {
            array_push($diasTrabalhados, $trabSab);
        }
        if (isset($trabDom)) {
            array_push($diasTrabalhados, $trabDom);
        }

        $diasMultiplicados = count($diasTrabalhados);

        // Validação: Deve existir pelo menos 1 dia trabalhado
        // EXCETO se for Plantão 12/36
        if ($diasMultiplicados === 0 && !isset($plantao)) {
            throw new InvalidArgumentException('É necessário selecionar pelo menos 1 dia trabalhado.', 400);
        }

        // Validação: Se platão, deve ser único
        if (isset($plantao) && $diasMultiplicados > 0) {
            throw new InvalidArgumentException('Plantão não pode ser combinado com outros dias trabalhados.', 400);
        }

        if ($total) {
            $arrayHorasDiarias = explode(":", $total);
            $minutosDiarios = intval($arrayHorasDiarias[0]) * 60 + intval($arrayHorasDiarias[1]);
            $minutosDiarios = $minutosDiarios * $diasMultiplicados;
            $minutosDiarios = $minutosDiarios * 4;

            $horaTotal = floor($minutosDiarios / 60);
            $minutoTotal = $minutosDiarios % 60;

            if (strlen($minutoTotal) == 1) {
                $minutoTotal = "0" . $minutoTotal;
            }

            if (strlen($horaTotal) == 1) {
                $horaTotal = "0" . $horaTotal;
            }

            $carga_horaria = $horaTotal . ":" . $minutoTotal;

            if (isset($plantao)) {
                $dias_trabalhados = $plantao;
                $carga_horaria = 174;
            }
        } else {
            $dias_trabalhados = null;
            $carga_horaria = null;
        }

        $dias_trabalhados = implode(",", $diasTrabalhados);

        $horario = new QuadroHorario();

        $horario->setEscala($escala);
        $horario->setTipo($tipoCargaHoraria);
        $horario->setCarga_horaria($carga_horaria);
        $horario->setEntrada1($entrada1);
        $horario->setSaida1($saida1);
        $horario->setEntrada2($entrada2);
        $horario->setSaida2($saida2);
        $horario->setTotal($total);
        $horario->setDias_trabalhados($dias_trabalhados);
        $horario->setFolga($folga);

        return $horario;
    }

    /**
     * Valida o cargo informado e o devolve como inteiro, barrando a concessão
     * do cargo de Administrador (id 1) por quem não é o administrador do sistema.
     *
     * A checagem e a gravação precisam usar este mesmo valor.
     */
    private function validarCargoConcedido($cargo): int
    {
        $idCargo = filter_var($cargo, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($idCargo === false) {
            throw new InvalidArgumentException('O cargo informado é inválido.', 412);
        }

        if ($idCargo === 1 && !(new FuncionarioDAO())->verificaAdm($_SESSION['id_pessoa'] ?? 0)) {
            throw new InvalidArgumentException('Acesso negado: Apenas administradores podem conceder o cargo de Administrador.', 403);
        }

        return $idCargo;
    }

    /**Extrai os dados de uma requisição e retorna um objeto do tipo Funcionario*/
    public function verificarFuncionario()
    {
        extract($_REQUEST);

        if ((!isset($nome)) || (empty($nome))) {
            http_response_code(412);
            header('Location: ../html/funcionario.html?msg=Nome do funcionario não informado. Por favor, informe um nome!');
            exit();
        }

        if ((!isset($sobrenome)) || (empty($sobrenome))) {
            http_response_code(412);
            header('Location: ../html/funcionario.html?msg=Sobrenome do funcionario não informado. Por favor, informe um sobrenome!');
            exit();
        }
        Util::validarNomePessoaOuLancar($nome, 'nome', 412);
        Util::validarNomePessoaOuLancar($sobrenome, 'sobrenome', 412);
        if ((!isset($gender)) || (empty($gender))) {
            http_response_code(412);
            header('Location: ../html/funcionario.html?msg=Sexo do funcionario não informado. Por favor, informe um sexo!');
            exit();
        }

        if ((!isset($cargo)) || (empty($cargo))) {
            throw new InvalidArgumentException('Cargo do funcionário não informado. Por favor, informe um cargo.', 412);
        }

        if ((!isset($email)) || (empty($email))) {
            $email = '';
        }

        if ((!isset($telefone)) || (empty($telefone))) {
            $telefone = '';
        }

        if ((!isset($nascimento)) || (empty($nascimento))) {
            http_response_code(412);
            header('Location: ../html/funcionario.html?msg=Data de nascimento do funcionario não informado. Por favor, informe uma data de nascimento!');
            exit();
        }

        if ((!isset($nome_pai)) || (empty($nome_pai))) {
            $nome_pai = '';
        }

        if ((!isset($nome_mae)) || (empty($nome_mae))) {
            $nome_mae = '';
        }
        Util::validarNomePessoaOpcionalOuLancar($nome_pai, 'nome do pai', 412);
        Util::validarNomePessoaOpcionalOuLancar($nome_mae, 'nome da mãe', 412);

        if ((!isset($sangue)) || (empty($sangue))) {
            $sangue = '';
        }

        if ((!isset($cep)) || empty(($cep))) {
            $cep = '';
        }

        if ((!isset($uf)) || empty(($uf))) {
            $uf = '';
        }

        if ((!isset($cidade)) || empty(($cidade))) {
            $cidade = '';
        }

        if ((!isset($bairro)) || empty(($bairro))) {
            $bairro = '';
        }

        if ((!isset($rua)) || empty(($rua))) {
            $rua = '';
        }

        if ((!isset($numero_residencia)) || empty(($numero_residencia))) {
            $numero_residencia = "";
        }

        if ((!isset($complemento)) || (empty($complemento))) {
            $complemento = '';
        }

        if ((!isset($ibge)) || (empty($ibge))) {
            $ibge = '';
        }

        if ((!isset($rg)) || empty(($rg))) {
            $rg = '';
        }

        if ((!isset($orgao_emissor)) || empty(($orgao_emissor))) {
            $orgao_emissor = '';
        }

        if ((!isset($data_expedicao)) || (empty($data_expedicao))) {
            $data_expedicao = '';
        }

        if ((!isset($cpf)) || (empty($cpf))) {
            http_response_code(412);
            header('Location: ../html/funcionario.html?msg=CPF do funcionario não informado. Por favor, informe um CPF!');
            exit();
        }

        if ((!isset($pis)) || (empty($pis))) {
            $pis = '';
        }

        if ((!isset($ctps)) || (empty($ctps))) {
            $ctps = '';
        }

        if ((!isset($uf_ctps)) || (empty($uf_ctps))) {
            $uf_ctps = '';
        }

        if ((!isset($titulo_eleitor)) || (empty($titulo_eleitor))) {
            $titulo_eleitor = '';
        }

        if ((!isset($zona_eleitoral)) || (empty($zona_eleitoral))) {
            $zona_eleitoral = '';
        }

        if ((!isset($secao_titulo_eleitor)) || (empty($secao_titulo_eleitor))) {
            $secao_titulo_eleitor = '';
        }

        if ((!isset($data_admissao)) || (empty($data_admissao))) {
            http_response_code(412);
            header('Location: ../html/funcionario.html?msg=Data de Admissão do funcionario não informada. Por favor, informe a data de admissao!');
            exit();
        }

        if ((!isset($situacao)) || (empty($situacao))) {
            throw new InvalidArgumentException('Situação do funcionário não informada. Por favor, informe a situação.', 412);
        }

        if ((!isset($certificado_reservista_numero)) || (empty($certificado_reservista_numero))) {
            $certificado_reservista_numero = '';
        }

        if ((!isset($certificado_reservista_serie)) || (empty($certificado_reservista_serie))) {
            $certificado_reservista_serie = '';
        }

        $cns = isset($_POST['cns']) ? trim($_POST['cns']) : '';
        if ($cns !== '' && !Util::validaCNS($cns)) {
            http_response_code(412);
            header('Location: ../html/funcionario/cadastro_funcionario.php?cpf=' . htmlspecialchars($cpf ?? '') . '&msg=O CNS informado não é válido. Deve conter 15 dígitos.');
            exit();
        }

        if (!Util::validarCPF($cpf)) {
            http_response_code(412);
            header('Location: ../html/funcionario.html?msg=O CPF informado é inválido.');
            exit();
        }

        if (!empty($data_expedicao) && !empty($nascimento) && strtotime($data_expedicao) < strtotime($nascimento)) {
            http_response_code(412);
            $_SESSION['erro'] = 'A data de expedição é anterior ao nascimento. Por favor, informa uma data válida!';
            header('Location: ../html/funcionario/cadastro_funcionario.php?cpf=' . htmlspecialchars($cpf));
            exit;
        }


        $imagemBase64 = filter_input(INPUT_POST, 'imagem_base64', FILTER_UNSAFE_RAW);
        if (!empty($imagemBase64)) {
            if (preg_match('#^data:image/[^;]+;base64,#i', $imagemBase64)) {
                $imagemBase64 = preg_replace('#^data:image/[^;]+;base64,#i', '', $imagemBase64);
            }

            $imgperfil = base64_encode(base64_decode($imagemBase64, true) ?: '');
            if ($imgperfil === '') {
                $imgperfil = '';
            }
        } elseif ((!isset($_SESSION['imagem'])) || (empty($_SESSION['imagem']))) {
            $imgperfil = '';
        } else {
            $imgperfil = base64_encode($_SESSION['imagem']);
            unset($_SESSION['imagem']);
        }

        $senha = '';
        $funcionario = new Funcionario($cpf, $nome, $sobrenome, $gender, $nascimento, $rg, $orgao_emissor, $data_expedicao, $nome_mae, $nome_pai, $sangue, $senha, $email, $telefone, $imgperfil, $cep, $uf, $cidade, $bairro, $rua, $numero_residencia, $complemento, $ibge);
        $funcionario->setData_admissao($data_admissao);
        $funcionario->setPis($pis);
        $funcionario->setCtps($ctps);
        $funcionario->setUf_ctps($uf_ctps);
        $funcionario->setNumero_titulo($titulo_eleitor);
        $funcionario->setZona($zona_eleitoral);
        $funcionario->setSecao($secao_titulo_eleitor);
        $funcionario->setCertificado_reservista_numero($certificado_reservista_numero);
        $funcionario->setCertificado_reservista_serie($certificado_reservista_serie);
        $funcionario->setId_situacao($situacao);
        $funcionario->setId_cargo($this->validarCargoConcedido($cargo));
        $funcionario->setCns($cns !== '' ? $cns : null);

        return $funcionario;
    }

    public function verificarExistente()
    {
        extract($_REQUEST);
        if ((!isset($nome)) || (empty($nome))) {
            $nome = 'Pessoa existente';
        }

        if ((!isset($sobrenome)) || (empty($sobrenome))) {
            $sobrenome = '';
        }
        Util::validarNomePessoaOuLancar($nome, 'nome', 412);
        Util::validarNomePessoaOuLancar($sobrenome, 'sobrenome', 412);
        if ((!isset($gender)) || (empty($gender))) {
            $gender = '';
        }
        if ((!isset($cargo)) || (empty($cargo))) {
            $msg .= "Cargo do funcionario não informado. Por favor, informe um cargo!";
            header('Location: ../html/funcionario.html?msg=' . $msg);
        }
        if ((!isset($email)) || (empty($email))) {
            $email = '';
        }
        if ((!isset($telefone)) || (empty($telefone))) {
            $telefone = 'null';
        }
        if ((!isset($nascimento)) || (empty($nascimento))) {
            $nascimento = '';
        }
        if ((!isset($nome_pai)) || (empty($nome_pai))) {
            $nome_pai = '';
        }
        if ((!isset($nome_mae)) || (empty($nome_mae))) {
            $nome_mae = '';
        }
        Util::validarNomePessoaOpcionalOuLancar($nome_pai, 'nome do pai', 412);
        Util::validarNomePessoaOpcionalOuLancar($nome_mae, 'nome da mãe', 412);
        if ((!isset($sangue)) || (empty($sangue))) {
            $sangue = '';
        }
        if ((!isset($cep)) || empty(($cep))) {
            $cep = '';
        }
        if ((!isset($uf)) || empty(($uf))) {
            $uf = '';
        }
        if ((!isset($cidade)) || empty(($cidade))) {
            $cidade = '';
        }
        if ((!isset($bairro)) || empty(($bairro))) {
            $bairro = '';
        }
        if ((!isset($rua)) || empty(($rua))) {
            $rua = '';
        }
        if ((!isset($numero_residencia)) || empty(($numero_residencia))) {
            $numero_residencia = "";
        }
        if ((!isset($complemento)) || (empty($complemento))) {
            $complemento = '';
        }
        if ((!isset($ibge)) || (empty($ibge))) {
            $ibge = '';
        }
        if ((!isset($rg)) || empty(($rg))) {
            $msg .= "RG do funcionario não informado. Por favor, informe um rg!";
            header('Location: ../html/funcionario.html?msg=' . $msg);
        }
        if ((!isset($orgao_emissor)) || empty(($orgao_emissor))) {
            $msg .= "Órgão emissor do funcionario não informado. Por favor, informe o órgão emissor!";
            header('Location: ../html/funcionario.html?msg=' . $msg);
        }
        if ((!isset($data_expedicao)) || (empty($data_expedicao))) {
            $msg .= "Data de expedição do rg do funcionario não informado. Por favor, informe um data de expedição!";
            header('Location: ../html/funcionario.html?msg=' . $msg);
        }
        if ((!isset($cpf)) || (empty($cpf))) {
            $cpf = '';
        }
        if ((!isset($pis)) || (empty($pis))) {
            $pis = '';
        }
        if ((!isset($ctps)) || (empty($ctps))) {
            $ctps = 'NULL';
        }
        if ((!isset($uf_ctps)) || (empty($uf_ctps))) {
            $uf_ctps = '';
        }
        if ((!isset($titulo_eleitor)) || (empty($titulo_eleitor))) {
            $titulo_eleitor = '';
        }
        if ((!isset($zona_eleitoral)) || (empty($zona_eleitoral))) {
            $zona_eleitoral = '';
        }
        if ((!isset($secao_titulo_eleitor)) || (empty($secao_titulo_eleitor))) {
            $secao_titulo_eleitor = '';
        }

        if ((!isset($data_admissao)) || (empty($data_admissao))) {
            $msg .= "Data de Admissão do funcionario não informada. Por favor, informe a data de admissão!";
            header('Location: ../html/funcionario.html?msg=' . $msg);
        }
        if ((!isset($situacao)) || (empty($situacao))) {
            $msg .= "Situação do funcionario não informada. Por favor, informe a situação!";
            header('Location: ../html/funcionario.html?msg=' . $msg);
        }

        if ((!isset($certificado_reservista_numero)) || (empty($certificado_reservista_numero))) {
            $certificado_reservista_numero = '';
        }
        if ((!isset($certificado_reservista_serie)) || (empty($certificado_reservista_serie))) {
            $certificado_reservista_serie = '';
        }

        if ((!isset($_SESSION['imagem'])) || (empty($_SESSION['imagem']))) {
            $imgperfil = '';
        } else {
            $imgperfil = base64_encode($_SESSION['imagem']);
            unset($_SESSION['imagem']);
        }

        $senha = '';
        $funcionario = $funcionario = new Funcionario($cpf, $nome, $sobrenome, $gender, $nascimento, $rg, $orgao_emissor, $data_expedicao, $nome_mae, $nome_pai, $sangue, $senha, $email, $telefone, $imgperfil, $cep, $uf, $cidade, $bairro, $rua, $numero_residencia, $complemento, $ibge);
        $funcionario->setData_admissao($data_admissao);
        $funcionario->setPis($pis);
        $funcionario->setCtps($ctps);
        $funcionario->setUf_ctps($uf_ctps);
        $funcionario->setNumero_titulo($titulo_eleitor);
        $funcionario->setZona($zona_eleitoral);
        $funcionario->setSecao($secao_titulo_eleitor);
        $funcionario->setCertificado_reservista_numero($certificado_reservista_numero);
        $funcionario->setCertificado_reservista_serie($certificado_reservista_serie);
        $funcionario->setId_situacao($situacao);
        $funcionario->setId_cargo($this->validarCargoConcedido($cargo));

        return $funcionario;
    }

    public function verificarSenha($nova_senha, $confirmar_senha, $id_pessoa, $senha_antiga)
    {
        try {
            if (empty($nova_senha) || empty($confirmar_senha) || empty($senha_antiga)) {
                return 1; // campos obrigatórios ausentes
            }

            if ($nova_senha !== $confirmar_senha) {
                return 2; // nova senha e confirmação não conferem
            }

            $funcionarioDAO = new FuncionarioDAO();
            $senha_armazenada = $funcionarioDAO->getSenhaByIdPessoa((int) $id_pessoa);

            // Verifica se a NOVA senha é igual à senha atual (não pode repetir)
            $checkIgual = LoginHelper::verifyAndMigrate($nova_senha, $senha_armazenada);
            if ($checkIgual['valid']) {
                return 4; // nova senha igual à atual — bloqueado
            }

            // Verifica se a senha ATUAL informada realmente bate com o hash salvo
            $checkAtual = LoginHelper::verifyAndMigrate($senha_antiga, $senha_armazenada);
            if (!$checkAtual['valid']) {
                return 3; // senha atual informada está incorreta
            }

            $minLength = 8;
            $regex = "/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{" . $minLength . ",}$/";

            if (!preg_match($regex, $nova_senha)) {
                throw new InvalidArgumentException(
                    'A senha informada não atende aos requisitos mínimos estabelecidos.',
                    412
                );
            }



            $hashNovaSenha = LoginHelper::hashPassword($nova_senha);
            $funcionarioDAO->alterarSenha((int) $id_pessoa, $hashNovaSenha);

            return 5; // sucesso
        } catch (InvalidArgumentException $e) {
            throw $e;
        }
    }
    public function verificarSenhaConfig($nova_senha, $confirmar_senha, $id_pessoa)
    {
        try {
            if (empty($nova_senha) || empty($confirmar_senha)) {
                return 1; // campos obrigatórios ausentes
            }

            if ($nova_senha !== $confirmar_senha) {
                return 2; // nova senha e confirmação não conferem
            }

            $minLength = 8;
            $regex = "/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{" . $minLength . ",}$/";

            if (!preg_match($regex, $nova_senha)) {
                throw new InvalidArgumentException(
                    'A senha informada não atende aos requisitos mínimos estabelecidos.',
                    412
                );
            }

            $funcionarioDAO = new FuncionarioDAO();
            $senha_armazenada = $funcionarioDAO->getSenhaByIdPessoa((int) $id_pessoa);

            // Impede definir a mesma senha que já está cadastrada (se houver uma)
            if ($senha_armazenada !== null) {
                $check = LoginHelper::verifyAndMigrate($nova_senha, $senha_armazenada);
                if ($check['valid']) {
                    return 3; // nova senha igual à atual — bloqueado
                }
            }

            $hashNovaSenha = LoginHelper::hashPassword($nova_senha);
            $funcionarioDAO->alterarSenha((int) $id_pessoa, $hashNovaSenha);

            return 4; // sucesso
        } catch (InvalidArgumentException $e) {
            throw $e;
        }
    }

    public function listarTodos()
    {
        try {
            extract($_REQUEST);

            isset($_GET['select_situacao']) === false ? $situacao_selecionada = 1 : $situacao_selecionada = $_GET['select_situacao'];

            $funcionariosDAO = new FuncionarioDAO();
            $funcionarios = $funcionariosDAO->listarTodos($situacao_selecionada);
            $funcionarios = Util::filtrarNomesInvalidosEmDadosLegados($funcionarios);

            $whitePages =
                [
                    '../html/funcionario/informacao_funcionario.php',
                    WWW . "html/funcionario/informacao_funcionario.php",
                    '../html/geral/cadastrar_permissoes.php',
                ];

            //garantem a codificação dos caracteres especiais no JSON
            $_SESSION['funcionarios'] = json_encode(
                array_values($funcionarios),
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            );

            if (!headers_sent()) {
                isset($nextPage) && in_array($nextPage, $whitePages) ? header('Location: ' . $nextPage) : header('Location: ' . WWW . 'html/home.php');
                exit();
            }
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function listarTodos2()
    {
        try {
            $funcionariosDAO = new FuncionarioDAO();
            $funcionarios = $funcionariosDAO->listarTodos2();
            $funcionarios = Util::filtrarNomesInvalidosEmDadosLegados($funcionarios, ['nome' => 'nome', 'sobrenome' => 'sobrenome'], true);
            $_SESSION['funcionarios2'] = json_encode(array_values($funcionarios), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function listarCpf()
    {
        try {
            $funcionariosDAO = new FuncionarioDAO();
            $funcionarioscpf = $funcionariosDAO->listarCPF();
            $_SESSION['cpf_funcionario'] = json_encode($funcionarioscpf);
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function listarUm()
    {
        try {
            $idFuncionario = filter_input(INPUT_GET, 'id_funcionario', FILTER_SANITIZE_NUMBER_INT);

            if (!$idFuncionario || $idFuncionario < 1) {
                throw new InvalidArgumentException('O id do funcionário informado não é válido.', 400);
            }

            $funcionarioDAO = new FuncionarioDAO();
            $funcionario = $funcionarioDAO->listar($idFuncionario);
            $funcionario = Util::filtrarNomesInvalidosEmDadosLegados($funcionario);

            $_SESSION['funcionario'] = json_encode(array_values($funcionario), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

            header('Location:' . WWW . "/html/funcionario/profile_funcionario.php?id_funcionario=" . htmlspecialchars($idFuncionario));
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }
    public function getIdFuncionarioComIdPessoa()
    {
        try {
            header('Content-Type: application/json');
            $id_pessoa = filter_input(INPUT_GET, 'id_pessoa', FILTER_SANITIZE_NUMBER_INT);

            if (!$id_pessoa || $id_pessoa < 1)
                throw new InvalidArgumentException('O id de uma pessoa não pode ser menor que 1.', 412);

            $funcionarioDAO = new FuncionarioDAO;
            $id_funcionario = $funcionarioDAO->getIdFuncionarioComIdPessoa($id_pessoa);

            echo json_encode($id_funcionario);
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function listarPessoasComCargo()
    {
        try {
            extract($_REQUEST);

            isset($_GET['select_situacao']) === false ? $situacao_selecionada = 1 : $situacao_selecionada = $_GET['select_situacao'];

            $funcionariosDAO = new FuncionarioDAO();
            $pessoas = $funcionariosDAO->listarPessoasComCargo($situacao_selecionada);
            $pessoas = Util::filtrarNomesInvalidosEmDadosLegados($pessoas, ['nome' => 'nome', 'sobrenome' => 'sobrenome'], true);

            $_SESSION['pessoas_com_cargo'] = json_encode(array_values($pessoas), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

            $whitePages = [
                '../html/geral/cadastrar_permissoes.php',
            ];

            if (count($whitePages) == 1) {
                header('Location: ' . $whitePages[0]);
            } else {
                isset($nextPage) && in_array($nextPage, $whitePages) ? header('Location: ' . $nextPage) : header('Location: ' . WWW . 'html/home.php');
            }
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function adicionarPermissao()
    {
        try {
            require_once ROOT . '/html/permissao/permissao.php';
            permissao($_SESSION['id_pessoa'], 91, 7);

            //adicionar csrf
            $cargo = filter_input(INPUT_POST, 'cargo', FILTER_SANITIZE_NUMBER_INT);
            $acao = filter_input(INPUT_POST, 'acao', FILTER_SANITIZE_NUMBER_INT);
            $somenteAdicionar = filter_input(INPUT_POST, 'somenteAdicionar', FILTER_SANITIZE_NUMBER_INT);
            $recursos = filter_input(INPUT_POST, 'recurso', FILTER_VALIDATE_INT, [
                'flags' => FILTER_REQUIRE_ARRAY,
                'options' => ['min_range' => 1]
            ]);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            if (!$cargo || $cargo < 1) {
                throw new InvalidArgumentException('O valor do id do cargo informado não é válido.', 400);
            }

            if (!$acao || $acao < 1) {
                throw new InvalidArgumentException('O valor do id da ação informado não é válido.', 400);
            }

            $pdo = Conexao::connect();
            $permissao = new PermissaoDAO($pdo);

            $pdo->beginTransaction();

            // permissões atuais no banco
            $permissoesBd = $permissao->getPermissoesByCargo($cargo);
            $recursosBd = $permissoesBd ? array_map('intval', array_column($permissoesBd, 'id_recurso')) : [];
            $acoesPorRecursoBd = [];

            if (!empty($permissoesBd)) {
                foreach ($permissoesBd as $permissaoBd) {
                    $acoesPorRecursoBd[(int)$permissaoBd['id_recurso']] = (int)$permissaoBd['id_acao'];
                }
            }

            // normalizar para int
            if (!isset($recursos))
                $recursos = [];

            $recursos = array_map('intval', $recursos);
            $recursos = array_values(array_unique($recursos));

            // calcular diferenças
            $inserirPermissoes = array_diff($recursos, $recursosBd);
            $removerPermissoes = array_diff($recursosBd, $recursos);
            $atualizarPermissoes = [];

            if ((int)$somenteAdicionar === 1) {
                if (!empty($inserirPermissoes)) {
                    $permissao->adicionarPermissao($cargo, $acao, $inserirPermissoes);
                }

                $pdo->commit();
                header('Location:' . '../html/geral/cadastrar_permissoes.php' . '?msg_c=Permissão efetivada com sucesso.');
                exit;
            }

            foreach ($recursos as $recursoSelecionado) {
                if (isset($acoesPorRecursoBd[$recursoSelecionado]) && $acoesPorRecursoBd[$recursoSelecionado] !== (int)$acao) {
                    $atualizarPermissoes[] = $recursoSelecionado;
                }
            }

            // remove permissões desmarcadas
            if (!empty($removerPermissoes)) {
                $permissao->removePermissoesByCargo($cargo, $removerPermissoes);
            }

            // atualiza ação das permissões já existentes
            if (!empty($atualizarPermissoes)) {
                $permissao->atualizarAcaoPermissoesByCargo($cargo, $acao, $atualizarPermissoes);
            }

            // adiciona novas permissões
            if (!empty($inserirPermissoes)) {
                $permissao->adicionarPermissao($cargo, $acao, $inserirPermissoes);
            }

            $pdo->commit();

            header('Location:' . '../html/geral/cadastrar_permissoes.php' . '?msg_c=Permissão efetivada com sucesso.');
        } catch (Exception $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Util::tratarException($e);
        }
    }

    public function excluirPermissao()
    {
        try {
            require_once ROOT . '/html/permissao/permissao.php';
            permissao($_SESSION['id_pessoa'], 91, 7);

            $cargo = filter_input(INPUT_POST, 'cargo', FILTER_SANITIZE_NUMBER_INT);
            $recurso = filter_input(INPUT_POST, 'recurso', FILTER_SANITIZE_NUMBER_INT);

            if (!Csrf::validateToken($_POST['csrf_token'])) {
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);
            }

            if (!$cargo || $cargo < 1) {
                throw new InvalidArgumentException('O valor do id do cargo informado não é válido.', 400);
            }

            if (!$recurso || $recurso < 1) {
                throw new InvalidArgumentException('O valor do id do recurso informado não é válido.', 400);
            }

            $permissao = new PermissaoDAO();
            $permissao->removePermissoesByCargo($cargo, [$recurso]);

            header('Location:' . '../html/geral/listar_permissoes.php?msg_c=' . urlencode('Permissão deletada com sucesso.'));
            exit;
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function alterarPermissao()
    {
        try {
            require_once ROOT . '/html/permissao/permissao.php';
            permissao($_SESSION['id_pessoa'], 91, 7);

            $cargo = filter_input(INPUT_POST, 'cargo', FILTER_SANITIZE_NUMBER_INT);
            $acao = filter_input(INPUT_POST, 'acao', FILTER_SANITIZE_NUMBER_INT);
            $recurso = filter_input(INPUT_POST, 'recurso', FILTER_SANITIZE_NUMBER_INT);

            if (!Csrf::validateToken($_POST['csrf_token'])) {
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);
            }

            if (!$cargo || $cargo < 1) {
                throw new InvalidArgumentException('O valor do id do cargo informado não é válido.', 400);
            }

            if (!$acao || $acao < 1) {
                throw new InvalidArgumentException('O valor do id da ação informado não é válido.', 400);
            }

            if (!$recurso || $recurso < 1) {
                throw new InvalidArgumentException('O valor do id do recurso informado não é válido.', 400);
            }

            $permissao = new PermissaoDAO();
            $permissao->atualizarAcaoPermissoesByCargo($cargo, $acao, [$recurso]);

            header('Location:' . '../html/geral/listar_permissoes.php?msg_c=' . urlencode('Permissão alterada com sucesso.'));
            exit;
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function selecionarCadastro()
    {
        try {
            $cpf = filter_input(INPUT_GET, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS);

            if (!Util::validarCPF($cpf))
                throw new InvalidArgumentException("O CPF informado não é válido.", 412);

            $funcionario = new FuncionarioDAO();
            $resultado = $funcionario->selecionarCadastro($cpf);

            // CPF não existe na tabela pessoa
            if (!$resultado) {
                header('Location: ../html/funcionario/cadastro_funcionario.php?cpf=' . urlencode($cpf));
                exit;
            }

            // CPF existe, mas ainda não é funcionário
            if ($resultado['funcionario_id'] === null) {
                header('Location: ../html/funcionario/cadastro_funcionario_pessoa_existente.php?cpf=' . urlencode($cpf));
                exit;
            }

            // Já é funcionário
            header('Location: ../html/funcionario/pre_cadastro_funcionario.php?msg_e=' . urlencode('Erro, Funcionário já cadastrado no sistema.'));
            exit;
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function incluir()
    {
        $cpf = filter_input(INPUT_POST, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS);

        try {
            $funcionario = $this->verificarFuncionario();
            $horario = $this->verificarHorario();


            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            if (!Util::validarCPF($cpf))
                throw new InvalidArgumentException('O CPF informado não é válido', 412);

            if (
                $funcionario->getDataNascimento() > Funcionario::getDataNascimentoMaxima() ||
                $funcionario->getDataNascimento() < Funcionario::getDataNascimentoMinima()
            )
                throw new InvalidArgumentException('A data de nascimento de um funcionário não está dentro dos limites permitidos.', 412);

            $dataAdmissao = filter_input(INPUT_POST, 'data_admissao', FILTER_SANITIZE_SPECIAL_CHARS);
            $dataNascimento = $funcionario->getDataNascimento();

            if (!empty($dataAdmissao) && !empty($dataNascimento)) {
                $this->validarDataAdmissao($dataNascimento, $dataAdmissao);
            }

            $this->pdo->beginTransaction();
            $funcionarioDAO = new FuncionarioDAO($this->pdo);
            $horarioDAO = new QuadroHorarioDAO($this->pdo);

            $idFuncionario = $funcionarioDAO->incluir($funcionario, $cpf);

            if (!$idFuncionario) {
                throw new PDOException('Erro ao buscar o id do funcionário recém cadastrado.', 500);
            }

            $idTipoRegistro = filter_input(INPUT_POST, 'registroProfissionalTipo', FILTER_SANITIZE_NUMBER_INT);
            $numeroRegistro = filter_input(INPUT_POST, 'registro_profissional_numero', FILTER_SANITIZE_SPECIAL_CHARS);
            $ufRegistro     = filter_input(INPUT_POST, 'uf_RegistroProfissional', FILTER_SANITIZE_SPECIAL_CHARS);

            if ($idFuncionario && !empty($idTipoRegistro) && !empty($numeroRegistro)) {
                $registroDAO = new IdentificadorRegistroProfissionalDAO($this->pdo);
                $registroDAO->salvarRegistroProfissional($idFuncionario, $idTipoRegistro, $numeroRegistro, $ufRegistro);
            }

            $horarioDAO->incluir($horario);
            (new SaudeEspecialidadeDAO($this->pdo))->sincronizarFuncionario(
                (int) $idFuncionario,
                $_POST['especialidades'] ?? []
            );
            $this->pdo->commit();

            $_SESSION['msg'] = "Funcionário cadastrado com sucesso";
            $_SESSION['tipo'] = "success";

            header("Location: ../html/funcionario/profile_funcionario.php?id_funcionario=" . urlencode($idFuncionario));
        } catch (InvalidArgumentException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            setSessionFormData($_POST);
            $fieldErrors = [];
            $message = $e->getMessage();
            if (stripos($message, 'cpf') !== false) {
                $fieldErrors['cpf'] = $message;
            } elseif (stripos($message, 'data de admissão') !== false || stripos($message, 'idade mínima') !== false || stripos($message, 'admissão') !== false) {
                $fieldErrors['data_admissao'] = $message;
            } elseif (stripos($message, 'nascimento') !== false) {
                $fieldErrors['nascimento'] = $message;
            } elseif (stripos($message, 'cargo') !== false) {
                $fieldErrors['cargo'] = $message;
            } elseif (stripos($message, 'situação') !== false) {
                $fieldErrors['situacao'] = $message;
            } else {
                $fieldErrors['global'] = $message;
            }
            setSessionFormErrors($fieldErrors);
            setSessionMsg($e->getMessage(), 'err');
            header("Location: ../html/funcionario/cadastro_funcionario.php?cpf=" . urlencode($cpf));
            exit();
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log("Erro ao cadastrar funcionário existente: " . $e->getFile() . ":" . $e->getLine() . " - " . $e->getMessage());
            $message = $e->getCode() == 23000 ? 'CPF já cadastrado no sistema.' : 'Erro ao cadastrar funcionário.';
            setSessionFormData($_POST);
            setSessionFormErrorFromMessage($message, 'global');
            setSessionMsg($message, 'err');
            header("Location: ../html/funcionario/cadastro_funcionario.php?cpf=" . urlencode($cpf));
            exit();
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Util::tratarException($e);
        }
    }

    public function incluirExistente()
    {
        $cpf = filter_input(INPUT_POST, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS);

        try {
            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            $funcionario = $this->verificarExistente();
            $idPessoa = filter_input(INPUT_POST, 'id_pessoa', FILTER_SANITIZE_NUMBER_INT);
            $sobrenome = filter_input(INPUT_POST, 'sobrenome', FILTER_SANITIZE_SPECIAL_CHARS);

            $dataAdmissao = filter_input(INPUT_POST, 'data_admissao', FILTER_SANITIZE_SPECIAL_CHARS);
            $dataNascimento = $funcionario->getDataNascimento();

            if (!empty($dataAdmissao) && !empty($dataNascimento)) {
                $this->validarDataAdmissao($dataNascimento, $dataAdmissao);
            }
            $escala = $this->validarIdQuadroHorario($_POST['escala'] ?? null, 'escala');
            $tipoCargaHoraria = $this->validarIdQuadroHorario($_POST['tipoCargaHoraria'] ?? null, 'tipo');
            $quadroHorario = new QuadroHorario();
            $quadroHorario
                ->setEscala($escala)
                ->setTipo($tipoCargaHoraria);

            $this->pdo->beginTransaction();

            $funcionarioDAO = new FuncionarioDAO($this->pdo);
            $idFuncionario = $funcionarioDAO->incluirExistente($funcionario, $idPessoa, $sobrenome);
            if (!$idFuncionario) {
                throw new PDOException('Erro ao buscar o id do funcionário recém cadastrado.', 500);
            }
            $quadroHorarioDAO = new QuadroHorarioDAO($this->pdo);
            $resultado = $quadroHorarioDAO->incluirFuncionarioExistente($quadroHorario, $idFuncionario);
            if (!$resultado) {
                throw new PDOException("Erro ao cadastrar funcionário existente.");
            }
            (new SaudeEspecialidadeDAO($this->pdo))->sincronizarFuncionario(
                (int) $idFuncionario,
                $_POST['especialidades'] ?? []
            );
            $this->pdo->commit();

            $_SESSION['proxima'] = "Cadastrar outro funcionario";
            $_SESSION['link'] = "../html/funcionario/cadastro_funcionario.php";
            header("Location: ../html/funcionario/informacao_funcionario.php");
        } catch (InvalidArgumentException $e) {
            setSessionFormData($_POST);
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $fieldErrors = [];
            $message = $e->getMessage();
            if (stripos($message, 'data de admissão') !== false || stripos($message, 'idade mínima') !== false || stripos($message, 'admissão') !== false) {
                $fieldErrors['data_admissao'] = $message;
            } elseif (stripos($message, 'cpf') !== false) {
                $fieldErrors['cpf'] = $message;
            } else {
                $fieldErrors['global'] = $message;
            }
            setSessionFormErrors($fieldErrors);
            setSessionMsg($message, 'err');
            header("Location: ../html/funcionario/cadastro_funcionario_pessoa_existente.php?cpf=" . urlencode($cpf));
            exit();
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log("Erro ao cadastrar funcionário existente: " . $e->getFile() . ":" . $e->getLine() . " - " . $e->getMessage());
            $message = $e->getCode() == 23000 ? 'CPF já cadastrado no sistema.' : 'Erro ao cadastrar funcionário.';
            setSessionFormData($_POST);
            setSessionFormErrorFromMessage($message, 'global');
            setSessionMsg($message, 'err');
            header("Location: ../html/funcionario/cadastro_funcionario_pessoa_existente.php?cpf=" . urlencode($cpf));
            exit();
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Util::tratarException($e);
        }
    }


    public function alterarInfPessoal()
    {
        try {
            extract($_REQUEST);
            $id_funcionario = filter_var($id_funcionario, FILTER_VALIDATE_INT);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            if (!$id_funcionario || $id_funcionario < 1)
                throw new InvalidArgumentException('O id do funcionário não está dentro dos limites permitidos.', 412);

            if (!empty($nascimento) && ($nascimento > Funcionario::getDataNascimentoMaxima() || $nascimento < Funcionario::getDataNascimentoMinima()))
                throw new InvalidArgumentException('A data de nascimento de um funcionário não está dentro dos limites permitidos.', 412);

            $dataAdmissao = $_POST['data_admissao'] ?? '';
            if (!empty($dataAdmissao) && !empty($nascimento)) {
                $this->validarDataAdmissao($nascimento, $dataAdmissao);
            }

            $erros = [];
            if (!isset($nome) || trim($nome) === '')
                $erros[] = "Nome do funcionário não pode ser vazio.";
            if (!isset($sobrenome) || trim($sobrenome) === '')
                $erros[] = "Sobrenome do funcionário não pode ser vazio.";
            if (isset($nome) && trim($nome) !== '' && !Util::validarNomePessoa($nome))
                $erros[] = Util::MENSAGEM_NOME_INVALIDO;
            if (isset($sobrenome) && trim($sobrenome) !== '' && !Util::validarNomePessoa($sobrenome))
                $erros[] = Util::MENSAGEM_SOBRENOME_INVALIDO;
            if (isset($nome_pai))
                Util::validarNomePessoaOpcionalOuLancar($nome_pai, 'nome do pai', 412);
            if (isset($nome_mae))
                Util::validarNomePessoaOpcionalOuLancar($nome_mae, 'nome da mãe', 412);
            if (!isset($gender) || ($gender !== 'm' && $gender !== 'f'))
                $erros[] = "Sexo do funcionário é obrigatório.";
            if (!isset($nascimento) || trim($nascimento) === '')
                $erros[] = "Data de nascimento é obrigatória.";
            if (isset($telefone) && trim($telefone) !== '') {
                $telefone = Util::validarTelefone($telefone);
                if (!$telefone) {
                    $erros[] = "Telefone inválido.";
                }
            }


            if (!empty($erros)) {
                setSessionMsg(implode(' ', $erros), 'err');
                header("Location: ../html/funcionario/profile_funcionario.php?id_funcionario=" . urlencode($id_funcionario));
                exit();
            }

            $nascimentoFinal = ($nascimento === '') ? null : $nascimento;

            $cns = isset($_POST['cns']) ? trim($_POST['cns']) : '';
            if ($cns !== '' && !Util::validaCNS($cns)) {
                throw new InvalidArgumentException('Erro, o CNS informado não é válido. Deve conter 15 dígitos.', 400);
            }

            $funcionario = new Funcionario(
                '',
                $nome,
                $sobrenome,
                $gender,
                $nascimentoFinal,
                '',
                '',
                '',
                $nome_mae ?? '',
                $nome_pai ?? '',
                $sangue ?? '',
                '',
                $email ?? '',
                $telefone,
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                ''
            );
            $funcionario->setId_funcionario($id_funcionario);
            $funcionario->setCns($cns !== '' ? $cns : null);

            $funcionarioDAO = new FuncionarioDAO();
            $funcionarioDAO->alterarInfPessoal($funcionario);

            header("Location: ../html/funcionario/profile_funcionario.php?id_funcionario=" . urlencode($id_funcionario));
        } catch (InvalidArgumentException $e) {
            setSessionMsg($e->getMessage(), 'err');
            header("Location: ../html/funcionario/profile_funcionario.php?id_funcionario=" . urlencode($id_funcionario));
            exit();
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }





    public function alterarSenha()
    {
        $id_pessoa       = filter_input(INPUT_POST, 'id_pessoa', FILTER_VALIDATE_INT);
        $nova_senha      = filter_input(INPUT_POST, 'nova_senha');
        $confirmar_senha = filter_input(INPUT_POST, 'confirmar_senha');
        $senha_antiga    = filter_input(INPUT_POST, 'senha_antiga');
        $redir           = filter_input(INPUT_POST, 'redir', FILTER_SANITIZE_SPECIAL_CHARS);

        // Exibe qualquer erro deste fluxo como a faixa vermelha padrão do
        // sistema (msg.php), em vez do JSON cru que o catch genérico do
        // método devolve -- isso deixava a tela em branco pro usuário.
        // Só redireciona de volta pra configurar_senhas.php quando foi de lá
        // que a requisição veio; qualquer outro caso cai em home.php, pra
        // não abrir um redirect aberto a partir do valor de 'redir' do POST.
        $redirErro = function (string $mensagem) use ($redir) {
            require_once ROOT . '/html/geral/msg.php';
            setSessionMsg($mensagem, 'error');
            $destino = ($redir === 'geral/configurar_senhas.php') ? $redir : 'home.php';
            header('Location: ' . WWW . 'html/' . $destino);
            exit();
        };

        try {
            if (!Csrf::validateToken($_POST['csrf_token'] ?? '')) {
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);
            }

            if ($id_pessoa === false || $id_pessoa === null || $id_pessoa < 1) {
                throw new InvalidArgumentException('O id da pessoa informado não é válido.', 400);
            }

            if (!isset($_SESSION['id_pessoa'])) {
                throw new LogicException('Sessão inválida ou expirada.', 401);
            }

            if ($nova_senha === null || $confirmar_senha === null) {
                throw new InvalidArgumentException('Os campos de senha são obrigatórios.', 400);
            }

            // Trocar a senha de OUTRA pessoa exige acesso ao módulo de Permissões
            // (recurso 91) -- o mesmo que já controla quem acessa
            // geral/configurar_senhas.php. permissao() redireciona e encerra a
            // execução caso o usuário logado não tenha essa permissão, então
            // se chegarmos além desta linha é porque ele tem.
            if ($id_pessoa != $_SESSION['id_pessoa']) {
                require_once ROOT . '/html/permissao/permissao.php';
                permissao($_SESSION['id_pessoa'], 91, 1);

                // A senha do usuário adm_configurado=1 nunca pode ser trocada
                // por este fluxo, mesmo por quem tem acesso ao módulo de
                // Permissões -- só o próprio dono da conta pode trocá-la,
                // e não por este painel (bloqueio de auto-troca acima).
                $funcionarioDAO = new FuncionarioDAO();
                if ($funcionarioDAO->verificaAdm($id_pessoa)) {
                    $redirErro('A senha desse usuário só pode ser trocada por ele mesmo.');
                }
            }

            if ($id_pessoa == $_SESSION['id_pessoa'] && "geral/configurar_senhas.php" === $redir) {
                $redirErro('Operação negada: Administradores não podem alterar a própria senha pelo painel de configuração de senhas. Por favor, utilize a opção de alteração de senha no menu do usuário.');
            }

            // --- Fluxo: usuário trocando a própria senha ---
            if ($id_pessoa == $_SESSION['id_pessoa']) {

                if ($senha_antiga === null || $senha_antiga === '') {
                    throw new InvalidArgumentException('A senha atual é obrigatória.', 400);
                }

                $verificacao = $this->verificarSenha($nova_senha, $confirmar_senha, $id_pessoa, $senha_antiga);

                // Continua usando o parâmetro numérico ?verificacao=N em
                // logout.php -- esse fluxo redireciona pra fora da sessão
                // (a página não tem faixa vermelha, é só o alert() de sempre).
                header("Location: " . WWW . "html/logout.php?verificacao=" . htmlspecialchars($verificacao));
                exit();
            }
            // --- Fluxo: pessoa com acesso ao módulo de Permissões configurando senha de outro usuário ---
            elseif ($redir === "geral/configurar_senhas.php") {

                $verificacao = $this->verificarSenhaConfig($nova_senha, $confirmar_senha, $id_pessoa);

                if ($verificacao === 4) {
                    require_once ROOT . '/html/geral/msg.php';
                    setSessionMsg('Senha alterada com sucesso!', 'success');
                    header("Location: " . WWW . "html/geral/configurar_senhas.php");
                    exit();
                }

                $mensagensConfig = [
                    1 => 'Campos obrigatórios ausentes ou inválidos.',
                    2 => 'Nova senha e confirmação não conferem.',
                    3 => 'A nova senha não pode ser igual à senha atual.',
                ];

                $redirErro($mensagensConfig[$verificacao] ?? 'Não foi possível alterar a senha.');
            } else {
                throw new LogicException('Rota de alteração de senha não reconhecida para este usuário.', 400);
            }
        } catch (Exception $e) {
            error_log($e->__toString());
            // PDOException pode expor detalhes internos do banco (nomes de
            // tabela/coluna) na mensagem -- não repassa pro usuário, igual o
            // Util::tratarException já fazia antes desta função passar a usar
            // o redirect com faixa vermelha em vez de JSON cru.
            $mensagem = $e instanceof PDOException
                ? 'Erro interno ao acessar o banco de dados.'
                : $e->getMessage();
            $redirErro($mensagem);
        }
    }

    public function alterarOutros()
    {
        try {
            extract($_REQUEST);

            $idPessoa = filter_var($_SESSION['id_pessoa'], FILTER_SANITIZE_NUMBER_INT);
            $idFuncionario = filter_var($id_funcionario, FILTER_SANITIZE_NUMBER_INT);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);
            if (!$idPessoa || $idPessoa < 1)
                throw new InvalidArgumentException('O id do usuário fornecido não é válido.', 412);
            if (!$idFuncionario || $idFuncionario < 1)
                throw new InvalidArgumentException('O id do funcionário fornecido é inválido.', 412);

            $novoCargo = $this->validarCargoConcedido($cargo ?? null);

            $pdo = Conexao::connect();
            $stmt = $pdo->prepare('SELECT adm_configurado FROM pessoa WHERE id_pessoa=:idPessoa');
            $stmt->bindValue(':idPessoa', $idPessoa, PDO::PARAM_INT);
            $stmt->execute();
            $adm_configurado = $stmt->fetch(PDO::FETCH_ASSOC)['adm_configurado'];

            $stmtAlvo = $pdo->prepare('SELECT p.id_pessoa, p.adm_configurado, f.id_cargo FROM pessoa p JOIN funcionario f ON p.id_pessoa = f.id_pessoa WHERE f.id_funcionario=:idFuncionario');
            $stmtAlvo->bindValue(':idFuncionario', $idFuncionario, PDO::PARAM_INT);
            $stmtAlvo->execute();
            $alvo = $stmtAlvo->fetch(PDO::FETCH_ASSOC);

            if ($alvo['id_pessoa'] == $idPessoa && $alvo['id_cargo'] != $novoCargo) {
                throw new InvalidArgumentException("Acesso negado: Você não pode alterar o seu próprio cargo.", 403);
            }
            if ($alvo['adm_configurado'] == 1 && $adm_configurado != 1) {
                throw new InvalidArgumentException("Acesso negado: Apenas administradores podem alterar os dados de outro administrador.", 403);
            }

            if (!empty($data_admissao)) {
                $stmt = $pdo->prepare('SELECT p.data_nascimento FROM funcionario f JOIN pessoa p ON p.id_pessoa = f.id_pessoa WHERE f.id_funcionario = :idFuncionario');
                $stmt->bindValue(':idFuncionario', $idFuncionario, PDO::PARAM_INT);
                $stmt->execute();
                $pessoa = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($pessoa && !empty($pessoa['data_nascimento'])) {
                    $this->validarDataAdmissao($pessoa['data_nascimento'], $data_admissao);
                }
            }

            $funcionario = new Funcionario('', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '');
            $funcionario->setId_funcionario($id_funcionario);
            $funcionario->setId_cargo($novoCargo);
            $funcionario->setPis($pis);
            $funcionario->setCtps($ctps);
            $funcionario->setUf_ctps($uf_ctps);
            $funcionario->setNumero_titulo($titulo_eleitor);
            $funcionario->setZona($zona_eleitoral);
            $funcionario->setSecao($secao_titulo_eleitor);
            $funcionario->setCertificado_reservista_numero($certificado_reservista_numero);
            $funcionario->setCertificado_reservista_serie($certificado_reservista_serie);
            $funcionario->setId_situacao($situacao);
            $funcionario->setData_admissao($data_admissao);
            $pdo->beginTransaction();
            $funcionarioDAO = new FuncionarioDAO($pdo);
            $funcionarioDAO->alterarOutros($funcionario);
            if (isset($_POST['especialidades_enviadas'])) {
                (new SaudeEspecialidadeDAO($pdo))->sincronizarFuncionario(
                    (int) $idFuncionario,
                    $_POST['especialidades'] ?? []
                );
            }
            $pdo->commit();

            header("Location: ../html/funcionario/profile_funcionario.php?id_funcionario=" . urlencode($id_funcionario));
        } catch (InvalidArgumentException $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setSessionFormData($_POST);
            $fieldErrors = [];
            $message = $e->getMessage();
            if (stripos($message, 'data de admissão') !== false || stripos($message, 'idade mínima') !== false || stripos($message, 'admissão') !== false) {
                $fieldErrors['data_admissao'] = $message;
            } elseif (stripos($message, 'cargo') !== false) {
                $fieldErrors['cargo'] = $message;
            } elseif (stripos($message, 'situação') !== false || stripos($message, 'situacao') !== false) {
                $fieldErrors['situacao'] = $message;
            } else {
                $fieldErrors['global'] = $message;
            }
            setSessionFormErrors($fieldErrors);
            setSessionMsg($message, 'err');
            header("Location: ../html/funcionario/profile_funcionario.php?id_funcionario=" . urlencode($id_funcionario));
            exit();
        } catch (Exception $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Util::tratarException($e);
        }
    }

    public function alterarImagem()
    {
        try {
            $idFuncionario = filter_var($_REQUEST['id_funcionario'], FILTER_SANITIZE_NUMBER_INT);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            if (!$idFuncionario || $idFuncionario < 1)
                throw new InvalidArgumentException('O id do funcionário fornecido é inválido.', 412);

            $img = file_get_contents($_FILES['imgperfil']['tmp_name']);
            $funcionarioDAO = new FuncionarioDAO();

            $funcionarioDAO->alterarImagem($idFuncionario, $img);
            header("Location: ../html/funcionario/profile_funcionario.php?id_funcionario=" . urlencode($idFuncionario));
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function alterarDocumentacao()
    {
        try {
            $data_expedicao = filter_var($_REQUEST['data_expedicao'], FILTER_UNSAFE_RAW);
            $id_funcionario = filter_var($_REQUEST['id_funcionario'], FILTER_SANITIZE_NUMBER_INT);
            $rg = filter_var($_REQUEST['rg'], FILTER_SANITIZE_SPECIAL_CHARS);
            $orgao_emissor = filter_var($_REQUEST['orgao_emissor'], FILTER_SANITIZE_SPECIAL_CHARS);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            //validar datas
            $dateFormatYMD = '/^\d{4}-\d{2}-\d{2}$/';

            if (!preg_match($dateFormatYMD, $data_expedicao))
                throw new InvalidArgumentException('A data de expedição informada não está no formato correto.', 412);

            $dataExpedicaoArray = explode('-', $data_expedicao);
            if (!checkdate($dataExpedicaoArray[1], $dataExpedicaoArray[2], $dataExpedicaoArray[0]))
                throw new InvalidArgumentException('A data de expedição informada não é válida.', 412);

            if (!$id_funcionario || $id_funcionario < 1)
                throw new InvalidArgumentException('O id do funcionário informado não é válido.', 412);

            if (!$rg || strlen(preg_replace('/\D/', '', $rg)) != 9) //Posteriormente, incrementar essa validação na classe Util, tal como CPF e CNPJ
                throw new InvalidArgumentException('O RG informado não é válido.', 412);

            if (!$orgao_emissor || strlen($orgao_emissor) > 255)
                throw new InvalidArgumentException('O tamanho do orgão emissor fornecido não é válido.', 412);

            $formatar = new Util();

            if ($_SESSION['data_nasc']) {
                if (strtotime($data_expedicao) < strtotime($formatar->formatoDataYMD($_SESSION['data_nasc']))) {
                    echo 'A data de expedição é anterior à do nascimento. Por favor, informe uma data válida!';
                    header("Location: ../html/funcionario/profile_funcionario.php?&id_funcionario=" . urlencode($id_funcionario));
                    exit;
                }
                unset($_SESSION['data_nasc']);
            }

            $funcionario = new Funcionario('', '', '', '', '', $rg, $orgao_emissor, $data_expedicao, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '');

            $funcionario->setId_funcionario($id_funcionario);

            $funcionarioDAO = new FuncionarioDAO();

            $funcionarioDAO->alterarDocumentacao($funcionario);
            header("Location: ../html/funcionario/profile_funcionario.php?id_funcionario=" . urlencode($id_funcionario));
        } catch (InvalidArgumentException $e) {
            $_SESSION['msg'] = $e->getMessage();
            $_SESSION['tipo'] = "error";
            header("Location: ../html/funcionario/profile_funcionario.php?id_funcionario=" . urlencode($_REQUEST['id_funcionario']));
            exit;
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function alterarEndereco()
    {
        $id_funcionario = filter_var($_REQUEST['id_funcionario'] ?? null, FILTER_SANITIZE_NUMBER_INT);
        try {
            $cep = trim((string) filter_input(INPUT_POST, 'cep', FILTER_UNSAFE_RAW));
            $uf = html_entity_decode(trim((string) filter_input(INPUT_POST, 'uf', FILTER_UNSAFE_RAW)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $cidade = html_entity_decode(trim((string) filter_input(INPUT_POST, 'cidade', FILTER_UNSAFE_RAW)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $bairro = html_entity_decode(trim((string) filter_input(INPUT_POST, 'bairro', FILTER_UNSAFE_RAW)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $rua = html_entity_decode(trim((string) filter_input(INPUT_POST, 'rua', FILTER_UNSAFE_RAW)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $numero_residencia = filter_var($_REQUEST['numero_residencia'], FILTER_SANITIZE_NUMBER_INT);
            $complemento = html_entity_decode(trim((string) filter_input(INPUT_POST, 'complemento', FILTER_UNSAFE_RAW)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $ibge = filter_var($_REQUEST['ibge'], FILTER_SANITIZE_NUMBER_INT);
            $id_funcionario = filter_var($_REQUEST['id_funcionario'], FILTER_SANITIZE_NUMBER_INT);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            if (!$id_funcionario || $id_funcionario < 1)
                throw new InvalidArgumentException('O id do funcionário informado não é válido.', 412);

            if (strlen($cep) != 0 && strlen(preg_replace('/\D/', '', $cep)) != 8)
                throw new InvalidArgumentException('O tamanho do CEP informado não está correto.', 412);

            if (strlen($cep) !== 0 && (empty($uf) || empty($cidade) || empty($bairro) || empty($rua) || empty($ibge))) {
                throw new InvalidArgumentException('CEP inválido.', 412);
            }

            if (strlen($uf) > 5)
                throw new InvalidArgumentException('O tamanho do texto da unidade federativa ultrapassou o limite de 5 caracteres.', 412);

            if (strlen($cidade) > 40)
                throw new InvalidArgumentException('O tamanho do texto da cidade ultrapassou o limite de 40 caracteres.', 412);

            if (strlen($bairro) > 40)
                throw new InvalidArgumentException('O tamanho do texto do bairro ultrapassou o limite de 40 caracteres.', 412);

            if (strlen($rua) > 100)
                throw new InvalidArgumentException('O tamanho do texto do logradouro ultrapassou o limite de 100 caracteres.', 412);

            if ((!isset($numero_residencia)) || empty(($numero_residencia))) {
                $numero_residencia = null;
            } elseif ($numero_residencia < 0) {
                throw new InvalidArgumentException('O número da residência não pode ser negativo.', 412);
            }

            if (strlen($complemento) > 50)
                throw new InvalidArgumentException('O tamanho do texto do complemento ultrapassou o limite de 50 caracteres.', 412);

            if (strlen($ibge) != 0 && strlen(preg_replace('/\D/', '', $ibge)) != 7)
                throw new InvalidArgumentException('O tamanho do código do IBGE informado não está correto.', 412);

            $funcionario = new Funcionario('', '', '', '', '', '', '', '', '', '', '', '', '', '', '', $cep, $uf, $cidade, $bairro, $rua, $numero_residencia, $complemento, $ibge);
            $funcionario->setId_funcionario($id_funcionario);
            $funcionarioDAO = new FuncionarioDAO();

            $funcionarioDAO->alterarEndereco($funcionario);
            setSessionMsg("Endereço atualizado com sucesso!", "sccs");
            header("Location: ../html/funcionario/profile_funcionario.php?id_funcionario=" . (int)$id_funcionario);
            exit();
        } catch (PDOException $e) {
            setSessionMsg("Erro ao atualizar endereço.", "err");
            header("Location: ../html/funcionario/profile_funcionario.php?id_funcionario=" . (int)$id_funcionario);
            exit();
        } catch (Exception $e) {
            setSessionMsg($e->getMessage(), "err");
            header("Location: ../html/funcionario/profile_funcionario.php?id_funcionario=" . (int)$id_funcionario);
            exit();
        }
    }


    public function alterarCargaHoraria()
    {
        try {
            $id_funcionario = filter_var($_REQUEST['id_funcionario'], FILTER_SANITIZE_NUMBER_INT);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            if (!$id_funcionario || $id_funcionario < 1)
                throw new InvalidArgumentException('O id do funcionário informado não é válido.', 412);

            $carga_horaria = $this->verificarHorario();
            $quadroHorarioDAO = new QuadroHorarioDAO();

            $quadroHorarioDAO->alterar($carga_horaria, $id_funcionario);

            // Retorna JSON para requisições AJAX
            header('Content-Type: application/json');
            http_response_code(200);
            echo json_encode([
                'status' => 'sucesso',
                'mensagem' => 'Carga horária atualizada com sucesso!'
            ]);
            exit();
        } catch (Exception $e) {
            // Retorna JSON com erro
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode([
                'status' => 'erro',
                'mensagem' => $e->getMessage()
            ]);
            exit();
        }
    }

    /**
     * Pega o parâmetro id_funcionario da requisição e altera o status para inativo do funcionário de id equivalente.
     */
    public function excluir()
    {
        $idFuncionario = filter_input(INPUT_POST, 'id_funcionario', FILTER_SANITIZE_NUMBER_INT);

        try {
            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);

            if (!$idFuncionario || $idFuncionario < 1) {
                throw new InvalidArgumentException('O id do funcionário fornecido é inválido.', 400);
            }

            $funcionarioDAO = new FuncionarioDAO();

            $funcionarioDAO->excluir($idFuncionario);
            header("Location:../controle/control.php?metodo=listarTodos&nomeClasse=FuncionarioControle&nextPage=../html/funcionario/informacao_funcionario.php");
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function reativar()
    {
        try {
            $idFuncionario = filter_input(INPUT_POST, 'id_funcionario', FILTER_SANITIZE_NUMBER_INT);

            if (!Csrf::validateToken($_POST['csrf_token']))
                throw new InvalidArgumentException('Token inválido.', 403);

            $funcionarioDAO = new FuncionarioDAO();
            $funcionarioDAO->reativar($idFuncionario);

            header("Location: ../html/funcionario/profile_funcionario.php?id_funcionario=" . urlencode($idFuncionario));
            exit();
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }
}
