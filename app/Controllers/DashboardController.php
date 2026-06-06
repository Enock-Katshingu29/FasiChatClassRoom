<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Role;
use App\Models\Session;
use App\Repositories\AnnonceValveRepository;
use App\Repositories\ConvocationRepository;
use App\Repositories\CoursRepository;
use App\Repositories\MessageRepository;
use App\Repositories\UtilisateurRepository;

final class DashboardController extends Controller
{
    public function __construct(
        private UtilisateurRepository $utilisateurs,
        private CoursRepository $cours,
        private MessageRepository $messages,
        private ConvocationRepository $convocations,
        private AnnonceValveRepository $annonces
    ) {
    }

    public function index(): void
    {
        if (!Session::estConnecte()) {
            $this->rediriger('index.php?route=login');
        }

        $utilisateur = $this->utilisateurs->trouverParId(Session::idUtilisateur());

        if ($utilisateur === null || !$utilisateur->estActif()) {
            http_response_code(401);
            exit('Compte utilisateur indisponible.');
        }

        $donnees = [
            'utilisateurConnecte' => $utilisateur,
            'csrf' => Session::jetonCsrf(),
        ];
        $role = $utilisateur->getRole();
        $fichier = match ($role) {
            Role::ETUDIANT => 'dashboards/etudiant.php',
            Role::ENSEIGNANT, Role::ASSISTANT => 'dashboards/enseignant.php',
            Role::DOYEN => 'dashboards/doyen.php',
            Role::VICE_DOYEN => 'dashboards/vice-doyen.php',
            Role::APPARITAIRE => 'valve.php',
            default => null,
        };

        if ($fichier === null) {
            http_response_code(403);
            exit('Rôle non autorisé.');
        }

        if (in_array($role, [Role::ENSEIGNANT, Role::ASSISTANT], true)) {
            $listeCours = $this->cours->listerPourIntervenant(Session::idUtilisateur());
            $coursActif = $this->selectionnerCours($listeCours);
            $coursId = $coursActif !== null ? (int) $coursActif['id'] : 0;
            $enseignantsDisponibles = $role === Role::ENSEIGNANT
                ? array_values(array_filter(
                    $this->utilisateurs->listerParRole(Role::ENSEIGNANT),
                    static fn ($enseignant): bool =>
                        $enseignant->getId() !== Session::idUtilisateur()
                ))
                : [];
            $enseignantActif = $this->selectionnerDestinataire($enseignantsDisponibles);
            $donnees += [
                'listeCours' => $listeCours,
                'coursActif' => $coursActif,
                'etudiantsCours' => $coursId > 0 ? $this->cours->listerEtudiants($coursId) : [],
                'messagesCours' => $coursId > 0 ? $this->messages->listerPourCours($coursId) : [],
                'convocationsRecues' => $this->convocations->listerPourUtilisateur(
                    Session::idUtilisateur()
                ),
                'enseignantsDisponibles' => $enseignantsDisponibles,
                'destinataireActif' => $enseignantActif,
                'messagesPrives' => $enseignantActif !== null
                    ? $this->messages->conversationPrivee(
                        Session::idUtilisateur(),
                        (int) $enseignantActif->getId()
                    )
                    : [],
            ];
        } elseif ($role === Role::ETUDIANT) {
            $listeCours = $this->cours->listerPourEtudiant(Session::idUtilisateur());
            $coursActif = $this->selectionnerCours($listeCours);
            $coursId = $coursActif !== null ? (int) $coursActif['id'] : 0;
            $etudiantsPromotion = $this->utilisateurs->listerEtudiantsMemePromotion(
                Session::idUtilisateur()
            );
            $etudiantActif = $this->selectionnerDestinataire($etudiantsPromotion);
            $donnees += [
                'listeCours' => $listeCours,
                'coursActif' => $coursActif,
                'messagesCours' => $coursId > 0 ? $this->messages->listerPourCours($coursId) : [],
                'etudiantsPromotion' => $etudiantsPromotion,
                'destinataireActif' => $etudiantActif,
                'messagesPrives' => $etudiantActif !== null
                    ? $this->messages->conversationPrivee(
                        Session::idUtilisateur(),
                        (int) $etudiantActif->getId()
                    )
                    : [],
            ];
        } elseif (in_array($role, [Role::DOYEN, Role::VICE_DOYEN], true)) {
            $donnees['convocationsEnvoyees'] = $this->convocations->listerEnvoyeesPar(
                Session::idUtilisateur()
            );
            $roleCorrespondant = $role === Role::DOYEN
                ? Role::VICE_DOYEN
                : Role::DOYEN;
            $donnees['autoriteCorrespondante'] =
                $this->utilisateurs->listerParRole($roleCorrespondant)[0] ?? null;
            $donnees['messagesAutorites'] = $donnees['autoriteCorrespondante'] !== null
                ? $this->messages->conversationPrivee(
                    Session::idUtilisateur(),
                    (int) $donnees['autoriteCorrespondante']->getId()
                )
                : [];
            if ($role === Role::VICE_DOYEN) {
                $donnees['tousLesCours'] = $this->cours->listerTous();
                $donnees['intervenantsDisponibles'] = array_merge(
                    $this->utilisateurs->listerParRole(Role::ENSEIGNANT),
                    $this->utilisateurs->listerParRole(Role::ASSISTANT)
                );
            }
        } elseif ($role === Role::APPARITAIRE) {
            $donnees['annoncesValve'] = $this->annonces->listerActives();
        }

        extract($donnees, EXTR_SKIP);
        require ROOT_PATH . '/app/Views/' . $fichier;
    }

    private function selectionnerCours(array $cours): ?array
    {
        if ($cours === []) {
            return null;
        }

        $coursDemande = filter_input(INPUT_GET, 'cours_id', FILTER_VALIDATE_INT);

        if ($coursDemande === false || $coursDemande === null) {
            return $cours[0];
        }

        foreach ($cours as $element) {
            if ((int) $element['id'] === $coursDemande) {
                return $element;
            }
        }

        return $cours[0];
    }

    private function selectionnerDestinataire(array $destinataires): ?object
    {
        if ($destinataires === []) {
            return null;
        }

        $destinataireDemande = filter_input(
            INPUT_GET,
            'destinataire_id',
            FILTER_VALIDATE_INT
        );

        if ($destinataireDemande === false || $destinataireDemande === null) {
            return $destinataires[0];
        }

        foreach ($destinataires as $destinataire) {
            if ((int) $destinataire->getId() === $destinataireDemande) {
                return $destinataire;
            }
        }

        return $destinataires[0];
    }
}
