<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Convocation;
use DateTimeImmutable;

interface ConvoqueReunionInterface
{
    public function peutConvoquer(): bool;

    public function rolesConvoquables(): array;

    public function convoquer(
        string $objet,
        DateTimeImmutable $dateReunion,
        string $lieu,
        string $message = ''
    ): Convocation;
}
