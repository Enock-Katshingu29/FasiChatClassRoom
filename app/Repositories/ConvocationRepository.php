<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Convocation;
use PDO;

final class ConvocationRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function enregistrer(Convocation $convocation): int
    {
        $requete = $this->pdo->prepare(
            'INSERT INTO convocations
                (auteur_id, objet, message, date_reunion, lieu, roles_destinataires, statut)
             VALUES
                (:auteur_id, :objet, :message, :date_reunion, :lieu, :roles, :statut)'
        );
        $requete->execute([
            'auteur_id' => $convocation->getAuteurId(),
            'objet' => $convocation->getObjet(),
            'message' => $convocation->getContenu(),
            'date_reunion' => $convocation->getDateReunion()->format('Y-m-d H:i:s'),
            'lieu' => $convocation->getLieu(),
            'roles' => json_encode($convocation->getRolesDestinataires()),
            'statut' => $convocation->getStatut(),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function listerPourRole(string $role): array
    {
        $requete = $this->pdo->prepare(
                'SELECT c.id AS id,
                    c.auteur_id AS auteur_id,
                    c.objet,
                    c.message,
                    c.date_reunion,
                    c.lieu AS lieu,
                    c.date_creation AS date_creation,
                    CONCAT(u.prenom, " ", u.nom) AS auteur_nom
                 FROM convocations c
                 INNER JOIN utilisateurs u ON u.id = c.auteur_id
                 WHERE JSON_CONTAINS(c.roles_destinataires, JSON_QUOTE(:role))
                   AND c.statut = "ENVOYEE"
                 ORDER BY c.date_reunion DESC'
        );
        $requete->execute(['role' => strtoupper($role)]);

        return $requete->fetchAll();
    }

    public function listerPourUtilisateur(int $utilisateurId): array
    {
        $requete = $this->pdo->prepare(
                'SELECT c.id AS id,
                    c.auteur_id AS auteur_id,
                    c.objet,
                    c.message,
                    c.date_reunion,
                    c.lieu AS lieu,
                    c.date_creation AS date_creation,
                    CONCAT(u.prenom, " ", u.nom) AS auteur_nom
                 FROM convocations c
                 INNER JOIN utilisateurs u ON u.id = c.auteur_id
                 INNER JOIN utilisateurs destinataire ON destinataire.id = :destinataire_id
                 INNER JOIN roles r ON r.id = destinataire.role_id
                 WHERE c.auteur_id <> :auteur_exclu_id
                   AND JSON_CONTAINS(c.roles_destinataires, JSON_QUOTE(r.nom))
                   AND c.statut = "ENVOYEE"
                 ORDER BY c.date_reunion DESC'
        );
        $requete->execute([
            'destinataire_id' => $utilisateurId,
            'auteur_exclu_id' => $utilisateurId,
        ]);

        return $requete->fetchAll();
    }

    public function listerEnvoyeesPar(int $auteurId): array
    {
        $requete = $this->pdo->prepare(
                'SELECT c.id AS id,
                    c.auteur_id AS auteur_id,
                    c.objet,
                    c.message,
                    c.date_reunion,
                    c.lieu AS lieu,
                    c.date_creation AS date_creation
                 FROM convocations c
                 WHERE c.auteur_id = :auteur_id
                 ORDER BY c.date_creation DESC'
        );
        $requete->execute(['auteur_id' => $auteurId]);

        return $requete->fetchAll();
    }
}
