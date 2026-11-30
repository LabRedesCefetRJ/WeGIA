/**
 * Tela de gerenciamento das listas do módulo Projetos (html/projetos/itens_projeto.php, issue #2180):
 * status, tipo e local de projeto, status do atendido e função da equipe.
 * Usa WegiaAjax (mensagens de erro) e WegiaConfirmacao (modal de exclusão).
 */
(function ($) {
    'use strict';

    var CONTROL = '../../controle/control.php';
    var CHAVE_MENSAGEM = 'wegia_itens_projeto_msg';

    function dadosBase(metodo) {
        return {
            nomeClasse: 'ProjetoControle',
            metodo: metodo,
            lista: $('#lista').val(),
            csrf_token: $('#csrf_token').val()
        };
    }

    function mostrarMensagem(texto, tipo) {
        $('#mensagem-itens')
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

    function enviar(dados, $botao, sucesso, padraoErro) {
        $botao.prop('disabled', true);
        $.ajax({ url: CONTROL, type: 'POST', data: dados, dataType: 'json' })
            .done(function () { recarregarCom(sucesso); })
            .fail(function (xhr) {
                mostrarMensagem(WegiaAjax.mensagemErro(xhr, padraoErro), 'erro');
                window.scrollTo(0, 0);
                $botao.prop('disabled', false);
            });
    }

    $('#formNovoItem').on('submit', function (e) {
        e.preventDefault();
        var $campo = $('#novo_item');
        var descricao = $.trim($campo.val());
        if (!descricao) { $campo.focus(); return; }

        enviar($.extend(dadosBase('adicionarItem'), { descricao: descricao }),
            $(this).find('button[type="submit"]'), 'Cadastrado com sucesso!', 'Não foi possível cadastrar.');
    });

    $('.form-renomear').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $campo = $form.find('input[name="descricao"]');
        var descricao = $.trim($campo.val());
        if (!descricao) { $campo.focus(); return; }

        enviar($.extend(dadosBase('renomearItem'), { id: $form.data('id'), descricao: descricao }),
            $form.find('button[type="submit"]'), 'Nome atualizado com sucesso!', 'Não foi possível salvar o nome.');
    });

    $('.btn-excluir').on('click', function () {
        var $botao = $(this);

        WegiaConfirmacao.perguntar({
            titulo: 'Excluir',
            mensagem: 'Deseja excluir "' + String($botao.data('descricao')) + '"?',
            detalhe: 'Essa ação não pode ser desfeita.',
            textoConfirmar: 'Excluir'
        }).then(function (confirmou) {
            if (!confirmou) return;
            enviar($.extend(dadosBase('removerItem'), { id: $botao.data('id') }),
                $botao, 'Excluído com sucesso!', 'Não foi possível excluir.');
        });
    });

    mostrarMensagemGuardada();
})(jQuery);
