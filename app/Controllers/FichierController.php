<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Session;
use App\Repositories\UtilisateurRepository;
use App\Services\StockageFichierService;

final class FichierController extends Controller
{
    public function __construct(
        private StockageFichierService $stockage,
        private UtilisateurRepository $utilisateurs
    ) {
    }

    public function televerser(): void
    {
        $this->exigerPost();

        if (!Session::estConnecte() || !Session::verifierCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Action non autorisée.');
        }

        $utilisateur = $this->utilisateurs->trouverParId(Session::idUtilisateur());
        $peutTeleverser = $utilisateur !== null
            && $utilisateur->estActif()
            && (
                $utilisateur->peut('publier_message_cours')
                || $utilisateur->peut('deposer_fichier')
                || $utilisateur->peut('publier_valve')
            );

        if (!$peutTeleverser) {
            http_response_code(403);
            exit('Votre rôle ne peut pas téléverser de fichier.');
        }

        $upload = $_FILES['fichier'] ?? [];
        $this->stockage->stockerUpload($upload, Session::idUtilisateur());
        $this->rediriger('index.php?route=dashboard');
    }
}
