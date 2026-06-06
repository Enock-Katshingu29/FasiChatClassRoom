<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Role;
use App\Core\Validateur;
use App\Models\Assistant;
use App\Models\Enseignant;
use App\Models\Session;
use App\Models\ViceDoyen;
use App\Repositories\CoursRepository;
use App\Repositories\UtilisateurRepository;
use InvalidArgumentException;

final class CoursController extends Controller
{
    public function __construct(
        private CoursRepository $cours,
        private UtilisateurRepository $utilisateurs
    ) {
    }

    public function etudiants(): void
    {
        if (!Session::estConnecte()) {
            http_response_code(401);
            exit('Authentification requise.');
        }

        try {
            $coursId = Validateur::entierPositif($_GET['cours_id'] ?? null, 'cours');
        } catch (InvalidArgumentException $exception) {
            $this->entreeInvalide($exception);
        }
        $utilisateur = $this->utilisateurs->trouverParId(Session::idUtilisateur());

        if (
            !($utilisateur instanceof Enseignant || $utilisateur instanceof Assistant)
            || !$utilisateur->estActif()
            || !$this->cours->utilisateurEstIntervenant(Session::idUtilisateur(), $coursId)
        ) {
            http_response_code(403);
            exit('Vous ne pouvez consulter que les étudiants de vos cours.');
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            $this->cours->listerEtudiants($coursId),
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
    }

    public function affecterEnseignant(): void
    {
        $this->exigerPost();

        if (!Session::estConnecte() || !Session::verifierCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Action non autorisée.');
        }

        try {
            $intervenantId = Validateur::entierPositif(
                $_POST['enseignant_id'] ?? null,
                'intervenant'
            );
            $coursId = Validateur::entierPositif($_POST['cours_id'] ?? null, 'cours');
        } catch (InvalidArgumentException $exception) {
            $this->entreeInvalide($exception);
        }
        $viceDoyen = $this->utilisateurs->trouverParId(Session::idUtilisateur());
        $intervenant = $this->utilisateurs->trouverParId($intervenantId);

        if (!$viceDoyen instanceof ViceDoyen || !$viceDoyen->estActif()) {
            http_response_code(403);
            exit('Seul le Vice-Doyen peut affecter les enseignants aux cours.');
        }

        if (
            $intervenant === null
            || !in_array($intervenant->getRole(), [Role::ENSEIGNANT, Role::ASSISTANT], true)
        ) {
            http_response_code(422);
            exit('L’intervenant doit être Enseignant ou Assistant.');
        }

        if (!$this->cours->existe($coursId)) {
            http_response_code(404);
            exit('Cours introuvable.');
        }

        $this->cours->assignerEnseignant($coursId, (int) $intervenant->getId());
        $this->rediriger('index.php?route=dashboard');
    }
}
