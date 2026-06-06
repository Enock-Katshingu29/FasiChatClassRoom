<?php

declare(strict_types=1);

namespace App\Models;

final class Image extends Fichier
{
    private const TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    public function getCategorie(): string
    {
        return 'IMAGE';
    }

    protected function accepteTypeMime(string $typeMime): bool
    {
        return in_array($typeMime, self::TYPES, true);
    }
}
