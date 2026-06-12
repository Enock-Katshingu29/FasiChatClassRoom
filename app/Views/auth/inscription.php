<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inscription étudiant - FasiChat Classroom</title>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/app.css">
</head>
<body class="login-page">
  <main class="login-card registration-card">
    <div class="brand">
      <div class="brand-mark">FC</div>
      <div>
        <strong>FasiChat Classroom</strong>
        <small>Création d’un compte étudiant</small>
      </div>
    </div>

    <h1>Inscription étudiant</h1>
    <p>Renseignez vos informations académiques pour accéder aux cours de votre promotion.</p>

    <?php if (!empty($erreur)): ?>
      <div class="error" role="alert">
        <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <?php if ($promotions === []): ?>
      <div class="error" role="alert">
        Aucune promotion n’est disponible. Contactez l’administration.
      </div>
    <?php else: ?>
      <form action="index.php?route=inscription.creer" method="post">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-grid">
          <div class="field">
            <label for="matricule">Matricule</label>
            <input id="matricule" name="matricule" class="input" maxlength="50" autocomplete="off"
                   value="<?= htmlspecialchars((string) ($valeurs['matricule'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="field">
            <label for="promotion_id">Promotion</label>
            <select id="promotion_id" name="promotion_id" class="select" required>
              <option value="">Sélectionner une promotion</option>
              <?php foreach ($promotions as $promotion): ?>
                <option value="<?= (int) $promotion->getId() ?>"
                  <?= (string) $promotion->getId() === (string) ($valeurs['promotion_id'] ?? '') ? 'selected' : '' ?>>
                  <?= htmlspecialchars($promotion->getNom(), ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="nom">Nom</label>
            <input id="nom" name="nom" class="input" maxlength="100" autocomplete="family-name"
                   value="<?= htmlspecialchars((string) ($valeurs['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="field">
            <label for="prenom">Prénom</label>
            <input id="prenom" name="prenom" class="input" maxlength="100" autocomplete="given-name"
                   value="<?= htmlspecialchars((string) ($valeurs['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div class="field full">
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" class="input" maxlength="190" autocomplete="email"
                   value="<?= htmlspecialchars((string) ($valeurs['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="field">
            <label for="mot_de_passe">Mot de passe</label>
            <input id="mot_de_passe" name="mot_de_passe" type="password" class="input"
                   minlength="8" maxlength="255" autocomplete="new-password" required>
          </div>
          <div class="field">
            <label for="confirmation_mot_de_passe">Confirmer le mot de passe</label>
            <input id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" type="password"
                   class="input" minlength="8" maxlength="255" autocomplete="new-password" required>
          </div>
        </div>
        <button type="submit" class="button auth-submit">Créer mon compte</button>
      </form>
    <?php endif; ?>

    <p class="auth-switch">
      Déjà inscrit ? <a href="index.php?route=login">Se connecter</a>
    </p>
  </main>
</body>
</html>
