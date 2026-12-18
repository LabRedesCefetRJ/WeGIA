<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
Util::definirFusoHorario();

session_start();
if (!isset($_SESSION["usuario"])) {
    header("Location: ../../index.php");
    exit;
}

// Verifica Permissão do Usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 12, 7);
require_once '../../dao/Conexao.php';

$id = filter_input(INPUT_GET, 'id_pessoa', FILTER_VALIDATE_INT);
$idatendido_familiares = filter_input(INPUT_GET, 'idatendido_familiares', FILTER_VALIDATE_INT);
if ($idatendido_familiares < 1) {
    http_response_code(400);
    exit('Familiar inválido.');
}
$rg = trim((string)filter_input(INPUT_POST, 'rg', FILTER_UNSAFE_RAW));
$orgao_emissor = trim((string)filter_input(INPUT_POST, 'orgao_emissor', FILTER_UNSAFE_RAW));
$cpf = trim((string)filter_input(INPUT_POST, 'cpf', FILTER_UNSAFE_RAW));
$data_expedicao = trim((string)filter_input(INPUT_POST, 'data_expedicao', FILTER_UNSAFE_RAW));

if ($cpf === '') {
    $cpf = null;
}
if ($rg === '') {
    $rg = null;
}
if ($orgao_emissor === '') {
    $orgao_emissor = null;
}
if ($data_expedicao === '') {
    $data_expedicao = null;
}

define("ALTERAR_DOC", "UPDATE pessoa p JOIN atendido_familiares v ON v.id_pessoa = p.id_pessoa
        SET orgao_emissor=:orgao_emissor, data_expedicao=:data_expedicao, registro_geral=:registro_geral, cpf=:cpf
        WHERE p.id_pessoa = :id AND v.id_familiar = :vinculo");

if (!$id || !is_numeric($id)) {
    http_response_code(400);
    exit('Erro, o id da pessoa fornecido não é válido');
}

if ($cpf && !Util::validarCPF($cpf)) {
    http_response_code(400);
    exit('Erro, o CPF fornecido não é válido.');
}

if ($data_expedicao && (!Util::validarData($data_expedicao) || $data_expedicao > date('Y-m-d'))) {
    http_response_code(400);
    exit('Data de expedição inválida.');
}
if ($data_expedicao && $id) {
    try {
        $pdo = Conexao::connect();

        // Buscar data de nascimento atual da pessoa
        $sql_nascimento = "SELECT data_nascimento FROM pessoa WHERE id_pessoa = :id_pessoa";
        $stmt_nascimento = $pdo->prepare($sql_nascimento);
        $stmt_nascimento->bindParam(':id_pessoa', $id);
        $stmt_nascimento->execute();
        $pessoa = $stmt_nascimento->fetch(PDO::FETCH_ASSOC);

        // Só valida se existe data de nascimento no banco
        if ($pessoa && $pessoa['data_nascimento']) {
            $data_nascimento = new DateTime($pessoa['data_nascimento']);
            $data_expedicao_obj = new DateTime($data_expedicao);

            if ($data_expedicao_obj <= $data_nascimento) {
                //$_SESSION['msg'] = "Erro: A data de expedição do documento não pode ser anterior à data de nascimento!";
                //$_SESSION['tipo'] = "error";
                //header("Location: profile_familiar.php?id_dependente=$idatendido_familiares");
                //exit;
                die( json_encode( ['A data de expedição do documento não pode ser anterior ou igual à data de nascimento!'] ) );
            }
        }
        // Se não existe data de nascimento no banco, permite a alteração sem validação
    } catch (PDOException $e) {
        die( json_encode( ["Erro ao consultar o banco de dados para verificação das datas de nascimento e expedição."] ) );
    }
}


try {
    $pdo = Conexao::connect();
    $pessoa = $pdo->prepare(ALTERAR_DOC);
    $pessoa->bindValue(":vinculo", $idatendido_familiares, PDO::PARAM_INT);
    $pessoa->bindValue(":id", $id);
    $pessoa->bindValue(":orgao_emissor", $orgao_emissor);
    $pessoa->bindValue(":data_expedicao", $data_expedicao);
    $pessoa->bindValue(":cpf", $cpf);
    $pessoa->bindValue(":registro_geral", $rg);
    $pessoa->execute();
} catch (PDOException $th) {
    echo "Erro ao atualizar documentação.";
    die();
}

header("Location: profile_familiar.php?id_dependente=$idatendido_familiares");
exit;
