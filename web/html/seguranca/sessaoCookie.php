<?php
/*
 * GHSA-76r2-qcmq-cjrv: configura o cookie de sessão (PHPSESSID) antes de
 * qualquer session_start()/session_regenerate_id(). Precisa ser incluído
 * por toda página que inicia a sessão — direto ou via security_headers.php.
 *
 * Fica no código (e não em .htaccess/.user.ini) para valer em qualquer
 * servidor: Apache com ou sem AllowOverride, nginx, mod_php ou PHP-FPM.
 *
 * - HttpOnly: o JavaScript da página não consegue ler o cookie, então um
 *   XSS não rouba a sessão.
 * - SameSite=Lax: o cookie não acompanha requisições disparadas por outros
 *   sites (POST, fetch, iframe), só a navegação normal por link — Lax e não
 *   Strict para não quebrar o retorno dos gateways de pagamento.
 * - use_strict_mode: o PHP recusa IDs de sessão que ele não gerou
 *   (session fixation).
 * - Secure: só quando a requisição chegou por HTTPS, para não derrubar o
 *   login de instalações ainda servidas por HTTP.
 *
 * Páginas que passam por seguranca/sessionStart.php definem os próprios
 * parâmetros (mais restritivos) com session_set_cookie_params(), que têm
 * prioridade sobre estes.
 */

require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config.php';

/** Inicia e renova a sessão web, aplicando SESSION_TIMEOUT como inatividade. */
function iniciarSessaoWeb(): void
{
    $timeout = max(1, (int) (defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT : 1800));
    // Vários scripts chamam extract($_REQUEST) em escopo global logo depois do
    // session_start(). Um parâmetro chamado "_SESSION[...]" substituía então o
    // array $_SESSION inteiro, e o PHP grava esse array de volta na sessão ao fim
    // da requisição (sessão forjada sem login + SQL injection via id_pessoa).
    // Este arquivo roda em toda página que inicia a sessão, antes desses extract().
    // Nenhum formulário legítimo usa nomes de superglobais: descarte-os sempre.
    foreach (['GLOBALS', '_SESSION', '_SERVER', '_ENV', '_FILES', '_COOKIE', '_GET', '_POST', '_REQUEST'] as $nomeSuperglobal) {
        unset($_GET[$nomeSuperglobal], $_POST[$nomeSuperglobal], $_COOKIE[$nomeSuperglobal], $_REQUEST[$nomeSuperglobal]);
    }
    unset($nomeSuperglobal);

    // Configurar a sessão depois de iniciada (ou depois de enviar headers) gera
    // warning e não tem efeito: nesses casos não há o que fazer aqui.
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        $requisicaoHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.gc_maxlifetime', (string) $timeout);
            ini_set('session.use_strict_mode', '1');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $requisicaoHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }

        $agora = time();
        $ultimaAtividade = $_SESSION['__wegia_last_activity'] ?? null;
        if (is_numeric($ultimaAtividade) && ($agora - (int) $ultimaAtividade) >= $timeout) {
            $_SESSION = [];
            session_destroy();
            if (!headers_sent()) {
                setcookie(session_name(), '', [
                    'expires' => $agora - 3600,
                    'path' => '/',
                    'secure' => $requisicaoHttps,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
            unset($_COOKIE[session_name()]);
            session_id('');
            session_start();
        }

        $_SESSION['__wegia_last_activity'] = $agora;

        // Estende a validade do cookie junto com a janela de inatividade.
        if (!headers_sent()) {
            setcookie(session_name(), session_id(), [
                'expires' => $agora + $timeout,
                'path' => '/',
                'secure' => $requisicaoHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }
}
