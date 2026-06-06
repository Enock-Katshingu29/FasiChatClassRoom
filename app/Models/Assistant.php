<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Role;

final class Assistant extends Enseignant
{
    public function getRole(): string
    {
        return Role::ASSISTANT;
    }

    public function permissions(): array
    {
        return array_values(array_diff(
            parent::permissions(),
            ['envoyer_message_prive_enseignant']
        ));
    }
}
