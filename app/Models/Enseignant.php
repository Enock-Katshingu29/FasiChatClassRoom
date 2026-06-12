<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Role;

class Enseignant extends Utilisateur
{
    public function __construct(
        ?int $id,
        string $matricule,
        string $nom,
        string $prenom,
        string $email,
        string $motDePasseHash,
        protected string $grade = '',
        bool $actif = true
    ) {
        parent::__construct($id, $matricule, $nom, $prenom, $email, $motDePasseHash, $actif);
    }

    public function getRole(): string
    {
        return Role::ENSEIGNANT;
    }

    public function getRouteTableauDeBord(): string
    {
        return '/index.php?route=dashboard';
    }

    public function getGrade(): string
    {
        return $this->grade;
    }

    public function permissions(): array
    {
        return array_merge(parent::permissions(), [
            'consulter_etudiants',
            'publier_message_cours',
            'deposer_fichier',
            'envoyer_message_prive_enseignant',
            'envoyer_message_vocal',
        ]);
    }
}
