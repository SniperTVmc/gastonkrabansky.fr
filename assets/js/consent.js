(() => {
    'use strict';

    const COOKIE = 'gk_consent';
    const MAX_AGE = 15552000;
    const secure = location.protocol === 'https:' ? '; Secure' : '';

    const state = () => {
        const match = document.cookie.match(new RegExp('(?:^|; )' + COOKIE + '=v1:([01])'));
        if (!match) return 'pending';
        return match[1] === '1' ? 'granted' : 'denied';
    };

    let root = null;
    let panelOpen = false;

    const save = analytics => {
        const previous = state();
        document.cookie = COOKIE + '=v1:' + (analytics ? 1 : 0) + ':' + Math.floor(Date.now() / 1000)
     + '; path=/; max-age=' + MAX_AGE + '; SameSite=Lax' + secure;
 hide();
        const changed = previous === 'pending' || (previous === 'granted') !== analytics;
        if (changed) {
     document.dispatchEvent(new CustomEvent('gk:consent-change', { detail: { analytics, previous } }));
        }
    };

    const hide = () => {
        if (!root) return;
        root.classList.remove('is-visible');
        document.body.classList.remove('gk-consent-showing');
 const node = root;
 root = null;
        panelOpen = false;
        setTimeout(() => node.remove(), 260);
    };

    const el = (tag, className, html) => {
        const node = document.createElement(tag);
 if (className) node.className = className;
        if (html !== undefined) node.innerHTML = html;
        return node;
    };

    const show = openPanel => {
        if (root) {
     if (openPanel) togglePanel(true);
     return;
        }
 root = el('div', 'gk-consent');
 root.setAttribute('role', 'dialog');
        root.setAttribute('aria-label', 'Préférences de confidentialité');
        root.setAttribute('aria-live', 'polite');
        root.tabIndex = -1;

 root.innerHTML = `
     <div class="gk-consent-head">
         <span class="gk-consent-icon"><i class="fas fa-cookie-bite" aria-hidden="true"></i></span>
         <strong>Votre vie privée</strong>
     </div>
     <p class="gk-consent-text">
  Ce site utilise une mesure d’audience interne, exemptée de consentement (statistiques anonymes, uniquement pour l’éditeur, aucune publicité ni revente). Elle est active par défaut : vous pouvez vous y opposer à tout moment.
  <a href="/politique-cookies">En savoir plus</a>
     </p>
     <div class="gk-consent-actions" data-main>
  <button type="button" class="btn btn-fill sm" data-accept><i class="fas fa-check" aria-hidden="true"></i> J’ai compris</button>
  <button type="button" class="gk-consent-link" data-customize>Personnaliser</button>
  <button type="button" class="gk-consent-link" data-refuse>Désactiver la mesure d’audience</button>
     </div>
     <div class="gk-consent-panel" data-panel hidden>
  <div class="gk-consent-row">
      <div><strong>Nécessaires</strong><small>Session, sécurité du formulaire, mémorisation de ce choix. Toujours actifs.</small></div>
      <span class="gk-switch is-locked" aria-hidden="true"><i></i></span>
  </div>
  <label class="gk-consent-row">
      <div><strong>Mesure d’audience (exemptée)</strong><small>Statistiques de visite anonymes et identifiant aléatoire gk_vid (13 mois) pour compter les visiteurs récurrents. Décochez pour vous y opposer : vos données de mesure sont alors effacées.</small></div>
      <input type="checkbox" class="gk-switch-input" data-analytics>
      <span class="gk-switch" aria-hidden="true"><i></i></span>
  </label>
  <div class="gk-consent-actions">
      <button type="button" class="btn btn-fill sm" data-save><i class="fas fa-floppy-disk" aria-hidden="true"></i> Enregistrer mes choix</button>
      <button type="button" class="gk-consent-link" data-accept>Garder la mesure activée</button>
  </div>
     </div>`;

        root.querySelectorAll('[data-accept]').forEach(b => b.addEventListener('click', () => save(true)));
        root.querySelector('[data-refuse]').addEventListener('click', () => save(false));
        root.querySelector('[data-customize]').addEventListener('click', () => togglePanel(true));
 root.querySelector('[data-save]').addEventListener('click', () => save(root.querySelector('[data-analytics]').checked));
        root.addEventListener('keydown', event => {
     if (event.key === 'Escape' && state() !== 'pending') hide();
        });

 document.body.appendChild(root);
        document.body.classList.add('gk-consent-showing');
 root.querySelector('[data-analytics]').checked = state() !== 'denied';
        requestAnimationFrame(() => root && root.classList.add('is-visible'));
        if (openPanel) togglePanel(true);
    };

    const togglePanel = open => {
        if (!root) return;
 panelOpen = open;
        root.querySelector('[data-panel]').hidden = !open;
        root.querySelector('[data-main]').hidden = open;
 root.classList.toggle('is-open', open);
 root.focus({ preventScroll: true });
    };

    document.addEventListener('click', event => {
        const opener = event.target.closest && event.target.closest('[data-consent-open]');
        if (!opener) return;
 event.preventDefault();
        show(true);
    });

    const init = () => {
 if (state() === 'pending') setTimeout(() => show(false), 600);
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
