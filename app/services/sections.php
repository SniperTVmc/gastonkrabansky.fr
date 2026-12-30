<?php

/**
 * Validation côté serveur des « sections » éditées avec assets/js/admin-section-editor.js.
 * Partagé par toutes les pages d'édition (veilles, projets, expériences…).
 */

function adminSectionsToJson($sections): string
{
    $json = json_encode(
        is_array($sections) ? $sections : [],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    return $json !== false ? $json : '[]';
}

/**
 * Valide une section décodée (objet stdClass). Retourne un message d'erreur, ou '' si elle est valide.
 */
function adminValidateSection($section): string
{
    if (!($section instanceof stdClass)) {
        return 'Chaque section doit être un objet JSON.';
    }

    $type = $section->type ?? 'text';
    if (!is_string($type)) {
        return 'Le type de chaque section doit être un texte.';
    }
    if (property_exists($section, 'title') && !is_string($section->title)) {
        return 'Le titre de chaque section doit être un texte.';
    }
    if (property_exists($section, 'disabled') && !is_bool($section->disabled)) {
        return 'Le champ « disabled » d’une section doit valoir true ou false.';
    }
    if ($type === 'text' && property_exists($section, 'description') && !is_string($section->description)) {
        return 'La description des sections de type « text » doit être un texte.';
    }

    if ($type === 'list') {
        if (property_exists($section, 'description') && !is_string($section->description)) {
            return 'L’introduction des sections de type « list » doit être un texte.';
        }
        if (property_exists($section, 'elements') && !is_array($section->elements)) {
            return 'Les éléments des sections de type « list » doivent être un tableau.';
        }
        foreach ($section->elements ?? [] as $element) {
            if (!is_string($element)) {
                return 'Chaque élément de liste doit être un texte.';
            }
        }
    } elseif ($type === 'document') {
        foreach (['description', 'path'] as $field) {
            if (property_exists($section, $field) && !is_string($section->{$field})) {
                return 'Les champs des sections de type « document » doivent être des textes.';
            }
        }
    } elseif ($type === 'block' && property_exists($section, 'block')) {
        if (!($section->block instanceof stdClass)) {
            return 'Le contenu d’une section de type « block » doit être un objet JSON.';
        }
        foreach (['title', 'description'] as $field) {
            if (property_exists($section->block, $field) && !is_string($section->block->{$field})) {
                return 'Les champs du bloc doivent être des textes.';
            }
        }
        if (property_exists($section->block, 'link')) {
            if (!($section->block->link instanceof stdClass)) {
                return 'Le lien du bloc doit être un objet JSON.';
            }
            foreach (['url', 'label'] as $field) {
                if (property_exists($section->block->link, $field) && !is_string($section->block->link->{$field})) {
                    return 'Les champs du lien doivent être des textes.';
                }
            }
        }
    }

    return '';
}

/**
 * Décode et valide le JSON des sections envoyé par le formulaire.
 *
 * @return array{0: ?array, 1: string} [sections, message d'erreur]
 */
function adminParseSections(string $json): array
{
    $sections = json_decode($json);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [null, 'Le JSON des sections est invalide.'];
    }
    if (!is_array($sections)) {
        return [null, 'Les sections doivent être un tableau JSON (commençant par [ et se terminant par ]).'];
    }

    foreach ($sections as $section) {
        $error = adminValidateSection($section);
        if ($error !== '') {
            return [null, $error];
        }
    }

    return [$sections, ''];
}
