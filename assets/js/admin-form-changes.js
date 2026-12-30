/* ========================================================================
   ADMIN-FORM-CHANGES.JS — Détection et description des modifications non enregistrées
   Usage : const changes = window.AdminFormChanges.create(form);
   changes.hasChanges()  → true s'il existe une vraie différence avec l'état initial
   changes.describe()    → [{ title, items: [...] }] regroupé par carte du formulaire
   Les champs JSON sont comparés sur leurs clés et valeurs (l'ordre des clés n'a pas d'importance).
   Les champs et cartes modifiés reçoivent aussi un repère visuel (.is-modified / .has-changes).
   ======================================================================== */
(() => {
    const sectionTypes = { text: 'Texte', list: 'Liste', document: 'Document', block: 'Bloc' };

    const canonicalize = value => {
        if (Array.isArray(value)) return value.map(canonicalize);
        if (value && typeof value === 'object') {
            return Object.keys(value).sort().reduce((result, key) => {
                result[key] = canonicalize(value[key]);
                return result;
            }, {});
        }
        return value;
    };
    const canonicalString = value => JSON.stringify(canonicalize(value));
    const parseJson = value => {
        try {
            return JSON.parse(value);
        } catch (exception) {
            return undefined;
        }
    };
    const asObject = value => (value && typeof value === 'object' && !Array.isArray(value) ? value : {});

    const fieldLabel = field => {
        const label = field.closest('label');
        if (!label) return field.name;
        const clone = label.cloneNode(true);
        clone.querySelectorAll('span, input, select, textarea').forEach(node => node.remove());
        return clone.textContent.trim() || field.name;
    };
    const cardTitle = card => card?.querySelector('.admin-editor-section-heading h2')?.textContent.trim() || 'Formulaire';

    const sectionLabel = (section, index) => {
        const data = asObject(section);
        const type = sectionTypes[data.type] || 'Section';
        const rawTitle = data.title || asObject(data.block).title || '';
        const title = typeof rawTitle === 'string' ? rawTitle.replace(/<[^>]*>/g, '').trim() : '';
        const short = title.length > 40 ? `${title.slice(0, 40)}…` : title;
        return `Section ${index + 1} · ${type}${short ? ` « ${short} »` : ''}`;
    };

    const withoutDisabled = section => {
        const copy = { ...asObject(section) };
        delete copy.disabled;
        return canonicalString(copy);
    };

    /* Décrit les différences entre deux listes de sections. marks = index (dans la nouvelle liste) à repérer. */
    const describeSections = (before, after) => {
        const items = [];
        const marks = [];
        const beforeKeys = before.map(canonicalString);
        const afterKeys = after.map(canonicalString);

        if (beforeKeys.length === afterKeys.length && [...beforeKeys].sort().join('\u0000') === [...afterKeys].sort().join('\u0000')) {
            items.push('Ordre des sections modifié');
            afterKeys.forEach((key, index) => {
                if (key !== beforeKeys[index]) marks.push(index);
            });
            return { items, marks };
        }

        if (afterKeys.length === beforeKeys.length - 1) {
            const removed = beforeKeys.findIndex((key, index) => [...beforeKeys.slice(0, index), ...beforeKeys.slice(index + 1)].join('\u0000') === afterKeys.join('\u0000'));
            if (removed !== -1) {
                items.push(`${sectionLabel(before[removed], removed)} : supprimée`);
                return { items, marks };
            }
        }
        if (afterKeys.length === beforeKeys.length + 1) {
            const added = afterKeys.findIndex((key, index) => [...afterKeys.slice(0, index), ...afterKeys.slice(index + 1)].join('\u0000') === beforeKeys.join('\u0000'));
            if (added !== -1) {
                items.push(`${sectionLabel(after[added], added)} : ajoutée`);
                marks.push(added);
                return { items, marks };
            }
        }

        const common = Math.min(before.length, after.length);
        for (let index = 0; index < common; index += 1) {
            if (beforeKeys[index] === afterKeys[index]) continue;
            marks.push(index);
            if (withoutDisabled(before[index]) === withoutDisabled(after[index])) {
                const hidden = asObject(after[index]).disabled === true;
                items.push(`${sectionLabel(after[index], index)} : ${hidden ? 'masquée' : 'réaffichée'}`);
            } else {
                items.push(`${sectionLabel(after[index], index)} : modifiée`);
            }
        }
        for (let index = common; index < after.length; index += 1) {
            marks.push(index);
            items.push(`${sectionLabel(after[index], index)} : ajoutée`);
        }
        if (before.length > after.length) {
            const count = before.length - after.length;
            items.push(`${count} section${count > 1 ? 's' : ''} supprimée${count > 1 ? 's' : ''}`);
        }
        return { items, marks };
    };

    const create = form => {
        const jsonNames = new Set(Array.from(form.querySelectorAll('textarea.admin-json-editor')).map(field => field.name));
        const controls = Array.from(form.elements).filter(element => element.name && element.name !== 'csrf_token' && element.type !== 'submit' && element.type !== 'button');

        const read = () => controls.map(control => {
            const raw = control.type === 'checkbox' ? String(control.checked) : control.value;
            if (!jsonNames.has(control.name)) return { value: raw };
            const parsed = parseJson(raw);
            return { parsed, value: parsed === undefined ? raw : canonicalString(parsed) };
        });
        const initial = read();

        const changed = () => {
            const current = read();
            const entries = controls.map((control, index) => ({ control, before: initial[index], after: current[index] }));
            return entries.filter(entry => entry.before.value !== entry.after.value);
        };

        const analyze = () => {
            const groups = new Map();
            const fields = [];
            const cards = new Set();
            let sectionMarks = [];
            changed().forEach(({ control, before, after }) => {
                const card = control.closest('.admin-editor-card');
                const title = cardTitle(card);
                if (!groups.has(title)) groups.set(title, []);
                const items = groups.get(title);
                if (card) cards.add(card);
                if (control.name === 'sections' && Array.isArray(before.parsed) && Array.isArray(after.parsed)) {
                    const result = describeSections(before.parsed, after.parsed);
                    items.push(...result.items);
                    sectionMarks = result.marks;
                } else if (jsonNames.has(control.name)) {
                    items.push(control.name === 'sections' ? 'Sections modifiées' : 'Contenu modifié');
                } else {
                    items.push(fieldLabel(control));
                    fields.push(control.closest('label') || control);
                }
            });
            return { groups, fields, cards, sectionMarks };
        };

        const hasChanges = () => changed().length > 0;
        const describe = () => Array.from(analyze().groups, ([title, items]) => ({ title, items }));

        const refresh = () => {
            const result = analyze();
            form.querySelectorAll('.is-modified').forEach(element => element.classList.remove('is-modified'));
            form.querySelectorAll('.has-changes').forEach(element => element.classList.remove('has-changes'));
            result.fields.forEach(element => element.classList.add('is-modified'));
            result.cards.forEach(element => element.classList.add('has-changes'));
            const sectionCards = form.querySelectorAll('.admin-section-editor-list > .admin-section-editor-card');
            result.sectionMarks.forEach(index => sectionCards[index]?.classList.add('is-modified'));
        };

        let scheduled = false;
        const schedule = () => {
            if (scheduled) return;
            scheduled = true;
            requestAnimationFrame(() => {
                scheduled = false;
                refresh();
            });
        };
        ['input', 'change', 'click'].forEach(type => form.addEventListener(type, schedule));

        return { hasChanges, describe, refresh };
    };

    window.AdminFormChanges = { create };
})();
