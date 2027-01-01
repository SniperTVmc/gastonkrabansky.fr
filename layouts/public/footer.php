<footer>
    <p>&copy; <span id="current-year"><?= date('Y') ?></span> Gaston Krabansky. Tous droits réservés.</p>
    <div class="social-icons footer-social">
 <a href="https://www.linkedin.com/in/gaston-krabansky/" target="_blank" rel="noopener noreferrer me" aria-label="Profil LinkedIn de Gaston Krabansky"><i class="fab fa-linkedin-in" aria-hidden="true"></i></a>
        <a href="https://github.com/SniperTVmc/" target="_blank" rel="noopener noreferrer me" aria-label="Profil GitHub de Gaston Krabansky"><i class="fab fa-github" aria-hidden="true"></i></a>
        <a href="mailto:contact@gastonkrabansky.fr" aria-label="E-mail de Gaston Krabansky"><i class="fas fa-envelope" aria-hidden="true"></i></a>
        <a href="tel:+33648545504" aria-label="Téléphone de Gaston Krabansky"><i class="fas fa-phone" aria-hidden="true"></i></a>
    </div>
    <nav class="footer-links" aria-label="Liens de pied de page">
        <a href="/">Accueil</a><span aria-hidden="true">·</span>
        <a href="/cv">CV</a><span aria-hidden="true">·</span>
        <a href="/contact">Contact</a><span aria-hidden="true">·</span>
        <a href="/bts-sio">BTS SIO</a>
    </nav>
    <div class="footer-links legal-links">
 <a href="/mentions-legales">Mentions légales</a><span aria-hidden="true">·</span>
        <a href="/politique-de-confidentialite">Confidentialité</a><span aria-hidden="true">·</span>
        <a href="/politique-cookies">Cookies</a><?php if (analyticsTrackerEnabled() && analyticsSettings()['consent_banner']): ?><span aria-hidden="true">·</span>
        <button type="button" class="footer-link-btn" data-consent-open>Gérer mes cookies</button><?php endif; ?>
    </div>
</footer>
<?php if (analyticsTrackerEnabled() && analyticsSettings()['consent_banner']): ?>
<button type="button" class="gk-cookie-fab" data-consent-open aria-label="Gérer mes cookies" title="Gérer mes cookies"><i class="fas fa-cookie-bite" aria-hidden="true"></i></button>
<?php endif; ?>
</body>
</html>
