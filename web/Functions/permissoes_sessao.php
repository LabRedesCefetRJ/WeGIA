<?php

function usuarioTemRecurso(int $idRecurso, int $idAcao = 1): bool
{
	static $resultadoPorRecurso = [];

	$chave = $idRecurso . ':' . $idAcao;
	if (array_key_exists($chave, $resultadoPorRecurso)) {
		return $resultadoPorRecurso[$chave];
	}

	if (!isset($_SESSION['permissoes']) || !is_array($_SESSION['permissoes'])) {
		$resultadoPorRecurso[$chave] = false;
		return false;
	}

	if (!array_key_exists($idRecurso, $_SESSION['permissoes'])) {
		$resultadoPorRecurso[$chave] = false;
		return false;
	}

	$idAcaoConcedida = (int) $_SESSION['permissoes'][$idRecurso];
	$permitido = $idAcaoConcedida !== 1
		&& ($idAcaoConcedida & $idAcao) === $idAcao;

	$resultadoPorRecurso[$chave] = $permitido;
	return $permitido;
}

function usuarioTemQualquerRecurso(array $recursos, int $idAcao = 1): bool
{
	foreach ($recursos as $idRecurso) {
		if (usuarioTemRecurso((int) $idRecurso, $idAcao)) {
			return true;
		}
	}

	return false;
}
