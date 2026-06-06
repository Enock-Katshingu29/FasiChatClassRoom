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
      <nav class="nav-group" aria-label="Conversations avec les enseignants">
        <div class="nav-label">Messages privés</div>
        <?php foreach ($enseignantsDisponibles as $enseignant): ?>
          <a class="nav-link <?= $destinataireActif?->getId() === $enseignant->getId() ? 'active' : '' ?>"
             href="index.php?route=dashboard&amp;cours_id=<?= $coursId ?>&amp;destinataire_id=<?= (int) $enseignant->getId() ?>">
            <span><?= $echapper($enseignant->getNomComplet()) ?></span>
            <small>Enseignant</small>
          </a>
        <?php endforeach; ?>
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
        <h1><?= $echapper($coursActif['intitule'] ?? 'Aucun cours affecté') ?></h1>
        <p>
          <?php if ($coursActif !== null): ?>
            <?= $echapper($coursActif['code']) ?> ·
            <?= $echapper($coursActif['promotion_nom']) ?> ·
            <?= $echapper($coursActif['niveau']) ?>
          <?php else: ?>
            Contactez le Vice-Doyen pour obtenir une affectation.
          <?php endif; ?>
        </p>
      </div>
      <div class="topbar-actions">
        <span class="badge"><?= $echapper($libelleRole) ?></span>
        <a class="button secondary" href="index.php?route=valve">Consulter le Valve</a>
      </div>
    </header>

    <div class="page-content">
      <div class="content-layout">
        <div class="stack">
          <?php if ($utilisateurConnecte->peut('consulter_etudiants')): ?>
            <section class="card">
              <div class="card-header">
                <div>
                  <h2>Étudiants du cours</h2>
                  <p>La liste est limitée à la promotion rattachée au cours sélectionné.</p>
                </div>
                <span class="badge"><?= count($etudiantsCours) ?> étudiant(s)</span>
              </div>
              <div class="card-body">
                <?php if ($coursActif !== null && $etudiantsCours !== []): ?>
                  <div class="student-grid">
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

          <section class="card">
            <div class="card-header">
              <div>
                <h2>Mur pédagogique</h2>
                <p>Messages publics du cours sélectionné.</p>
              </div>
              <span class="badge"><?= count($messagesCours) ?> message(s)</span>
            </div>

            <?php if ($coursActif !== null): ?>
              <div class="message-list" data-message-list>
                <?php foreach ($messagesCours as $message): ?>
                  <?php $estMoi = (int) $message['auteur_id'] === (int) $utilisateurConnecte->getId(); ?>
                  <article class="message <?= $estMoi ? 'mine' : '' ?>">
                    <div class="message-author"><?= $echapper($message['auteur_nom']) ?></div>
                    <?php if ((string) $message['contenu'] !== ''): ?>
                      <div class="message-bubble"><?= nl2br($echapper($message['contenu'])) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($message['fichier_chemin'])): ?>
                      <a class="attachment" href="<?= $echapper($message['fichier_chemin']) ?>" download>
                        Télécharger <?= $echapper($message['nom_original']) ?>
                      </a>
                    <?php endif; ?>
                    <div class="message-time"><?= $echapper(date('d/m/Y H:i', strtotime((string) $message['date_creation']))) ?></div>
                  </article>
                <?php endforeach; ?>
                <?php if ($messagesCours === []): ?>
                  <div class="empty-state">Aucune publication dans ce cours.</div>
                <?php endif; ?>
              </div>

              <?php if ($utilisateurConnecte->peut('publier_message_cours')): ?>
                <form class="compose" action="index.php?route=message.envoyer" method="post" enctype="multipart/form-data">
                  <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
                  <input type="hidden" name="cours_id" value="<?= $coursId ?>">
                  <div class="compose-row">
                    <textarea name="contenu" class="textarea" placeholder="Publier sur le mur..."></textarea>
                    <button type="submit" class="button">Publier</button>
                  </div>
                  <?php if ($utilisateurConnecte->peut('deposer_fichier')): ?>
                    <div class="compose-tools">
                      <input type="file" name="fichier" accept="image/*,video/*,audio/*,.pdf,.doc,.docx">
                    </div>
                  <?php endif; ?>
                </form>
              <?php endif; ?>
            <?php else: ?>
              <div class="empty-state">Aucun mur pédagogique n’est accessible.</div>
            <?php endif; ?>
          </section>
        </div>

        <aside class="stack">
          <section class="card">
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

          <?php if ($utilisateurConnecte->peut('envoyer_message_prive_enseignant')): ?>
            <section class="card">
              <div class="card-header">
                <div>
                  <h3>Conversation privée</h3>
                  <p><?= $destinataireActif !== null ? $echapper($destinataireActif->getNomComplet()) : 'Aucun enseignant disponible' ?></p>
                </div>
                <span class="badge">Enseignants</span>
              </div>
              <?php if ($destinataireActif !== null): ?>
                <div class="message-list" data-message-list style="max-height:300px;">
                  <?php foreach ($messagesPrives as $message): ?>
                    <?php $estMoi = (int) $message['auteur_id'] === (int) $utilisateurConnecte->getId(); ?>
                    <article class="message <?= $estMoi ? 'mine' : '' ?>">
                      <?php if ((string) $message['contenu'] !== ''): ?>
                        <div class="message-bubble"><?= nl2br($echapper($message['contenu'])) ?></div>
                      <?php endif; ?>
                      <?php if (!empty($message['fichier_chemin'])): ?>
                        <a class="attachment" href="<?= $echapper($message['fichier_chemin']) ?>" download><?= $echapper($message['nom_original']) ?></a>
                      <?php endif; ?>
                      <div class="message-time"><?= $echapper(date('d/m H:i', strtotime((string) $message['date_creation']))) ?></div>
                    </article>
                  <?php endforeach; ?>
                  <?php if ($messagesPrives === []): ?>
                    <div class="empty-state">Aucun message privé.</div>
                  <?php endif; ?>
                </div>
                <form class="compose" action="index.php?route=message.envoyer" method="post" enctype="multipart/form-data">
                  <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
                  <input type="hidden" name="destinataire_id" value="<?= (int) $destinataireActif->getId() ?>">
                  <textarea name="contenu" class="textarea" placeholder="Message privé..."></textarea>
                  <div class="compose-tools">
                    <input type="file" name="fichier" accept="image/*,video/*,audio/*,.pdf,.doc,.docx">
                    <button type="submit" class="button small">Envoyer</button>
                  </div>
                </form>
              <?php else: ?>
                <div class="empty-state">Aucun autre enseignant disponible.</div>
              <?php endif; ?>
            </section>
          <?php endif; ?>

          <?php if ($utilisateurConnecte->getRole() === Role::ASSISTANT): ?>
            <div class="notice">Le rôle Assistant peut consulter les étudiants et publier dans ses cours, mais ne dispose pas de messagerie privée entre enseignants.</div>
          <?php endif; ?>
        </aside>
      </div>
    </div>
  </main>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
