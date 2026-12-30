<?php

/**
 * Stockage JSON du Portfolio (projets et expériences) pour l'administration.
 * Les fonctions adminContent* sont génériques et réutilisables pour tout dossier de fiches JSON.
 */

/* ---------------------------------------------------------------------------
   Briques génériques
   ------------------------------------------------------------------------ */

function adminContentIsValidId(string $id): bool
{
    return (bool) preg_match('/^[a-z0-9][a-z0-9-]*$/', $id);
}

function adminContentReadDirectory(string $directory): array
{
    $items = [];
    foreach (glob($directory . '*.json') ?: [] as $file) {
        $data = json_decode((string) file_get_contents($file), true);
        if (is_array($data)) {
            $items[] = $data;
        }
    }

    return $items;
}

function adminContentReadFile(string $directory, string $id): ?array
{
    if (!adminContentIsValidId($id)) {
        return null;
    }

    $file = $directory . $id . '.json';
    if (!is_file($file)) {
        return null;
    }

    $data = json_decode((string) file_get_contents($file), true);
    return is_array($data) ? $data : null;
}

function adminContentWriteFile(string $directory, string $id, array $data): bool
{
    if (!adminContentIsValidId($id)) {
        return false;
    }

    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }

    return file_put_contents($directory . $id . '.json', $json . PHP_EOL, LOCK_EX) !== false;
}

function adminContentDeleteFile(string $directory, string $id): bool
{
    if (!adminContentIsValidId($id)) {
        return false;
    }

    $file = $directory . $id . '.json';
    return is_file($file) && unlink($file);
}

function adminSortByRankDesc(array $items): array
{
    usort($items, static fn(array $a, array $b): int => ($b['rank'] ?? 0) <=> ($a['rank'] ?? 0));
    return $items;
}

/** Découpe une saisie en liste de libellés (un par ligne, et séparés par des virgules si demandé). */
function adminParseTagList(string $value, bool $splitOnComma = false): array
{
    $tags = [];
    $pattern = $splitOnComma ? '/[\r\n,]+/' : '/\r\n|\r|\n/';
    foreach (preg_split($pattern, $value) ?: [] as $tag) {
        $tag = trim($tag);
        if ($tag !== '') {
            $tags[] = $tag;
        }
    }

    return array_values(array_unique($tags));
}

function adminIsList(array $value): bool
{
    return $value === [] || array_keys($value) === range(0, count($value) - 1);
}

/* ---------------------------------------------------------------------------
   Projets
   ------------------------------------------------------------------------ */

function adminProjetDirectory(): string
{
    return __DIR__ . '/../../content/projets/';
}

function adminLoadProjets(): array
{
    return adminSortByRankDesc(adminContentReadDirectory(adminProjetDirectory()));
}

function adminLoadProjet(string $id): ?array
{
    return adminContentReadFile(adminProjetDirectory(), $id);
}

function adminSaveProjet(string $id, array $data): bool
{
    return adminContentWriteFile(adminProjetDirectory(), $id, $data);
}

function adminDeleteProjet(string $id): bool
{
    return adminContentDeleteFile(adminProjetDirectory(), $id);
}

/**
 * Décode et valide le JSON des boutons d'un projet.
 *
 * @return array{0: ?array, 1: string} [liens, message d'erreur]
 */
function adminParseProjetLinks(string $json): array
{
    if (trim($json) === '') {
        return [[], ''];
    }

    $links = json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($links) || !adminIsList($links)) {
        return [null, 'Les liens doivent former un tableau JSON valide (commençant par [ et se terminant par ]).'];
    }

    foreach ($links as $link) {
        if (!is_array($link) || ($link !== [] && adminIsList($link))) {
            return [null, 'Chaque lien doit être un objet JSON.'];
        }
        foreach (['url', 'label'] as $field) {
            if (!isset($link[$field]) || !is_string($link[$field]) || trim($link[$field]) === '') {
                return [null, 'Chaque lien doit avoir une « url » et un « label » (textes non vides).'];
            }
        }
        if (isset($link['class']) && !is_string($link['class'])) {
            return [null, 'Le champ « class » d’un lien doit être un texte.'];
        }
        foreach (['external', 'disabled'] as $field) {
            if (isset($link[$field]) && !is_bool($link[$field])) {
                return [null, 'Les champs « external » et « disabled » d’un lien doivent valoir true ou false.'];
            }
        }
        if (!preg_match('#^(\#|/|https?://|mailto:)#i', $link['url'])) {
            return [null, 'L’URL d’un lien doit commencer par /, #, http://, https:// ou mailto:.'];
        }
    }

    return [$links, ''];
}

/* ---------------------------------------------------------------------------
   Expériences (deux dossiers : professionnelles « work » et scolaires « school »)
   ------------------------------------------------------------------------ */

function adminExperienceCategories(): array
{
    return ['work' => 'Professionnelle', 'school' => 'Scolaire'];
}

function adminExperienceDirectory(string $category): string
{
    return __DIR__ . '/../../content/experiences/' . ($category === 'work' ? 'work' : 'school') . '/';
}

/** Toutes les expériences : professionnelles d'abord, puis scolaires, chacune triée par rang décroissant. */
function adminLoadExperiences(): array
{
    $items = [];
    foreach (array_keys(adminExperienceCategories()) as $category) {
        $categoryItems = adminSortByRankDesc(adminContentReadDirectory(adminExperienceDirectory($category)));
        foreach ($categoryItems as $item) {
            $item['category'] = $category;
            $items[] = $item;
        }
    }

    return $items;
}

function adminLoadExperience(string $id): ?array
{
    foreach (array_keys(adminExperienceCategories()) as $category) {
        $item = adminContentReadFile(adminExperienceDirectory($category), $id);
        if ($item !== null) {
            $item['category'] = $category;
            return $item;
        }
    }

    return null;
}

/**
 * Enregistre une expérience. Si la catégorie change, le fichier est déplacé vers le bon dossier.
 */
function adminSaveExperience(string $id, string $category, array $data, ?string $previousCategory = null): bool
{
    if (!isset(adminExperienceCategories()[$category])) {
        return false;
    }

    $data['category'] = $category;
    if (!adminContentWriteFile(adminExperienceDirectory($category), $id, $data)) {
        return false;
    }
    if ($previousCategory !== null && $previousCategory !== $category) {
        adminContentDeleteFile(adminExperienceDirectory($previousCategory), $id);
    }

    return true;
}

function adminDeleteExperience(string $id): bool
{
    $item = adminLoadExperience($id);
    return $item !== null && adminContentDeleteFile(adminExperienceDirectory((string) $item['category']), $id);
}
