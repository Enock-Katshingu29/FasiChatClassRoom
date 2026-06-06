<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ConvoqueReunionInterface;
use App\Core\Validateur;
use App\Models\Session;
use App\Repositories\ConvocationRepository;
use App\Repositories\UtilisateurRepository;
use DateTimeImmutable;
use InvalidArgumentException;

final class ConvocationController extends Controller
{
    public function __construct(
        private ConvocationRepository $convocations,
        private UtilisateurRepository $utilisateurs
    ) {
    }

    public function creer(): void
    {
        $this->exigerPost();

        if (!Session::estConnecte() || !Session::verifierCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Action non autorisée.');
        }

        $auteur = $this->utilisateurs->trouverParId(Session::idUtilisateur());

        if (
            !$auteur instanceof ConvoqueReunionInterface
            || !$auteur->estActif()
            || !$auteur->peutConvoquer()
        ) {
            http_response_code(403);
            exit('Votre rôle ne peut pas créer de convocation.');
        }

        try {
            $dateReunion = Validateur::dateHeure(
                $_POST['date'] ?? '',
                $_POST['heure'] ?? ''
            );
            $convocation = $auteur->convoquer(
                Validateur::texte($_POST['objet'] ?? '', 'objet', 190),
                $dateReunion,
                Validateur::texte($_POST['lieu'] ?? '', 'lieu', 255),
                Validateur::texte($_POST['message'] ?? '', 'message', 5000, false)
            );
        } catch (InvalidArgumentException $exception) {
            $this->entreeInvalide($exception);
        }

        $this->convocations->enregistrer($convocation);
        $this->rediriger('index.php?route=dashboard');
    }
}
