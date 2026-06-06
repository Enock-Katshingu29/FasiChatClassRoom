<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Message;
use App\Models\MessagePrive;
use App\Models\MessagePublic;
use PDO;

final class MessageRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function enregistrer(Message $message): int
    {
        $requete = $this->pdo->prepare(
            'INSERT INTO messages
                (auteur_id, destinataire_id, cours_id, promotion_id, type, contenu, fichier_id)
             VALUES
                (:auteur_id, :destinataire_id, :cours_id, :promotion_id, :type, :contenu, :fichier_id)'
        );
        $requete->execute([
            'auteur_id' => $message->getAuteurId(),
            'destinataire_id' => $message instanceof MessagePrive
                ? $message->getDestinataireId()
                : null,
            'cours_id' => $message instanceof MessagePublic ? $message->getCoursId() : null,
            'promotion_id' => $message instanceof MessagePublic ? $message->getPromotionId() : null,
            'type' => strtoupper($message->getType()),
            'contenu' => $message->getContenu(),
            'fichier_id' => $message->getFichierId(),
        ]);

        $messageId = (int) $this->pdo->lastInsertId();

        return $messageId;
    }

    public function conversationPrivee(int $utilisateurA, int $utilisateurB): array
    {
        $requete = $this->pdo->prepare(
                        'SELECT m.id AS id,
                                        m.auteur_id AS auteur_id,
                                        m.destinataire_id,
                                        m.cours_id AS cours_id,
                                        m.promotion_id AS promotion_id,
                                        UPPER(m.type) AS type,
                                        m.contenu,
                                        m.date_creation AS date_creation,
                                        CONCAT(u.prenom, " ", u.nom) AS auteur_nom,
                                        f.nom_original AS nom_original,
                                        f.chemin AS fichier_chemin,
                                        f.type_mime AS type_mime,
                                        f.categorie AS fichier_categorie
                         FROM messages m
                         INNER JOIN utilisateurs u ON u.id = m.auteur_id
                         LEFT JOIN fichiers f ON f.id = m.fichier_id
                         WHERE m.type = "PRIVE"
                             AND ((m.auteur_id = :auteur_1 AND m.destinataire_id = :destinataire_1)
                                 OR (m.auteur_id = :auteur_2 AND m.destinataire_id = :destinataire_2))
                         ORDER BY m.date_creation ASC'
        );
        $requete->execute([
            'auteur_1' => $utilisateurA,
            'destinataire_1' => $utilisateurB,
            'auteur_2' => $utilisateurB,
            'destinataire_2' => $utilisateurA,
        ]);

        return $requete->fetchAll();
    }

    public function listerPourCours(int $coursId): array
    {
        $requete = $this->pdo->prepare(
                'SELECT m.id AS id,
                    m.auteur_id AS auteur_id,
                    m.destinataire_id,
                    m.cours_id AS cours_id,
                    m.promotion_id AS promotion_id,
                    UPPER(m.type) AS type,
                    m.contenu,
                    m.date_creation AS date_creation,
                    CONCAT(u.prenom, " ", u.nom) AS auteur_nom,
                    f.nom_original AS nom_original,
                    f.chemin AS fichier_chemin,
                    f.type_mime AS type_mime,
                    f.categorie AS fichier_categorie
                 FROM messages m
                 INNER JOIN utilisateurs u ON u.id = m.auteur_id
                 LEFT JOIN fichiers f ON f.id = m.fichier_id
                 WHERE m.type = "PUBLIC" AND m.cours_id = :cours_id
                 ORDER BY m.date_creation ASC'
        );
        $requete->execute(['cours_id' => $coursId]);

        return $requete->fetchAll();
    }
}
