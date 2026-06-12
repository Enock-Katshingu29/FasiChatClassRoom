<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion - FasiChat Classroom</title>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/app.css">
</head>
<body class="login-page">
  <main class="login-card">
    <div class="brand">
      <div class="brand-mark">FC</div>
      <div>
        <strong>FasiChat Classroom</strong>
        <small>Accès académique sécurisé</small>
      </div>
    </div>

    <h1>Connexion</h1>
    <p>Utilisez le compte attribué par la faculté. Votre espace sera adapté automatiquement à votre rôle.</p>

    <?php if (!empty($erreur)): ?>
      <div class="error" role="alert">
        <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <form action="index.php?route=connexion" method="post">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
      <div class="field">
        <label for="identifiant">Adresse e-mail</label>
        <input id="identifiant" name="identifiant" type="email" class="input" autocomplete="username" required autofocus>
      </div>
      <div class="field" style="margin-top:14px;">
        <label for="mot_de_passe">Mot de passe</label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" class="input" autocomplete="current-password" required>
      </div>
      <button type="submit" class="button" style="width:100%;margin-top:20px;">Se connecter</button>
    </form>
    <p class="auth-switch">
      Nouvel étudiant ? <a href="index.php?route=inscription">Créer un compte</a>
    </p>
  </main>
</body>
</html>
