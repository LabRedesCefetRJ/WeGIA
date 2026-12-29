/**
 * Utilidades de texto reaproveitáveis.
 *
 * WegiaTexto.decodificar(texto): converte entidades HTML de volta em texto
 * ("&#10;" vira quebra de linha, "&#34;" vira aspas). Serve para valores gravados
 * com FILTER_SANITIZE_SPECIAL_CHARS no PHP. Decodifica até o texto parar de mudar,
 * o que também corrige valores que acumularam camadas a cada edição.
 * O resultado é texto puro: use com .text() / textContent ou escape antes de montar HTML.
 * Equivale a Util::decodificarEntidades() no PHP.
 */
(function (global) {
    'use strict';

    var area = null;

    function decodificar(texto) {
        if (texto === null || texto === undefined) return '';
        texto = String(texto);
        if (texto.indexOf('&') === -1) return texto;

        // <textarea> não executa nada: innerHTML só converte as entidades
        area = area || document.createElement('textarea');
        for (var i = 0; i < 10; i++) {
            area.innerHTML = texto;
            var decodificado = area.value;
            if (decodificado === texto) break;
            texto = decodificado;
        }
        return texto;
    }

    global.WegiaTexto = { decodificar: decodificar };
})(window);
