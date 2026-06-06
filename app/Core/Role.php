<?php

declare(strict_types=1);

namespace App\Core;

final class Role
{
    public const ETUDIANT = 'ETUDIANT';
    public const ENSEIGNANT = 'ENSEIGNANT';
    public const ASSISTANT = 'ASSISTANT';
    public const DOYEN = 'DOYEN';
    public const VICE_DOYEN = 'VICE_DOYEN';
    public const APPARITAIRE = 'APPARITAIRE';

    public const TOUS = [
        self::ETUDIANT,
        self::ENSEIGNANT,
        self::ASSISTANT,
        self::DOYEN,
        self::VICE_DOYEN,
        self::APPARITAIRE,
    ];

    public static function estValide(string $role): bool
    {
        return in_array(strtoupper($role), self::TOUS, true);
    }

    private function __construct()
    {
    }
}
