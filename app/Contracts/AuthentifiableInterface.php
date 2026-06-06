<?php

declare(strict_types=1);

namespace App\Contracts;

interface AuthentifiableInterface
{
    public function getId(): ?int;

    public function getMatricule(): string;

    public function getRole(): string;

    public function verifierMotDePasse(string $motDePasse): bool;

    public function versSession(): array;
}
