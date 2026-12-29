<?php

function adminVeilleDirectory(): string
{
    return __DIR__ . '/../../content/bts-sio/veilles/';
}

function adminVeilleIsValidId(string $id): bool
{
    return (bool) preg_match('/^[a-z0-9][a-z0-9-]*$/', $id);
}

function adminLoadVeilles(): array
{
    $items = [];
    foreach (glob(adminVeilleDirectory() . '*.json') ?: [] as $file) {
        $data = json_decode((string) file_get_contents($file), true);
        if (is_array($data)) {
            $items[] = $data;
        }
    }

    usort($items, static fn(array $a, array $b): int => ($b['rank'] ?? 0) <=> ($a['rank'] ?? 0));
    return $items;
}

function adminLoadVeille(string $id): ?array
{
    if (!adminVeilleIsValidId($id)) {
        return null;
    }

    $file = adminVeilleDirectory() . $id . '.json';
    if (!is_file($file)) {
        return null;
    }

    $data = json_decode((string) file_get_contents($file), true);
    return is_array($data) ? $data : null;
}

function adminSaveVeille(string $id, array $data): bool
{
    if (!adminVeilleIsValidId($id)) {
        return false;
    }

    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }

    return file_put_contents(adminVeilleDirectory() . $id . '.json', $json . PHP_EOL, LOCK_EX) !== false;
}

function adminDeleteVeille(string $id): bool
{
    if (!adminVeilleIsValidId($id)) {
        return false;
    }

    $file = adminVeilleDirectory() . $id . '.json';
    return is_file($file) && unlink($file);
}
