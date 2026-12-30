<?php

/**
 * Rendu partagé du contenu produit par l'éditeur de sections de l'administration
 * (projets, expériences, veilles…).
 */

/**
 * Convertit la mise en forme en ligne proposée par l'éditeur :
 * [texte](https://url), ***gras italique***, **gras**, *italique*, ~~barré~~ et <u>souligné</u>.
 *
 * Avec $allowHtml, le texte situé hors des marqueurs est conservé tel quel : le HTML de confiance
 * (<a>, <i>…) stocké dans les anciens fichiers JSON continue de fonctionner. Sinon, il est échappé.
 */
function renderInlineMarkdown(string $text, bool $allowHtml = false): string
{
    $plain = static fn(string $value): string => $allowHtml ? $value : htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    $pattern = '/(\[[^\]]+\]\(https?:\/\/[^\s)]+\)|\*\*\*[^*\n]+\*\*\*|\*\*[^*\n]+\*\*|~~[^~\n]+~~|<u>[^<\n]+<\/u>|\*[^*\n]+\*)/i';
    $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) {
        return $plain($text);
    }

    $formatted = '';
    foreach ($parts as $part) {
        if (preg_match('/^\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)$/i', $part, $matches)) {
            $url = htmlspecialchars($matches[2], ENT_QUOTES, 'UTF-8');
            $formatted .= '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">'
                . renderInlineMarkdown($matches[1], $allowHtml) . '</a>';
        } elseif (preg_match('/^\*\*\*([^*\n]+)\*\*\*$/', $part, $matches)) {
            $formatted .= '<strong><em>' . renderInlineMarkdown($matches[1], $allowHtml) . '</em></strong>';
        } elseif (preg_match('/^\*\*([^*\n]+)\*\*$/', $part, $matches)) {
            $formatted .= '<strong>' . renderInlineMarkdown($matches[1], $allowHtml) . '</strong>';
        } elseif (preg_match('/^~~([^~\n]+)~~$/', $part, $matches)) {
            $formatted .= '<del>' . renderInlineMarkdown($matches[1], $allowHtml) . '</del>';
        } elseif (preg_match('/^<u>([^<\n]+)<\/u>$/i', $part, $matches)) {
            $formatted .= '<u>' . renderInlineMarkdown($matches[1], $allowHtml) . '</u>';
        } elseif (preg_match('/^\*([^*\n]+)\*$/', $part, $matches)) {
            $formatted .= '<em>' . renderInlineMarkdown($matches[1], $allowHtml) . '</em>';
        } else {
            $formatted .= $plain($part);
        }
    }

    return $formatted;
}

/**
 * Génère le HTML public d'une liste de sections (types : text, list, block, document).
 * Utilisé par les projets et les expériences : un seul rendu pour un seul éditeur.
 */
function renderSectionsHtml(array $sections): string
{
    $text = static fn($value): string => is_string($value) ? $value : '';
    $inline = static fn($value): string => renderInlineMarkdown($text($value), true);
    $html = '';

    foreach ($sections as $section) {
        if (!is_array($section)) {
            continue;
        }

        if (isSectionDisabled($section)) {
            continue;
        }

        $type = $text($section['type'] ?? 'text') ?: 'text';
        $title = $text($section['title'] ?? '');
        $description = $text($section['description'] ?? '');

        if ($type === 'text') {
            if ($title !== '') {
                $html .= '        <h2>' . $inline($title) . '</h2>' . "\n";
            }
            if ($description !== '') {
                $html .= '        <p>' . $inline($description) . '</p>' . "\n\n";
            }
        } elseif ($type === 'list') {
            if ($title !== '') {
                $html .= '        <h2>' . $inline($title) . '</h2>' . "\n";
            }
            if ($description !== '') {
                $html .= '        <p>' . $inline($description) . '</p>' . "\n";
            }
            if (!empty($section['elements']) && is_array($section['elements'])) {
                $html .= '        <ul>' . "\n";
                foreach ($section['elements'] as $element) {
                    $html .= '            <li>' . renderInlineMarkdown($text($element)) . '</li>' . "\n";
                }
                $html .= '        </ul>' . "\n\n";
            }
        } elseif ($type === 'block') {
            $block = is_array($section['block'] ?? null) ? $section['block'] : [];
            $html .= '        <div class="info-block">' . "\n";
            if (!empty($block['title'])) {
                $html .= '            <h3>' . $inline($block['title']) . '</h3>' . "\n";
            }
            if (!empty($block['description'])) {
                $html .= '            <p style="margin-bottom:15px;">' . $inline($block['description']) . '</p>' . "\n";
            }
            if (is_array($block['link'] ?? null) && !empty($block['link']['url'])) {
                $url = htmlspecialchars($text($block['link']['url']), ENT_QUOTES, 'UTF-8');
                $html .= '            <a href="' . $url . '" class="btn btn-fill">' . $inline($block['link']['label'] ?? '') . '</a>' . "\n";
            }
            $html .= '        </div>' . "\n\n";
        } elseif ($type === 'document') {
            $html .= '        <div class="info-block">' . "\n";
            if ($title !== '') {
                $html .= '            <h3>' . $inline($title) . '</h3>' . "\n";
            }
            if ($description !== '') {
                $html .= '            <p style="margin-bottom:15px;">' . $inline($description) . '</p>' . "\n";
            }
            if (!empty($section['path']) && is_string($section['path'])) {
                $path = htmlspecialchars($section['path'], ENT_QUOTES, 'UTF-8');
                $html .= '            <a href="' . $path . '" class="btn btn-fill" target="_blank"><i class="fas fa-download"></i> Télécharger le document</a>' . "\n";
            }
            $html .= '        </div>' . "\n\n";
        }
    }

    return $html;
}

/** Une section peut être masquée (champ « disabled » à true) sans être supprimée. */
function isSectionDisabled($section): bool
{
    return is_array($section) && ($section['disabled'] ?? false) === true;
}
