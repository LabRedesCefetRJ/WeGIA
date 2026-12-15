<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if (session_status() === PHP_SESSION_NONE)
    session_start();

require_once '../dao/Conexao.php';
require_once '../Functions/funcoes.php';
require_once './seguranca/sessionStart.php';
require_once '../classes/Util.php';
require_once '../classes/LoginHelper.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../index.php");
        exit;
    }

    //Validação de entrada
    $cpf = $_POST['cpf'] ?? null;
    $senha = $_POST['pwd'] ?? null;
    $idRequisicao = filter_input(INPUT_POST, 'requisicao', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]);
    $minhaRequisicao = filter_input(INPUT_POST, 'minha', FILTER_VALIDATE_BOOLEAN);
    $retorno = $idRequisicao ? "&requisicao={$idRequisicao}" : '';
    if ($idRequisicao && $minhaRequisicao) {
        $retorno .= '&minha=1';
    }

    if (!$cpf || !$senha) {
        header("Location: ../index.php?erro=dados_invalidos" . $retorno);
        exit;
    }

    $pdo = Conexao::connect();

    //pegar apenas pessoas que também sejam funcionários, para evitar que clientes acessem o sistema
    $stmt = $pdo->prepare("
        SELECT p.id_pessoa, p.cpf, p.senha, p.nome, p.sobrenome, p.adm_configurado, p.nivel_acesso 
        FROM pessoa p JOIN funcionario f ON p.id_pessoa = f.id_pessoa
        WHERE p.cpf = :cpf
        LIMIT 1
    ");

    $stmt->bindValue(':cpf', $cpf);
    $stmt->execute();

    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    //Usuário não encontrado
    if (!$usuario) {
        header("Location: ../index.php?erro=erro" . $retorno);
        exit;
    }

    // Verifica se a pessoa é funcionária e se está inativa (id 2)
    $stmtStatus = $pdo->prepare("SELECT id_situacao FROM funcionario WHERE id_pessoa = :id_pessoa");
    $stmtStatus->bindValue(':id_pessoa', $usuario['id_pessoa'], PDO::PARAM_INT);
    $stmtStatus->execute();
    $situacao = $stmtStatus->fetchColumn();

    // Se o funcionário existir na tabela e o ID for 2, bloqueia
    if ($situacao !== false && (int)$situacao === 2) {
        header("Location: ../index.php?erro=usuario_inativo" . $retorno);
        exit;
    }

    $passwordCheck = LoginHelper::verifyAndMigrate($senha, $usuario['senha'] ?? null);

    if (!$passwordCheck['valid']) {
        header("Location: ../index.php?erro=erro" . $retorno);
        exit;
    }

    if ($passwordCheck['updated_hash'] !== null) {
        $updateStmt = $pdo->prepare("
            UPDATE pessoa
            SET senha = :senha
            WHERE id_pessoa = :id_pessoa
        ");
        $updateStmt->bindValue(':senha', $passwordCheck['updated_hash']);
        $updateStmt->bindValue(':id_pessoa', $usuario['id_pessoa'], PDO::PARAM_INT);
        $updateStmt->execute();
        $usuario['senha'] = $passwordCheck['updated_hash'];
    }

    //Proteção contra Session Fixation
    session_regenerate_id(true);

    //Sessão autenticada
    $_SESSION['usuario']   = $usuario['cpf'];
    $_SESSION['id_pessoa'] = $usuario['id_pessoa'];
    $_SESSION['nome']      = $usuario['nome'];
    $_SESSION['sobrenome'] = $usuario['sobrenome'];
    $_SESSION['nivel']     = $usuario['nivel_acesso'];
    $_SESSION['expira']    = time() + (30 * 60); // 30 minutos

    //Redirecionamento
    if (
        $usuario['adm_configurado'] == 0 &&
        $usuario['cpf'] === 'admin' &&
        $usuario['nivel_acesso'] == 2
    ) {
        header("Location: ../html/alterar_senha.php");
        exit;
    }

    $paginaRequisicao = $minhaRequisicao ? 'minhasRequisicoes.php' : 'listarRequisicoes.php';
    $destino = $idRequisicao ? "./matPat/{$paginaRequisicao}?id={$idRequisicao}" : './home.php';
    header('Location: ' . $destino);
    exit;

} catch (Throwable $e) {
    Util::tratarException($e);
}
