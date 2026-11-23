<?php
define("DEBUG", false);

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'config.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'Conexao.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'PessoaDAO.php';

/**
 * Verifica se a pessoa cujo o id foi passado como parâmetro possui a permissão necessária para usar um recurso específico do sistema.
 * Sem permissão, redireciona para a home (uso em páginas).
 */
function permissao($id_pessoa, $id_recurso, $id_acao = 1): void
{
	try {
		checarPermissao($id_pessoa, $id_recurso, $id_acao);
	} catch (Exception $e) {
		//Armazena exceção em um arquivo de log
		error_log("[ERRO] {$e->getMessage()} em {$e->getFile()} na linha {$e->getLine()}");
		http_response_code($e->getCode());

		switch ($e) {
			case $e instanceof LogicException:
				header("Location: " . WWW . "html/home.php?msg_c=" . urlencode("Você não tem as permissões necessárias para essa página." . (DEBUG ? " Não há permissão!" : "")));
				exit();

			case $e instanceof PDOException:
				echo json_encode(['erro' => 'Erro no servidor ao manipular o banco de dados']);
				exit();

			default:
				echo json_encode(['erro' => $e->getMessage()]);
				exit();
		}
	}
}

/**
 * Versão para requisições AJAX/JSON: sem permissão, lança LogicException com código 403
 * em vez de redirecionar. Feita para um try cujo catch chama Util::tratarException().
 */
function permissaoOuLancar($id_pessoa, $id_recurso, $id_acao = 1): void
{
	try {
		checarPermissao($id_pessoa, $id_recurso, $id_acao);
	} catch (LogicException $e) {
		error_log("[ERRO] {$e->getMessage()} em {$e->getFile()} na linha {$e->getLine()}");
		throw new LogicException('Você não tem permissão para realizar esta ação.', 403, $e);
	}
}

/**
 * Regra de permissão usada por permissao() e permissaoOuLancar().
 * Lança LogicException (403) quando a pessoa não tem a ação no recurso.
 */
function checarPermissao($id_pessoa, $id_recurso, $id_acao = 1): void
{
	$pdo = Conexao::connect();
	$pessoaDAO = new PessoaDAO();

	try {
		$id_cargo = $pessoaDAO->getCargoPorPessoa($id_pessoa);
	}
	catch(Exception $e) {
		throw new LogicException('Usuário não possui cargo associado a seu id de pessoa.', 403);
	}

	if (DEBUG) {
		echo json_encode($id_cargo);
		die();
	}

	if (!$id_cargo) {
		throw new LogicException('', 403);
	}

	$sql = "SELECT * FROM permissao WHERE id_cargo = :id_cargo AND id_recurso = :id_recurso";
	$stmt = $pdo->prepare($sql);
	$stmt->bindValue(':id_cargo', $id_cargo, PDO::PARAM_INT);
	$stmt->bindValue(':id_recurso', $id_recurso, PDO::PARAM_INT);
	$stmt->execute();
	$permissao = $stmt->fetch(PDO::FETCH_ASSOC);

	if (!$permissao)
		throw new LogicException("Usuário não possui permissão para acessar o recurso {$id_recurso}", 403);

	// id_acao é uma bitmask (1=SEM ACESSO, 3=GRAVAR E EXECUTAR, 5=LER E
	// EXECUTAR, 7=LER, GRAVAR E EXECUTAR), não um ranking — "<" deixava
	// passar, por exemplo, um cargo com 5 (leitura) por uma exigência de 3
	// (escrita), e principalmente deixava 1 (SEM ACESSO) passar sempre que
	// a chamada usava o nível padrão (também 1, "1 < 1" é falso). Por isso
	// SEM ACESSO é tratado como negação explícita, e o restante é
	// verificado via bitwise AND (o cargo precisa ter TODOS os bits
	// exigidos, não apenas um valor numericamente maior).
	$idAcaoConcedido = (int) $permissao['id_acao'];

	if ($idAcaoConcedido === 1 || ($idAcaoConcedido & $id_acao) !== $id_acao)
		throw new LogicException("Usuário não possui permissão para realizar a ação {$id_acao} no recurso {$id_recurso}", 403);
}
