<?php

require_once dirname(__DIR__) . '/dao/Conexao.php';
require_once dirname(__DIR__, 2) . '/api/src/modules/matPat/requisicao/RequisicaoRepository.php';

function ehAlmoxarife(int $idPessoa): bool
{
    $requisicoes = new api\modules\matPat\requisicao\RequisicaoRepository(Conexao::connect());

    return $requisicoes->ehAlmoxarife($idPessoa);
}
