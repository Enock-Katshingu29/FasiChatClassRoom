<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Validateur;
use App\Models\MessagePrive;
use App\Models\MurPedagogique;
use App\Models\Session;
use App\Repositories\FichierRepository;
use App\Repositories\MessageRepository;
use App\Repositories\UtilisateurRepository;
use App\Services\PolitiqueMessagerie;
use App\Services\StockageFichierService;
use DomainException;
use InvalidArgumentException;

final class MessageController extends Controller
{
    public function __construct(
        private MessageRepository $messages,
        private UtilisateurRepository $utilisateurs,
        private FichierRepository $fichiers,
        private PolitiqueMessagerie $politique,
        private StockageFichierService $stockage
    ) {
    }

    public function envoyer(): void
    {
        $this->exigerPost();
        $this->verifierAcces();

        try {
            $contenu = Validateur::texte(
                $_POST['contenu'] ?? '',
                'contenu',
                10000,
                false
            );
            $fichierId = isset($_POST['fichier_id'])
                ? Validateur::entierPositif($_POST['fichier_id'], 'fichier')
                : null;
        } catch (InvalidArgumentException $exception) {
            $this->entreeInvalide($exception);
        }
        $auteur = $this->utilisateurs->trouverParId(Session::idUtilisateur());

        if ($auteur === null || !$auteur->estActif()) {
            http_response_code(401);
            exit('Compte utilisateur indisponible.');
        }

        if (
            isset($_FILES['fichier'])
            && is_array($_FILES['fichier'])
            && ($_FILES['fichier']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {
            $fichierId = $this->stockage->stockerUpload(
                $_FILES['fichier'],
                Session::idUtilisateur()
            );
        }

        if ($contenu === '' && $fichierId === null) {
            http_response_code(422);
            exit('Le message doit contenir du texte ou un fichier.');
        }

        if (
            $fichierId !== null
            && !$this->fichiers->appartientA($fichierId, Session::idUtilisateur())
        ) {
            http_response_code(403);
            exit('Ce fichier ne vous appartient pas.');
        }

        if (isset($_POST['destinataire_id'])) {
            try {
                $destinataireId = Validateur::entierPositif(
                    $_POST['destinataire_id'],
                    'destinataire'
                );
            } catch (InvalidArgumentException $exception) {
                $this->entreeInvalide($exception);
            }
            $destinataire = $this->utilisateurs->trouverParId($destinataireId);

            if ($destinataire === null) {
                http_response_code(404);
                exit('Destinataire introuvable.');
            }

            $this->appliquerPolitique(
                fn () => $this->politique->autoriserMessagePrive($auteur, $destinataire)
            );
            $message = new MessagePrive(
                null,
                Session::idUtilisateur(),
                $contenu,
                $destinataireId,
                $fichierId
            );
            $this->messages->enregistrer($message);
            $this->rediriger(
                'index.php?route=dashboard&destinataire_id=' . $destinataireId
            );
        } else {
            try {
                $coursId = Validateur::entierPositif($_POST['cours_id'] ?? null, 'cours');
            } catch (InvalidArgumentException $exception) {
                $this->entreeInvalide($exception);
            }
            $mur = new MurPedagogique($coursId, $this->messages, $this->politique);
            $this->appliquerPolitique(
                fn () => $mur->publier($auteur, $contenu, $fichierId)
            );
            $this->rediriger('index.php?route=dashboard&cours_id=' . $coursId);
        }
    }

    public function murCours(): void
    {
        $auteur = $this->utilisateurConnecte();
        try {
            $coursId = Validateur::entierPositif($_GET['cours_id'] ?? null, 'cours');
        } catch (InvalidArgumentException $exception) {
            $this->entreeInvalide($exception);
        }
        $mur = new MurPedagogique($coursId, $this->messages, $this->politique);
        $donnees = [];
        $this->appliquerPolitique(function () use ($mur, $auteur, &$donnees): void {
            $donnees = $mur->consulter($auteur);
        });

        $this->repondreJson($donnees);
    }

    public function conversationPrivee(): void
    {
        $auteur = $this->utilisateurConnecte();
        try {
            $destinataireId = Validateur::entierPositif(
                $_GET['destinataire_id'] ?? null,
                'destinataire'
            );
        } catch (InvalidArgumentException $exception) {
            $this->entreeInvalide($exception);
        }
        $destinataire = $this->utilisateurs->trouverParId($destinataireId);

        if ($destinataire === null) {
            http_response_code(404);
            exit('Destinataire introuvable.');
        }

        $this->appliquerPolitique(
            fn () => $this->politique->autoriserMessagePrive($auteur, $destinataire)
        );
        $this->repondreJson(
            $this->messages->conversationPrivee(
                Session::idUtilisateur(),
                (int) $destinataire->getId()
            )
        );
    }

    private function verifierAcces(): void
    {
        if (!Session::estConnecte()) {
            http_response_code(401);
            exit('Authentification requise.');
        }

        if (!Session::verifierCsrf($_POST['csrf'] ?? null)) {
            http_response_code(419);
            exit('Jeton CSRF invalide.');
        }
    }

    private function appliquerPolitique(callable $operation): void
    {
        try {
            $operation();
        } catch (DomainException $exception) {
            http_response_code(403);
            exit($exception->getMessage());
        }
    }

    private function utilisateurConnecte(): \App\Models\Utilisateur
    {
        if (!Session::estConnecte()) {
            http_response_code(401);
            exit('Authentification requise.');
        }

        $utilisateur = $this->utilisateurs->trouverParId(Session::idUtilisateur());

        if ($utilisateur === null || !$utilisateur->estActif()) {
            http_response_code(401);
            exit('Compte utilisateur indisponible.');
        }

        return $utilisateur;
    }

    private function repondreJson(array $donnees): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }
}
