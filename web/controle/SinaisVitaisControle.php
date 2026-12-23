<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
$config_path = "config.php";
if(file_exists($config_path)){
    require_once($config_path);
}else{
    while(true){
        $config_path = "../" . $config_path;
        if(file_exists($config_path)) break;
    }
    require_once($config_path);
}

require_once ROOT.'/classes/SinaisVitais.php';
require_once ROOT.'/dao/SinaisVitaisDAO.php';
require_once ROOT.'/dao/AtendidoDAO.php';
include_once ROOT.'/classes/Cache.php';

if (session_status() == PHP_SESSION_NONE) {
    iniciarSessaoWeb();
}

class SinaisVitaisControle 
{  
    public function verificar(){
        $id_fichamedica = trim($_REQUEST['id_fichamedica']);
        $id_funcionario = trim($_REQUEST['id_funcionario']);
        $data_afericao = trim($_REQUEST['data_afericao']);
        $saturacao = trim($_REQUEST['saturacao']);
        $pres_art = trim($_REQUEST['pres_art']);
        $freq_card = trim($_REQUEST['freq_card']);
        $freq_resp = trim($_REQUEST['freq_resp']);
        $temperatura = trim($_REQUEST['temperatura']);
        $hgt = trim($_REQUEST['hgt']);
        $observacao = trim($_REQUEST['observacao']);

        if((!isset($id_fichamedica)) || (empty($id_fichamedica))){
            $id_fichamedica = "";
        }else $id_fichamedica = intval($id_fichamedica);

        if((!isset($id_funcionario)) || (empty($id_funcionario))){
            $id_funcionario = "";
        }else $id_funcionario = intval($id_funcionario);

        if((!isset($data_afericao)) || (empty($data_afericao))){
            $data_afericao = "";
        }else{
            $data_afericao = trim($data_afericao);
        } 

        if((!isset($saturacao)) || (empty($saturacao))){
            $saturacao= "";
        } else{
            $saturacao = str_replace(',','.', $saturacao);
            $saturacao = floatval($saturacao);
        } 

        if((!isset($pres_art)) || (empty($pres_art))){
            $pres_art= "";
        }

        if((!isset($freq_card)) || (empty($freq_card))){
            $freq_card= "";
        }else $freq_card = intval($freq_card);

        if((!isset($freq_resp)) || (empty($freq_resp))){
            $freq_resp= "";
        }else $freq_resp = intval($freq_resp);

        if((!isset($temperatura)) || (empty($temperatura))){
            $temperatura= "";
        }else{
            $temperatura = str_replace(',','.', $temperatura);
            $temperatura = floatval($temperatura);
        } 

        if((!isset($hgt)) || (empty($hgt))){
            $hgt= "";
        }else{
            $hgt = str_replace(',','.', $hgt);
            $hgt = floatval($hgt);
        } 
        
        if(empty($observacao)) {
            $observacao = "";
        }else{
            $max_len_obs = 255;

        if(mb_strlen($observacao, 'UTF-8') > $max_len_obs) {
            $observacao = mb_substr($observacao, 0, $max_len_obs, 'UTF-8');
        }
    }
        
        $sinaisvitais = new SinaisVitais($id_fichamedica, $id_funcionario, $data_afericao, $saturacao, $pres_art, $freq_card, $freq_resp, $temperatura, $hgt, $observacao);

        $sinaisvitais->setIdFuncionario($id_funcionario);
        $sinaisvitais->setIdFichamedica($id_fichamedica);
        $sinaisvitais->setData($data_afericao);
        $sinaisvitais->setSaturacao($saturacao);
        $sinaisvitais->setPressaoArterial($pres_art);
        $sinaisvitais->setFrequenciaCardiaca($freq_card);
        $sinaisvitais->setFrequenciaRespiratoria($freq_resp);
        $sinaisvitais->setTemperatura($temperatura);
        $sinaisvitais->setHgt($hgt);
        $sinaisvitais->setObservacao($observacao);

        return $sinaisvitais;
    }

