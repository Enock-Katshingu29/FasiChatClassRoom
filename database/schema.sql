SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS roles (
    id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS promotions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(120) NOT NULL,
    niveau VARCHAR(20) NOT NULL,
    annee_academique VARCHAR(20) NOT NULL,
    UNIQUE KEY uq_promotion (nom, niveau, annee_academique)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id TINYINT UNSIGNED NOT NULL,
    promotion_id INT UNSIGNED NULL,
    matricule VARCHAR(50) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL DEFAULT '',
    email VARCHAR(190) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    grade VARCHAR(100) NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_utilisateur_role FOREIGN KEY (role_id) REFERENCES roles(id),
    CONSTRAINT fk_utilisateur_promotion FOREIGN KEY (promotion_id) REFERENCES promotions(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cours (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    promotion_id INT UNSIGNED NOT NULL,
    code VARCHAR(30) NOT NULL UNIQUE,
    intitule VARCHAR(190) NOT NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cours_promotion FOREIGN KEY (promotion_id) REFERENCES promotions(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS enseignant_cours (
    enseignant_id INT UNSIGNED NOT NULL,
    cours_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (enseignant_id, cours_id),
    CONSTRAINT fk_ec_enseignant FOREIGN KEY (enseignant_id) REFERENCES utilisateurs(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_ec_cours FOREIGN KEY (cours_id) REFERENCES cours(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fichiers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    proprietaire_id INT UNSIGNED NOT NULL,
    nom_original VARCHAR(255) NOT NULL,
    chemin VARCHAR(500) NOT NULL UNIQUE,
    type_mime VARCHAR(150) NOT NULL,
    categorie ENUM('IMAGE', 'VIDEO', 'AUDIO', 'DOCUMENT') NOT NULL,
    taille INT UNSIGNED NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_fichier_proprietaire FOREIGN KEY (proprietaire_id) REFERENCES utilisateurs(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    auteur_id INT UNSIGNED NOT NULL,
    destinataire_id INT UNSIGNED NULL,
    cours_id INT UNSIGNED NULL,
    promotion_id INT UNSIGNED NULL,
    fichier_id BIGINT UNSIGNED NULL,
    type ENUM('PRIVE', 'PUBLIC') NOT NULL,
    contenu TEXT NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    lu_le DATETIME NULL,
    INDEX idx_messages_prive (auteur_id, destinataire_id, date_creation),
    INDEX idx_messages_cours (cours_id, date_creation),
    CONSTRAINT fk_message_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_message_destinataire FOREIGN KEY (destinataire_id) REFERENCES utilisateurs(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_message_cours FOREIGN KEY (cours_id) REFERENCES cours(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_message_promotion FOREIGN KEY (promotion_id) REFERENCES promotions(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_message_fichier FOREIGN KEY (fichier_id) REFERENCES fichiers(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS convocations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    auteur_id INT UNSIGNED NOT NULL,
    objet VARCHAR(190) NOT NULL,
    message TEXT NOT NULL,
    date_reunion DATETIME NOT NULL,
    lieu VARCHAR(255) NOT NULL,
    roles_destinataires JSON NOT NULL,
    statut ENUM('BROUILLON', 'ENVOYEE', 'ANNULEE') NOT NULL DEFAULT 'ENVOYEE',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_convocation_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS convocation_destinataires (
    convocation_id BIGINT UNSIGNED NOT NULL,
    utilisateur_id INT UNSIGNED NOT NULL,
    lu_le DATETIME NULL,
    PRIMARY KEY (convocation_id, utilisateur_id),
    CONSTRAINT fk_cd_convocation FOREIGN KEY (convocation_id) REFERENCES convocations(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_cd_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS annonces_valve (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    auteur_id INT UNSIGNED NOT NULL,
    fichier_id BIGINT UNSIGNED NULL,
    titre VARCHAR(190) NOT NULL,
    contenu TEXT NOT NULL,
    categorie ENUM('URGENT', 'CONVOCATION', 'INFORMATION', 'ACADEMIQUE') NOT NULL,
    date_expiration DATE NULL,
    active BOOLEAN NOT NULL DEFAULT TRUE,
    nombre_vues INT UNSIGNED NOT NULL DEFAULT 0,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_annonce_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_annonce_fichier FOREIGN KEY (fichier_id) REFERENCES fichiers(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO roles (nom) VALUES
    ('ETUDIANT'),
    ('ENSEIGNANT'),
    ('ASSISTANT'),
    ('DOYEN'),
    ('VICE_DOYEN'),
    ('APPARITAIRE')
ON DUPLICATE KEY UPDATE nom = VALUES(nom);

SET FOREIGN_KEY_CHECKS = 1;
