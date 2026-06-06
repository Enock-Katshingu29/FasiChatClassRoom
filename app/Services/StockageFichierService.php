<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Fichier;
use App\Repositories\FichierRepository;
use finfo;
use RuntimeException;

final class StockageFichierService
{
    private const TAILLE_MAX = 20 * 1024 * 1024;

    public function __construct(
        private FichierRepository $fichiers,
        private CompressionMediaService $compression
    ) {
    }

    public function stockerUpload(array $upload, int $proprietaireId): int
    {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Le téléversement a échoué.');
        }

        $source = (string) ($upload['tmp_name'] ?? '');
        $tailleOriginale = (int) ($upload['size'] ?? 0);

        if (!is_uploaded_file($source) || $tailleOriginale <= 0) {
            throw new RuntimeException('Le fichier téléversé est invalide.');
        }

        if ($tailleOriginale > self::TAILLE_MAX) {
            throw new RuntimeException('La taille maximale autorisée est de 20 Mo.');
        }

        $nomOriginal = basename((string) ($upload['name'] ?? 'fichier'));
        $typeMime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($source);
        $typeDeclare = strtolower((string) ($upload['type'] ?? ''));

        if ($typeMime === 'video/webm' && str_starts_with($typeDeclare, 'audio/')) {
            $typeMime = 'audio/webm';
        }
        $nomStocke = bin2hex(random_bytes(20));
        $dossier = ROOT_PATH . '/storage/uploads';

        if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
            throw new RuntimeException('Impossible de créer le dossier de stockage.');
        }

        if (str_starts_with($typeMime, 'video/')) {
            $typeMime = 'video/mp4';
        }

        $extension = $this->extensionPourMime($typeMime);
        $cheminRelatif = 'storage/uploads/' . $nomStocke
            . ".{$extension}";
        $destination = ROOT_PATH . '/' . $cheminRelatif;

        if (str_starts_with($typeMime, 'image/')) {
            $this->compression->compresserImage($source, $destination, $typeMime);
        } elseif (str_starts_with($typeMime, 'video/')) {
            $this->compression->compresserVideo($source, $destination);
        } elseif (!move_uploaded_file($source, $destination)) {
            throw new RuntimeException('Impossible de stocker le fichier téléversé.');
        }

        $tailleFinale = (int) filesize($destination);

        if ($tailleFinale <= 0 || $tailleFinale > self::TAILLE_MAX) {
            @unlink($destination);
            throw new RuntimeException('Le fichier traité dépasse la limite de 20 Mo.');
        }

        try {
            $fichier = Fichier::creer(
                null,
                $proprietaireId,
                $nomOriginal,
                $cheminRelatif,
                $typeMime,
                $tailleFinale
            );

            return $this->fichiers->enregistrer($fichier);
        } catch (\Throwable $exception) {
            @unlink($destination);
            throw $exception;
        }
    }

    private function extensionPourMime(string $typeMime): string
    {
        return match ($typeMime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            'audio/mpeg' => 'mp3',
            'audio/mp4' => 'm4a',
            'audio/ogg' => 'ogg',
            'audio/wav', 'audio/x-wav' => 'wav',
            'audio/webm' => 'webm',
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'text/plain' => 'txt',
            default => throw new RuntimeException("Type de fichier non autorisé: {$typeMime}"),
        };
    }
}
