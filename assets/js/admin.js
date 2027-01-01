document.addEventListener('DOMContentLoaded', () => {

    const navGroups = document.querySelectorAll('.admin-nav-group[data-nav-group]');
    const saveNavState = () => {
        const openGroups = Array.from(navGroups).filter(group => group.classList.contains('is-open')).map(group => group.dataset.navGroup);
        const secure = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `admin_nav_groups=${openGroups.join(',')}; path=/admin; max-age=31536000; SameSite=Lax${secure}`;
    };
    saveNavState();

    document.querySelectorAll('.admin-nav-toggle').forEach(toggle => {
        toggle.addEventListener('click', () => {
            const group = toggle.closest('.admin-nav-group');
            const open = group.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            saveNavState();
        });
    });
    document.querySelectorAll('.admin-skill-item input[type="checkbox"]').forEach(checkbox => {
        const description = checkbox.closest('.admin-skill-item')?.querySelector('textarea');
        if (!description) return;
        const updateVisibility = () => {
            description.hidden = !checkbox.checked;
            description.required = checkbox.checked;
        };
        checkbox.addEventListener('change', updateVisibility);
        updateVisibility();
    });

    document.querySelectorAll('.admin-delete-form').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const confirmed = await window.AdminDialog.confirm({
                title: 'Confirmer la suppression',
                message: form.dataset.confirm || 'Supprimer définitivement cet élément ?',
                confirmLabel: 'Supprimer',
                tone: 'danger'
            });
            if (confirmed) form.submit();
        });
    });

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm-refresh')) return;
        event.preventDefault();
 const confirmed = await window.AdminDialog.confirm({
     title: 'Forcer l’actualisation ?',
     message: 'Les statistiques sont mises en cache quelques minutes pour que les pages restent rapides. Cette action vide ce cache et recalcule les chiffres d’aujourd’hui et d’hier. Aucune donnée n’est supprimée, et cela peut prendre quelques secondes.',
     confirmLabel: 'Actualiser maintenant',
     tone: 'warning'
 });
 if (!confirmed) return;
        const returnField = form.querySelector('input[name="return"]');
        if (returnField) returnField.value = window.location.pathname + window.location.search;
        const button = form.querySelector('button[type="submit"]');
        if (button) {
     button.disabled = true;
     button.querySelector('i')?.classList.add('fa-spin');
        }
 form.submit();
    });

    const editorForm = document.querySelector('.admin-realisation-form');
    if (editorForm) {
        const changes = window.AdminFormChanges.create(editorForm);
        let submitting = false;
        let leaving = false;

        editorForm.addEventListener('submit', event => {
            submitting = true;
            setTimeout(() => {
                if (event.defaultPrevented) submitting = false;
            }, 0);
        });

        window.addEventListener('beforeunload', event => {
            if (submitting || leaving || !changes.hasChanges()) return;
            event.preventDefault();
            event.returnValue = '';
        });

        document.addEventListener('click', async event => {
            const link = event.target.closest?.('a[href]');
            if (!link || event.defaultPrevented || event.button !== 0) return;
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            if (link.target === '_blank' || link.hasAttribute('download')) return;
            const url = new URL(link.href, window.location.href);
            if (url.origin !== window.location.origin) return;
            if (url.pathname === window.location.pathname && url.search === window.location.search) return;
            if (submitting || !changes.hasChanges()) return;

            event.preventDefault();
            const leave = await window.AdminDialog.confirm({
                title: 'Modifications non enregistrées',
                message: 'Vous avez modifié cette fiche sans l’enregistrer. Si vous quittez la page, ces modifications seront perdues.',
                confirmLabel: 'Quitter sans enregistrer',
                cancelLabel: 'Rester sur la page',
                tone: 'danger',
                details: changes.describe()
            });
            if (leave) {
                leaving = true;
                window.location.href = link.href;
            }
        });
    }

    const iconInput = document.getElementById('realisation-icon');
    const iconPreview = document.getElementById('realisation-icon-preview');
    const iconStatus = document.getElementById('realisation-icon-status');
    if (iconInput && iconPreview && iconStatus) {
        const updateIconPreview = () => {
            const value = iconInput.value.trim();
            iconPreview.className = value;
            if (!value || !/^fa[srbkltd]?\s+fa-[a-z0-9-]+$/i.test(value)) {
                iconStatus.textContent = 'Format attendu : fas fa-nom-de-licone';
                iconStatus.className = 'admin-field-help is-invalid';
                return;
            }
            const content = window.getComputedStyle(iconPreview, '::before').content;
            const exists = content && content !== 'none' && content !== 'normal';
            iconStatus.textContent = exists ? 'Icône détectée' : 'Icône introuvable dans Font Awesome';
            iconStatus.className = `admin-field-help ${exists ? 'is-valid' : 'is-invalid'}`;
        };
        iconInput.addEventListener('input', updateIconPreview);
        updateIconPreview();
    }
});
