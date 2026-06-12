<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Factories\UtilisateurFactory;
use App\Models\Utilisateur;
use PDO;

final class UtilisateurRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function trouverParIdentifiant(string $identifiant): ?Utilisateur
    {
        $sql = <<<'SQL'
            SELECT u.id AS id,
                   u.matricule AS matricule,
                   u.nom,
                   u.prenom,
                   u.email,
                   u.mot_de_passe,
                   u.grade,
                   u.actif,
                   u.role_id AS role_id,
                   u.promotion_id AS promotion_id,
                   r.nom AS role_nom,
                   u.date_creation
            FROM utilisateurs u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.email = :email
            LIMIT 1
        SQL;
        $requete = $this->pdo->prepare($sql);
        $identifiant = trim($identifiant);
        $requete->execute(['email' => $identifiant]);
        $ligne = $requete->fetch();

        return $ligne ? UtilisateurFactory::depuisLigne($ligne) : null;
    }

    public function trouverParId(int $id): ?Utilisateur
    {
        $requete = $this->pdo->prepare(
            'SELECT u.id AS id,
                u.matricule AS matricule,
                u.nom,
                u.prenom,
                u.email,
                u.mot_de_passe,
                u.grade,
                u.actif,
                u.role_id AS role_id,
                u.promotion_id AS promotion_id,
                r.nom AS role_nom,
                u.date_creation
             FROM utilisateurs u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = :id'
        );
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();

        return $ligne ? UtilisateurFactory::depuisLigne($ligne) : null;
    }

    public function emailExiste(string $email): bool
    {
        $requete = $this->pdo->prepare(
            'SELECT EXISTS(
                SELECT 1 FROM utilisateurs WHERE email = :email
            )'
        );
        $requete->execute(['email' => strtolower(trim($email))]);

        return (bool) $requete->fetchColumn();
    }

    public function matriculeExiste(string $matricule): bool
    {
        $requete = $this->pdo->prepare(
            'SELECT EXISTS(
                SELECT 1 FROM utilisateurs WHERE matricule = :matricule
            )'
        );
        $requete->execute(['matricule' => strtoupper(trim($matricule))]);

        return (bool) $requete->fetchColumn();
    }

    /** @return Utilisateur[] */
    public function listerParRole(string $role): array
    {
        $requete = $this->pdo->prepare(
            'SELECT u.id AS id,
                u.matricule AS matricule,
                u.nom,
                u.prenom,
                u.email,
                u.mot_de_passe,
                u.grade,
                u.actif,
                u.role_id AS role_id,
                u.promotion_id AS promotion_id,
                r.nom AS role_nom,
                u.date_creation
             FROM utilisateurs u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE r.nom = :role AND u.actif = TRUE
             ORDER BY u.nom, u.prenom'
        );
        $requete->execute(['role' => strtoupper($role)]);

        return array_map(
            static fn (array $ligne): Utilisateur => UtilisateurFactory::depuisLigne($ligne),
            $requete->fetchAll()
        );
    }

    /** @return Utilisateur[] */
    public function listerEtudiantsMemePromotion(int $etudiantId): array
    {
        $requete = $this->pdo->prepare(
                        'SELECT autre.id AS id,
                                        autre.matricule AS matricule,
                                        autre.nom,
                                        autre.prenom,
                                        autre.email,
                                        autre.mot_de_passe,
                                        autre.grade,
                                        autre.actif,
                                        autre.role_id AS role_id,
                                        autre.promotion_id AS promotion_id,
                                        r.nom AS role_nom,
                                        autre.date_creation
                         FROM utilisateurs courant
                         INNER JOIN utilisateurs autre
                                ON autre.promotion_id = courant.promotion_id AND autre.id <> courant.id
                         INNER JOIN roles r ON r.id = autre.role_id
                         WHERE courant.id = :etudiant_id
                             AND r.nom = "ETUDIANT"
                             AND autre.actif = TRUE
                         ORDER BY autre.nom, autre.prenom'
        );
        $requete->execute(['etudiant_id' => $etudiantId]);

        return array_map(
            static fn (array $ligne): Utilisateur => UtilisateurFactory::depuisLigne($ligne),
            $requete->fetchAll()
        );
    }

    /** @return Utilisateur[] */
    public function listerIntervenantsPourMessagerie(int $utilisateurId, string $role): array
    {
        $roles = $role === \App\Core\Role::ENSEIGNANT
            ? [\App\Core\Role::ENSEIGNANT, \App\Core\Role::ASSISTANT]
            : [\App\Core\Role::ENSEIGNANT];
        $parametres = [
            'utilisateur_id' => $utilisateurId,
            'utilisateur_cours_id' => $utilisateurId,
            'role_1' => $roles[0],
            'role_2' => $roles[1] ?? $roles[0],
            'enseignant' => \App\Core\Role::ENSEIGNANT,
            'tous_enseignants' => $role === \App\Core\Role::ENSEIGNANT ? 1 : 0,
        ];
        $requete = $this->pdo->prepare(
            'SELECT DISTINCT autre.id AS id,
                    autre.matricule AS matricule,
                    autre.nom,
                    autre.prenom,
                    autre.email,
                    autre.mot_de_passe,
                    autre.grade,
                    autre.actif,
                    autre.role_id AS role_id,
                    autre.promotion_id AS promotion_id,
                    r.nom AS role_nom,
                    autre.date_creation
             FROM utilisateurs autre
             INNER JOIN roles r ON r.id = autre.role_id
             WHERE autre.id <> :utilisateur_id
               AND autre.actif = TRUE
               AND r.nom IN (:role_1, :role_2)
               AND (
                   (:tous_enseignants = 1 AND r.nom = :enseignant)
                   OR EXISTS (
                       SELECT 1
                       FROM enseignant_cours courant_cours
                       INNER JOIN enseignant_cours autre_cours
                               ON autre_cours.cours_id = courant_cours.cours_id
                       WHERE courant_cours.enseignant_id = :utilisateur_cours_id
                         AND autre_cours.enseignant_id = autre.id
                   )
               )
             ORDER BY r.nom DESC, autre.nom, autre.prenom'
        );
        $requete->execute($parametres);

        return array_map(
            static fn (array $ligne): Utilisateur => UtilisateurFactory::depuisLigne($ligne),
            $requete->fetchAll()
        );
    }

    public function enregistrer(Utilisateur $utilisateur): int
    {
        $sql = <<<'SQL'
            INSERT INTO utilisateurs
                (role_id, promotion_id, matricule, nom, prenom, email, mot_de_passe)
            VALUES
                ((SELECT id FROM roles WHERE nom = :role), :promotion_id, :matricule,
                 :nom, :prenom, :email, :mot_de_passe)
        SQL;
        $requete = $this->pdo->prepare($sql);
        $requete->execute([
            'role' => $utilisateur->getRole(),
            'promotion_id' => method_exists($utilisateur, 'getPromotionId')
                ? $utilisateur->getPromotionId()
                : null,
            'matricule' => method_exists($utilisateur, 'getMatricule') ? $utilisateur->getMatricule() : '',
            'nom' => $utilisateur->getNom(),
            'prenom' => $utilisateur->getPrenom(),
            'email' => $utilisateur->getEmail(),
            'mot_de_passe' => $utilisateur->getMotDePasseHash(),
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $utilisateur->definirId($id);

        return $id;
    }
}
