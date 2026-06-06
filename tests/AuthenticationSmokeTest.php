<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\BaseDeDonnees;
use App\Repositories\UtilisateurRepository;
use App\Services\AuthentificationService;

$service = new AuthentificationService(
    new UtilisateurRepository(BaseDeDonnees::instance()->pdo())
);
$utilisateur = $service->connecter('etudiant@fasichat.test', 'FasiChat@2026');

if ($utilisateur === null) {
    throw new RuntimeException('Le compte étudiant n’a pas pu être authentifié.');
}

echo $utilisateur->getRole() . ' ' . $utilisateur->getNomComplet() . PHP_EOL;
