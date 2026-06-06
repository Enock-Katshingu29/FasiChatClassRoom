<?php

declare(strict_types=1);

namespace App\Controllers;

use InvalidArgumentException;

abstract class Controller
{
    protected function vue(string $vue, array $donnees = []): void
    {
        extract($donnees, EXTR_SKIP);
        require ROOT_PATH . '/app/Views/' . $vue . '.php';
    }

    protected function rediriger(string $route): never
    {
        header('Location: ' . $route);
        exit;
    }

    protected function exigerPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
    }

    protected function entreeInvalide(InvalidArgumentException $exception): never
    {
        http_response_code(422);
        exit($exception->getMessage());
    }
}
