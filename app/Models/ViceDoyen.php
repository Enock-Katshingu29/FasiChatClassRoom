<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Role;

final class ViceDoyen extends AutoriteAcademique
{
    public function getRole(): string
    {
        return Role::VICE_DOYEN;
    }

    public function permissions(): array
    {
        return array_merge(parent::permissions(), [
            'messagerie_confidentielle_doyen',
            'affecter_enseignant_cours',
        ]);
    }
}
