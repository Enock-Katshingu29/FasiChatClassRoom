<?php

declare(strict_types=1);

namespace App\Models;

final class Document extends Fichier
{
    private const TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
    ];

    public function getCategorie(): string
    {
        return 'DOCUMENT';
    }

    protected function accepteTypeMime(string $typeMime): bool
    {
        return in_array($typeMime, self::TYPES, true);
    }
}
