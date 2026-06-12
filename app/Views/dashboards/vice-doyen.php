<?php
use App\Core\Role;
use App\Models\Session;

if (
    !defined('ROOT_PATH')
    || !Session::estConnecte()
    || $utilisateurConnecte->getRole() !== Role::VICE_DOYEN
) {
    http_response_code(403);
    exit('Accès interdit.');
}

$echapper = static fn (mixed $valeur): string =>
    htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
$initiales = strtoupper(
    substr($utilisateurConnecte->getPrenom(), 0, 1)
    . substr($utilisateurConnecte->getNom(), 0, 1)
);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Espace Vice-Doyen - FasiChat</title>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-mark">FC</div>
      <div><strong>FasiChat</strong><small>Administration</small></div>
    </div>
    <div class="role-badge">ESPACE VICE-DOYEN</div>

    <nav class="nav-group">
      <div class="nav-label">Fonctions autorisées</div>
      <?php if ($utilisateurConnecte->peut('convoquer_reunion')): ?>
        <a class="nav-link active" href="#convocation"><span>Convoquer une réunion</span></a>
      <?php endif; ?>
      <?php if ($utilisateurConnecte->peut('affecter_enseignant_cours')): ?>
        <a class="nav-link" href="#affectation"><span>Affecter un intervenant</span></a>
      <?php endif; ?>
      <?php if ($utilisateurConnecte->peut('messagerie_confidentielle_doyen')): ?>
        <a class="nav-link" href="#messagerie"><span>Message au Doyen</span></a>
      <?php endif; ?>
      <?php if ($utilisateurConnecte->peut('consulter_valve')): ?>
        <a class="nav-link" href="index.php?route=valve"><span>Consulter le Valve</span></a>
      <?php endif; ?>
    </nav>

    <div class="sidebar-profile">
      <div class="avatar"><?= $echapper($initiales) ?></div>
      <div>
        <strong><?= $echapper($utilisateurConnecte->getNomComplet()) ?></strong>
        <small>Vice-Doyen</small>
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
        <h1>Administration académique</h1>
        <p>Convocations, affectations de cours et échange confidentiel avec le Doyen.</p>
      </div>
      <div class="topbar-actions">
        <span class="badge">Vice-Doyen</span>
        <a class="button secondary" href="index.php?route=valve">Valve</a>
      </div>
    </header>

    <div class="page-content">
      <div class="content-layout">
        <div class="stack">
          <?php if ($utilisateurConnecte->peut('convoquer_reunion')): ?>
            <section class="card" id="convocation">
              <div class="card-header">
                <div>
                  <h2>Convoquer une réunion</h2>
                  <p>Destinataires imposés: Enseignants et Assistants.</p>
                </div>
                <span class="badge warning">Académique</span>
              </div>
              <form class="card-body" action="index.php?route=convocation.creer" method="post">
                <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
                <div class="form-grid">
                  <div class="field full">
                    <label for="objet">Objet</label>
                    <input id="objet" name="objet" class="input" maxlength="190" required>
                  </div>
                  <div class="field">
                    <label for="date">Date</label>
                    <input id="date" name="date" type="date" class="input" required>
                  </div>
                  <div class="field">
                    <label for="heure">Heure</label>
                    <input id="heure" name="heure" type="time" class="input" required>
                  </div>
                  <div class="field full">
                    <label for="lieu">Lieu ou lien</label>
                    <input id="lieu" name="lieu" class="input" maxlength="255" required>
                  </div>
                  <div class="field full">
                    <label for="message">Message complémentaire</label>
                    <textarea id="message" name="message" class="textarea" maxlength="5000"></textarea>
                  </div>
                </div>
                <div class="form-actions">
                  <button type="submit" class="button">Envoyer la convocation</button>
                </div>
              </form>
            </section>
          <?php endif; ?>

          <?php if ($utilisateurConnecte->peut('affecter_enseignant_cours')): ?>
            <section class="card" id="affectation">
              <div class="card-header">
                <div>
                  <h2>Affecter un intervenant</h2>
                  <p>Seuls les Enseignants et Assistants peuvent être affectés.</p>
                </div>
                <span class="badge">Vice-Doyen</span>
              </div>
              <?php if ($tousLesCours !== [] && $intervenantsDisponibles !== []): ?>
                <form class="card-body" action="index.php?route=cours.affecter" method="post">
                  <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
                  <div class="form-grid">
                    <div class="field">
                      <label for="cours_id">Cours</label>
                      <select id="cours_id" name="cours_id" class="select" required>
                        <?php foreach ($tousLesCours as $cours): ?>
                          <option value="<?= (int) $cours['id'] ?>">
                            <?= $echapper($cours['code'] . ' · ' . $cours['intitule']) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="field">
                      <label for="enseignant_id">Intervenant</label>
                      <select id="enseignant_id" name="enseignant_id" class="select" required>
                        <?php foreach ($intervenantsDisponibles as $intervenant): ?>
                          <option value="<?= (int) $intervenant->getId() ?>">
                            <?= $echapper($intervenant->getNomComplet() . ' · ' . $intervenant->getRole()) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                  <div class="form-actions">
                    <button type="submit" class="button">Affecter au cours</button>
                  </div>
                </form>
              <?php else: ?>
                <div class="empty-state">Aucun cours ou intervenant disponible pour une affectation.</div>
              <?php endif; ?>
            </section>
          <?php endif; ?>

          <section class="card">
            <div class="card-header">
              <h2>Convocations envoyées</h2>
              <span class="badge"><?= count($convocationsEnvoyees) ?></span>
            </div>
            <div class="list">
              <?php foreach ($convocationsEnvoyees as $convocation): ?>
                <article class="list-item">
                  <div>
                    <strong><?= $echapper($convocation['objet']) ?></strong>
                    <small><?= $echapper(date('d/m/Y H:i', strtotime((string) $convocation['date_reunion']))) ?> · <?= $echapper($convocation['lieu']) ?></small>
                  </div>
                </article>
              <?php endforeach; ?>
              <?php if ($convocationsEnvoyees === []): ?>
                <div class="empty-state">Aucune convocation envoyée.</div>
              <?php endif; ?>
            </div>
          </section>
        </div>

        <?php if ($utilisateurConnecte->peut('messagerie_confidentielle_doyen')): ?>
          <aside class="card" id="messagerie">
            <div class="card-header">
              <div>
                <h3>Messagerie confidentielle</h3>
                <p><?= $autoriteCorrespondante !== null ? $echapper($autoriteCorrespondante->getNomComplet()) . ' · Doyen' : 'Aucun Doyen disponible' ?></p>
              </div>
              <span class="badge">Privé</span>
            </div>
            <?php if ($autoriteCorrespondante !== null): ?>
              <div class="message-list" data-message-list style="max-height:480px;">
                <?php foreach ($messagesAutorites as $message): ?>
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
                    <div class="message-time"><?= $echapper(date('d/m/Y H:i', strtotime((string) $message['date_creation']))) ?></div>
                  </article>
                <?php endforeach; ?>
                <?php if ($messagesAutorites === []): ?>
                  <div class="empty-state">Aucun message confidentiel.</div>
                <?php endif; ?>
              </div>
              <form class="compose" data-voice-form action="index.php?route=message.envoyer" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
                <input type="hidden" name="destinataire_id" value="<?= (int) $autoriteCorrespondante->getId() ?>">
                <textarea name="contenu" class="textarea" placeholder="Message au Doyen..." required></textarea>
                <div class="compose-tools">
                  <button type="button" class="button secondary voice-record"
                          aria-label="Enregistrer un message vocal" title="Message vocal">
                    <i class="bx bx-microphone" aria-hidden="true"></i>
                    <span class="sr-only">Enregistrer un message vocal</span>
                  </button>
                  <button type="submit" class="button small">Envoyer</button>
                </div>
              </form>
            <?php else: ?>
              <div class="empty-state">La messagerie sera disponible lorsqu’un Doyen actif existera.</div>
            <?php endif; ?>
          </aside>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
