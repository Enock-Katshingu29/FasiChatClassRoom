<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Session;
use App\Models\Utilisateur;
use App\Repositories\UtilisateurRepository;

final class AuthentificationService
{
    public function __construct(private UtilisateurRepository $utilisateurs)
    {
    }

    public function connecter(string $identifiant, string $motDePasse): ?Utilisateur
    {
        $utilisateur = $this->utilisateurs->trouverParIdentifiant($identifiant);

        if (
            $utilisateur === null
            || !$utilisateur->estActif()
            || !$utilisateur->verifierMotDePasse($motDePasse)
        ) {
            return null;
        }

        Session::connecter($utilisateur);

        return $utilisateur;
    }

    public function deconnecter(): void
    {
        Session::deconnecter();
    }
}
