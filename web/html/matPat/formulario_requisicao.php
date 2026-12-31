<?php
if (!isset($editando)) {
    return;
}

$dataAtual = (new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE)))->format('Y-m-d');
?>
<form class="form-horizontal" id="requisicao" data-solicitante="<?= (int) $_SESSION['id_pessoa'] ?>" method="post">
    <div class="panel-body">
        <div id="mensagem-requisicao" class="alert <?= defined('API_BASE_URL') ? 'alert-info' : 'alert-warning' ?>" role="status" aria-live="polite">
            <?= defined('API_BASE_URL') ? 'Carregando opções de cadastro…' : 'A URL da API do WeGIA precisa ser configurada para usar o cadastro.' ?>
        </div>

        <fieldset id="campos" disabled>
            <div class="form-group">
                <label class="col-sm-3 control-label" for="almoxarifado">Almoxarifado de origem</label>
                <div class="col-sm-8">
                    <select class="form-control" id="almoxarifado" required></select>
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label" for="destino">Almoxarifado de destino</label>
                <div class="col-sm-8">
                    <select class="form-control" id="destino" required></select>
                    <p class="help-block" id="situacao-estoque-destino" role="status" hidden></p>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-3 control-label" for="data-entrega-desejada">Data de entrega desejada</label>
                <div class="col-sm-8">
                    <input class="form-control" type="date" id="data-entrega-desejada" min="<?= $dataAtual ?>" max="9999-12-31" aria-describedby="ajuda-data-entrega">
                    <p class="help-block" id="ajuda-data-entrega">Escolha a data da requisição ou uma data posterior.</p>
                </div>
            </div>

            <hr>
            <div class="form-group">
                <div class="col-sm-offset-3 col-sm-8">
                    <button class="btn btn-default" type="button" id="usar-padrao" hidden disabled>Usar padrão da origem</button>
                    <button class="btn btn-default" type="button" id="salvar-padrao" disabled>Salvar padrão da origem</button>
                    <p class="help-block">Você pode salvar uma lista de produtos para cada almoxarifado de origem neste navegador.</p>
                    <p id="mensagem-padrao" role="status" aria-live="polite" hidden></p>
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label" for="categoria-produto">Categoria do produto</label>
                <div class="col-sm-8">
                    <select class="form-control" id="categoria-produto" disabled>
                        <option value="">Selecione uma categoria</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label" for="produto">Adicionar produto</label>
                <div class="col-sm-8">
                    <select class="form-control" id="produto" disabled>
                        <option value="">Selecione um produto</option>
                    </select>
                    <p class="help-block" id="situacao-estoque" aria-live="polite">Selecione um almoxarifado para consultar o estoque.</p>
                </div>
            </div>
            <div class="table-responsive" id="lista-itens" hidden>
                <table class="table table-bordered table-striped mb-none" aria-label="Produtos da requisição">
                    <thead>
                        <tr>
                            <th class="col-xs-3" scope="col">Produto</th>
                            <th class="col-xs-1" scope="col">Unidade</th>
                            <th class="col-xs-2" scope="col">Estoque na origem</th>
                            <th class="col-xs-2" scope="col">Estoque no destino</th>
                            <th class="col-xs-2" scope="col">Quantidade</th>
                            <th class="col-xs-2 text-center" scope="col">Ação</th>
                        </tr>
                    </thead>
                    <tbody id="itens"></tbody>
                </table>
            </div>
        </fieldset>
    </div>

    <footer class="panel-footer">
        <button class="btn btn-primary" type="submit" id="cadastrar" disabled><i class="fa fa-plus-square" aria-hidden="true"></i> <?= $editando ? 'Salvar mudanças' : 'Cadastrar requisição' ?></button>
        <?php if (!empty($edicaoEmModal)): ?>
            <button class="btn btn-default" type="button" data-dismiss="modal">Cancelar</button>
        <?php else: ?>
            <a class="btn btn-default" href="minhasRequisicoes.php"><i class="fa fa-list-alt" aria-hidden="true"></i> Voltar à listagem</a>
        <?php endif; ?>
    </footer>
</form>

<template id="linha-produto">
    <tr>
        <th scope="row" class="produto"></th>
        <td class="unidade"></td>
        <td class="estoque"></td>
        <td class="estoque-destino"></td>
        <td><input class="form-control quantidade" type="number" min="1" step="1" value="1" required></td>
        <td class="text-center">
            <button class="btn btn-default remover" type="button" aria-label="Remover produto" title="Remover produto">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </td>
    </tr>
</template>
