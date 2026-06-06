<?php

declare(strict_types=1);

$racine = dirname(__DIR__);
$iterateur = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($racine, FilesystemIterator::SKIP_DOTS)
);
$erreurs = [];
$nombre = 0;

foreach ($iterateur as $fichier) {
    if (!$fichier->isFile() || $fichier->getExtension() !== 'php') {
        continue;
    }

    $nombre++;

    try {
        token_get_all((string) file_get_contents($fichier->getPathname()), TOKEN_PARSE);
    } catch (ParseError $exception) {
        $erreurs[] = $fichier->getPathname() . ': ' . $exception->getMessage();
    }
}

if ($erreurs !== []) {
    fwrite(STDERR, implode(PHP_EOL, $erreurs) . PHP_EOL);
    exit(1);
}

echo "{$nombre} fichiers PHP valides." . PHP_EOL;
