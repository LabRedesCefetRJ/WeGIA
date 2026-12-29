/**
 * Mensagens de erro das respostas AJAX do WeGIA.
 *
 * Os controllers respondem erros com o código HTTP certo e o corpo
 * {"erro": "mensagem"} (Util::tratarException no PHP); respostas antigas
 * ainda usam "message" ou "mensagem". Este helper lê qualquer um dos três.
 *
 * Uso com $.ajax:
 *   error: function (xhr) { WegiaAjax.alertarErro(xhr); }
 *   success: function (r) { if (!r.success) WegiaAjax.alertarErro(r, 'Erro: Tente novamente.'); }
 *
 * Não passe a função direto como callback (error: WegiaAjax.alertarErro):
 * o jQuery mandaria o textStatus no lugar da mensagem padrão.
 */
(function (global) {
    'use strict';

    var PADRAO = 'Erro ao conectar com o servidor.';

    function corpo(origem) {
        if (!origem || typeof origem !== 'object') return null;
        if (origem.responseJSON && typeof origem.responseJSON === 'object') return origem.responseJSON;
        if (typeof origem.responseText === 'string') {
            try { return JSON.parse(origem.responseText); } catch (e) { return null; }
        }
        if (typeof origem.readyState === 'number') return null; // jqXHR sem corpo
        return origem; // dados já decodificados (resposta de sucesso ou fetch)
    }

    /** Mensagem enviada pelo servidor, ou null se não houver. */
    function mensagemDoServidor(origem) {
        var dados = corpo(origem);
        var msg = dados && (dados.erro || dados.message || dados.mensagem);
        return (typeof msg === 'string' && msg.trim() !== '') ? msg : null;
    }

    /** Motivo do erro: a mensagem do servidor ou, num 403 sem corpo (permissao()), o aviso de permissão. */
    function motivo(origem) {
        var msg = mensagemDoServidor(origem);
        if (!msg && origem && origem.status === 403) {
            msg = 'Você não tem permissão para realizar esta ação.';
        }
        if (!msg && origem && typeof origem.responseText === 'string' && origem.responseText !== '') {
            console.error(origem.responseText);
        }
        return msg;
    }

    /** Texto do erro para mostrar na tela (sem o prefixo "Erro:"). */
    function mensagemErro(origem, padrao) {
        return motivo(origem) || padrao || PADRAO;
    }

    /** Mostra "Erro: <motivo>" ou, sem motivo, o texto padrão. */
    function alertarErro(origem, padrao) {
        var msg = motivo(origem);
        alert(msg ? 'Erro: ' + msg : (padrao || PADRAO));
    }

    global.WegiaAjax = {
        mensagemDoServidor: mensagemDoServidor,
        mensagemErro: mensagemErro,
        alertarErro: alertarErro
    };
})(window);