    public function incluir(){
        $id_fichamedica = trim($_REQUEST['id_fichamedica']);

        if(!$id_fichamedica || !is_numeric($id_fichamedica)){
            http_response_code(400);
            exit('Erro, o id da ficha médica não pode ser nulo ou diferente de um número');
        }

        $sinaisvitais = $this->verificar();
        $data_afericao = $sinaisvitais->getData();
        if (empty($data_afericao)) {
            http_response_code(400);
            exit('A data da aferição não pode ser vazia');
        }

        $temAlgumDado = !(
            $sinaisvitais->getSaturacao() === '' &&
            $sinaisvitais->getPressaoArterial() === '' &&
            $sinaisvitais->getFrequenciaCardiaca() === '' &&
            $sinaisvitais->getFrequenciaRespiratoria() === '' &&
            $sinaisvitais->getTemperatura() === '' &&
            $sinaisvitais->getHgt() === '' &&
            $sinaisvitais->getObservacao() === ''
        );

        if (!$temAlgumDado) {
            http_response_code(400);
            exit('Informe ao menos um sinal vital ou observação.');
        }

        $atendidoDAO = new AtendidoDAO();
        $idPaciente = $atendidoDAO->obterPessoaIdPorFichaMedica((int)$id_fichamedica);

        if (!$idPaciente) {
            http_response_code(400);
            exit('Paciente não encontrado para a ficha médica informada');
        }

        $data_nasc_atendido = $atendidoDAO->obterDataNascimentoPorPessoaId($idPaciente) ?: '1900-01-01';

        $timezone = new DateTimeZone(date_default_timezone_get());
        $formatoDataAfericaoValido = preg_match('/^\d{4}-\d{2}-\d{2}(T|\s)\d{2}:\d{2}(:\d{2})?$/', $data_afericao) === 1;
        if (!$formatoDataAfericaoValido) {
            http_response_code(400);
            exit('Data de aferição inválida');
        }
        $data_afericao = str_replace('T', ' ', $data_afericao);
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $data_afericao) === 1) {
            $data_afericao .= ':00';
        }
        $dataAfericao = DateTime::createFromFormat('Y-m-d H:i:s', $data_afericao, $timezone);
        $errosDataAfericao = DateTime::getLastErrors();
        if (
            !$dataAfericao
            || (
                $errosDataAfericao !== false
                && (
                    ($errosDataAfericao['warning_count'] ?? 0) > 0
                    || ($errosDataAfericao['error_count'] ?? 0) > 0
                )
            )
        ) {
            http_response_code(400);
            exit('Data de aferição inválida');
        }

        $dataNascimento = DateTime::createFromFormat('Y-m-d', $data_nasc_atendido, $timezone);
        if (!$dataNascimento) {
            $dataNascimento = new DateTime('1900-01-01', $timezone);
        }
        $dataNascimento->setTime(0, 0, 0);

        if ($dataAfericao < $dataNascimento) {
            http_response_code(400);
            exit('Data inválida: não pode ser anterior à data de nascimento.');
        }

        $dataAgora = new DateTime('now', $timezone);
        if ($dataAfericao > $dataAgora) {
            http_response_code(400);
            exit('A data da aferição não pode ser no futuro.');
        }
        $sinaisvitais->setData($dataAfericao->format('Y-m-d H:i:s'));
        $sinaisvitais->normalizarParaPersistencia();

        $sinVitDAO = new SinaisVitaisDAO();
        
        try{
            // Caminho de Sucesso (como estava no seu original)
            $intDAO=$sinVitDAO->incluir($sinaisvitais);
            $_SESSION['msg']="Ficha médica cadastrada com sucesso!";
            $_SESSION['proxima']="Cadastrar outra ficha.";
            $_SESSION['link']="../html/saude/cadastro_ficha_medica.php";
            header("Location: ../html/saude/sinais_vitais.php?id_fichamedica=".$id_fichamedica);
            exit;

        } catch (PDOException $e) {
            error_log('Error: na tabela saude_sinais_vitais, Erro=' . $e->getMessage());
            $msg= htmlspecialchars("Não foi possível registrar o paciente <form> <input type='button' value='Voltar' onClick='history.go(-1)'> </form>"."<br>".$e->getMessage());
            echo $msg;
        }
    }
}
