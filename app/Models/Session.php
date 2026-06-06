<?php

declare(strict_types=1);

namespace App\Models;

use RuntimeException;

final class Session
{
    private const CLE_UTILISATEUR = 'utilisateur';
    private const CLE_CSRF = 'csrf_token';

    public static function demarrer(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            session_set_cookie_params([
                'httponly' => true,
                'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function connecter(Utilisateur $utilisateur): void
    {
        self::demarrer();
        session_regenerate_id(true);
        $_SESSION[self::CLE_UTILISATEUR] = $utilisateur->versSession();
    }

    public static function deconnecter(): void
    {
        self::demarrer();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();
    }

    public static function estConnecte(): bool
    {
        self::demarrer();

        return isset($_SESSION[self::CLE_UTILISATEUR]['id']);
    }

    public static function utilisateur(): ?array
    {
        self::demarrer();

        return $_SESSION[self::CLE_UTILISATEUR] ?? null;
    }

    public static function idUtilisateur(): int
    {
        $utilisateur = self::utilisateur();

        if ($utilisateur === null) {
            throw new RuntimeException('Aucun utilisateur connecté.');
        }

        return (int) $utilisateur['id'];
    }

    public static function role(): ?string
    {
        return self::utilisateur()['role'] ?? null;
    }

    public static function autoriser(array $roles): bool
    {
        return self::estConnecte() && in_array(self::role(), $roles, true);
    }

    public static function jetonCsrf(): string
    {
        self::demarrer();
        $_SESSION[self::CLE_CSRF] ??= bin2hex(random_bytes(32));

        return $_SESSION[self::CLE_CSRF];
    }

    public static function verifierCsrf(?string $jeton): bool
    {
        self::demarrer();

        return is_string($jeton)
            && isset($_SESSION[self::CLE_CSRF])
            && hash_equals($_SESSION[self::CLE_CSRF], $jeton);
    }

    private function __construct()
    {
    }
}
