/**
 * Modal de confirmação reaproveitável (Bootstrap 3, já carregado nas páginas do WeGIA).
 *
 * Monta o próprio HTML, então a página só precisa incluir este arquivo depois
 * do jQuery e do bootstrap.js. Os textos entram com .text() (sem HTML).
 *
 * Uso:
 *   WegiaConfirmacao.perguntar({
 *       titulo: 'Excluir status',
 *       mensagem: 'Deseja excluir o status "Ativo"?',
 *       detalhe: 'Esta ação não pode ser desfeita.',   // opcional
 *       textoConfirmar: 'Excluir',                      // opcional, padrão "Confirmar"
 *       classeConfirmar: 'btn-danger'                   // opcional, padrão "btn-danger"
 *   }).then(function (confirmou) {
 *       if (confirmou) { ... }
 *   });
 *
 * Cancelar, fechar no "x", apertar Esc ou clicar fora resolve com false.
 * O foco começa em "Cancelar", para um Enter sem querer não confirmar.
 */
(function (global, $) {
    'use strict';

    function perguntar(opcoes) {
        opcoes = opcoes || {};

        // Sem o modal do Bootstrap na página, cai no confirm() do navegador.
        if (!$ || !$.fn || !$.fn.modal) {
            var texto = (opcoes.mensagem || 'Confirma?') + (opcoes.detalhe ? '\n\n' + opcoes.detalhe : '');
            return Promise.resolve(global.confirm(texto));
        }

        return new Promise(function (resolve) {
            var confirmou = false;
            var idTitulo = 'wegia-confirmacao-titulo-' + Date.now();

            var $modal = $(
                '<div class="modal fade" tabindex="-1" role="dialog" aria-modal="true">' +
                    '<div class="modal-dialog" role="document">' +
                        '<div class="modal-content">' +
                            '<div class="modal-header">' +
                                '<button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>' +
                                '<h4 class="modal-title"></h4>' +
                            '</div>' +
                            '<div class="modal-body">' +
                                '<p class="wegia-confirmacao-mensagem" style="margin:0;font-size:15px;"></p>' +
                                '<p class="wegia-confirmacao-detalhe text-muted" style="margin:10px 0 0;"></p>' +
                            '</div>' +
                            '<div class="modal-footer">' +
                                '<button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>' +
                                '<button type="button" class="btn wegia-confirmacao-ok"></button>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            );

            $modal.attr('aria-labelledby', idTitulo);
            $modal.find('.modal-title').attr('id', idTitulo).text(opcoes.titulo || 'Confirmar');
            $modal.find('.wegia-confirmacao-mensagem').text(opcoes.mensagem || '');
            if (opcoes.detalhe) {
                $modal.find('.wegia-confirmacao-detalhe').text(opcoes.detalhe);
            } else {
                $modal.find('.wegia-confirmacao-detalhe').remove();
            }
            $modal.find('.wegia-confirmacao-ok')
                .addClass(opcoes.classeConfirmar || 'btn-danger')
                .text(opcoes.textoConfirmar || 'Confirmar')
                .on('click', function () {
                    confirmou = true;
                    $modal.modal('hide');
                });

            $modal.on('shown.bs.modal', function () {
                $modal.find('.btn-default').trigger('focus');
            });
            $modal.on('hidden.bs.modal', function () {
                $modal.remove();
                resolve(confirmou);
            });

            $('body').append($modal);
            $modal.modal('show');
        });
    }

    global.WegiaConfirmacao = { perguntar: perguntar };
})(window, window.jQuery);
