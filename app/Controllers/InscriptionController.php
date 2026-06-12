<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Validateur;
use App\Models\Session;
use App\Repositories\PromotionRepository;
use App\Services\InscriptionEtudiantService;
use DomainException;
use InvalidArgumentException;

final class InscriptionController extends Controller
{
    public function __construct(
        private InscriptionEtudiantService $inscription,
        private PromotionRepository $promotions
    ) {
    }

    public function formulaire(?string $erreur = null, array $valeurs = []): void
    {
        if (Session::estConnecte()) {
            $this->rediriger('index.php?route=dashboard');
        }

        $this->vue('auth/inscription', [
            'erreur' => $erreur,
            'valeurs' => $valeurs,
            'promotions' => $this->promotions->lister(),
            'csrf' => Session::jetonCsrf(),
        ]);
    }

    public function inscrire(): void
    {
        $this->exigerPost();

        if (!Session::verifierCsrf($_POST['csrf'] ?? null)) {
            http_response_code(419);
            exit('Session expirée. Rechargez le formulaire.');
        }

        $valeurs = [
            'matricule' => trim((string) ($_POST['matricule'] ?? '')),
            'nom' => trim((string) ($_POST['nom'] ?? '')),
            'prenom' => trim((string) ($_POST['prenom'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'promotion_id' => (string) ($_POST['promotion_id'] ?? ''),
        ];

        try {
            $matricule = Validateur::texte($valeurs['matricule'], 'matricule', 50);
            $nom = Validateur::texte($valeurs['nom'], 'nom', 100);
            $prenom = Validateur::texte($valeurs['prenom'], 'prénom', 100, false);
            $email = Validateur::texte($valeurs['email'], 'adresse e-mail', 190);
            $promotionId = Validateur::entierPositif(
                $valeurs['promotion_id'],
                'promotion'
            );
            $motDePasse = Validateur::texte(
                $_POST['mot_de_passe'] ?? '',
                'mot de passe',
                255
            );
            $confirmation = Validateur::texte(
                $_POST['confirmation_mot_de_passe'] ?? '',
                'confirmation du mot de passe',
                255
            );

            if ($motDePasse !== $confirmation) {
                throw new InvalidArgumentException(
                    'La confirmation du mot de passe ne correspond pas.'
                );
            }

            $etudiant = $this->inscription->inscrire(
                $matricule,
                $nom,
                $prenom,
                $email,
                $motDePasse,
                $promotionId
            );
        } catch (InvalidArgumentException | DomainException $exception) {
            $this->formulaire($exception->getMessage(), $valeurs);

            return;
        }

        Session::connecter($etudiant);
        $this->rediriger('index.php?route=dashboard');
    }
}
