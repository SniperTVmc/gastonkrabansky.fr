<?php

if (adminIsAuthenticated()) {
    header('Location: /admin/dashboard');
    exit;
}

$error = '';
if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(is_string($_POST['username'] ?? null) ? $_POST['username'] : '');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';

    if ($csrfToken === '' || !hash_equals((string) $_SESSION['login_csrf'], $csrfToken)) {
        $error = 'La session a expiré. Rechargez la page et recommencez.';
    } elseif (adminLoginIsLocked()) {
 $error = 'Trop de tentatives de connexion. Réessayez dans quelques minutes.';
    } elseif ($username === '' || $password === '' || strlen($username) > 50 || strlen($password) > 4096) {
 $error = 'Veuillez remplir tous les champs.';
    } else {
        $pdo = null;
 $user = null;
        try {
     $pdo = databaseConnection();
     $stmt = $pdo->prepare('SELECT id, username, password FROM users WHERE username = ?');
     $stmt->execute([$username]);
     $user = $stmt->fetch() ?: null;
 } catch (Throwable $exception) {
     error_log('Admin login failed: ' . $exception->getMessage());
     $error = 'Connexion momentanément indisponible. Réessayez plus tard.';
        }

        if ($error === '') {
     if ($user !== null && password_verify($password, (string) $user['password'])) {
  if (password_needs_rehash($user['password'], PASSWORD_ARGON2ID)) {
      $updateStmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
      $updateStmt->execute([password_hash($password, PASSWORD_ARGON2ID), $user['id']]);
         }
         adminLoginResetFailures();
         session_regenerate_id(true);
  unset($_SESSION['login_csrf']);
  $_SESSION['admin_logged'] = true;
         $_SESSION['admin_user'] = $user['username'];
         header('Location: /admin/dashboard');
  exit;
     }

     if ($user === null) {
         password_hash(bin2hex(random_bytes(8)), PASSWORD_ARGON2ID);
            }
     adminLoginRegisterFailure();
     usleep(random_int(200000, 500000));
     $error = 'Identifiant ou mot de passe incorrect.';
        }
    }
}
?>

<div class="container admin-login-wrapper">
    <div class="contact-form admin-login-box">
        <div class="admin-login-header">
     <i class="fa-solid fa-lock"></i>
     <h1>Espace Admin</h1>
     <p>Connexion sécurisée requise</p>
        </div>

        <?php if (!empty($error)): ?>
     <div class="form-message error admin-error-msg" role="alert">
         <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
     </div>
        <?php endif; ?>

        <form action="/admin" method="POST">
     <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>">

     <div class="form-group">
         <label for="username">Nom d'utilisateur <span class="required">*</span></label>
  <input type="text" id="username" name="username" required maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="admin">
            </div>

     <div class="form-group">
  <label for="password">Mot de passe <span class="required">*</span></label>
  <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
     </div>

     <button type="submit" class="btn btn-fill submit-btn">
  <i class="fa-solid fa-right-to-bracket"></i> Se connecter
     </button>
        </form>

 <div class="admin-back-container">
     <a href="/" class="back-link">
         <i class="fa-solid fa-arrow-left"></i> Retour au site
     </a>
        </div>
    </div>
</div>
