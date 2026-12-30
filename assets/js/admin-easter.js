document.addEventListener('DOMContentLoaded', () => {
    initSettings();
    initJournal();
});

function confirmDialog(options, fallback) {
    if (window.AdminDialog && window.AdminDialog.confirm) return window.AdminDialog.confirm(options);
    return Promise.resolve(window.confirm(fallback));
}

function initSettings() {
    const form = document.querySelector('[data-easter-settings]');
    if (!form) return;

    const master = form.elements.enabled;
    const sound = form.elements.sound;
    const volume = form.elements.volume;
    const volumeValue = form.querySelector('[data-volume-value]');
    const volumeRow = form.querySelector('[data-volume-row]');
    const dependent = form.querySelector('[data-easter-dependent]');
    const status = document.querySelector('[data-easter-status]');

    const sync = () => {
        dependent.classList.toggle('is-off', !master.checked);
        dependent.inert = !master.checked;
        volumeRow.classList.toggle('is-off', !sound.checked);
        volumeRow.inert = !sound.checked;
        volumeValue.textContent = `${volume.value} %`;
        if (status) {
     status.classList.toggle('is-read', master.checked);
     status.classList.toggle('is-off', !master.checked);
     status.lastChild.textContent = master.checked ? ' Actif' : ' Désactivé';
     status.querySelector('i').className = `fas ${master.checked ? 'fa-circle-check' : 'fa-circle-xmark'}`;
        }
    };

    form.addEventListener('input', sync);
    form.addEventListener('change', sync);
    sync();
}

