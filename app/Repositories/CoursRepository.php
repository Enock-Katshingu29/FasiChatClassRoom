<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Cours;
use PDO;

final class CoursRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function enregistrer(Cours $cours): int
    {
        $requete = $this->pdo->prepare(
            'INSERT INTO cours (promotion_id, code, intitule)
             VALUES (:promotion_id, :code, :intitule)'
        );
        $requete->execute([
            'promotion_id' => $cours->getPromotionId(),
            'code' => $cours->getCode(),
            'intitule' => $cours->getIntitule(),
        ]);
        $coursId = (int) $this->pdo->lastInsertId();

        foreach ($cours->getEnseignantIds() as $enseignantId) {
            $this->assignerEnseignant($coursId, $enseignantId);
        }

        return $coursId;
    }

    public function assignerEnseignant(int $coursId, int $enseignantId): void
    {
        $requete = $this->pdo->prepare(
            'INSERT IGNORE INTO enseignant_cours (enseignant_id, cours_id)
             VALUES (:enseignant_id, :cours_id)'
        );
        $requete->execute([
            'enseignant_id' => $enseignantId,
            'cours_id' => $coursId,
        ]);
    }

    public function utilisateurEstIntervenant(int $utilisateurId, int $coursId): bool
    {
        $requete = $this->pdo->prepare(
            'SELECT EXISTS(
                SELECT 1
                FROM enseignant_cours
                WHERE enseignant_id = :utilisateur_id AND cours_id = :cours_id
             )'
        );
        $requete->execute([
            'utilisateur_id' => $utilisateurId,
            'cours_id' => $coursId,
        ]);

        return (bool) $requete->fetchColumn();
    }

    public function intervenantsPartagentCours(int $premierId, int $secondId): bool
    {
        $requete = $this->pdo->prepare(
            'SELECT EXISTS(
                SELECT 1
                FROM enseignant_cours premier
                INNER JOIN enseignant_cours second
                        ON second.cours_id = premier.cours_id
                WHERE premier.enseignant_id = :premier_id
                  AND second.enseignant_id = :second_id
             )'
        );
        $requete->execute([
            'premier_id' => $premierId,
            'second_id' => $secondId,
        ]);

        return (bool) $requete->fetchColumn();
    }

    public function etudiantAppartientAuCours(int $etudiantId, int $coursId): bool
    {
        $requete = $this->pdo->prepare(
            'SELECT EXISTS(
                 SELECT 1
                 FROM utilisateurs u
                 INNER JOIN roles r ON r.id = u.role_id
                 INNER JOIN cours c ON c.promotion_id = u.promotion_id
                 WHERE u.id = :etudiant_id
                   AND r.nom = "ETUDIANT"
                   AND u.actif = TRUE
                   AND c.id = :cours_id
                   AND c.actif = TRUE
               )'
        );
        $requete->execute([
            'etudiant_id' => $etudiantId,
            'cours_id' => $coursId,
        ]);

        return (bool) $requete->fetchColumn();
    }

    public function existe(int $coursId): bool
    {
        $requete = $this->pdo->prepare(
            'SELECT EXISTS(SELECT 1 FROM cours WHERE id = :id)'
        );
        $requete->execute(['id' => $coursId]);

        return (bool) $requete->fetchColumn();
    }

    public function promotionIdPourCours(int $coursId): ?int
    {
        $requete = $this->pdo->prepare(
            'SELECT promotion_id
             FROM cours
             WHERE id = :id AND actif = TRUE'
        );
        $requete->execute(['id' => $coursId]);
        $promotionId = $requete->fetchColumn();

        return $promotionId === false ? null : (int) $promotionId;
    }

    public function listerPourIntervenant(int $utilisateurId): array
    {
        $requete = $this->pdo->prepare(
            'SELECT c.id AS id,
                    c.code AS code,
                    c.intitule AS intitule,
                    c.promotion_id AS promotion_id,
                    p.nom AS promotion_nom,
                    p.niveau AS niveau,
                    p.annee_academique AS annee_academique
             FROM cours c
             INNER JOIN enseignant_cours ec ON ec.cours_id = c.id
             INNER JOIN promotions p ON p.id = c.promotion_id
             WHERE ec.enseignant_id = :utilisateur_id AND c.actif = TRUE
             ORDER BY c.intitule'
        );
        $requete->execute(['utilisateur_id' => $utilisateurId]);

        return $requete->fetchAll();
    }

    public function listerPourEtudiant(int $etudiantId): array
    {
        $requete = $this->pdo->prepare(
            'SELECT c.id AS id,
                    c.code AS code,
                    c.intitule AS intitule,
                    c.promotion_id AS promotion_id,
                    p.nom AS promotion_nom,
                    p.niveau AS niveau,
                    p.annee_academique AS annee_academique
             FROM cours c
             INNER JOIN utilisateurs u ON u.promotion_id = c.promotion_id
             INNER JOIN roles r ON r.id = u.role_id
             INNER JOIN promotions p ON p.id = c.promotion_id
             WHERE u.id = :etudiant_id
               AND r.nom = "ETUDIANT"
               AND u.actif = TRUE
               AND c.actif = TRUE
             ORDER BY c.intitule'
        );
        $requete->execute(['etudiant_id' => $etudiantId]);

        return $requete->fetchAll();
    }

    public function listerTous(): array
    {
        $requete = $this->pdo->prepare(
            'SELECT c.id AS id,
                    c.code AS code,
                    c.intitule AS intitule,
                    c.promotion_id AS promotion_id,
                    p.nom AS promotion_nom,
                    p.niveau AS niveau,
                    p.annee_academique AS annee_academique
             FROM cours c
             INNER JOIN promotions p ON p.id = c.promotion_id
             WHERE c.actif = TRUE
             ORDER BY c.intitule'
        );
        $requete->execute();

        return $requete->fetchAll();
    }

    public function listerEtudiants(int $coursId): array
    {
        $requete = $this->pdo->prepare(
            'SELECT u.id AS id, u.matricule AS matricule, u.nom, u.prenom, u.email
               FROM utilisateurs u
               INNER JOIN roles r ON r.id = u.role_id
               INNER JOIN cours c ON c.promotion_id = u.promotion_id
               WHERE r.nom = "ETUDIANT"
                 AND u.actif = TRUE
                 AND c.id = :cours_id
               ORDER BY u.nom, u.prenom'
        );
        $requete->execute(['cours_id' => $coursId]);

        return $requete->fetchAll();
    }

    /** @return Cours[] */
    public function listerParPromotion(int $promotionId): array
    {
        $requete = $this->pdo->prepare(
                'SELECT c.id AS id,
                    c.code AS code,
                    c.intitule AS intitule,
                    GROUP_CONCAT(ec.enseignant_id ORDER BY ec.enseignant_id) AS enseignant_ids
                 FROM cours c
                 LEFT JOIN enseignant_cours ec ON ec.cours_id = c.id
                 WHERE c.promotion_id = :promotion_id
                 GROUP BY c.id
                 ORDER BY c.intitule'
        );
        $requete->execute(['promotion_id' => $promotionId]);

        return array_map(
            static fn (array $ligne): Cours => new Cours(
                (int) $ligne['id'],
                (string) $ligne['code'],
                (string) $ligne['intitule'],
                $promotionId,
                empty($ligne['enseignant_ids'])
                    ? []
                    : array_map('intval', explode(',', (string) $ligne['enseignant_ids']))
            ),
            $requete->fetchAll()
        );
    }
}
