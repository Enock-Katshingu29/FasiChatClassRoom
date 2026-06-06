<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Services\CompressionMediaService;

$dossier = ROOT_PATH . '/storage/uploads';
$imageSource = $dossier . '/test-source.png';
$imageCompressee = $dossier . '/test-compressee.png';
$videoSource = $dossier . '/test-source.mp4';
$videoCompressee = $dossier . '/test-compressee.mp4';
$compression = new CompressionMediaService();

try {
    $image = imagecreatetruecolor(2400, 1600);
    $fond = imagecolorallocate($image, 35, 80, 160);
    $texte = imagecolorallocate($image, 255, 255, 255);
    imagefill($image, 0, 0, $fond);
    imagestring($image, 5, 40, 40, 'FasiChat Classroom', $texte);
    imagepng($image, $imageSource, 0);
    imagedestroy($image);

    $compression->compresserImage($imageSource, $imageCompressee, 'image/png');

    if (!is_file($imageCompressee) || filesize($imageCompressee) <= 0) {
        throw new RuntimeException('La compression d’image a échoué.');
    }

    $candidats = glob(
        (string) getenv('LOCALAPPDATA')
        . '/Microsoft/WinGet/Packages/Gyan.FFmpeg_*/ffmpeg-*/bin/ffmpeg.exe'
    );
    $ffmpeg = $candidats[0] ?? 'ffmpeg';
    $commande = sprintf(
        '%s -y -f lavfi -i color=c=blue:s=640x360:d=1 -pix_fmt yuv420p %s 2>&1',
        escapeshellarg($ffmpeg),
        escapeshellarg($videoSource)
    );
    exec($commande, $sortie, $code);

    if ($code !== 0 || !is_file($videoSource)) {
        throw new RuntimeException('Impossible de générer la vidéo de test.');
    }

    $compression->compresserVideo($videoSource, $videoCompressee);

    if (!is_file($videoCompressee) || filesize($videoCompressee) <= 0) {
        throw new RuntimeException('La compression vidéo a échoué.');
    }

    echo "Compression GD et FFmpeg validée." . PHP_EOL;
} finally {
    foreach ([$imageSource, $imageCompressee, $videoSource, $videoCompressee] as $fichier) {
        if (is_file($fichier)) {
            unlink($fichier);
        }
    }
}
