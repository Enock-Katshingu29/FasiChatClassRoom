<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Ce script doit être exécuté en ligne de commande.');
}

$racine = dirname(__DIR__);
$config = require $racine . '/config/db.php';
$motDePasseDemo = $argv[1] ?? getenv('DEMO_PASSWORD') ?: 'FasiChat@2026';
$nomBase = (string) $config['name'];

if (!preg_match('/^[a-zA-Z0-9_]+$/', $nomBase)) {
    fwrite(STDERR, "Le nom de la base de données est invalide.\n");
    exit(1);
}

try {
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $dsnServeur = sprintf(
        'mysql:host=%s;port=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['charset']
    );
    $serveur = new PDO($dsnServeur, $config['user'], $config['password'], $options);
    $creationBase = $serveur->prepare(
        sprintf(
            'CREATE DATABASE IF NOT EXISTS `%s`
             CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
            $nomBase
        )
    );
    $creationBase->execute();

    $dsnBase = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $nomBase,
        $config['charset']
    );
    $pdo = new PDO($dsnBase, $config['user'], $config['password'], $options);
    $schema = (string) file_get_contents(__DIR__ . '/schema.sql');
    $instructions = preg_split('/;\s*(?:\r?\n|$)/', $schema) ?: [];

    foreach ($instructions as $instruction) {
        $instruction = trim($instruction);

        if ($instruction === '') {
            continue;
        }

        $pdo->prepare($instruction)->execute();
    }

    $pdo->prepare(
        "ALTER TABLE fichiers
         MODIFY categorie ENUM('IMAGE', 'VIDEO', 'AUDIO', 'DOCUMENT') NOT NULL"
    )->execute();

    $pdo->beginTransaction();

    $promotion = $pdo->prepare(
        'INSERT INTO promotions (nom, niveau, annee_academique)
         VALUES (:nom, :niveau, :annee)
         ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
    );
    $promotion->execute([
        'nom' => 'Licence Informatique',
        'niveau' => 'L2',
        'annee' => '2025-2026',
    ]);
    $promotionId = (int) $pdo->lastInsertId();

    if ($promotionId === 0) {
        $recherchePromotion = $pdo->prepare(
            'SELECT id FROM promotions
             WHERE nom = :nom AND niveau = :niveau AND annee_academique = :annee'
        );
        $recherchePromotion->execute([
            'nom' => 'Licence Informatique',
            'niveau' => 'L2',
            'annee' => '2025-2026',
        ]);
        $promotionId = (int) $recherchePromotion->fetchColumn();
    }

    $promotion->execute([
        'nom' => 'Licence Informatique',
        'niveau' => 'L1',
        'annee' => '2025-2026',
    ]);
    $autrePromotionId = (int) $pdo->lastInsertId();

    if ($autrePromotionId === 0) {
        $recherchePromotion->execute([
            'nom' => 'Licence Informatique',
            'niveau' => 'L1',
            'annee' => '2025-2026',
        ]);
        $autrePromotionId = (int) $recherchePromotion->fetchColumn();
    }

    $requeteRole = $pdo->prepare('SELECT id FROM roles WHERE nom = :role');
    $requeteUtilisateur = $pdo->prepare(
        'INSERT INTO utilisateurs
            (role_id, promotion_id, matricule, nom, prenom, email, mot_de_passe, grade, actif)
         VALUES
            (:role_id, :promotion_id, :matricule, :nom, :prenom, :email,
             :mot_de_passe, :grade, 1)
         ON DUPLICATE KEY UPDATE
            role_id = VALUES(role_id),
            promotion_id = VALUES(promotion_id),
            nom = VALUES(nom),
            prenom = VALUES(prenom),
            email = VALUES(email),
            mot_de_passe = VALUES(mot_de_passe),
            grade = VALUES(grade),
            actif = 1'
    );
    $hash = password_hash($motDePasseDemo, PASSWORD_DEFAULT);
    $comptes = [
        [
            'role' => 'ETUDIANT',
            'matricule' => 'ET2026001',
            'nom' => 'KABONGO',
            'prenom' => 'Grâce',
            'email' => 'etudiant@fasichat.test',
            'promotion_id' => $promotionId,
            'grade' => null,
        ],
        [
            'role' => 'ETUDIANT',
            'matricule' => 'ET2026002',
            'nom' => 'MULUMBA',
            'prenom' => 'Divine',
            'email' => 'etudiant2@fasichat.test',
            'promotion_id' => $promotionId,
            'grade' => null,
        ],
        [
            'role' => 'ETUDIANT',
            'matricule' => 'ET2026101',
            'nom' => 'KASONGO',
            'prenom' => 'Junior',
            'email' => 'etudiant.l1@fasichat.test',
            'promotion_id' => $autrePromotionId,
            'grade' => null,
        ],
        [
            'role' => 'ENSEIGNANT',
            'matricule' => 'ENS2026001',
            'nom' => 'MUKENDI',
            'prenom' => 'Patrick',
            'email' => 'enseignant@fasichat.test',
            'promotion_id' => null,
            'grade' => 'Professeur',
        ],
        [
            'role' => 'ENSEIGNANT',
            'matricule' => 'ENS2026002',
            'nom' => 'MANPUYA',
            'prenom' => 'Alice',
            'email' => 'enseignant2@fasichat.test',
            'promotion_id' => null,
            'grade' => 'Professeure',
        ],
        [
            'role' => 'ASSISTANT',
            'matricule' => 'ASS2026001',
            'nom' => 'ILUNGA',
            'prenom' => 'Sarah',
            'email' => 'assistant@fasichat.test',
            'promotion_id' => null,
            'grade' => 'Assistant',
        ],
        [
            'role' => 'DOYEN',
            'matricule' => 'DOYEN001',
            'nom' => 'KUTANGILA',
            'prenom' => 'Jean',
            'email' => 'doyen@fasichat.test',
            'promotion_id' => null,
            'grade' => null,
        ],
        [
            'role' => 'VICE_DOYEN',
            'matricule' => 'VDOYEN001',
            'nom' => 'KALALA',
            'prenom' => 'Mireille',
            'email' => 'vicedoyen@fasichat.test',
            'promotion_id' => null,
            'grade' => null,
        ],
        [
            'role' => 'APPARITAIRE',
            'matricule' => 'APP2026001',
            'nom' => 'TSHIBANGU',
            'prenom' => 'David',
            'email' => 'apparitaire@fasichat.test',
            'promotion_id' => null,
            'grade' => null,
        ],
    ];

    foreach ($comptes as $compte) {
        $requeteRole->execute(['role' => $compte['role']]);
        $roleId = (int) $requeteRole->fetchColumn();

        if ($roleId === 0) {
            throw new RuntimeException("Rôle introuvable: {$compte['role']}");
        }

        $requeteUtilisateur->execute([
            'role_id' => $roleId,
            'promotion_id' => $compte['promotion_id'],
            'matricule' => $compte['matricule'],
            'nom' => $compte['nom'],
            'prenom' => $compte['prenom'],
            'email' => $compte['email'],
            'mot_de_passe' => $hash,
            'grade' => $compte['grade'],
        ]);
    }

    $cours = $pdo->prepare(
        'INSERT INTO cours (promotion_id, code, intitule, actif)
         VALUES (:promotion_id, :code, :intitule, 1)
         ON DUPLICATE KEY UPDATE
            promotion_id = VALUES(promotion_id),
            intitule = VALUES(intitule),
            actif = 1,
            id = LAST_INSERT_ID(id)'
    );
    $cours->execute([
        'promotion_id' => $promotionId,
        'code' => 'INFO-L2-WEB',
        'intitule' => 'Programmation Web',
    ]);
    $coursId = (int) $pdo->lastInsertId();

    $rechercheUtilisateur = $pdo->prepare(
        'SELECT id FROM utilisateurs WHERE matricule = :matricule'
    );
    $affectation = $pdo->prepare(
        'INSERT IGNORE INTO enseignant_cours (enseignant_id, cours_id)
         VALUES (:enseignant_id, :cours_id)'
    );

    foreach (['ENS2026001', 'ENS2026002', 'ASS2026001'] as $matricule) {
        $rechercheUtilisateur->execute(['matricule' => $matricule]);
        $affectation->execute([
            'enseignant_id' => (int) $rechercheUtilisateur->fetchColumn(),
            'cours_id' => $coursId,
        ]);
    }

    $pdo->commit();

    echo "Installation terminée.\n";
    echo "Mot de passe temporaire commun: {$motDePasseDemo}\n\n";

    foreach ($comptes as $compte) {
        printf("%-13s %-12s %s\n", $compte['role'], $compte['matricule'], $compte['email']);
    }
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, "Installation impossible: {$exception->getMessage()}\n");
    exit(1);
}
