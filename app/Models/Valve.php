<?php

declare(strict_types=1);

namespace App\Models;

use App\Repositories\AnnonceValveRepository;
use LogicException;

final class Valve
{
    /** @param AnnonceValve[] $annonces */
    public function __construct(
        private array $annonces = [],
        private ?AnnonceValveRepository $repository = null
    )
    {
    }

    public function ajouter(AnnonceValve $annonce): void
    {
        $this->annonces[] = $annonce;
    }

    public function publier(Apparitaire $apparitaire, AnnonceValve $annonce): int
    {
        $this->verifierAuteur($apparitaire, $annonce);
        $id = $this->repository()->enregistrer($annonce);
        $this->ajouter($annonce);

        return $id;
    }

    public function modifier(
        Apparitaire $apparitaire,
        int $annonceId,
        string $titre,
        string $contenu,
        string $categorie,
        ?string $dateExpiration
    ): bool {
        if (!$apparitaire->peut('modifier_valve')) {
            throw new LogicException('L’Apparitaire ne dispose pas du droit de modification.');
        }

        return $this->repository()->modifier(
            $annonceId,
            $titre,
            $contenu,
            $categorie,
            $dateExpiration
        );
    }

    public function supprimer(Apparitaire $apparitaire, int $annonceId): bool
    {
        if (!$apparitaire->peut('supprimer_valve')) {
            throw new LogicException('L’Apparitaire ne dispose pas du droit de suppression.');
        }

        return $this->repository()->supprimer($annonceId);
    }

    /** @return AnnonceValve[] */
    public function annoncesActives(): array
    {
        return array_values(array_filter(
            $this->annonces,
            static fn (AnnonceValve $annonce): bool => $annonce->estActive()
        ));
    }

    /** @return AnnonceValve[] */
    public function filtrerParCategorie(string $categorie): array
    {
        $categorie = strtoupper($categorie);

        return array_values(array_filter(
            $this->annoncesActives(),
            static fn (AnnonceValve $annonce): bool => $annonce->getCategorie() === $categorie
        ));
    }

    private function verifierAuteur(Apparitaire $apparitaire, AnnonceValve $annonce): void
    {
        if (
            !$apparitaire->peut('publier_valve')
            || $apparitaire->getId() !== $annonce->getAuteurId()
        ) {
            throw new LogicException('Seul l’Apparitaire connecté peut publier cette annonce.');
        }
    }

    private function repository(): AnnonceValveRepository
    {
        if ($this->repository === null) {
            throw new LogicException('Le repository du Valve n’est pas configuré.');
        }

        return $this->repository;
    }
}
