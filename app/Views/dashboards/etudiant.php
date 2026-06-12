<?php
use App\Core\Role;
use App\Models\Session;

if (
    !defined('ROOT_PATH')
    || !Session::estConnecte()
    || $utilisateurConnecte->getRole() !== Role::ETUDIANT
) {
    http_response_code(403);
    exit('Accès interdit.');
}

$echapper = static fn (mixed $valeur): string =>
    htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
$initiales = static fn (object $utilisateur): string => strtoupper(
    substr($utilisateur->getPrenom(), 0, 1) . substr($utilisateur->getNom(), 0, 1)
);
$coursId = (int) ($coursActif['id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Espace étudiant - FasiChat</title>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-mark">FC</div>
      <div><strong>FasiChat</strong><small>Classroom</small></div>
    </div>
    <div class="role-badge">ESPACE ETUDIANT</div>

    <nav class="nav-group" aria-label="Cours accessibles">
      <div class="nav-label">Mes cours</div>
      <?php foreach ($listeCours as $cours): ?>
        <a class="nav-link <?= (int) $cours['id'] === $coursId ? 'active' : '' ?>"
           href="index.php?route=dashboard&amp;cours_id=<?= (int) $cours['id'] ?>">
          <span><?= $echapper($cours['intitule']) ?></span>
          <small><?= $echapper($cours['code']) ?></small>
        </a>
      <?php endforeach; ?>
      <?php if ($listeCours === []): ?>
        <div class="sidebar-empty">Aucun cours rattaché à votre promotion.</div>
      <?php endif; ?>
    </nav>

    <?php if ($utilisateurConnecte->peut('envoyer_message_prive_etudiant')): ?>
      <nav class="nav-group" aria-label="Étudiants de la promotion">
        <div class="nav-label">Messages privés</div>
        <?php foreach ($etudiantsPromotion as $etudiant): ?>
          <a class="nav-link <?= $destinataireActif?->getId() === $etudiant->getId() ? 'active' : '' ?>"
             href="index.php?route=dashboard&amp;cours_id=<?= $coursId ?>&amp;destinataire_id=<?= (int) $etudiant->getId() ?>">
            <span><?= $echapper($etudiant->getNomComplet()) ?></span>
            <small>Étudiant</small>
          </a>
        <?php endforeach; ?>
        <?php if ($etudiantsPromotion === []): ?>
          <div class="sidebar-empty">Aucun autre étudiant dans votre promotion.</div>
        <?php endif; ?>
      </nav>
    <?php endif; ?>

    <?php if ($utilisateurConnecte->peut('consulter_valve')): ?>
      <nav class="nav-group">
        <div class="nav-label">Information</div>
        <a class="nav-link" href="index.php?route=valve"><span>Valve académique</span></a>
      </nav>
    <?php endif; ?>

    <div class="sidebar-profile">
      <div class="avatar"><?= $echapper($initiales($utilisateurConnecte)) ?></div>
      <div>
        <strong><?= $echapper($utilisateurConnecte->getNomComplet()) ?></strong>
        <small><?= $echapper($utilisateurConnecte->getMatricule()) ?></small>
      </div>
      <form action="index.php?route=deconnexion" method="post">
        <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
        <button type="submit" class="icon-button" aria-label="Déconnexion">X</button>
      </form>
    </div>
  </aside>

  <main class="workspace">
    <header class="topbar">
      <div>
        <h1><?= $echapper($coursActif['intitule'] ?? 'Aucun cours disponible') ?></h1>
        <p>
          <?php if ($coursActif !== null): ?>
            <?= $echapper($coursActif['code']) ?> ·
            <?= $echapper($coursActif['niveau']) ?> ·
            <?= $echapper($coursActif['annee_academique']) ?>
          <?php else: ?>
            Votre promotion ne possède aucun cours actif.
          <?php endif; ?>
        </p>
      </div>
      <div class="topbar-actions">
        <span class="badge">Étudiant</span>
        <a class="button secondary" href="index.php?route=valve">Consulter le Valve</a>
      </div>
    </header>

    <div class="page-content">
      <div class="content-layout">
        <section class="card">
          <div class="card-header">
            <div>
              <h2>Mur du cours</h2>
              <p>Visible uniquement par les membres de ce cours.</p>
            </div>
            <span class="badge"><?= count($messagesCours) ?> message(s)</span>
          </div>

          <?php if ($coursActif !== null): ?>
            <div class="message-list" data-message-list>
              <?php foreach ($messagesCours as $message): ?>
                <?php $estMoi = (int) $message['auteur_id'] === (int) $utilisateurConnecte->getId(); ?>
                <article class="message <?= $estMoi ? 'mine' : '' ?> <?= ($message['fichier_categorie'] ?? '') === 'AUDIO' ? 'has-audio' : '' ?>">
                  <div class="message-author"><?= $echapper($message['auteur_nom']) ?></div>
                  <?php if ((string) $message['contenu'] !== ''): ?>
                    <div class="message-bubble"><?= nl2br($echapper($message['contenu'])) ?></div>
                  <?php endif; ?>
                  <?php if (!empty($message['fichier_chemin'])): ?>
                    <?php if (($message['fichier_categorie'] ?? '') === 'AUDIO'): ?>
                      <div class="voice-message" data-voice-player>
                        <button type="button" class="voice-play" aria-label="Lire le message vocal">
                          <i class="bx bx-play" aria-hidden="true"></i>
                        </button>
                        <div class="voice-track">
                          <canvas class="voice-waveform" width="260" height="42" aria-hidden="true"></canvas>
                          <div class="voice-meta">
                            <span data-voice-time>0:00</span>
                            <a href="<?= $echapper($message['fichier_chemin']) ?>" download
                               aria-label="Télécharger <?= $echapper($message['nom_original']) ?>">
                              <i class="bx bx-download" aria-hidden="true"></i>
                            </a>
                          </div>
                        </div>
                        <audio preload="metadata" src="<?= $echapper($message['fichier_chemin']) ?>"></audio>
                      </div>
                    <?php else: ?>
                      <a class="attachment" href="<?= $echapper($message['fichier_chemin']) ?>" download>
                        Télécharger <?= $echapper($message['nom_original']) ?>
                      </a>
                    <?php endif; ?>
                  <?php endif; ?>
                  <div class="message-time"><?= $echapper(date('d/m/Y H:i', strtotime((string) $message['date_creation']))) ?></div>
                </article>
              <?php endforeach; ?>
              <?php if ($messagesCours === []): ?>
                <div class="empty-state">Aucun message n’a encore été publié dans ce cours.</div>
              <?php endif; ?>
            </div>

            <?php if ($utilisateurConnecte->peut('publier_message_cours')): ?>
              <form class="compose" data-voice-form action="index.php?route=message.envoyer" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
                <input type="hidden" name="cours_id" value="<?= $coursId ?>">
                <div class="compose-row">
                  <textarea name="contenu" class="textarea" placeholder="Écrire au cours..."></textarea>
                  <button type="submit" class="button">Publier</button>
                </div>
                <div class="compose-tools">
                  <input type="file" name="fichier" accept="image/*,video/*,audio/*,.pdf,.doc,.docx">
                  <?php if ($utilisateurConnecte->peut('envoyer_message_vocal')): ?>
                    <button type="button" class="button secondary voice-record"
                            aria-label="Enregistrer un message vocal" title="Message vocal">
                      <i class="bx bx-microphone" aria-hidden="true"></i>
                      <span class="sr-only">Enregistrer un message vocal</span>
                    </button>
                  <?php endif; ?>
                </div>
              </form>
            <?php endif; ?>
          <?php else: ?>
            <div class="empty-state">Aucun mur pédagogique n’est accessible.</div>
          <?php endif; ?>
        </section>

        <aside class="stack">
          <?php if ($coursActif !== null): ?>
            <section class="card">
              <div class="card-header"><h3>Informations du cours</h3></div>
              <div class="card-body">
                <div class="list">
                  <div class="list-item"><div><strong>Code</strong><small><?= $echapper($coursActif['code']) ?></small></div></div>
                  <div class="list-item"><div><strong>Promotion</strong><small><?= $echapper($coursActif['promotion_nom']) ?> · <?= $echapper($coursActif['niveau']) ?></small></div></div>
                  <div class="list-item"><div><strong>Année académique</strong><small><?= $echapper($coursActif['annee_academique']) ?></small></div></div>
                </div>
              </div>
            </section>
          <?php endif; ?>

          <?php if ($utilisateurConnecte->peut('envoyer_message_prive_etudiant')): ?>
            <section class="card">
              <div class="card-header">
                <div>
                  <h3>Conversation privée</h3>
                  <p><?= $destinataireActif !== null ? $echapper($destinataireActif->getNomComplet()) : 'Aucun destinataire' ?></p>
                </div>
                <span class="badge">Étudiant</span>
              </div>
              <?php if ($destinataireActif !== null): ?>
                <div class="message-list" data-message-list style="max-height:300px;">
                  <?php foreach ($messagesPrives as $message): ?>
                    <?php $estMoi = (int) $message['auteur_id'] === (int) $utilisateurConnecte->getId(); ?>
                    <article class="message <?= $estMoi ? 'mine' : '' ?> <?= ($message['fichier_categorie'] ?? '') === 'AUDIO' ? 'has-audio' : '' ?>">
                      <?php if ((string) $message['contenu'] !== ''): ?>
                        <div class="message-bubble"><?= nl2br($echapper($message['contenu'])) ?></div>
                      <?php endif; ?>
                      <?php if (!empty($message['fichier_chemin'])): ?>
                        <?php if (($message['fichier_categorie'] ?? '') === 'AUDIO'): ?>
                          <div class="voice-message" data-voice-player>
                            <button type="button" class="voice-play" aria-label="Lire le message vocal">
                              <i class="bx bx-play" aria-hidden="true"></i>
                            </button>
                            <div class="voice-track">
                              <canvas class="voice-waveform" width="260" height="42" aria-hidden="true"></canvas>
                              <div class="voice-meta">
                                <span data-voice-time>0:00</span>
                                <a href="<?= $echapper($message['fichier_chemin']) ?>" download
                                   aria-label="Télécharger <?= $echapper($message['nom_original']) ?>">
                                  <i class="bx bx-download" aria-hidden="true"></i>
                                </a>
                              </div>
                            </div>
                            <audio preload="metadata" src="<?= $echapper($message['fichier_chemin']) ?>"></audio>
                          </div>
                        <?php else: ?>
                          <a class="attachment" href="<?= $echapper($message['fichier_chemin']) ?>" download>
                            <?= $echapper($message['nom_original']) ?>
                          </a>
                        <?php endif; ?>
                      <?php endif; ?>
                      <div class="message-time"><?= $echapper(date('d/m H:i', strtotime((string) $message['date_creation']))) ?></div>
                    </article>
                  <?php endforeach; ?>
                  <?php if ($messagesPrives === []): ?>
                    <div class="empty-state">Aucun message privé dans cette conversation.</div>
                  <?php endif; ?>
                </div>
                <form class="compose" data-voice-form action="index.php?route=message.envoyer" method="post" enctype="multipart/form-data">
                  <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
                  <input type="hidden" name="destinataire_id" value="<?= (int) $destinataireActif->getId() ?>">
                  <textarea name="contenu" class="textarea" placeholder="Message privé..."></textarea>
                  <div class="compose-tools">
                    <input type="file" name="fichier" accept="image/*,video/*,audio/*,.pdf,.doc,.docx">
                    <button type="button" class="button secondary voice-record"
                            aria-label="Enregistrer un message vocal" title="Message vocal">
                      <i class="bx bx-microphone" aria-hidden="true"></i>
                      <span class="sr-only">Enregistrer un message vocal</span>
                    </button>
                    <button type="submit" class="button small">Envoyer</button>
                  </div>
                </form>
              <?php else: ?>
                <div class="empty-state">Aucun étudiant autorisé pour une conversation privée.</div>
              <?php endif; ?>
            </section>
          <?php endif; ?>
        </aside>
      </div>
    </div>
  </main>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
