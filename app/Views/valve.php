<?php
use App\Core\Role;
use App\Models\Session;

if (
    !defined('ROOT_PATH')
    || !Session::estConnecte()
    || !isset($utilisateurConnecte)
    || !$utilisateurConnecte->peut('consulter_valve')
) {
    http_response_code(403);
    exit('Accès interdit.');
}

$echapper = static fn (mixed $valeur): string =>
    htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
$categorie = $categorie ?? null;
$categories = [
    'URGENT' => 'Urgent',
    'CONVOCATION' => 'Convocation',
    'INFORMATION' => 'Information',
    'ACADEMIQUE' => 'Académique',
];
$initiales = strtoupper(
    substr($utilisateurConnecte->getPrenom(), 0, 1)
    . substr($utilisateurConnecte->getNom(), 0, 1)
);
$peutPublier = $utilisateurConnecte->peut('publier_valve');
$peutModifier = $utilisateurConnecte->peut('modifier_valve');
$peutSupprimer = $utilisateurConnecte->peut('supprimer_valve');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Valve académique - FasiChat</title>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-mark">FC</div>
      <div><strong>FasiChat</strong><small>Valve académique</small></div>
    </div>
    <div class="role-badge"><?= $echapper(str_replace('_', '-', $utilisateurConnecte->getRole())) ?></div>

    <nav class="nav-group" aria-label="Catégories du Valve">
      <div class="nav-label">Annonces</div>
      <a class="nav-link <?= $categorie === null ? 'active' : '' ?>" href="index.php?route=valve">
        <span>Toutes les annonces</span>
      </a>
      <?php foreach ($categories as $code => $libelle): ?>
        <a class="nav-link <?= $categorie === $code ? 'active' : '' ?>"
           href="index.php?route=valve&amp;categorie=<?= $echapper($code) ?>">
          <span><?= $echapper($libelle) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <?php if ($utilisateurConnecte->getRole() !== Role::APPARITAIRE): ?>
      <nav class="nav-group">
        <div class="nav-label">Navigation</div>
        <a class="nav-link" href="index.php?route=dashboard"><span>Retour à mon espace</span></a>
      </nav>
    <?php endif; ?>

    <div class="sidebar-profile">
      <div class="avatar"><?= $echapper($initiales) ?></div>
      <div>
        <strong><?= $echapper($utilisateurConnecte->getNomComplet()) ?></strong>
        <small><?= $echapper(str_replace('_', '-', $utilisateurConnecte->getRole())) ?></small>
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
        <h1>Valve académique</h1>
        <p>
          <?= $categorie !== null
              ? 'Catégorie: ' . $echapper($categories[$categorie])
              : 'Annonces officielles actives et non expirées.' ?>
        </p>
      </div>
      <div class="topbar-actions">
        <span class="badge"><?= count($annoncesValve) ?> annonce(s)</span>
        <?php if ($utilisateurConnecte->getRole() !== Role::APPARITAIRE): ?>
          <a class="button secondary" href="index.php?route=dashboard">Mon espace</a>
        <?php endif; ?>
      </div>
    </header>

    <div class="page-content">
      <div class="<?= $peutPublier ? 'content-layout' : '' ?>">
        <section class="card">
          <div class="card-header">
            <div>
              <h2>Annonces publiées</h2>
              <p>La gestion des annonces est réservée à l’Apparitaire.</p>
            </div>
          </div>
          <div class="card-body">
            <?php if ($annoncesValve !== []): ?>
              <div class="announcement-grid">
                <?php foreach ($annoncesValve as $annonce): ?>
                  <?php $codeCategorie = (string) $annonce['categorie']; ?>
                  <article class="announcement">
                    <span class="badge <?= $codeCategorie === 'URGENT' ? 'warning' : '' ?>">
                      <?= $echapper($categories[$codeCategorie] ?? $codeCategorie) ?>
                    </span>
                    <h2><?= $echapper($annonce['titre']) ?></h2>
                    <p><?= nl2br($echapper($annonce['contenu'])) ?></p>
                    <?php if (!empty($annonce['fichier_chemin'])): ?>
                      <a class="attachment" href="<?= $echapper($annonce['fichier_chemin']) ?>" download>
                        Télécharger <?= $echapper($annonce['nom_original']) ?>
                      </a>
                    <?php endif; ?>
                    <footer>
                      <span><?= $echapper($annonce['auteur_nom']) ?></span>
                      <span><?= $echapper(date('d/m/Y H:i', strtotime((string) $annonce['date_creation']))) ?></span>
                    </footer>

                    <?php if ($peutModifier): ?>
                      <details class="details-form">
                        <summary>Modifier l’annonce</summary>
                        <form action="index.php?route=valve.modifier" method="post">
                          <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
                          <input type="hidden" name="annonce_id" value="<?= (int) $annonce['id'] ?>">
                          <div class="field">
                            <label>Titre</label>
                            <input name="titre" class="input" value="<?= $echapper($annonce['titre']) ?>" maxlength="190" required>
                          </div>
                          <div class="field" style="margin-top:10px;">
                            <label>Catégorie</label>
                            <select name="categorie" class="select" required>
                              <?php foreach ($categories as $code => $libelle): ?>
                                <option value="<?= $echapper($code) ?>" <?= $codeCategorie === $code ? 'selected' : '' ?>>
                                  <?= $echapper($libelle) ?>
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="field" style="margin-top:10px;">
                            <label>Contenu</label>
                            <textarea name="contenu" class="textarea" required><?= $echapper($annonce['contenu']) ?></textarea>
                          </div>
                          <div class="field" style="margin-top:10px;">
                            <label>Date d’expiration</label>
                            <input type="date" name="date_expiration" class="input" value="<?= $echapper($annonce['date_expiration'] ?? '') ?>">
                          </div>
                          <div class="form-actions">
                            <button type="submit" class="button small">Enregistrer</button>
                          </div>
                        </form>
                      </details>
                    <?php endif; ?>

                    <?php if ($peutSupprimer): ?>
                      <form class="announcement-actions" action="index.php?route=valve.supprimer" method="post" onsubmit="return confirm('Supprimer cette annonce ?')">
                        <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
                        <input type="hidden" name="annonce_id" value="<?= (int) $annonce['id'] ?>">
                        <button type="submit" class="button danger small">Supprimer</button>
                      </form>
                    <?php endif; ?>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="empty-state">Aucune annonce active dans cette catégorie.</div>
            <?php endif; ?>
          </div>
        </section>

        <?php if ($peutPublier): ?>
          <aside class="card">
            <div class="card-header">
              <div>
                <h2>Nouvelle annonce</h2>
                <p>Visible par tous les utilisateurs connectés.</p>
              </div>
              <span class="badge">Apparitaire</span>
            </div>
            <form class="card-body" action="index.php?route=valve.publier" method="post" enctype="multipart/form-data">
              <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
              <div class="field">
                <label for="titre">Titre</label>
                <input id="titre" name="titre" class="input" maxlength="190" required>
              </div>
              <div class="field" style="margin-top:12px;">
                <label for="categorie">Catégorie</label>
                <select id="categorie" name="categorie" class="select" required>
                  <?php foreach ($categories as $code => $libelle): ?>
                    <option value="<?= $echapper($code) ?>"><?= $echapper($libelle) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field" style="margin-top:12px;">
                <label for="contenu">Contenu</label>
                <textarea id="contenu" name="contenu" class="textarea" maxlength="10000" required></textarea>
              </div>
              <div class="field" style="margin-top:12px;">
                <label for="date_expiration">Date d’expiration</label>
                <input id="date_expiration" type="date" name="date_expiration" class="input">
              </div>
              <div class="field" style="margin-top:12px;">
                <label for="fichier">Pièce jointe</label>
                <input id="fichier" type="file" name="fichier" accept=".pdf,.doc,.docx,image/*,video/*,audio/*">
              </div>
              <div class="form-actions">
                <button type="submit" class="button">Publier</button>
              </div>
            </form>
          </aside>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
