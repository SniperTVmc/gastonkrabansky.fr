<?php
    $page_seo_key = 'contact';
    $captchaSiteKey = getenv('HCAPTCHA_SITE_KEY') ?: '';
    $captchaConfigured = $captchaSiteKey !== '' && (getenv('HCAPTCHA_SECRET_KEY') ?: '') !== '';
    $contactValues = [
        'name' => '',
        'email' => '',
        'subject' => '',
        'message_type' => 'question',
        'message' => '',
    ];
    $contactError = '';

    if (empty($_SESSION['contact_csrf'])) {
        $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ($contactValues as $key => $value) {
            $postedValue = $_POST[$key] ?? $value;
            $contactValues[$key] = is_string($postedValue) ? trim($postedValue) : '';
        }

        $csrfToken = $_POST['csrf_token'] ?? '';
        $validTypes = ['project', 'professional', 'question', 'other'];
        if (
            !is_string($csrfToken)
            || $csrfToken === ''
            || !hash_equals((string) $_SESSION['contact_csrf'], $csrfToken)
        ) {
            $contactError = 'La session du formulaire a expiré. Rechargez la page et recommencez.';
        } elseif (!empty($_POST['website'] ?? '')) {
            $contactError = 'L’envoi n’a pas pu être validé. Veuillez réessayer.';
        } elseif (
            $contactValues['name'] === ''
            || strlen($contactValues['name']) > 120
            || !filter_var($contactValues['email'], FILTER_VALIDATE_EMAIL)
            || strlen($contactValues['email']) > 254
            || strlen($contactValues['subject']) > 190
            || !in_array($contactValues['message_type'], $validTypes, true)
            || $contactValues['message'] === ''
            || strlen($contactValues['message']) > 10000
        ) {
            $contactError = 'Vérifiez les champs : nom, adresse e-mail, motif et message sont requis.';
        } elseif (!$captchaConfigured) {
            $contactError = 'Le formulaire est momentanément indisponible. Merci de réessayer plus tard.';
        } elseif (!contactVerifyCaptcha(is_string($_POST['h-captcha-response'] ?? null) ? $_POST['h-captcha-response'] : '')) {
            $contactError = 'La vérification anti-robot a échoué. Veuillez réessayer.';
        } else {
            try {
                $contactValues['subject'] = $contactValues['subject'] !== ''
                    ? $contactValues['subject']
                    : 'Demande de contact';
                contactSaveMessage($contactValues);
                $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
                header('Location: /contact?sent=1');
                exit;
            } catch (Throwable $exception) {
                error_log('Unable to save contact message: ' . $exception->getMessage());
                $contactError = 'Une erreur est survenue pendant l’envoi. Veuillez réessayer plus tard.';
            }
        }
    }
    $escapeContact = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>

<!-- Breadcrumb -->
<div class="breadcrumb">
    <a href="/">Accueil</a> / <span class="current">Contact</span>
</div>

<!-- Page Header -->
<div class="page-header">
    <h1>Me <span>Contacter</span></h1>
    <p>
        Vous avez un projet, une question ou une suggestion ?
        N’hésitez pas à me contacter via le formulaire ci-dessous ou via un des liens de contact alternatifs.
        Vous pouvez consulter mes <a href="/projets">projets</a> et mes <a href="/competences">compétences</a> avant de me contacter.
    </p>
</div>

<!-- Page Content -->
<section class="container">
    <form id="contact-form" class="contact-form" action="/contact" method="POST"
          data-draft-server-values="<?= $_SERVER['REQUEST_METHOD'] === 'POST' ? 'true' : 'false' ?>"
          data-draft-submitted="<?= isset($_GET['sent']) ? 'true' : 'false' ?>">
        <input type="hidden" name="csrf_token" value="<?= $escapeContact((string) $_SESSION['contact_csrf']) ?>">
        <div class="contact-honeypot" aria-hidden="true">
            <label for="website">Ne pas remplir ce champ</label>
            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
        </div>

        <?php if (isset($_GET['sent'])): ?>
            <p class="form-message success" role="status">Votre message a bien été envoyé. Merci pour votre prise de contact.</p>
        <?php endif; ?>
        <?php if ($contactError !== ''): ?>
            <p class="form-message error" role="alert"><?= $escapeContact($contactError) ?></p>
        <?php endif; ?>

        <div class="form-group">
            <label for="name">Nom / Entreprise <span class="required">*</span></label>
            <input type="text" id="name" name="name" maxlength="120" autocomplete="name" value="<?= $escapeContact($contactValues['name']) ?>" required>
        </div>

        <div class="form-group">
            <label for="email">Email <span class="required">*</span></label>
            <input type="email" id="email" name="email" maxlength="254" autocomplete="email" value="<?= $escapeContact($contactValues['email']) ?>" required>
        </div>

        <div class="form-group">
            <label for="message_type">Motif de votre message <span class="required">*</span></label>
            <select id="message_type" name="message_type" required>
                <option value="project" <?= $contactValues['message_type'] === 'project' ? 'selected' : '' ?>>Projet</option>
                <option value="professional" <?= $contactValues['message_type'] === 'professional' ? 'selected' : '' ?>>Opportunité professionnelle</option>
                <option value="question" <?= $contactValues['message_type'] === 'question' ? 'selected' : '' ?>>Question ou suggestion</option>
                <option value="other" <?= $contactValues['message_type'] === 'other' ? 'selected' : '' ?>>Autre</option>
            </select>
        </div>

        <div class="form-group">
            <label for="subject">Objet</label>
            <input type="text" id="subject" name="subject" maxlength="190" value="<?= $escapeContact($contactValues['subject']) ?>">
        </div>

        <div class="form-group">
            <label for="message">Votre message <span class="required">*</span></label>
            <textarea id="message" name="message" rows="6" maxlength="10000" required><?= $escapeContact($contactValues['message']) ?></textarea>
        </div>

        <?php if ($captchaConfigured): ?>
            <div class="h-captcha" data-sitekey="<?= $escapeContact($captchaSiteKey) ?>" data-theme="dark"></div>
        <?php else: ?>
            <p class="form-message error" role="status">Le formulaire est temporairement indisponible. Vous pouvez me contacter par e-mail.</p>
        <?php endif; ?>

        <button type="submit" class="btn btn-fill submit-btn" <?= !$captchaConfigured ? 'disabled' : '' ?>>
            Envoyer le message <i class="fas fa-paper-plane"></i>
        </button>
    </form>

    <div class="contact-alt">
        <p>Vous pouvez aussi me joindre directement :</p>
        <div class="social-icons" style="justify-content:center; display:flex; margin-top:15px;">
            <a href="https://www.linkedin.com/in/gaston-krabansky/" target="_blank" rel="noopener noreferrer" aria-label="Profil LinkedIn de Gaston Krabansky"><i class="fab fa-linkedin-in"></i></a>
            <a href="https://github.com/SniperTVmc/" target="_blank" rel="noopener noreferrer" aria-label="Profil GitHub de Gaston Krabansky"><i class="fab fa-github"></i></a>
            <a href="mailto:contact@gastonkrabansky.fr" aria-label="E-Mail de Gaston Krabansky"><i class="fas fa-envelope"></i></a>
            <a href="tel:+33648545504" aria-label="Téléphone de Gaston Krabansky"><i class="fas fa-phone"></i></a>
        </div>
    </div>
</section>

<?php if ($captchaConfigured): ?>
    <script src="https://js.hcaptcha.com/1/api.js?hl=fr" async defer></script>
<?php endif; ?>
