/* Reusable editor for the site's JSON content-section formats. */
(() => {
    const sectionTypes = {
        text: 'Texte',
        list: 'Liste',
        document: 'Document',
        block: 'Bloc'
    };

    const createElement = (tag, className, text) => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined) element.textContent = text;
        return element;
    };

    const createButton = (label, icon, onClick, className = 'btn btn-outline sm') => {
        const button = createElement('button', className);
        button.type = 'button';
        button.setAttribute('aria-label', label);
        button.title = label;
        if (icon) {
            const iconElement = createElement('i', icon);
            iconElement.setAttribute('aria-hidden', 'true');
            button.append(iconElement);
        } else {
            button.textContent = label;
        }
        button.addEventListener('click', event => {
            const invalidJson = button.closest('[data-admin-section-editor]')?.querySelector('[data-section-editor-invalid]');
            if (invalidJson) {
                invalidJson.focus();
                return;
            }
            onClick(event);
        });
        return button;
    };

    const createMarkdownTools = field => {
        const tools = createElement('div', 'admin-section-markdown-tools');
        const toggleMarkdown = (before, after, placeholder) => {
            const start = field.selectionStart;
            const end = field.selectionEnd;
            const selected = field.value.slice(start, end) || placeholder;
            const beforeSelection = field.value.slice(0, start);
            const afterSelection = field.value.slice(end);
            if (selected.startsWith(before) && selected.endsWith(after) && selected.length >= before.length + after.length) {
                const value = selected.slice(before.length, selected.length - after.length);
                field.setRangeText(value, start, end, 'select');
                field.setSelectionRange(start, start + value.length);
            } else if (beforeSelection.endsWith(before) && afterSelection.startsWith(after)) {
                const value = field.value.slice(start, end);
                const replaceStart = start - before.length;
                const replaceEnd = end + after.length;
                field.setRangeText(value, replaceStart, replaceEnd, 'select');
                field.setSelectionRange(replaceStart, replaceStart + value.length);
            } else {
                field.setRangeText(`${before}${selected}${after}`, start, end, 'select');
                field.setSelectionRange(start + before.length, start + before.length + selected.length);
            }
            field.dispatchEvent(new Event('input', { bubbles: true }));
            field.focus();
        };
        const addFormatButton = (label, icon, before, after) => {
            const button = createButton(`Appliquer ou retirer : ${label}`, icon, () => {
                toggleMarkdown(before, after, 'texte');
            });
            button.append(createElement('span', '', label));
            tools.append(button);
        };
        const linkButton = createButton('Insérer ou retirer un lien', 'fas fa-link', () => {
            const start = field.selectionStart;
            const end = field.selectionEnd;
            const selected = field.value.slice(start, end);
            const link = selected.match(/^\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)$/i);
            if (link) {
                field.setRangeText(link[1], start, end, 'select');
                field.setSelectionRange(start, start + link[1].length);
            } else {
                const beforeSelection = field.value.slice(0, start);
                const afterSelection = field.value.slice(end);
                const linkPrefix = beforeSelection.match(/\[([^\[\]]*)$/);
                const linkSuffix = afterSelection.match(/^\]\((https?:\/\/[^\s)]+)\)/i);
                if (linkPrefix && linkSuffix) {
                    const replaceStart = start - 1 - linkPrefix[1].length;
                    const replaceEnd = end + linkSuffix[0].length;
                    field.setRangeText(selected, replaceStart, replaceEnd, 'select');
                    field.setSelectionRange(replaceStart, replaceStart + selected.length);
                } else {
                    const detectedUrl = selected.match(/^https?:\/\/[^\s]+$/i)?.[0];
                    const label = (selected || 'texte du lien').replace(/[\]\r\n]/g, ' ').trim();
                    const url = detectedUrl || 'https://google.com';
                    const markdownLink = `[${label}](${url})`;
                    field.setRangeText(markdownLink, start, end, 'select');
                    field.setSelectionRange(start + 1, start + 1 + label.length);
                }
            }
            field.dispatchEvent(new Event('input', { bubbles: true }));
            field.focus();
        });
        linkButton.append(createElement('span', '', 'Lien'));
        addFormatButton('Gras', 'fas fa-bold', '**', '**');
        addFormatButton('Italique', 'fas fa-italic', '*', '*');
        addFormatButton('Souligné', 'fas fa-underline', '<u>', '</u>');
        addFormatButton('Barré', 'fas fa-strikethrough', '~~', '~~');
        tools.append(linkButton);
        return tools;
    };

    let fieldCounter = 0;

    const createField = (labelText, value, onChange, multiline = false, wide = false, markdown = false) => {
        const className = `admin-section-field${wide ? ' admin-section-field-wide' : ''}`;
        const field = createElement(multiline ? 'textarea' : 'input');
        if (!multiline) field.type = 'text';
        field.value = typeof value === 'string' ? value : '';
        field.addEventListener('input', () => onChange(field.value));
        if (!(multiline && markdown)) {
            const label = createElement('label', className, labelText);
            label.append(field);
            return label;
        }
        /* La barre d'outils ne doit pas se trouver dans un <label> : un clic ou un survol dans une zone vide
           serait transmis à son premier bouton (Gras). Ici, le label ne cible que le champ de texte. */
        fieldCounter += 1;
        field.id = `admin-section-field-${fieldCounter}`;
        const wrapper = createElement('div', className);
        const label = createElement('label', '', labelText);
        label.htmlFor = field.id;
        wrapper.append(label, createMarkdownTools(field), field);
        return wrapper;
    };

    const createDefaultSection = type => {
        if (type === 'text') return { type, title: '', description: '' };
        if (type === 'list') return { type, title: '', description: '', elements: [] };
        if (type === 'document') return { type, title: '', description: '', path: '' };
        if (type === 'block') return { type, block: { title: '', description: '', link: { url: '', label: '' } } };
        return { type };
    };

    const hasContent = section => Object.entries(section).some(([key, value]) => {
        if (key === 'type') return false;
        if (typeof value === 'string') return value.trim() !== '';
        if (Array.isArray(value)) return value.length > 0;
        if (value && typeof value === 'object') return hasContent(value);
        return value !== null && value !== undefined;
    });

    const appendInlineMarkdown = (target, text) => {
        const pattern = /\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)|\*\*\*([^*\n]+)\*\*\*|\*\*([^*\n]+)\*\*|~~([^~\n]+)~~|<u>([^<\n]+)<\/u>|\*([^*\n]+)\*/gi;
        let lastIndex = 0;
        let match;
        while ((match = pattern.exec(text)) !== null) {
            target.append(document.createTextNode(text.slice(lastIndex, match.index)));
            if (match[1] !== undefined) {
                const link = createElement('a');
                link.href = match[2];
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                appendInlineMarkdown(link, match[1]);
                target.append(link);
            } else if (match[3] !== undefined) {
                const strong = createElement('strong');
                const emphasis = createElement('em');
                appendInlineMarkdown(emphasis, match[3]);
                strong.append(emphasis);
                target.append(strong);
            } else if (match[4] !== undefined) {
                const strong = createElement('strong');
                appendInlineMarkdown(strong, match[4]);
                target.append(strong);
            } else if (match[5] !== undefined) {
                const del = createElement('del');
                appendInlineMarkdown(del, match[5]);
                target.append(del);
            } else if (match[6] !== undefined) {
                const underline = createElement('u');
                appendInlineMarkdown(underline, match[6]);
                target.append(underline);
            } else {
                const emphasis = createElement('em');
                appendInlineMarkdown(emphasis, match[7]);
                target.append(emphasis);
            }
            lastIndex = pattern.lastIndex;
        }
        target.append(document.createTextNode(text.slice(lastIndex)));
    };

    const normalizeSections = sections => sections.map(section => {
        if (!section || typeof section !== 'object' || Array.isArray(section)) {
            return { type: 'text', description: String(section ?? '') };
        }
        if (typeof section.type !== 'string' || section.type === '') section.type = 'text';
        return section;
    });

    const renderFieldGroup = (section, sectionIndex, sections, sync, render) => {
        const fields = createElement('div', 'admin-section-editor-fields');
        const update = (key, value) => {
            section[key] = value;
            sync();
        };

        if (section.type === 'text') {
            fields.append(
                createField('Titre', section.title, value => update('title', value)),
                createField('Texte', section.description, value => update('description', value), true, true, true)
            );
        } else if (section.type === 'list') {
            fields.append(
                createField('Titre', section.title, value => update('title', value)),
                createField('Introduction', section.description, value => update('description', value), true, true, true)
            );
            if (!Array.isArray(section.elements)) section.elements = [];
            const items = createElement('div', 'admin-section-list-items');
            section.elements.forEach((value, itemIndex) => {
                const row = createElement('div', 'admin-section-list-item');
                row.append(createField(`Élément ${itemIndex + 1}`, value, text => {
                    section.elements[itemIndex] = text;
                    sync();
                }, true, false, true));
                const actions = createElement('div', 'admin-section-editor-actions');
                actions.append(
                    createButton('Monter cet élément', 'fas fa-arrow-up', () => {
                        if (itemIndex === 0) return;
                        [section.elements[itemIndex - 1], section.elements[itemIndex]] =
                            [section.elements[itemIndex], section.elements[itemIndex - 1]];
                        sync();
                        render();
                    }),
                    createButton('Descendre cet élément', 'fas fa-arrow-down', () => {
                        if (itemIndex >= section.elements.length - 1) return;
                        [section.elements[itemIndex + 1], section.elements[itemIndex]] =
                            [section.elements[itemIndex], section.elements[itemIndex + 1]];
                        sync();
                        render();
                    }),
                    createButton('Supprimer cet élément', 'fas fa-trash', () => {
                        section.elements.splice(itemIndex, 1);
                        sync();
                        render();
                    }, 'btn btn-danger sm')
                );
                row.append(actions);
                items.append(row);
            });
            const addItem = createButton('Ajouter un élément', 'fas fa-plus', () => {
                section.elements.push('');
                sync();
                render();
            });
            addItem.append(createElement('span', '', 'Ajouter un élément'));
            items.append(addItem);
            fields.append(items);
        } else if (section.type === 'document') {
            fields.append(
                createField('Titre', section.title, value => update('title', value)),
                createField('Chemin du document', section.path, value => update('path', value)),
                createField('Description', section.description, value => update('description', value), true, true, true)
            );
        } else if (section.type === 'block') {
            if (!section.block || typeof section.block !== 'object' || Array.isArray(section.block)) section.block = {};
            if (!section.block.link || typeof section.block.link !== 'object' || Array.isArray(section.block.link)) section.block.link = {};
            fields.append(
                createField('Titre du bloc', section.block.title, value => {
                    section.block.title = value;
                    sync();
                }),
                createField('Lien · URL', section.block.link.url, value => {
                    section.block.link.url = value;
                    sync();
                }),
                createField('Description', section.block.description, value => {
                    section.block.description = value;
                    sync();
                }, true, true, true),
                createField('Lien · libellé', section.block.link.label, value => {
                    section.block.link.label = value;
                    sync();
                })
            );
        } else {
            const rawError = createElement('p', 'admin-section-editor-error');
            const raw = createField('Données JSON de ce type personnalisé', JSON.stringify(section, null, 2), value => {
                const rawInput = raw.querySelector('textarea');
                try {
                    const parsed = JSON.parse(value);
                    if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
                        throw new Error('Un objet JSON est attendu.');
                    }
                    sections[sectionIndex] = parsed;
                    delete rawInput.dataset.sectionEditorInvalid;
                    rawError.textContent = '';
                    sync();
                } catch (exception) {
                    rawInput.dataset.sectionEditorInvalid = 'true';
                    rawError.textContent = exception.message;
                    sync();
                }
            }, true, true);
            raw.querySelector('textarea').classList.add('admin-json-editor');
            raw.querySelector('textarea').spellcheck = false;
            fields.append(raw, rawError);
        }

        return fields;
    };

    const mount = root => {
        if (root.dataset.sectionEditorMounted === 'true') return true;
        const source = root.querySelector('[data-section-editor-source]');
        const fallback = root.querySelector('[data-section-editor-fallback]');
        const ui = root.querySelector('[data-section-editor-ui]');
        if (!source || !fallback || !ui) return false;

        let sections;
        try {
            sections = JSON.parse(source.value);
        } catch (exception) {
            return false;
        }
        if (!Array.isArray(sections)) return false;
        sections = normalizeSections(sections);

        const list = createElement('div', 'admin-section-editor-list');
        list.setAttribute('aria-label', 'Sections à modifier');
        const preview = createElement('section', 'admin-section-preview');
        preview.setAttribute('aria-label', 'Aperçu du contenu publié');
        const toolbar = createElement('div', 'admin-section-editor-toolbar');
        const tabs = createElement('div', 'admin-section-editor-tabs');
        const modeSwitch = createElement('div', 'admin-section-editor-mode-switch');
        modeSwitch.setAttribute('role', 'group');
        modeSwitch.setAttribute('aria-label', 'Mode d’édition des sections');
        const jsonError = createElement('p', 'admin-section-editor-error');
        jsonError.hidden = true;
        fallback.append(jsonError);
        let activeMode = 'editor';
        const collapsedSections = new WeakSet();
        const addType = createElement('select');
        addType.setAttribute('aria-label', 'Type de la nouvelle section');
        Object.entries(sectionTypes).forEach(([value, label]) => {
            const option = createElement('option', '', label);
            option.value = value;
            addType.append(option);
        });
        const sync = () => {
            const invalidJson = ui.querySelector('[data-section-editor-invalid]');
            if (invalidJson) {
                source.value = invalidJson.value;
                source.dispatchEvent(new Event('input', { bubbles: true }));
                return;
            }
            source.value = JSON.stringify(sections, null, 2);
            source.dispatchEvent(new Event('input', { bubbles: true }));
            renderPreview();
        };

        const renderPreview = () => {
            const content = createElement('div', 'admin-section-preview-content');
            const form = root.closest('form');
            const title = form?.querySelector('[name="title"]')?.value.trim();
            const period = form?.querySelector('[name="period"]')?.value.trim();
            if (title) content.append(createElement('h1', '', title));
            if (period) {
                const meta = createElement('div', 'detail-meta');
                meta.append(createElement('span', 'stat-tag', period));
                content.append(meta);
            }
            if (!sections.length) {
                content.append(createElement('p', 'admin-section-editor-empty', 'Aucune section à prévisualiser.'));
            }
            sections.forEach(section => {
                if (section.disabled === true) return;
                const previewSection = createElement('article', 'admin-section-preview-section');
                if (section.type === 'text') {
                    if (typeof section.title === 'string' && section.title.trim()) {
                        previewSection.append(createElement('h2', '', section.title));
                    }
                    if (typeof section.description === 'string' && section.description.trim()) {
                        const paragraph = createElement('p');
                        appendInlineMarkdown(paragraph, section.description);
                        previewSection.append(paragraph);
                    }
                } else if (section.type === 'list') {
                    if (typeof section.title === 'string' && section.title.trim()) {
                        previewSection.append(createElement('h2', '', section.title));
                    }
                    if (typeof section.description === 'string' && section.description.trim()) {
                        const paragraph = createElement('p');
                        appendInlineMarkdown(paragraph, section.description);
                        previewSection.append(paragraph);
                    }
                    if (Array.isArray(section.elements) && section.elements.length) {
                        const items = createElement('ul');
                        section.elements.forEach(value => {
                            const item = createElement('li');
                            appendInlineMarkdown(item, typeof value === 'string' ? value : '');
                            items.append(item);
                        });
                        previewSection.append(items);
                    }
                } else {
                    const typeName = sectionTypes[section.type] || `type « ${section.type} »`;
                    previewSection.append(createElement(
                        'p',
                        'admin-section-preview-unsupported',
                        `La section ${typeName} n’est pas encore affichée sur la page publique.`
                    ));
                }
                if (previewSection.childElementCount) content.append(previewSection);
            });
            preview.replaceChildren(content);
        };

        const parseSource = () => {
            const parsed = JSON.parse(source.value);
            if (!Array.isArray(parsed)) {
                throw new Error('Le JSON doit contenir un tableau de sections.');
            }
            if (parsed.some(section => !section || typeof section !== 'object' || Array.isArray(section))) {
                throw new Error('Chaque section doit être un objet JSON.');
            }
            return normalizeSections(parsed);
        };

        const setMode = mode => {
            const invalidField = ui.querySelector('[data-section-editor-invalid]');
            if (invalidField && mode !== 'editor') {
                invalidField.focus();
                return;
            }
            if (activeMode === 'json' && mode !== 'json') {
                try {
                    sections = parseSource();
                    jsonError.hidden = true;
                    jsonError.textContent = '';
                    render();
                    sync();
                } catch (exception) {
                    jsonError.textContent = exception.message;
                    jsonError.hidden = false;
                    source.focus();
                    return;
                }
            }
            activeMode = mode;
            list.hidden = mode !== 'editor';
            preview.hidden = mode !== 'preview';
            fallback.hidden = mode !== 'json';
            tabs.querySelectorAll('button').forEach(button => {
                const selected = button.dataset.editorMode === mode;
                button.classList.toggle('is-active', selected);
                button.setAttribute('aria-pressed', String(selected));
            });
        };
        const createModeButton = (mode, icon, label, className = 'admin-section-editor-tab') => {
            const tab = createElement('button', className);
            tab.type = 'button';
            tab.dataset.editorMode = mode;
            tab.setAttribute('aria-pressed', 'false');
            const iconElement = createElement('i', icon);
            iconElement.setAttribute('aria-hidden', 'true');
            tab.append(iconElement, document.createTextNode(label));
            tab.addEventListener('click', () => setMode(mode));
            return tab;
        };
        [
            ['editor', 'fas fa-pen', 'Éditeur visuel'],
            ['json', 'fas fa-code', 'JSON']
        ].forEach(([mode, icon, label]) => {
            modeSwitch.append(createModeButton(mode, icon, label));
        });
        tabs.append(modeSwitch, createModeButton('preview', 'far fa-eye', 'Aperçu', 'admin-section-editor-tab admin-section-editor-preview-tab'));
        source.addEventListener('input', () => {
            jsonError.hidden = true;
            jsonError.textContent = '';
        });
        const form = root.closest('form');
        form?.querySelector('[name="title"]')?.addEventListener('input', renderPreview);
        form?.querySelector('[name="period"]')?.addEventListener('input', renderPreview);

        const render = () => {
            if (ui.querySelector('[data-section-editor-invalid]')) return;
            list.replaceChildren();
            if (!sections.length) {
                list.append(createElement('p', 'admin-section-editor-empty', 'Aucune section. Ajoutez-en une pour commencer.'));
            }

            sections.forEach((section, sectionIndex) => {
                const card = createElement('article', 'admin-section-editor-card');
                const header = createElement('div', 'admin-section-editor-card-header');
                const typeName = sectionTypes[section.type] || `Type personnalisé · ${section.type || 'text'}`;
                header.append(createElement('h3', '', `Section ${sectionIndex + 1} · ${typeName}`));

                const actions = createElement('div', 'admin-section-editor-actions');
                const typeSelect = createElement('select');
                typeSelect.setAttribute('aria-label', `Type de la section ${sectionIndex + 1}`);
                Object.entries(sectionTypes).forEach(([value, label]) => {
                    const option = createElement('option', '', label);
                    option.value = value;
                    typeSelect.append(option);
                });
                if (!sectionTypes[section.type]) {
                    const option = createElement('option', '', `Type personnalisé · ${section.type || 'text'}`);
                    option.value = section.type || 'text';
                    typeSelect.append(option);
                }
                typeSelect.value = section.type || 'text';
                typeSelect.addEventListener('change', async () => {
                    const invalidJson = ui.querySelector('[data-section-editor-invalid]');
                    if (invalidJson) {
                        invalidJson.focus();
                        typeSelect.value = section.type || 'text';
                        return;
                    }
                    if (hasContent(section) && !(await window.AdminDialog.confirm({ title: 'Changer le type de section ?', message: 'Changer le type remplacera les champs de cette section. Continuer ?', confirmLabel: 'Changer le type', tone: 'warning' }))) {
                        typeSelect.value = section.type || 'text';
                        return;
                    }
                    const replacement = createDefaultSection(typeSelect.value);
                    if (section.disabled === true) replacement.disabled = true;
                    sections[sectionIndex] = replacement;
                    sync();
                    render();
                });
                actions.append(typeSelect);
                const disabledToggle = createElement('label', 'admin-section-disabled-toggle');
                const disabledInput = createElement('input');
                disabledInput.type = 'checkbox';
                disabledInput.checked = section.disabled === true;
                disabledInput.addEventListener('change', () => {
                    if (ui.querySelector('[data-section-editor-invalid]')) {
                        disabledInput.checked = section.disabled === true;
                        return;
                    }
                    if (disabledInput.checked) section.disabled = true;
                    else delete section.disabled;
                    card.classList.toggle('is-disabled', disabledInput.checked);
                    sync();
                });
                disabledToggle.title = 'Masquer cette section sur le site et dans l’aperçu';
                disabledToggle.append(disabledInput, createElement('span', '', 'Masquer'));
                actions.append(disabledToggle);
                actions.append(
                    createButton('Monter cette section', 'fas fa-arrow-up', () => {
                        if (sectionIndex === 0) return;
                        [sections[sectionIndex - 1], sections[sectionIndex]] =
                            [sections[sectionIndex], sections[sectionIndex - 1]];
                        sync();
                        render();
                    }),
                    createButton('Descendre cette section', 'fas fa-arrow-down', () => {
                        if (sectionIndex >= sections.length - 1) return;
                        [sections[sectionIndex + 1], sections[sectionIndex]] =
                            [sections[sectionIndex], sections[sectionIndex + 1]];
                        sync();
                        render();
                    }),
                    createButton('Supprimer cette section', 'fas fa-trash', () => {
                        sections.splice(sectionIndex, 1);
                        sync();
                        render();
                    }, 'btn btn-danger sm')
                );
                const fields = renderFieldGroup(section, sectionIndex, sections, sync, render);
                const collapseButton = createButton('Réduire cette section', 'fas fa-chevron-up', () => {
                    const collapsed = !collapsedSections.has(section);
                    if (collapsed) collapsedSections.add(section);
                    else collapsedSections.delete(section);
                    fields.hidden = collapsed;
                    card.classList.toggle('is-collapsed', collapsed);
                    collapseButton.setAttribute('aria-expanded', String(!collapsed));
                    collapseButton.setAttribute('aria-label', collapsed ? 'Déplier cette section' : 'Réduire cette section');
                    collapseButton.title = collapsed ? 'Déplier cette section' : 'Réduire cette section';
                    collapseButton.querySelector('i').className = collapsed ? 'fas fa-chevron-down' : 'fas fa-chevron-up';
                    collapseButton.querySelector('span').textContent = collapsed ? 'Déplier' : 'Réduire';
                }, 'btn btn-outline sm admin-section-collapse');
                collapseButton.setAttribute('aria-expanded', 'true');
                collapseButton.append(createElement('span', '', 'Réduire'));
                actions.append(collapseButton);
                header.append(actions);
                if (collapsedSections.has(section)) {
                    fields.hidden = true;
                    card.classList.add('is-collapsed');
                    collapseButton.setAttribute('aria-expanded', 'false');
                    collapseButton.setAttribute('aria-label', 'Déplier cette section');
                    collapseButton.title = 'Déplier cette section';
                    collapseButton.querySelector('i').className = 'fas fa-chevron-down';
                    collapseButton.querySelector('span').textContent = 'Déplier';
                }
                card.append(header, fields);
                card.classList.toggle('is-disabled', section.disabled === true);
                list.append(card);
            });
            renderPreview();
        };

        const addSection = createButton('Ajouter une section', 'fas fa-plus', () => {
            sections.push(createDefaultSection(addType.value));
            sync();
            render();
        }, 'btn btn-fill');
        addSection.append(createElement('span', '', 'Ajouter une section'));
        const addTypeField = createElement('label', 'admin-section-add-type');
        addTypeField.append(createElement('span', '', 'Type à ajouter'), addType);
        toolbar.append(addTypeField, addSection);
        ui.className = 'admin-section-editor-ui';
        ui.append(toolbar, tabs, list, preview);
        list.hidden = false;
        preview.hidden = true;
        fallback.hidden = true;
        ui.hidden = false;
        root.dataset.sectionEditorMounted = 'true';
        root.closest('form')?.addEventListener('submit', event => {
            const invalidJson = ui.querySelector('[data-section-editor-invalid]');
            if (invalidJson) {
                event.preventDefault();
                invalidJson.focus();
                return;
            }
            if (activeMode === 'json') {
                try {
                    parseSource();
                    jsonError.hidden = true;
                } catch (exception) {
                    event.preventDefault();
                    jsonError.textContent = exception.message;
                    jsonError.hidden = false;
                    source.focus();
                }
            }
        });
        render();
        setMode('editor');
        return true;
    };

    const mountAll = (scope = document) => {
        scope.querySelectorAll('[data-admin-section-editor]').forEach(mount);
    };

    window.AdminSectionEditor = { mount, mountAll };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => mountAll());
    } else {
        mountAll();
    }
})();
