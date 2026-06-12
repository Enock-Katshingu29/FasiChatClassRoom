<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Controllers\AuthController;
use App\Controllers\ConvocationController;
use App\Controllers\CoursController;
use App\Controllers\DashboardController;
use App\Controllers\FichierController;
use App\Controllers\InscriptionController;
use App\Controllers\MessageController;
use App\Controllers\ValveController;
use App\Core\BaseDeDonnees;
use App\Repositories\AnnonceValveRepository;
use App\Repositories\ConvocationRepository;
use App\Repositories\CoursRepository;
use App\Repositories\FichierRepository;
use App\Repositories\MessageRepository;
use App\Repositories\PromotionRepository;
use App\Repositories\UtilisateurRepository;
use App\Services\AuthentificationService;
use App\Services\CompressionMediaService;
use App\Services\InscriptionEtudiantService;
use App\Services\StockageFichierService;

$route = (string) ($_GET['route'] ?? 'login');

try {
    if ($route === 'login') {
        (new AuthController())->formulaire();
        return;
    }

    $pdo = BaseDeDonnees::instance()->pdo();
    $utilisateurs = new UtilisateurRepository($pdo);
    $fichierRepository = new FichierRepository($pdo);
    $stockage = new StockageFichierService(
        $fichierRepository,
        new CompressionMediaService()
    );
    $auth = new AuthController(new AuthentificationService($utilisateurs));
    $promotions = new PromotionRepository($pdo);
    $inscription = new InscriptionController(
        new InscriptionEtudiantService($utilisateurs, $promotions),
        $promotions
    );

    switch ($route) {
        case 'inscription':
            $inscription->formulaire();
            break;
        case 'inscription.creer':
            $inscription->inscrire();
            break;
        case 'connexion':
            $auth->connecter();
            break;
        case 'deconnexion':
            $auth->deconnecter();
            break;
        case 'dashboard':
            (new DashboardController(
                $utilisateurs,
                new CoursRepository($pdo),
                new MessageRepository($pdo),
                new ConvocationRepository($pdo),
                new AnnonceValveRepository($pdo)
            ))->index();
            break;
        case 'message.envoyer':
            $cours = new CoursRepository($pdo);
            (new MessageController(
                new MessageRepository($pdo),
                $utilisateurs,
                $fichierRepository,
                new \App\Services\PolitiqueMessagerie($cours),
                $stockage
            ))->envoyer();
            break;
        case 'message.mur':
            $cours = new CoursRepository($pdo);
            (new MessageController(
                new MessageRepository($pdo),
                $utilisateurs,
                $fichierRepository,
                new \App\Services\PolitiqueMessagerie($cours),
                $stockage
            ))->murCours();
            break;
        case 'message.prives':
            $cours = new CoursRepository($pdo);
            (new MessageController(
                new MessageRepository($pdo),
                $utilisateurs,
                $fichierRepository,
                new \App\Services\PolitiqueMessagerie($cours),
                $stockage
            ))->conversationPrivee();
            break;
        case 'convocation.creer':
            (new ConvocationController(new ConvocationRepository($pdo), $utilisateurs))->creer();
            break;
        case 'valve':
            (new ValveController(new AnnonceValveRepository($pdo), $utilisateurs, $stockage))->index();
            break;
        case 'valve.publier':
            (new ValveController(new AnnonceValveRepository($pdo), $utilisateurs, $stockage))->publier();
            break;
        case 'valve.modifier':
            (new ValveController(new AnnonceValveRepository($pdo), $utilisateurs, $stockage))->modifier();
            break;
        case 'valve.supprimer':
            (new ValveController(new AnnonceValveRepository($pdo), $utilisateurs, $stockage))->supprimer();
            break;
        case 'cours.etudiants':
            (new CoursController(new CoursRepository($pdo), $utilisateurs))->etudiants();
            break;
        case 'cours.affecter':
            (new CoursController(new CoursRepository($pdo), $utilisateurs))->affecterEnseignant();
            break;
        case 'fichier.televerser':
            (new FichierController($stockage, $utilisateurs))->televerser();
            break;
        default:
            http_response_code(404);
            echo 'Page introuvable.';
    }
} catch (Throwable $exception) {
    error_log($exception->__toString());
    http_response_code(500);
    echo 'Une erreur interne est survenue. Vérifiez la configuration et les journaux PHP.';
}
