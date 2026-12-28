    <div class="container admin-login-wrapper">
        <div class="contact-form admin-login-box">
            <div class="admin-login-header">
                <i class="fa-solid fa-lock"></i>
                <h1>Espace Admin</h1>
                <p>Connexion sécurisée requise</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="form-message error admin-error-msg"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form action="/admin" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group">
                    <label for="username">Nom d'utilisateur <span class="required">*</span></label>
                    <input type="text" id="username" name="username" required placeholder="admin">
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe <span class="required">*</span></label>
                    <input type="password" id="password" name="password" required placeholder="••••••••">
                </div>

                <button type="submit" class="btn btn-fill submit-btn">
                    <i class="fa-solid fa-right-to-bracket"></i> Se connecter
                </button>
            </form>

            <div class="admin-back-container">
                <a href="/" class="back-link"><i class="fa-solid fa-arrow-left"></i> Retour au site</a>
            </div>
        </div>
    </div>
