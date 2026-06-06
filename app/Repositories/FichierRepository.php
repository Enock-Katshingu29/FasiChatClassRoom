<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Fichier;
use PDO;

final class FichierRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function enregistrer(Fichier $fichier): int
    {
        $categorie = 'DOCUMENT';
        $type = $fichier->getTypeMime();
        if (str_starts_with($type, 'image/')) {
            $categorie = 'IMAGE';
        } elseif (str_starts_with($type, 'video/')) {
            $categorie = 'VIDEO';
        } elseif (str_starts_with($type, 'audio/')) {
            $categorie = 'AUDIO';
        }

        $requete = $this->pdo->prepare(
            'INSERT INTO fichiers
                (proprietaire_id, nom_original, chemin, type_mime, categorie, taille)
             VALUES
                (:proprietaire_id, :nom_original, :chemin, :type_mime, :categorie, :taille)'
        );
        $requete->execute([
            'proprietaire_id' => $fichier->getProprietaireId(),
            'nom_original' => $fichier->getNomOriginal(),
            'chemin' => $fichier->getChemin(),
            'type_mime' => $fichier->getTypeMime(),
            'categorie' => $categorie,
            'taille' => $fichier->getTaille(),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function appartientA(int $fichierId, int $utilisateurId): bool
    {
        $requete = $this->pdo->prepare(
            'SELECT EXISTS(
                SELECT 1 FROM fichiers
                WHERE id = :fichier_id AND proprietaire_id = :utilisateur_id
             )'
        );
        $requete->execute([
            'fichier_id' => $fichierId,
            'utilisateur_id' => $utilisateurId,
        ]);

        return (bool) $requete->fetchColumn();
    }
}
