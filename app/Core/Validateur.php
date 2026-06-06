<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use InvalidArgumentException;

final class Validateur
{
    public static function texte(
        mixed $valeur,
        string $champ,
        int $maximum,
        bool $obligatoire = true
    ): string {
        $texte = trim((string) $valeur);

        if ($obligatoire && $texte === '') {
            throw new InvalidArgumentException("Le champ {$champ} est obligatoire.");
        }

        if (mb_strlen($texte) > $maximum) {
            throw new InvalidArgumentException(
                "Le champ {$champ} ne peut pas dépasser {$maximum} caractères."
            );
        }

        return $texte;
    }

    public static function entierPositif(mixed $valeur, string $champ): int
    {
        $entier = filter_var($valeur, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($entier === false) {
            throw new InvalidArgumentException("Le champ {$champ} est invalide.");
        }

        return (int) $entier;
    }

    public static function choix(mixed $valeur, string $champ, array $choix): string
    {
        $valeur = strtoupper(trim((string) $valeur));

        if (!in_array($valeur, $choix, true)) {
            throw new InvalidArgumentException("Le champ {$champ} est invalide.");
        }

        return $valeur;
    }

    public static function dateOptionnelle(mixed $valeur, string $champ): ?string
    {
        $date = trim((string) $valeur);

        if ($date === '') {
            return null;
        }

        $objet = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($objet === false || $objet->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException("Le champ {$champ} est invalide.");
        }

        return $date;
    }

    public static function dateHeure(mixed $date, mixed $heure): DateTimeImmutable
    {
        $valeur = trim((string) $date) . ' ' . trim((string) $heure);
        $objet = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $valeur);

        if ($objet === false || $objet->format('Y-m-d H:i') !== $valeur) {
            throw new InvalidArgumentException('La date ou l’heure de réunion est invalide.');
        }

        return $objet;
    }

    private function __construct()
    {
    }
}
