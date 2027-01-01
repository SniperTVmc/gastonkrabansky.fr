<footer>
    <p>&copy; <span id="current-year"></span> Gaston Krabansky. Tous droits réservés.</p>
    <div class="social-icons" style="margin-top:15px;">
        <a href="https://www.linkedin.com/in/gaston-krabansky/" target="_blank" aria-label="Profil LinkedIn de Gaston Krabansky"><i class="fab fa-linkedin-in"></i></a>
        <a href="https://github.com/SniperTVmc/" target="_blank" aria-label="Profil GitHub de Gaston Krabansky"><i class="fab fa-github"></i></a>
        <a href="mailto:contact@gastonkrabansky.fr" target="_blank" aria-label="E-Mail de Gaston Krabansky"><i class="fas fa-envelope"></i></a>
        <a href="tel:+33648545504" target="_blank" aria-label="Téléphone de Gaston Krabansky"><i class="fas fa-phone"></i></a>
    </div>
    <div class="footer-links">
        <a href="/">Accueil</a>·
        <a href="/cv">CV</a>·
        <a href="/contact">Contact</a>·
        <a href="/bts-sio">BTS SIO</a>
    </div>
    <div class="footer-links legal-links">
        <a href="/mentions-legales">Mentions légales</a>·
        <a href="/politique-de-confidentialite">Confidentialité</a>·
        <a href="/politique-cookies">Cookies</a><?php if (analyticsTrackerEnabled() && analyticsSettings()['consent_banner']): ?>·
        <button type="button" class="footer-link-btn" data-consent-open>Gérer mes cookies</button><?php endif; ?>
    </div>
</footer>
<?php if (analyticsTrackerEnabled() && analyticsSettings()['consent_banner']): ?>
<button type="button" class="gk-cookie-fab" data-consent-open aria-label="Gérer mes cookies" title="Gérer mes cookies"><i class="fas fa-cookie-bite" aria-hidden="true"></i></button>
<?php endif; ?>
</body>
</html>
