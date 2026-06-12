<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Promotion;
use PDO;

final class PromotionRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function enregistrer(Promotion $promotion): int
    {
        $requete = $this->pdo->prepare(
            'INSERT INTO promotions (nom, niveau, annee_academique)
             VALUES (:nom, :niveau, :annee)'
        );
        $requete->execute([
            'nom' => $promotion->getNom(),
            'niveau' => $promotion->getNiveau() ?? '',
            'annee' => $promotion->getAnneeAcademique() ?? '',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function existe(int $id): bool
    {
        $requete = $this->pdo->prepare(
            'SELECT EXISTS(SELECT 1 FROM promotions WHERE id = :id)'
        );
        $requete->execute(['id' => $id]);

        return (bool) $requete->fetchColumn();
    }

    /** @return Promotion[] */
    public function lister(): array
    {
        $requete = $this->pdo->prepare(
            'SELECT id AS id, nom AS nom
             FROM promotions
             ORDER BY nom'
        );
        $requete->execute();
        $lignes = $requete->fetchAll();

        return array_map(
            static fn (array $ligne): Promotion => new Promotion(
                (int) $ligne['id'],
                (string) $ligne['nom']
            ),
            $lignes
        );
    }
}
