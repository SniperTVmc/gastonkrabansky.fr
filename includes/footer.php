<footer>
    <p>&copy; <span id="current-year"></span> Gaston Krabansky. Tous droits réservés.</p>
    <?php $socialLinksClass = 'footer-social-links'; include __DIR__ . '/../app/Views/partials/social-links.php'; unset($socialLinksClass); ?>
    <div class="footer-links">
        <a href="/">Accueil</a>·
        <a href="/cv">CV</a>·
        <a href="/contact">Contact</a>·
        <a href="/bts-sio">BTS SIO</a>
    </div>
    <div class="footer-links legal-links">
        <a href="/mentions-legales">Mentions légales</a>·
        <a href="/politique-de-confidentialite">Confidentialité</a>·
        <a href="/politique-cookies">Cookies</a>
    </div>
</footer>

<div id="cookie-banner" class="cookie-banner" role="dialog" aria-labelledby="cookie-banner-title" aria-describedby="cookie-banner-description" aria-modal="false" hidden>
    <div class="cookie-banner-content">
        <h2 id="cookie-banner-title">Un petit mot sur les cookies <i class="fas fa-cookie-bite"></i></h2>
        <p id="cookie-banner-description">
            Le suivi d’audience reste désactivé jusqu’à votre accord. Vous pouvez le refuser ou modifier votre choix à tout moment.<br>
            <strong>Aucun cookie d'audience n’est utilisé pour vous identifier personnellement ou retransmettre vos données à des tiers.</strong><br>
            <a href="/politique-cookies">En savoir plus</a>
        </p>
    </div>
    <div class="cookie-banner-actions">
        <button type="button" class="cookie-button cookie-button-secondary" data-cookie-choice="reject">Refuser</button>
        <button type="button" class="cookie-button cookie-button-primary" data-cookie-choice="accept">Garder activés</button>
    </div>
</div>