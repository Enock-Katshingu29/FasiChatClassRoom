<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\AuthentifiableInterface;
use DateTimeImmutable;
use InvalidArgumentException;

abstract class Utilisateur implements AuthentifiableInterface
{
    public function __construct(
        protected ?int $id,
        protected string $matricule,
        protected string $nom,
        protected string $prenom,
        protected string $email,
        protected string $motDePasseHash,
        protected bool $actif = true,
        protected ?DateTimeImmutable $dateCreation = null
    ) {
        $this->setMatricule($matricule);
        $this->setNom($nom);
        $this->setPrenom($prenom);
        $this->setEmail($email);
        $this->dateCreation ??= new DateTimeImmutable();
    }

    abstract public function getRole(): string;

    abstract public function getRouteTableauDeBord(): string;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function definirId(int $id): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('L’identifiant doit être positif.');
        }

        $this->id = $id;
    }

    public function getMatricule(): string
    {
        return $this->matricule;
    }

    public function setMatricule(string $matricule): void
    {
        $matricule = trim($matricule);

        if ($matricule === '') {
            throw new InvalidArgumentException('Le matricule est obligatoire.');
        }

        $this->matricule = strtoupper($matricule);
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): void
    {
        $nom = trim($nom);

        if ($nom === '') {
            throw new InvalidArgumentException('Le nom est obligatoire.');
        }

        $this->nom = $nom;
    }

    public function getPrenom(): string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): void
    {
        $this->prenom = trim($prenom);
    }

    public function getNomComplet(): string
    {
        return trim($this->prenom . ' ' . $this->nom);
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Adresse e-mail invalide.');
        }

        $this->email = strtolower(trim($email));
    }

    public function estActif(): bool
    {
        return $this->actif;
    }

    public function activer(): void
    {
        $this->actif = true;
    }

    public function desactiver(): void
    {
        $this->actif = false;
    }

    public function verifierMotDePasse(string $motDePasse): bool
    {
        return password_verify($motDePasse, $this->motDePasseHash);
    }

    public function changerMotDePasse(string $motDePasse): void
    {
        if (strlen($motDePasse) < 8) {
            throw new InvalidArgumentException('Le mot de passe doit contenir au moins 8 caractères.');
        }

        $this->motDePasseHash = password_hash($motDePasse, PASSWORD_DEFAULT);
    }

    public function getMotDePasseHash(): string
    {
        return $this->motDePasseHash;
    }

    public function permissions(): array
    {
        return ['consulter_valve'];
    }

    public function peut(string $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    public function versSession(): array
    {
        return [
            'id' => $this->id,
            'matricule' => $this->matricule,
            'nom_complet' => $this->getNomComplet(),
            'email' => $this->email,
            'role' => $this->getRole(),
            'dashboard' => $this->getRouteTableauDeBord(),
        ];
    }
}
