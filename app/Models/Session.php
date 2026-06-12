<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Role;
use RuntimeException;

final class Session
{
    private const CLE_UTILISATEUR = 'utilisateur';
    private const CLE_CSRF = 'csrf_token';
    private const CLE_CREATION = 'session_creee_le';
    private const CLE_DERNIERE_ACTIVITE = 'session_derniere_activite';
    private const DUREE_INACTIVITE = 1800;
    private const DUREE_MAXIMALE = 43200;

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

            if (!session_start()) {
                throw new RuntimeException('Impossible de démarrer la session.');
            }
        }

        self::verifierDureeDeVie();
    }

    public static function connecter(Utilisateur $utilisateur): void
    {
        self::demarrer();

        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Impossible de sécuriser la session.');
        }

        $maintenant = time();
        $_SESSION[self::CLE_UTILISATEUR] = $utilisateur->versSession();
        $_SESSION[self::CLE_CREATION] = $maintenant;
        $_SESSION[self::CLE_DERNIERE_ACTIVITE] = $maintenant;
        unset($_SESSION[self::CLE_CSRF]);
    }

    public static function deconnecter(): void
    {
        self::demarrer();
        self::detruire();
    }

    public static function estConnecte(): bool
    {
        self::demarrer();

        return self::identiteValide($_SESSION[self::CLE_UTILISATEUR] ?? null);
    }

    public static function utilisateur(): ?array
    {
        self::demarrer();
        $utilisateur = $_SESSION[self::CLE_UTILISATEUR] ?? null;

        return self::identiteValide($utilisateur) ? $utilisateur : null;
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

    private static function verifierDureeDeVie(): void
    {
        if (!array_key_exists(self::CLE_UTILISATEUR, $_SESSION)) {
            return;
        }

        if (!self::identiteValide($_SESSION[self::CLE_UTILISATEUR])) {
            self::detruire();

            return;
        }

        $maintenant = time();
        $creation = self::horodatageOuMaintenant(
            $_SESSION[self::CLE_CREATION] ?? null,
            $maintenant
        );
        $derniereActivite = self::horodatageOuMaintenant(
            $_SESSION[self::CLE_DERNIERE_ACTIVITE] ?? null,
            $maintenant
        );

        if (
            $maintenant - $derniereActivite > self::DUREE_INACTIVITE
            || $maintenant - $creation > self::DUREE_MAXIMALE
        ) {
            self::detruire();

            return;
        }

        $_SESSION[self::CLE_CREATION] = $creation;
        $_SESSION[self::CLE_DERNIERE_ACTIVITE] = $maintenant;
    }

    private static function identiteValide(mixed $utilisateur): bool
    {
        return is_array($utilisateur)
            && filter_var(
                $utilisateur['id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            ) !== false
            && is_string($utilisateur['role'] ?? null)
            && in_array($utilisateur['role'], Role::TOUS, true);
    }

    private static function horodatageOuMaintenant(mixed $valeur, int $maintenant): int
    {
        $horodatage = filter_var(
            $valeur,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => $maintenant]]
        );

        return $horodatage === false ? $maintenant : $horodatage;
    }

    private static function detruire(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    private function __construct()
    {
    }
}
