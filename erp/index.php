<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

startSession();

if (isLoggedIn()) {
    header('Location: ' . APP_BASE_URL . '/modules/dashboard/');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = login(trim($_POST['username'] ?? ''), $_POST['password'] ?? '');
    if ($result['success']) {
        $redirect = $_GET['redirect'] ?? APP_BASE_URL . '/modules/dashboard/';
        header('Location: ' . $redirect);
        exit;
    }
    $error = $result['message'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= APP_BASE_URL ?>/assets/css/main.css">
</head>
<body class="login-body">
<div class="login-card">
  <div class="login-logo">
    <svg viewBox="0 0 56 56" fill="none"><rect width="56" height="56" rx="14" fill="#4f46e5"/><path d="M10 40L18 22L26 30L34 14L46 28" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <h1><?= APP_NAME ?></h1>
    <p><?= APP_COMPANY ?> · Direction Régionale Sud</p>
  </div>

  <?php if ($error): ?>
  <div class="alert alert-danger" style="margin-bottom:16px">
    <svg class="alert-icon" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.5"/><line x1="12" y1="8" x2="12" y2="12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><circle cx="12" cy="16" r=".5" fill="currentColor"/></svg>
    <?= htmlspecialchars($error) ?>
  </div>
  <?php endif; ?>

  <form method="POST" action="">
    <div class="form-group" style="margin-bottom:16px">
      <label>Identifiant</label>
      <input type="text" name="username" class="form-control" placeholder="ex: admin" autofocus autocomplete="username" required>
    </div>
    <div class="form-group" style="margin-bottom:24px">
      <label>Mot de passe</label>
      <input type="password" name="password" class="form-control" placeholder="••••••••" autocomplete="current-password" required>
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">
      <svg viewBox="0 0 24 24" fill="none" width="16" height="16"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Se connecter
    </button>
  </form>

  <p style="text-align:center;font-size:.75rem;color:var(--text-muted);margin-top:24px">
    <?= APP_NAME ?> v<?= APP_VERSION ?> · <?= date('Y') ?>
  </p>
  <div style="margin-top:12px;padding:12px;background:var(--surface2);border-radius:8px;font-size:.75rem;color:var(--text-muted)">
    <strong>Comptes de démo :</strong><br>
    admin / password · agence_aga / password
  </div>
</div>
<script src="<?= APP_BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
