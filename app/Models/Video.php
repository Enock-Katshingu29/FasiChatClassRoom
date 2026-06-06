<?php

declare(strict_types=1);

namespace App\Models;

final class Video extends Fichier
{
    private const TYPES = ['video/mp4', 'video/webm', 'video/quicktime'];

    public function getCategorie(): string
    {
        return 'VIDEO';
    }

    protected function accepteTypeMime(string $typeMime): bool
    {
        return in_array($typeMime, self::TYPES, true);
    }
}
