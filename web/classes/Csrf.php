<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
class Csrf
{
    /**
     * Gera e retorna um token CSRF
     */
    public static function generateToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            iniciarSessaoWeb();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Retorna o HTML de um campo hidden com o token
     */
    public static function inputField(): string
    {
        $token = self::generateToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Valida se o token informado é válido
     */
    public static function validateToken(?string $token): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            iniciarSessaoWeb();
        }

        return isset($_SESSION['csrf_token']) &&
            hash_equals($_SESSION['csrf_token'], (string) $token);
    }

    /**
     * Valida o token e lança InvalidArgumentException com código 403 se for inválido.
     * Feito para ser usado dentro de um try cujo catch chama Util::tratarException().
     */
    public static function exigirToken(?string $token): void
    {
        if (!self::validateToken($token)) {
            throw new InvalidArgumentException('O Token CSRF informado é inválido.', 403);
        }
    }
}
