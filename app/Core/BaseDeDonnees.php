<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class BaseDeDonnees
{
    private static ?self $instance = null;
    private static ?array $config = null;

    private PDO $pdo;

    private function __construct(array $config)
    {
        foreach (['host', 'port', 'name', 'user', 'password', 'charset'] as $key) {
            if (!array_key_exists($key, $config)) {
                throw new RuntimeException("Configuration PDO manquante: {$key}");
            }
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['name'],
            $config['charset']
        );

        try {
            $this->pdo = new PDO($dsn, $config['user'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
        } catch (PDOException $exception) {
            throw new RuntimeException(
                'Connexion à la base de données impossible.',
                0,
                $exception
            );
        }
    }

    public static function configurer(array $config): void
    {
        self::$config = $config;
        self::$instance = null;
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            if (self::$config === null) {
                throw new RuntimeException('BaseDeDonnees doit être configurée dans bootstrap.php.');
            }

            self::$instance = new self(self::$config);
        }

        return self::$instance;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function transaction(callable $operation): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $resultat = $operation($this->pdo);
            $this->pdo->commit();

            return $resultat;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}
