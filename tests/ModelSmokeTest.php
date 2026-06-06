<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Role;
use App\Factories\UtilisateurFactory;
use App\Models\Doyen;
use App\Models\Fichier;
use App\Models\MessagePrive;

function verifier(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$hash = password_hash('MotDePasseSolide', PASSWORD_DEFAULT);
$etudiant = UtilisateurFactory::depuisLigne([
    'id' => 1,
    'matricule' => 'ET2026001',
    'nom' => 'Test',
    'prenom' => 'Etudiant',
    'email' => 'etudiant@example.test',
    'mot_de_passe' => $hash,
    'promotion_id' => 10,
    'role_nom' => Role::ETUDIANT,
    'actif' => 1,
]);
$doyen = new Doyen(
    2,
    'DOYEN001',
    'Test',
    'Doyen',
    'doyen@example.test',
    $hash
);
$message = new MessagePrive(null, 2, 'Message confidentiel', 1);
$image = Fichier::creer(
    null,
    1,
    'cours.png',
    'storage/uploads/cours.png',
    'image/png',
    1024
);

verifier($etudiant->getRole() === Role::ETUDIANT, 'La fabrique doit créer un étudiant.');
verifier($etudiant->verifierMotDePasse('MotDePasseSolide'), 'Le mot de passe doit être vérifié.');
verifier($doyen->peut('convoquer_reunion'), 'Le Doyen doit pouvoir convoquer une réunion.');
verifier($message->estVisiblePar($etudiant), 'Le destinataire doit voir le message privé.');
verifier($image->getCategorie() === 'IMAGE', 'La fabrique de fichiers doit créer une Image.');

echo "Tests métier réussis." . PHP_EOL;
