<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class CompressionMediaService
{
    public function compresserImage(string $source, string $destination, string $typeMime): void
    {
        if (!extension_loaded('gd')) {
            throw new RuntimeException('L’extension GD est requise pour compresser les images.');
        }

        $contenu = file_get_contents($source);
        $image = $contenu !== false ? @imagecreatefromstring($contenu) : false;

        if ($image === false) {
            throw new RuntimeException('L’image téléversée est invalide.');
        }

        $largeur = imagesx($image);
        $hauteur = imagesy($image);
        $ratio = min(1, 1920 / max($largeur, $hauteur));
        $nouvelleLargeur = max(1, (int) round($largeur * $ratio));
        $nouvelleHauteur = max(1, (int) round($hauteur * $ratio));
        $sortie = imagecreatetruecolor($nouvelleLargeur, $nouvelleHauteur);

        if (in_array($typeMime, ['image/png', 'image/gif', 'image/webp'], true)) {
            imagealphablending($sortie, false);
            imagesavealpha($sortie, true);
        }

        imagecopyresampled(
            $sortie,
            $image,
            0,
            0,
            0,
            0,
            $nouvelleLargeur,
            $nouvelleHauteur,
            $largeur,
            $hauteur
        );

        $succes = match ($typeMime) {
            'image/jpeg' => imagejpeg($sortie, $destination, 82),
            'image/png' => imagepng($sortie, $destination, 7),
            'image/gif' => imagegif($sortie, $destination),
            'image/webp' => imagewebp($sortie, $destination, 82),
            default => false,
        };

        imagedestroy($image);
        imagedestroy($sortie);

        if (!$succes) {
            throw new RuntimeException('La compression de l’image a échoué.');
        }
    }

    public function compresserVideo(string $source, string $destination): void
    {
        $binaire = $this->trouverFfmpeg();

        if ($binaire === null) {
            throw new RuntimeException(
                'FFmpeg est requis pour compresser automatiquement les vidéos.'
            );
        }

        $commande = sprintf(
            '%s -y -i %s -c:v libx264 -preset medium -crf 28 -movflags +faststart -c:a aac -b:a 128k %s 2>&1',
            escapeshellarg($binaire),
            escapeshellarg($source),
            escapeshellarg($destination)
        );
        exec($commande, $sortie, $code);

        if ($code !== 0 || !is_file($destination) || filesize($destination) === 0) {
            throw new RuntimeException('La compression vidéo FFmpeg a échoué.');
        }
    }

    private function trouverFfmpeg(): ?string
    {
        $configure = getenv('FFMPEG_BINARY');

        if (is_string($configure) && $configure !== '' && is_file($configure)) {
            return $configure;
        }

        $sortie = [];
        exec(PHP_OS_FAMILY === 'Windows' ? 'where ffmpeg 2>NUL' : 'command -v ffmpeg 2>/dev/null', $sortie, $code);

        if ($code === 0 && isset($sortie[0])) {
            return trim($sortie[0]);
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $racine = getenv('LOCALAPPDATA');
            $candidats = is_string($racine)
                ? glob(
                    $racine
                    . '/Microsoft/WinGet/Packages/Gyan.FFmpeg_*/ffmpeg-*/bin/ffmpeg.exe'
                )
                : [];

            if (is_array($candidats) && isset($candidats[0])) {
                return $candidats[0];
            }
        }

        return null;
    }
}
