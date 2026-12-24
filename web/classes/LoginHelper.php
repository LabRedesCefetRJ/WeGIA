<?php

class LoginHelper
{
    /** Recebe um caminho relativo à raiz web, por exemplo html/matPat/listarRequisicoes.php?id=1. */
    public static function destinoInterno($destino): ?string
    {
        if (!is_string($destino) || preg_match('/[\x00-\x20\x7f]/', $destino)) {
            return null;
        }

        $caminho = substr($destino, 0, strcspn($destino, '?#'));
        if (!preg_match('~^html/(?:[\w.-]+/)*[\w.-]+\.php$~D', $caminho)
            || in_array($caminho, ['html/login.php', 'html/logout.php'], true)) {
            return null;
        }

        $arquivo = dirname(__DIR__) . '/' . $caminho;
        return realpath($arquivo) === $arquivo && is_file($arquivo) ? $destino : null;
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verifyPassword(string $password, ?string $storedHash): bool
    {
        return self::verifyAndMigrate($password, $storedHash)['valid'];
    }

    public static function verifyAndMigrate(string $password, ?string $storedHash): array
    {
        if (!is_string($storedHash) || $storedHash === '') {
            return [
                'valid' => false,
                'needs_rehash' => false,
                'updated_hash' => null,
            ];
        }

        if (self::isModernHash($storedHash)) {
            $valid = password_verify($password, $storedHash);

            return [
                'valid' => $valid,
                'needs_rehash' => $valid && password_needs_rehash($storedHash, PASSWORD_DEFAULT),
                'updated_hash' => $valid && password_needs_rehash($storedHash, PASSWORD_DEFAULT)
                    ? self::hashPassword($password)
                    : null,
            ];
        }

        $legacyHash = hash('sha256', $password);
        $valid = hash_equals(strtolower($storedHash), strtolower($legacyHash));

        return [
            'valid' => $valid,
            'needs_rehash' => $valid,
            'updated_hash' => $valid ? self::hashPassword($password) : null,
        ];
    }

    private static function isModernHash(string $storedHash): bool
    {
        $info = password_get_info($storedHash);

        return !empty($info['algo']);
    }
}
