<?php

require_once dirname(__DIR__, 4) . '/classes/Util.php';

function validarTelefoneSocio($telefone): string
{
    try {
        if ($telefone !== null && !is_string($telefone)) {
            throw new InvalidArgumentException('Informe o telefone como texto com DDD.');
        }

        return Util::validarTelefoneOpcionalOuLancar($telefone) ?? '';
    } catch (InvalidArgumentException $e) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['campo' => 'telefone', 'erro' => $e->getMessage()]);
        exit;
    }
}
