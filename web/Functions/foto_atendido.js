/**
 * Envio da foto de perfil do atendido por AJAX (issue #1525).
 *
 * Confere tipo e tamanho antes de enviar (o servidor valida de novo em
 * Util::exigirImagem). Mostra o erro dentro do modal e, no sucesso, troca a
 * foto na tela sem recarregar a página.
 */
$(function () {
    'use strict';

    var $form = $('#form-foto-atendido');
    if (!$form.length) return;

    var $input = $('#imgform');
    var $erro = $('#erro-foto-atendido');
    var $botao = $('#formsubmit');
    var TIPOS = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    var tamanhoMaximo = parseInt($form.data('tamanho-maximo'), 10) || 0;
    var tamanhoMaximoTexto = $form.data('tamanho-maximo-texto');

    function mostrarErro(msg) {
        $erro.text(msg).show();
    }

    function limparErro() {
        $erro.hide().text('');
    }

    function validar(arquivo) {
        if (!arquivo) return 'Selecione uma imagem para enviar.';
        if (TIPOS.indexOf(arquivo.type) === -1) {
            return 'O arquivo escolhido não é uma imagem válida. Formatos aceitos: JPG, PNG, GIF e WEBP.';
        }
        if (arquivo.size === 0) return 'O arquivo escolhido está vazio.';
        if (tamanhoMaximo && arquivo.size > tamanhoMaximo) {
            return 'A imagem passa do tamanho máximo permitido (' + tamanhoMaximoTexto + ').';
        }
        return null;
    }

    $input.on('change', function () {
        var msg = validar(this.files[0]);
        if (msg) mostrarErro(msg); else limparErro();
    });

    $('#myModal').on('hidden.bs.modal', function () {
        limparErro();
        $form[0].reset();
    });

    $form.on('submit', function (e) {
        e.preventDefault();
        var arquivo = $input[0].files[0];
        var msg = validar(arquivo);
        if (msg) {
            mostrarErro(msg);
            return;
        }

        limparErro();
        $botao.prop('disabled', true).val('Enviando...');

        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: new FormData(this),
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function (resposta) {
            var leitor = new FileReader();
            leitor.onload = function () { $('#imagem').attr('src', leitor.result); };
            leitor.readAsDataURL(arquivo);
            $('#myModal').modal('hide');
            alert((resposta && resposta.mensagem) || 'Foto atualizada com sucesso.');
        }).fail(function (xhr) {
            mostrarErro(WegiaAjax.mensagemErro(xhr, 'Não foi possível salvar a foto. Tente novamente.'));
        }).always(function () {
            $botao.prop('disabled', false).val('Alterar imagem');
        });
    });
});
