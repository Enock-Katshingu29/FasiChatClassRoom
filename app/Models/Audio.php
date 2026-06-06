<?php

declare(strict_types=1);

namespace App\Models;

final class Audio extends Fichier
{
    private const TYPES = [
        'audio/mpeg',
        'audio/mp4',
        'audio/ogg',
        'audio/wav',
        'audio/webm',
        'audio/x-wav',
    ];

    public function getCategorie(): string
    {
        return 'AUDIO';
    }

    protected function accepteTypeMime(string $typeMime): bool
    {
        return in_array($typeMime, self::TYPES, true);
    }
}
