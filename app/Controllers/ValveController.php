<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Validateur;
use App\Models\Apparitaire;
use App\Models\AnnonceValve;
use App\Models\Session;
use App\Models\Valve;
use App\Repositories\AnnonceValveRepository;
use App\Repositories\UtilisateurRepository;
use App\Services\StockageFichierService;
use DateTimeImmutable;
use InvalidArgumentException;

final class ValveController extends Controller
{
    public function __construct(
        private AnnonceValveRepository $annonces,
        private UtilisateurRepository $utilisateurs,
        private ?StockageFichierService $stockage = null
    ) {
    }

    public function index(): void
    {
        if (!Session::estConnecte()) {
            $this->rediriger('index.php?route=login');
        }

        $utilisateurConnecte = $this->utilisateurs->trouverParId(Session::idUtilisateur());

        if (
            $utilisateurConnecte === null
            || !$utilisateurConnecte->estActif()
            || !$utilisateurConnecte->peut('consulter_valve')
        ) {
            http_response_code(403);
            exit('Votre rôle ne peut pas consulter le Valve.');
        }

        $categorie = null;

        if (isset($_GET['categorie']) && $_GET['categorie'] !== '') {
            try {
                $categorie = Validateur::choix(
                    $_GET['categorie'],
                    'catégorie',
                    ['URGENT', 'CONVOCATION', 'INFORMATION', 'ACADEMIQUE']
                );
            } catch (InvalidArgumentException $exception) {
                $this->entreeInvalide($exception);
            }
        }

        $annoncesValve = $this->annonces->listerActives($categorie);
        $csrf = Session::jetonCsrf();
        require ROOT_PATH . '/app/Views/valve.php';
    }

    public function publier(): void
    {
        $this->exigerPost();

        if (!Session::estConnecte() || !Session::verifierCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Action non autorisée.');
        }

        $auteur = $this->utilisateurs->trouverParId(Session::idUtilisateur());
        try {
            $categorie = Validateur::choix(
                $_POST['categorie'] ?? '',
                'catégorie',
                $auteur instanceof Apparitaire
                    ? $auteur->categoriesValveAutorisees()
                    : []
            );
            $titre = Validateur::texte($_POST['titre'] ?? '', 'titre', 190);
            $contenu = Validateur::texte($_POST['contenu'] ?? '', 'contenu', 10000);
            $expiration = Validateur::dateOptionnelle(
                $_POST['date_expiration'] ?? '',
                'date d’expiration'
            );
        } catch (InvalidArgumentException $exception) {
            $this->entreeInvalide($exception);
        }

        if (!$auteur instanceof Apparitaire || !in_array(
            $categorie,
            $auteur->categoriesValveAutorisees(),
            true
        )) {
            http_response_code(403);
            exit('Seul l’Apparitaire peut publier une annonce.');
        }

        $fichierId = null;

        if (
            isset($_FILES['fichier'])
            && is_array($_FILES['fichier'])
            && ($_FILES['fichier']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {
            if ($this->stockage === null) {
                throw new \LogicException('Le service de stockage du Valve est indisponible.');
            }

            $fichierId = $this->stockage->stockerUpload(
                $_FILES['fichier'],
                Session::idUtilisateur()
            );
        }

        $annonce = new AnnonceValve(
            null,
            Session::idUtilisateur(),
            $titre,
            $contenu,
            $categorie,
            $expiration !== null ? new DateTimeImmutable($expiration) : null,
            true,
            $fichierId
        );

        (new Valve([], $this->annonces))->publier($auteur, $annonce);
        $this->rediriger('index.php?route=valve');
    }

    public function modifier(): void
    {
        $this->exigerPost();
        $apparitaire = $this->exigerApparitaire();
        try {
            $annonceId = Validateur::entierPositif(
                $_POST['annonce_id'] ?? null,
                'annonce'
            );
            $categorie = Validateur::choix(
                $_POST['categorie'] ?? '',
                'catégorie',
                $apparitaire->categoriesValveAutorisees()
            );
            $titre = Validateur::texte($_POST['titre'] ?? '', 'titre', 190);
            $contenu = Validateur::texte($_POST['contenu'] ?? '', 'contenu', 10000);
            $expiration = Validateur::dateOptionnelle(
                $_POST['date_expiration'] ?? '',
                'date d’expiration'
            );
        } catch (InvalidArgumentException $exception) {
            $this->entreeInvalide($exception);
        }

        (new Valve([], $this->annonces))->modifier(
            $apparitaire,
            $annonceId,
            $titre,
            $contenu,
            $categorie,
            $expiration
        );
        $this->rediriger('index.php?route=valve');
    }

    public function supprimer(): void
    {
        $this->exigerPost();
        $apparitaire = $this->exigerApparitaire();
        try {
            $annonceId = Validateur::entierPositif(
                $_POST['annonce_id'] ?? null,
                'annonce'
            );
        } catch (InvalidArgumentException $exception) {
            $this->entreeInvalide($exception);
        }
        (new Valve([], $this->annonces))->supprimer(
            $apparitaire,
            $annonceId
        );
        $this->rediriger('index.php?route=valve');
    }

    private function exigerApparitaire(): Apparitaire
    {
        if (!Session::estConnecte() || !Session::verifierCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Action non autorisée.');
        }

        $utilisateur = $this->utilisateurs->trouverParId(Session::idUtilisateur());

        if (!$utilisateur instanceof Apparitaire || !$utilisateur->estActif()) {
            http_response_code(403);
            exit('Seul l’Apparitaire peut gérer le Valve.');
        }

        return $utilisateur;
    }
}
