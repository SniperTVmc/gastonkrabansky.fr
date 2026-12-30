/* ========================================================================
   ADMIN-DIALOG.JS — Boîtes de dialogue de l'administration
   Remplace window.confirm par une fenêtre aux couleurs du site.
   Usage : const ok = await window.AdminDialog.confirm({ title, message, confirmLabel, cancelLabel, tone, details });
   tone    : 'default' | 'warning' | 'danger'
   details : [{ title, items: [...] }] affiché dans un bloc dépliable (facultatif)
   ======================================================================== */
(() => {
    const icons = {
        danger: 'fas fa-triangle-exclamation',
        warning: 'fas fa-circle-exclamation',
        default: 'fas fa-circle-question'
    };
    let counter = 0;

    const createElement = (tag, className, text) => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined) element.textContent = text;
        return element;
    };

    const createDetails = details => {
        const total = details.reduce((sum, group) => sum + group.items.length, 0);
        const spoiler = createElement('details', 'admin-dialog-details');
        spoiler.append(createElement('summary', '', `Voir ce qui n’a pas été enregistré (${total})`));
        details.forEach(group => {
            const block = createElement('div', 'admin-dialog-change-group');
            const list = createElement('ul');
            group.items.forEach(item => list.append(createElement('li', '', item)));
            block.append(createElement('strong', '', group.title), list);
            spoiler.append(block);
        });
        return spoiler;
    };

    const askConfirmation = (options = {}) => {
        const {
            title = 'Confirmer cette action',
            message = '',
            confirmLabel = 'Confirmer',
            cancelLabel = 'Annuler',
            tone = 'default',
            details = []
        } = options;

        if (typeof HTMLDialogElement === 'undefined') {
            return Promise.resolve(window.confirm(message || title));
        }

        return new Promise(resolve => {
            counter += 1;
            const titleId = `admin-dialog-title-${counter}`;
            const messageId = `admin-dialog-message-${counter}`;
            const dialog = createElement('dialog', `admin-dialog admin-dialog-${tone}`);
            dialog.setAttribute('aria-labelledby', titleId);
            dialog.setAttribute('aria-describedby', messageId);

            const body = createElement('div', 'admin-dialog-body');
            const icon = createElement('span', 'admin-dialog-icon');
            const iconElement = createElement('i', icons[tone] || icons.default);
            iconElement.setAttribute('aria-hidden', 'true');
            icon.append(iconElement);
            const heading = createElement('h2', '', title);
            heading.id = titleId;
            const text = createElement('p', '', message);
            text.id = messageId;
            body.append(icon, heading, text);
            if (Array.isArray(details) && details.length) body.append(createDetails(details));

            const actions = createElement('div', 'admin-dialog-actions');
            const cancelButton = createElement('button', 'btn btn-outline', cancelLabel);
            cancelButton.type = 'button';
            const confirmButton = createElement('button', tone === 'danger' ? 'btn btn-danger' : 'btn btn-fill', confirmLabel);
            confirmButton.type = 'button';
            actions.append(cancelButton, confirmButton);
            dialog.append(body, actions);

            let settled = false;
            const finish = result => {
                if (settled) return;
                settled = true;
                dialog.close();
                dialog.remove();
                resolve(result);
            };
            cancelButton.addEventListener('click', () => finish(false));
            confirmButton.addEventListener('click', () => finish(true));
            dialog.addEventListener('cancel', event => {
                event.preventDefault();
                finish(false);
            });
            dialog.addEventListener('click', event => {
                if (event.target === dialog) finish(false);
            });

            document.body.append(dialog);
            dialog.showModal();
            cancelButton.focus();
        });
    };

    window.AdminDialog = { confirm: askConfirmation };
})();
