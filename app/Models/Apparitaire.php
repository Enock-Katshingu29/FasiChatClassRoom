<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\PublieurValveInterface;
use App\Core\Role;

final class Apparitaire extends Utilisateur implements PublieurValveInterface
{
    public function getRole(): string
    {
        return Role::APPARITAIRE;
    }

    public function getRouteTableauDeBord(): string
    {
        return '/index.php?route=dashboard';
    }

    public function peutPublierValve(): bool
    {
        return true;
    }

    public function categoriesValveAutorisees(): array
    {
        return ['URGENT', 'CONVOCATION', 'INFORMATION', 'ACADEMIQUE'];
    }

    public function permissions(): array
    {
        return [
            'consulter_valve',
            'publier_valve',
            'modifier_valve',
            'supprimer_valve',
        ];
    }
}
