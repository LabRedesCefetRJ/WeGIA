/**
 * Tela de gerenciamento dos status de projeto (html/projetos/status_projeto.php).
 * Usa WegiaAjax (mensagens de erro) e WegiaConfirmacao (modal de exclusão).
 */
(function ($) {
    'use strict';

    var CONTROL = '../../controle/control.php';
    var CHAVE_MENSAGEM = 'wegia_status_projeto_msg';

    function token() {
        return $('#csrf_token').val();
    }

    function mostrarMensagem(texto, tipo) {
        $('#mensagem-status')
            .removeClass('alert-success alert-danger')
            .addClass(tipo === 'erro' ? 'alert-danger' : 'alert-success')
            .text(texto)
            .show();
    }

    /** Recarrega a página e mostra a mensagem depois (sessionStorage pode falhar em modo privado). */
    function recarregarCom(mensagem) {
        try { sessionStorage.setItem(CHAVE_MENSAGEM, mensagem); } catch (e) { /* sem mensagem, só recarrega */ }
        window.location.reload();
    }

    function mostrarMensagemGuardada() {
        var mensagem = null;
        try {
            mensagem = sessionStorage.getItem(CHAVE_MENSAGEM);
            sessionStorage.removeItem(CHAVE_MENSAGEM);
        } catch (e) { /* ignora */ }
        if (mensagem) mostrarMensagem(mensagem);
    }

    function erroNaTela(xhr, padrao) {
        mostrarMensagem(WegiaAjax.mensagemErro(xhr, padrao), 'erro');
        window.scrollTo(0, 0);
    }

    function travar($botao, travado) {
        $botao.prop('disabled', travado);
    }

    // Novo status (JSON, mesmo endpoint do "+" do cadastro de projeto)
    $('#formNovoStatus').on('submit', function (e) {
        e.preventDefault();
        var $campo = $('#novo_status');
        var descricao = $.trim($campo.val());
        if (!descricao) { $campo.focus(); return; }

        var $botao = $(this).find('button[type="submit"]');
        travar($botao, true);

        $.ajax({
            url: CONTROL,
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                nomeClasse: 'ProjetoControle',
                metodo: 'adicionarStatus',
                status: descricao,
                csrf_token: token()
            }),
            dataType: 'json'
        }).done(function () {
            recarregarCom('Status cadastrado com sucesso!');
        }).fail(function (xhr) {
            erroNaTela(xhr, 'Não foi possível cadastrar o status.');
            travar($botao, false);
        });
    });

    // Renomear
    $('.form-renomear').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $campo = $form.find('input[name="descricao"]');
        var descricao = $.trim($campo.val());
        if (!descricao) { $campo.focus(); return; }

        var $botao = $form.find('button[type="submit"]');
        travar($botao, true);

        $.ajax({
            url: CONTROL,
            type: 'POST',
            data: {
                nomeClasse: 'ProjetoControle',
                metodo: 'atualizarStatus',
                id_status: $form.data('id'),
                descricao: descricao,
                csrf_token: token()
            },
            dataType: 'json'
        }).done(function () {
            recarregarCom('Status atualizado com sucesso!');
        }).fail(function (xhr) {
            erroNaTela(xhr, 'Não foi possível atualizar o status.');
            travar($botao, false);
        });
    });

    // Excluir, com modal de confirmação
    $('.btn-excluir').on('click', function () {
        var $botao = $(this);
        var descricao = String($botao.data('descricao'));

        WegiaConfirmacao.perguntar({
            titulo: 'Excluir status',
            mensagem: 'Deseja excluir o status "' + descricao + '"?',
            detalhe: 'Essa ação não pode ser desfeita.',
            textoConfirmar: 'Excluir'
        }).then(function (confirmou) {
            if (!confirmou) return;
            travar($botao, true);

            $.ajax({
                url: CONTROL,
                type: 'POST',
                data: {
                    nomeClasse: 'ProjetoControle',
                    metodo: 'removerStatus',
                    id_status: $botao.data('id'),
                    csrf_token: token()
                },
                dataType: 'json'
            }).done(function () {
                recarregarCom('Status excluído com sucesso!');
            }).fail(function (xhr) {
                erroNaTela(xhr, 'Não foi possível excluir o status.');
                travar($botao, false);
            });
        });
    });

    mostrarMensagemGuardada();
})(jQuery);
