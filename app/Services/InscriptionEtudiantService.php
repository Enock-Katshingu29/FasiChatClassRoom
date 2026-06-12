<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Etudiant;
use App\Repositories\PromotionRepository;
use App\Repositories\UtilisateurRepository;
use DomainException;
use PDOException;

final class InscriptionEtudiantService
{
    public function __construct(
        private UtilisateurRepository $utilisateurs,
        private PromotionRepository $promotions
    ) {
    }

    public function inscrire(
        string $matricule,
        string $nom,
        string $prenom,
        string $email,
        string $motDePasse,
        int $promotionId
    ): Etudiant {
        if (!$this->promotions->existe($promotionId)) {
            throw new DomainException('La promotion sélectionnée est introuvable.');
        }

        if ($this->utilisateurs->matriculeExiste($matricule)) {
            throw new DomainException('Ce matricule est déjà utilisé.');
        }

        if ($this->utilisateurs->emailExiste($email)) {
            throw new DomainException('Cette adresse e-mail est déjà utilisée.');
        }

        if (strlen($motDePasse) < 8) {
            throw new DomainException('Le mot de passe doit contenir au moins 8 caractères.');
        }

        $etudiant = new Etudiant(
            null,
            $matricule,
            $nom,
            $prenom,
            $email,
            password_hash($motDePasse, PASSWORD_DEFAULT),
            $promotionId
        );

        try {
            $this->utilisateurs->enregistrer($etudiant);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new DomainException(
                    'Le matricule ou l’adresse e-mail est déjà utilisé.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        return $etudiant;
    }
}
