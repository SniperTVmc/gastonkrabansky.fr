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

    const createField = (labelText, value, onChange, multiline = false, wide = false) => {
        const label = createElement('label', `admin-section-field${wide ? ' admin-section-field-wide' : ''}`, labelText);
        const field = createElement(multiline ? 'textarea' : 'input');
        if (!multiline) field.type = 'text';
        field.value = typeof value === 'string' ? value : '';
        field.addEventListener('input', () => onChange(field.value));
        label.append(field);
        return label;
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

    const renderFieldGroup = (section, sectionIndex, sections, sync, render) => {
        const fields = createElement('div', 'admin-section-editor-fields');
        const update = (key, value) => {
            section[key] = value;
            sync();
        };

        if (section.type === 'text') {
            fields.append(
                createField('Titre', section.title, value => update('title', value)),
                createField('Texte', section.description, value => update('description', value), true, true)
            );
        } else if (section.type === 'list') {
            fields.append(
                createField('Titre', section.title, value => update('title', value)),
                createField('Introduction', section.description, value => update('description', value), true, true)
            );
            if (!Array.isArray(section.elements)) section.elements = [];
            const items = createElement('div', 'admin-section-list-items');
            section.elements.forEach((value, itemIndex) => {
                const row = createElement('div', 'admin-section-list-item');
                row.append(createField(`Élément ${itemIndex + 1}`, value, text => {
                    section.elements[itemIndex] = text;
                    sync();
                }, true));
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
                createField('Description', section.description, value => update('description', value), true, true)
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
                }, true, true),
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
        sections = sections.map(section => section && typeof section === 'object' && !Array.isArray(section)
            ? section
            : { type: 'text', description: String(section ?? '') });
        sections.forEach(section => {
            if (typeof section.type !== 'string' || section.type === '') section.type = 'text';
        });

        const list = createElement('div', 'admin-section-editor-list');
        const toolbar = createElement('div', 'admin-section-editor-toolbar');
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
        };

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
                typeSelect.addEventListener('change', () => {
                    const invalidJson = ui.querySelector('[data-section-editor-invalid]');
                    if (invalidJson) {
                        invalidJson.focus();
                        typeSelect.value = section.type || 'text';
                        return;
                    }
                    if (hasContent(section) && !window.confirm('Changer le type remplacera les champs de cette section. Continuer ?')) {
                        typeSelect.value = section.type || 'text';
                        return;
                    }
                    sections[sectionIndex] = createDefaultSection(typeSelect.value);
                    sync();
                    render();
                });
                actions.append(typeSelect);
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
                header.append(actions);
                card.append(header, renderFieldGroup(section, sectionIndex, sections, sync, render));
                list.append(card);
            });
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
        ui.append(toolbar, list);
        fallback.hidden = true;
        ui.hidden = false;
        root.dataset.sectionEditorMounted = 'true';
        root.closest('form')?.addEventListener('submit', event => {
            const invalidJson = ui.querySelector('[data-section-editor-invalid]');
            if (invalidJson) {
                event.preventDefault();
                invalidJson.focus();
            }
        });
        render();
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
