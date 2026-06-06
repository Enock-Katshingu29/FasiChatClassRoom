<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\AnnonceValve;
use PDO;

final class AnnonceValveRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function enregistrer(AnnonceValve $annonce): int
    {
        $requete = $this->pdo->prepare(
            'INSERT INTO annonces_valve
                (auteur_id, fichier_id, titre, contenu, date_expiration, categorie)
             VALUES
                (:auteur_id, :fichier_id, :titre, :contenu, :date_expiration, :categorie)'
        );
        $requete->execute([
            'auteur_id' => $annonce->getAuteurId(),
            'fichier_id' => $annonce->getFichierId(),
            'titre' => $annonce->getTitre(),
            'contenu' => $annonce->getContenu(),
            'date_expiration' => $annonce->getDateExpiration()?->format('Y-m-d'),
            'categorie' => $annonce->getCategorie() ?? 'INFORMATION',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function listerActives(?string $categorie = null): array
    {
        $sql = 'SELECT a.id AS id,
                   a.auteur_id,
                   a.titre,
                   a.contenu,
                   a.date_creation AS date_creation,
                   a.date_expiration,
                   CONCAT(u.prenom, " ", u.nom) AS auteur_nom,
                   a.categorie AS categorie,
                   f.chemin AS fichier_chemin,
                   f.nom_original AS nom_original
            FROM annonces_valve a
            INNER JOIN utilisateurs u ON u.id = a.auteur_id
            LEFT JOIN fichiers f ON f.id = a.fichier_id
            WHERE a.active = TRUE
              AND (a.date_expiration IS NULL OR a.date_expiration >= CURRENT_DATE())';

        $parametres = [];

        if ($categorie !== null) {
            $sql .= ' AND a.categorie = :categorie';
            $parametres['categorie'] = $categorie;
        }

        $sql .= '
            ORDER BY a.date_creation DESC';

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    public function modifier(
        int $id,
        string $titre,
        string $contenu,
        string $categorie,
        ?string $dateExpiration
    ): bool {
        $requete = $this->pdo->prepare(
            'UPDATE annonces_valve
             SET titre = :titre,
                 contenu = :contenu,
                 date_expiration = :date_expiration,
                 categorie = :categorie
             WHERE id = :id'
        );
        $requete->execute([
            'id' => $id,
            'titre' => trim($titre),
            'contenu' => trim($contenu),
            'categorie' => $categorie,
            'date_expiration' => $dateExpiration,
        ]);

        return $requete->rowCount() > 0;
    }

    public function supprimer(int $id): bool
    {
        $requete = $this->pdo->prepare('DELETE FROM annonces_valve WHERE id = :id');
        $requete->execute(['id' => $id]);

        return $requete->rowCount() > 0;
    }
}