function initJournal() {
    const form = document.querySelector('[data-journal-form]');
    if (!form) return;

    const list = form.querySelector('[data-journal-pages]');
    const template = form.querySelector('#journal-page-template');
    const summary = form.querySelector('[data-journal-summary]');
    const none = form.querySelector('[data-journal-none]');
    const addButtons = Array.from(form.querySelectorAll('[data-journal-add]'));
    const max = Number(list.dataset.max) || 60;
    const keys = ['type', 'date', 'title', 'body', 'list', 'note'];

    const cards = () => Array.from(list.querySelectorAll('[data-journal-page]'));
    const field = (card, key) => card.querySelector(`[data-key="${key}"]`);

    const countWords = card => {
 const text = Array.from(card.querySelectorAll('input[type="text"], textarea'))
     .filter(element => element.offsetParent !== null)
     .map(element => element.value)
            .join(' ')
     .replace(/~~|\*\*|\[[x ]\]/gi, ' ');
        return text.split(/\s+/).filter(Boolean).length;
    };

    const updateWords = card => {
        const label = card.querySelector('[data-journal-words]');
        if (card.dataset.type === 'empty') {
     label.textContent = '';
     return;
        }
        const words = countWords(card);
 label.textContent = `${words} mot${words > 1 ? 's' : ''}${words > 70 ? ' · un peu long, la fin risque d’être coupée' : ''}`;
        label.classList.toggle('is-long', words > 70);
    };

    const refresh = () => {
        const all = cards();
 all.forEach((card, index) => {
     const number = index + 1;
     card.dataset.type = field(card, 'type').value;
     card.querySelector('[data-journal-num]').textContent = `Page ${number}`;
            card.querySelector('[data-journal-side]').textContent = `${number % 2 ? 'gauche' : 'droite'} · double page ${Math.ceil(number / 2)}`;
            card.querySelectorAll('[name^="pages["]').forEach(element => {
         element.name = element.name.replace(/^pages\[[^\]]*\]/, `pages[${index}]`);
     });
     card.querySelector('[data-journal-action="up"]').disabled = index === 0;
     card.querySelector('[data-journal-action="down"]').disabled = index === all.length - 1;
     updateWords(card);
        });

        const spreads = Math.ceil(all.length / 2);
 let text = `${all.length} page${all.length > 1 ? 's' : ''} · ${spreads} double${spreads > 1 ? 's' : ''} page${spreads > 1 ? 's' : ''}`;
        if (all.length % 2) text += ' · une page blanche sera ajoutée avant la quatrième de couverture';
        summary.textContent = text;
 none.hidden = all.length > 0;
        addButtons.forEach(button => { button.disabled = all.length >= max; });
    };

    const readCard = card => Object.fromEntries(keys.map(key => [key, field(card, key).value]));

    const fillCard = (card, data) => {
        keys.forEach(key => { field(card, key).value = data[key] ?? ''; });
    };

    const createCard = data => {
 const card = template.content.firstElementChild.cloneNode(true);
        if (data) fillCard(card, data);
        return card;
    };

    const hasContent = card => keys.some(key => key !== 'type' && field(card, key).value.trim() !== '');

    const highlight = card => {
 card.classList.remove('is-moved');
        void card.offsetWidth;
 card.classList.add('is-moved');
        card.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    };

    const addPage = () => {
        if (cards().length >= max) return;
 const card = createCard();
 list.appendChild(card);
        refresh();
        field(card, 'title').focus({ preventScroll: true });
        highlight(card);
    };

    addButtons.forEach(button => button.addEventListener('click', addPage));

    list.addEventListener('click', async event => {
        const wrap = event.target.closest('[data-wrap]');
 const prefix = event.target.closest('[data-prefix]');
 if (wrap || prefix) {
     const target = (wrap || prefix).closest('label').querySelector('textarea, input[type="text"]');
     if (target) {
         if (wrap) applyWrap(target, wrap.dataset.wrap);
         else applyPrefix(target, prefix.dataset.prefix);
     }
     return;
 }

 const button = event.target.closest('[data-journal-action]');
 if (!button) return;
        const card = button.closest('[data-journal-page]');
 const action = button.dataset.journalAction;

 if (action === 'up' && card.previousElementSibling) {
     list.insertBefore(card, card.previousElementSibling);
        } else if (action === 'down' && card.nextElementSibling) {
     list.insertBefore(card.nextElementSibling, card);
        } else if (action === 'duplicate') {
     if (cards().length >= max) return;
     const copy = createCard(readCard(card));
     card.after(copy);
     refresh();
     highlight(copy);
     return;
        } else if (action === 'delete') {
     if (hasContent(card)) {
  const confirmed = await confirmDialog({
      title: 'Supprimer cette page ?',
      message: 'Le contenu de cette page sera perdu une fois le journal enregistré.',
      confirmLabel: 'Supprimer',
      tone: 'danger'
         }, 'Supprimer cette page ?');
  if (!confirmed) return;
     }
     card.remove();
     refresh();
     return;
        }

        refresh();
        highlight(card);
 button.focus({ preventScroll: true });
    });

    list.addEventListener('change', event => {
        if (event.target.matches('[data-key="type"]')) refresh();
    });

    list.addEventListener('input', event => {
        const card = event.target.closest('[data-journal-page]');
 if (card) updateWords(card);
    });

    refresh();

    const snapshot = () => JSON.stringify(Array.from(new FormData(form)).filter(([name]) => name !== 'csrf_token'));
    const initial = snapshot();
    let submitting = false;
    let leaving = false;

    form.addEventListener('submit', () => { submitting = true; });

    window.addEventListener('beforeunload', event => {
        if (submitting || leaving || snapshot() === initial) return;
        event.preventDefault();
 event.returnValue = '';
    });

    document.addEventListener('click', async event => {
        const link = event.target.closest && event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
 if (link.target === '_blank' || link.hasAttribute('download')) return;
        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin) return;
 if (url.pathname === window.location.pathname && url.search === window.location.search) return;
 if (submitting || snapshot() === initial) return;

        event.preventDefault();
        const leave = await confirmDialog({
     title: 'Modifications non enregistrées',
     message: 'Vous avez modifié le journal sans l’enregistrer. Si vous quittez la page, ces modifications seront perdues.',
     confirmLabel: 'Quitter sans enregistrer',
     cancelLabel: 'Rester sur la page',
            tone: 'danger'
        }, 'Quitter sans enregistrer ?');
        if (leave) {
     leaving = true;
     window.location.href = link.href;
        }
    });
}

function applyWrap(element, mark) {
    const size = mark.length;
    const start = element.selectionStart;
    const end = element.selectionEnd;
    const value = element.value;
    const selected = value.slice(start, end);

    if (selected.length >= size * 2 && selected.startsWith(mark) && selected.endsWith(mark)) {
 element.setRangeText(selected.slice(size, -size), start, end, 'select');
    } else if (value.slice(start - size, start) === mark && value.slice(end, end + size) === mark) {
        element.setRangeText(selected, start - size, end + size, 'select');
    } else if (selected === '') {
        element.setRangeText(mark + mark, start, end, 'end');
        element.setSelectionRange(start + size, start + size);
    } else {
        element.setRangeText(mark + selected + mark, start, end, 'select');
    }

    element.focus();
    element.dispatchEvent(new Event('input', { bubbles: true }));
}

function applyPrefix(element, prefix) {
    const value = element.value;
    const start = value.lastIndexOf('\n', element.selectionStart - 1) + 1;
    let end = value.indexOf('\n', element.selectionEnd);
    if (end === -1) end = value.length;

    const block = value
 .slice(start, end)
 .split('\n')
        .map(line => prefix + line.replace(/^\[[x ]\]\s?/i, ''))
 .join('\n');

    element.setRangeText(block, start, end, 'select');
    element.focus();
    element.dispatchEvent(new Event('input', { bubbles: true }));
}
