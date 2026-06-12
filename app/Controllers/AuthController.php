<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Validateur;
use App\Models\Session;
use App\Services\AuthentificationService;
use InvalidArgumentException;

final class AuthController extends Controller
{
    public function __construct(private ?AuthentificationService $authentification = null)
    {
    }

    public function formulaire(?string $erreur = null): void
    {
        if (Session::estConnecte()) {
            $this->rediriger('index.php?route=dashboard');
        }

        $this->vue('auth/login', [
            'erreur' => $erreur,
            'csrf' => Session::jetonCsrf(),
        ]);
    }

    public function connecter(): void
    {
        $this->exigerPost();

        if (!Session::verifierCsrf($_POST['csrf'] ?? null)) {
            http_response_code(419);
            exit('Session expirée. Rechargez le formulaire.');
        }

        try {
            $identifiant = Validateur::texte(
                $_POST['identifiant'] ?? '',
                'identifiant',
                190
            );
            $motDePasse = Validateur::texte(
                $_POST['mot_de_passe'] ?? '',
                'mot de passe',
                255
            );
        } catch (InvalidArgumentException $exception) {
            $this->formulaire($exception->getMessage());

            return;
        }
        if ($this->authentification === null) {
            throw new \LogicException('Le service d’authentification est requis.');
        }
        $utilisateur = $this->authentification->connecter($identifiant, $motDePasse);

        if ($utilisateur === null) {
            $this->formulaire('Identifiant ou mot de passe incorrect.');

            return;
        }

        $this->rediriger('index.php?route=dashboard');
    }

    public function deconnecter(): void
    {
        $this->exigerPost();

        if (!Session::estConnecte()) {
            http_response_code(401);
            exit('Authentification requise.');
        }

        if (!Session::verifierCsrf($_POST['csrf'] ?? null)) {
            http_response_code(419);
            exit('Jeton CSRF invalide.');
        }

        if ($this->authentification !== null) {
            $this->authentification->deconnecter();
        } else {
            Session::deconnecter();
        }

        $this->rediriger('index.php?route=login');
    }
}
