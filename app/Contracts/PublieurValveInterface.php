<?php

declare(strict_types=1);

namespace App\Contracts;

interface PublieurValveInterface
{
    public function peutPublierValve(): bool;

    public function categoriesValveAutorisees(): array;
}
