<?php
use App\Core\Role;
use App\Models\Session;

if (
    !defined('ROOT_PATH')
    || !Session::estConnecte()
    || !in_array($utilisateurConnecte->getRole(), [Role::ENSEIGNANT, Role::ASSISTANT], true)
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
$libelleRole = $utilisateurConnecte->getRole() === Role::ASSISTANT
    ? 'Assistant'
    : 'Enseignant';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Espace <?= $echapper(strtolower($libelleRole)) ?> - FasiChat</title>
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
    <div class="role-badge">ESPACE <?= $echapper(strtoupper($libelleRole)) ?></div>

    <nav class="nav-group" aria-label="Cours affectés">
      <div class="nav-label">Mes cours</div>
      <?php foreach ($listeCours as $cours): ?>
        <a class="nav-link <?= (int) $cours['id'] === $coursId ? 'active' : '' ?>"
           href="index.php?route=dashboard&amp;cours_id=<?= (int) $cours['id'] ?>">
          <span><?= $echapper($cours['intitule']) ?></span>
          <small><?= $echapper($cours['code']) ?></small>
        </a>
      <?php endforeach; ?>
      <?php if ($listeCours === []): ?>
        <div class="sidebar-empty">Aucun cours ne vous est affecté.</div>
      <?php endif; ?>
    </nav>

    <?php if ($utilisateurConnecte->peut('envoyer_message_prive_enseignant')): ?>
      <nav class="nav-group" aria-label="Conversations avec les intervenants">
        <div class="nav-label">Messages privés</div>
        <?php foreach ($intervenantsDisponibles as $intervenant): ?>
          <?php
            $parametreCours = $coursActif !== null
                ? '&amp;cours_id=' . $coursId
                : '';
          ?>
          <a class="nav-link <?= $destinataireActif?->getId() === $intervenant->getId() ? 'active' : '' ?>"
             href="index.php?route=dashboard<?= $parametreCours ?>&amp;destinataire_id=<?= (int) $intervenant->getId() ?>">
            <span><?= $echapper($intervenant->getNomComplet()) ?></span>
            <small><?= $echapper($intervenant->getRole() === Role::ASSISTANT ? 'Assistant' : 'Enseignant') ?></small>
          </a>
        <?php endforeach; ?>
        <?php if ($intervenantsDisponibles === []): ?>
          <div class="sidebar-empty">Aucun intervenant disponible.</div>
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
        <small><?= $echapper($libelleRole) ?></small>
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
        <h1><?= $echapper($coursActif['intitule'] ?? 'Sélectionnez un cours') ?></h1>
        <p>
          <?php if ($coursActif !== null): ?>
            <?= $echapper($coursActif['code']) ?> ·
            <?= $echapper($coursActif['promotion_nom']) ?> ·
            <?= $echapper($coursActif['niveau']) ?>
          <?php else: ?>
            <?php if ($listeCours === []): ?>
              Contactez le Vice-Doyen pour obtenir une affectation.
            <?php else: ?>
              Cliquez sur un cours dans le menu pour afficher ses étudiants et son mur pédagogique.
            <?php endif; ?>
          <?php endif; ?>
        </p>
      </div>
      <div class="topbar-actions">
        <span class="badge"><?= $echapper($libelleRole) ?></span>
        <a class="button secondary" href="index.php?route=valve">Consulter le Valve</a>
      </div>
    </header>

    <div class="page-content">
      <div class="content-layout intervenant-layout <?= $coursActif === null ? 'course-unselected-layout' : 'course-selected-layout' ?>">
        <div class="stack course-content-stack">
          <?php if (
              $utilisateurConnecte->peut('consulter_etudiants')
              && $coursActif !== null
          ): ?>
            <section class="card students-panel">
              <div class="card-header">
                <div>
                  <h2>Étudiants du cours</h2>
                  <p>La liste est limitée à la promotion rattachée au cours sélectionné.</p>
                </div>
                <span class="badge"><?= count($etudiantsCours) ?> étudiant(s)</span>
              </div>
              <div class="card-body">
                <?php if ($coursActif !== null && $etudiantsCours !== []): ?>
                  <div class="student-grid student-list-vertical">
                    <?php foreach ($etudiantsCours as $etudiant): ?>
                      <article class="student-card">
                        <div class="avatar"><?= $echapper(strtoupper(substr((string) $etudiant['prenom'], 0, 1) . substr((string) $etudiant['nom'], 0, 1))) ?></div>
                        <div>
                          <strong><?= $echapper($etudiant['prenom'] . ' ' . $etudiant['nom']) ?></strong>
                          <small><?= $echapper($etudiant['matricule']) ?></small>
                        </div>
                      </article>
                    <?php endforeach; ?>
                  </div>
                <?php else: ?>
                  <div class="empty-state">Aucun étudiant n’est rattaché à ce cours.</div>
                <?php endif; ?>
              </div>
            </section>
          <?php endif; ?>

          <?php if ($coursActif !== null): ?>
            <section class="card wall-panel">
              <div class="card-header">
                <div>
                  <h2>Mur pédagogique</h2>
                  <p>Messages publics du cours sélectionné.</p>
                </div>
                <span class="badge"><?= count($messagesCours) ?> message(s)</span>
              </div>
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
                  <div class="empty-state">Aucune publication dans ce cours.</div>
                <?php endif; ?>
              </div>

              <?php if ($utilisateurConnecte->peut('publier_message_cours')): ?>
                <form class="compose" data-voice-form action="index.php?route=message.envoyer" method="post" enctype="multipart/form-data">
                  <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
                  <input type="hidden" name="cours_id" value="<?= $coursId ?>">
                  <div class="compose-row">
                    <textarea name="contenu" class="textarea" placeholder="Publier sur le mur..."></textarea>
                    <button type="submit" class="button">Publier</button>
                  </div>
                  <?php if ($utilisateurConnecte->peut('deposer_fichier')): ?>
                    <div class="compose-tools">
                      <input type="file" name="fichier" accept="image/*,video/*,audio/*,.pdf,.doc,.docx">
                      <button type="button" class="button secondary voice-record"
                              aria-label="Enregistrer un message vocal" title="Message vocal">
                        <i class="bx bx-microphone" aria-hidden="true"></i>
                        <span class="sr-only">Enregistrer un message vocal</span>
                      </button>
                    </div>
                  <?php endif; ?>
                </form>
              <?php endif; ?>
            </section>
          <?php elseif ($listeCours !== []): ?>
            <div class="notice course-selection-notice selection-panel">
              Sélectionnez un cours dans le menu pour consulter ses étudiants et ouvrir son mur pédagogique.
            </div>
          <?php endif; ?>
        </div>

        <aside class="stack side-content-stack">
          <section class="card convocations-panel">
            <div class="card-header"><h3>Convocations reçues</h3></div>
            <div class="list">
              <?php foreach ($convocationsRecues as $convocation): ?>
                <article class="list-item">
                  <div>
                    <strong><?= $echapper($convocation['objet']) ?></strong>
                    <small><?= $echapper(date('d/m/Y H:i', strtotime((string) $convocation['date_reunion']))) ?> · <?= $echapper($convocation['lieu']) ?></small>
                  </div>
                </article>
              <?php endforeach; ?>
              <?php if ($convocationsRecues === []): ?>
                <div class="empty-state">Aucune convocation reçue.</div>
              <?php endif; ?>
            </div>
          </section>

          <?php if (
              $utilisateurConnecte->peut('envoyer_message_prive_enseignant')
              && $coursActif === null
          ): ?>
            <section class="card private-panel">
              <div class="card-header">
                <div>
                  <h3>Conversation privée</h3>
                  <p><?= $destinataireActif !== null ? $echapper($destinataireActif->getNomComplet()) : 'Aucun enseignant disponible' ?></p>
                </div>
                <span class="badge">Intervenants</span>
              </div>
              <?php if ($destinataireActif !== null): ?>
                <div class="message-list private-message-list" data-message-list>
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
                          <a class="attachment" href="<?= $echapper($message['fichier_chemin']) ?>" download><?= $echapper($message['nom_original']) ?></a>
                        <?php endif; ?>
                      <?php endif; ?>
                      <div class="message-time"><?= $echapper(date('d/m H:i', strtotime((string) $message['date_creation']))) ?></div>
                    </article>
                  <?php endforeach; ?>
                  <?php if ($messagesPrives === []): ?>
                    <div class="empty-state">Aucun message privé.</div>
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
                <div class="empty-state">Aucun intervenant disponible.</div>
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
