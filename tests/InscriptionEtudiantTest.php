<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\BaseDeDonnees;
use App\Models\Etudiant;
use App\Repositories\PromotionRepository;
use App\Repositories\UtilisateurRepository;
use App\Services\AuthentificationService;
use App\Services\InscriptionEtudiantService;

function verifierInscription(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = BaseDeDonnees::instance()->pdo();
$utilisateurs = new UtilisateurRepository($pdo);
$promotions = new PromotionRepository($pdo);
$promotion = $promotions->lister()[0] ?? null;

if ($promotion === null || $promotion->getId() === null) {
    throw new RuntimeException('Une promotion est requise pour tester l’inscription.');
}

$suffixe = bin2hex(random_bytes(5));
$matricule = 'TEST-' . strtoupper($suffixe);
$email = "inscription.{$suffixe}@example.test";
$motDePasse = 'Inscription@2026';
$pdo->beginTransaction();

try {
    $service = new InscriptionEtudiantService($utilisateurs, $promotions);
    $etudiant = $service->inscrire(
        $matricule,
        'Inscription',
        'Etudiant',
        $email,
        $motDePasse,
        (int) $promotion->getId()
    );

    verifierInscription($etudiant instanceof Etudiant, 'L’inscription doit créer un étudiant.');
    verifierInscription($etudiant->getId() !== null, 'L’étudiant doit être enregistré.');
    verifierInscription(
        $etudiant->getPromotionId() === $promotion->getId(),
        'La promotion sélectionnée doit être conservée.'
    );
    verifierInscription(
        (new AuthentificationService($utilisateurs))->connecter($email, $motDePasse)
            instanceof Etudiant,
        'Le nouveau compte doit pouvoir se connecter.'
    );

    try {
        $service->inscrire(
            $matricule,
            'Doublon',
            'Etudiant',
            "autre.{$suffixe}@example.test",
            $motDePasse,
            (int) $promotion->getId()
        );
        throw new RuntimeException('Un matricule en doublon doit être refusé.');
    } catch (\DomainException) {
    }
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "Inscription étudiant validée." . PHP_EOL;
