<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\BaseDeDonnees;
use App\Models\AnnonceValve;
use App\Models\Apparitaire;
use App\Models\Valve;
use App\Repositories\AnnonceValveRepository;
use App\Repositories\UtilisateurRepository;

$pdo = BaseDeDonnees::instance()->pdo();
$utilisateurs = new UtilisateurRepository($pdo);
$repository = new AnnonceValveRepository($pdo);
$apparitaire = $utilisateurs->trouverParIdentifiant('apparitaire@fasichat.test');

if (!$apparitaire instanceof Apparitaire) {
    throw new RuntimeException('Apparitaire introuvable.');
}

$annonce = new AnnonceValve(
    null,
    (int) $apparitaire->getId(),
    'TEST-VALVE-MODELE',
    '<script>alert(1)</script>',
    'INFORMATION'
);
$valve = new Valve([], $repository);
$id = $valve->publier($apparitaire, $annonce);

if (!$valve->modifier(
    $apparitaire,
    $id,
    'TEST-VALVE-MODIFIE',
    'Annonce modifiée',
    'ACADEMIQUE',
    null
)) {
    throw new RuntimeException('La modification de l’annonce a échoué.');
}

$annonceModifiee = array_filter(
    $repository->listerActives('ACADEMIQUE'),
    static fn (array $element): bool => (int) $element['id'] === $id
);

if ($annonceModifiee === []) {
    throw new RuntimeException('Le filtre de catégorie du Valve a échoué.');
}

if (!$valve->supprimer($apparitaire, $id)) {
    throw new RuntimeException('Le nettoyage de l’annonce a échoué.');
}

echo "CRUD Valve validé." . PHP_EOL;
