document.addEventListener('DOMContentLoaded', () => {
    const widgets = Array.from(document.querySelectorAll('[data-notification-widget]'));

    const closeWidget = widget => {
        const button = widget.querySelector('.notification-trigger');
        const menu = widget.querySelector('.notification-menu');
        if (!button || !menu) return;
        menu.hidden = true;
        button.setAttribute('aria-expanded', 'false');
    };

    widgets.forEach(widget => {
        const button = widget.querySelector('.notification-trigger');
        const menu = widget.querySelector('.notification-menu');
        if (!button || !menu) return;

        button.addEventListener('click', () => {
            const shouldOpen = menu.hidden;
            widgets.forEach(closeWidget);
            menu.hidden = !shouldOpen;
            button.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
        });
    });

    document.addEventListener('click', event => {
        if (!event.target.closest('[data-notification-widget]')) {
            widgets.forEach(closeWidget);
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') widgets.forEach(closeWidget);
    });

    const form = document.getElementById('contact-form');
    if (!form) return;

    const key = 'contact-form-draft';
    const fields = Array.from(form.querySelectorAll('[name="name"], [name="email"], [name="subject"], [name="message_type"], [name="message"]'));
    const removeDraft = () => {
        try {
            sessionStorage.removeItem(key);
        } catch {
            return;
        }
    };
    const saveDraft = () => {
        const values = Object.fromEntries(fields.map(field => [field.name, field.value]));
        try {
            sessionStorage.setItem(key, JSON.stringify(values));
        } catch {
            return;
        }
    };

    if (form.dataset.draftSubmitted === 'true') {
        removeDraft();
        return;
    }

    try {
        const stored = JSON.parse(sessionStorage.getItem(key) || '{}');
        if (form.dataset.draftServerValues === 'true') {
            saveDraft();
        } else if (stored && typeof stored === 'object') {
            fields.forEach(field => {
                if (field.value === '' && typeof stored[field.name] === 'string') {
                    field.value = stored[field.name];
                }
            });
        }
    } catch {
        removeDraft();
    }

    form.addEventListener('input', saveDraft);
    form.addEventListener('change', saveDraft);
    form.addEventListener('submit', saveDraft);
});
