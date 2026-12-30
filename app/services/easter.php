<?php

function easterDirectory(): string
{
    return __DIR__ . '/../../content/easter/';
}

function easterDefaultSettings(): array
{
    return [
        'enabled' => true,
        'hero_firefly' => true,
        'scroll_trail' => true,
        'console_message' => true,
        'sound' => true,
 'volume' => 60,
        'ambient_fireflies' => true,
 'parallax' => true,
    ];
}

function easterBooleanSettings(): array
{
    return array_values(array_filter(
 array_keys(easterDefaultSettings()),
        static fn(string $key): bool => $key !== 'volume'
    ));
}

function easterNormalizeSettings($input): array
{
    $defaults = easterDefaultSettings();
    $input = is_array($input) ? $input : [];
    $settings = [];

    foreach (easterBooleanSettings() as $key) {
        $settings[$key] = array_key_exists($key, $input)
     ? filter_var($input[$key], FILTER_VALIDATE_BOOLEAN)
     : $defaults[$key];
    }

    $volume = $input['volume'] ?? $defaults['volume'];
    $settings['volume'] = max(0, min(100, (int) (is_numeric($volume) ? $volume : $defaults['volume'])));

    return $settings;
}

function easterSettings(bool $refresh = false): array
{
    static $settings = null;
    if ($settings !== null && !$refresh) {
 return $settings;
    }

    $file = easterDirectory() . 'settings.json';
    $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    $settings = easterNormalizeSettings($data);
    $settings['updated_at'] = is_array($data) ? (string) ($data['updated_at'] ?? '') : '';

    return $settings;
}

function easterEnabled(string $feature = ''): bool
{
    $settings = easterSettings();
    if (!$settings['enabled']) {
        return false;
    }

    return $feature === '' || !empty($settings[$feature]);
}

function easterSaveSettings(array $input): bool
{
    $settings = easterNormalizeSettings($input);
    $settings['updated_at'] = date('c');

    $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }

    return file_put_contents(easterDirectory() . 'settings.json', $json . PHP_EOL, LOCK_EX) !== false;
}

function easterPageTypes(): array
{
    return [
        'entry' => 'Page de texte',
 'center' => 'Texte centré',
        'list' => 'Liste à cocher',
        'tattoo' => 'Page avec le tatouage',
        'empty' => 'Page vide',
    ];
}

function easterMaxPages(): int
{
    return 60;
}

function easterText($value, int $max): string
{
    if (!is_scalar($value)) {
        return '';
    }

    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $value) ?? '';
    return mb_substr(trim($text), 0, $max);
}

function easterLines($value, bool $keepEmpty, int $maxLines, int $maxLength): array
{
    if (is_string($value)) {
 $value = preg_split('/\R/u', $value) ?: [];
    }
    if (!is_array($value)) {
 return [];
    }

    $lines = [];
    foreach ($value as $line) {
        $line = easterText($line, $maxLength);
        if ($line === '' && !$keepEmpty) {
     continue;
        }
        $lines[] = $line;
    }

    while ($lines && end($lines) === '') {
        array_pop($lines);
    }
    while ($lines && $lines[0] === '') {
        array_shift($lines);
    }

    return array_slice($lines, 0, $maxLines);
}

function easterNormalizePage($input): array
{
    $input = is_array($input) ? $input : [];
    $type = (string) ($input['type'] ?? 'entry');
    if (!array_key_exists($type, easterPageTypes())) {
        $type = 'entry';
    }

    $page = ['type' => $type];
    if ($type === 'empty') {
        return $page;
    }

    foreach (['date' => 60, 'title' => 80] as $field => $max) {
        $value = easterText($input[$field] ?? '', $max);
        if ($value !== '') {
     $page[$field] = $value;
 }
    }

    $body = easterLines($input['body'] ?? [], true, 30, 600);
    if ($body) {
        $page['body'] = $body;
    }

    if ($type === 'list') {
        $list = easterLines($input['list'] ?? [], false, 20, 200);
        if ($list) {
     $page['list'] = $list;
        }
    }

    $note = easterText($input['note'] ?? '', 200);
    if ($note !== '') {
        $page['note'] = $note;
    }

    return $page;
}

function easterNormalizeJournal($input): array
{
    $input = is_array($input) ? $input : [];
    $title = easterText($input['title'] ?? '', 60);

    $pages = [];
    $rawPages = is_array($input['pages'] ?? null) ? array_values($input['pages']) : [];
    foreach (array_slice($rawPages, 0, easterMaxPages()) as $rawPage) {
 if (is_array($rawPage)) {
     $pages[] = easterNormalizePage($rawPage);
 }
    }

    return [
        'title' => $title !== '' ? $title : 'Journal de survie',
        'pages' => $pages,
    ];
}

function easterLoadJournal(): array
{
    $file = easterDirectory() . 'journal.json';
    $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    $journal = easterNormalizeJournal($data);
    $journal['updated_at'] = is_array($data) ? (string) ($data['updated_at'] ?? '') : '';

    return $journal;
}

function easterSaveJournal(array $input): bool
{
    $journal = easterNormalizeJournal($input);
    $journal['updated_at'] = date('c');

    $json = json_encode($journal, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
 return false;
    }

    return file_put_contents(easterDirectory() . 'journal.json', $json . PHP_EOL, LOCK_EX) !== false;
}
