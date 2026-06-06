<?php

declare(strict_types=1);

namespace App\Factories;

use App\Core\Role;
use App\Models\Apparitaire;
use App\Models\Assistant;
use App\Models\Doyen;
use App\Models\Enseignant;
use App\Models\Etudiant;
use App\Models\Utilisateur;
use App\Models\ViceDoyen;
use InvalidArgumentException;

final class UtilisateurFactory
{
    public static function depuisLigne(array $ligne): Utilisateur
    {
        $commun = [
            isset($ligne['id']) ? (int) $ligne['id'] : null,
            (string) $ligne['matricule'],
            (string) $ligne['nom'],
            (string) ($ligne['prenom'] ?? ''),
            (string) $ligne['email'],
            (string) $ligne['mot_de_passe'],
        ];
        $actif = (bool) ($ligne['actif'] ?? true);
        $role = str_replace('-', '_', strtoupper((string) ($ligne['role_nom'] ?? $ligne['role'] ?? '')));

        return match ($role) {
            Role::ETUDIANT => new Etudiant(
                ...[...$commun, isset($ligne['promotion_id']) ? (int) $ligne['promotion_id'] : null, $actif]
            ),
            Role::ENSEIGNANT => new Enseignant(
                ...[...$commun, (string) ($ligne['grade'] ?? ''), $actif]
            ),
            Role::ASSISTANT => new Assistant(
                ...[...$commun, (string) ($ligne['grade'] ?? ''), $actif]
            ),
            Role::DOYEN => new Doyen(...[...$commun, $actif]),
            Role::VICE_DOYEN => new ViceDoyen(...[...$commun, $actif]),
            Role::APPARITAIRE => new Apparitaire(...[...$commun, $actif]),
            default => throw new InvalidArgumentException("Rôle utilisateur inconnu: {$role}"),
        };
    }

    private function __construct()
    {
    }
}
