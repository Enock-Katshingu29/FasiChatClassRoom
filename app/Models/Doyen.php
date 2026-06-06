<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Role;

final class Doyen extends AutoriteAcademique
{
    public function getRole(): string
    {
        return Role::DOYEN;
    }

    public function permissions(): array
    {
        return array_merge(parent::permissions(), [
            'gerer_utilisateurs',
            'desactiver_compte',
            'acces_administration_complete',
        ]);
    }
}
