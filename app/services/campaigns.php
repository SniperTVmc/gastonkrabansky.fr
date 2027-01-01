<?php

function campaignStatuses(): array
{
    return (array) analyticsConfig('campaign_statuses');
}

function campaignSlugify(string $value): string
{
    $value = strtolower(trim($value));
    $transliterated = function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) : false;
    $value = is_string($transliterated) ? $transliterated : $value;
    $value = (string) preg_replace('/[^a-z0-9]+/', '-', $value);
    return trim(mb_substr(trim($value, '-'), 0, 80), '-');
}

function campaignChannelPresets(): array
{
    return [
        'linkedin' => ['LinkedIn', 'linkedin', 'social'],
 'github' => ['GitHub', 'github', 'referral'],
 'cv-pdf' => ['CV (PDF)', 'cv', 'document'],
        'email' => ['E-mail', 'email', 'email'],
        'qr' => ['QR code (carte, affiche)', 'qr', 'print'],
        'candidature' => ['Candidature / stage', 'candidature', 'referral'],
    ];
}

function campaignAppendUtm(string $target, array $utm): string
{
    $fragment = '';
    if (($pos = strpos($target, '#')) !== false) {
        $fragment = substr($target, $pos);
        $target = substr($target, 0, $pos);
    }
    $query = '';
    if (($pos = strpos($target, '?')) !== false) {
        $query = substr($target, $pos + 1);
        $target = substr($target, 0, $pos);
    }
    parse_str($query, $existing);
    foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $key) {
 if (!empty($utm[$key])) {
     $existing[$key] = $utm[$key];
 }
    }
    return $target . ($existing ? '?' . http_build_query($existing, '', '&', PHP_QUERY_RFC3986) : '') . $fragment;
}

function campaignUtmParams(array $campaign): array
{
    return [
        'utm_source' => $campaign['utm_source'],
 'utm_medium' => $campaign['utm_medium'],
 'utm_campaign' => $campaign['utm_campaign'],
        'utm_term' => $campaign['utm_term'] ?? '',
        'utm_content' => $campaign['utm_content'] ?? '',
    ];
}

function campaignTrackedUrl(array $campaign): string
{
    $target = (string) $campaign['target_url'];
    $url = campaignAppendUtm($target, campaignUtmParams($campaign));
    if ($url !== '' && $url[0] === '/') {
        return analyticsBaseUrl() . $url;
    }
    return $url;
}

function campaignShortUrl(array $campaign, string $channel = 'link'): string
{
    return analyticsBaseUrl() . '/go/' . rawurlencode((string) $campaign['slug']) . ($channel === 'qr' ? '?via=qr' : '');
}

function campaignNormalizeTarget(string $value): ?string
{
    $value = trim($value);
    if ($value === '' || strlen($value) > 512 || preg_match('/[\x00-\x20\x7f\\\\]/', $value)) {
 return null;
    }
    if ($value[0] === '/') {
        return str_starts_with($value, '//') ? null : $value;
    }
    $parts = parse_url($value);
    if (!$parts || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) || empty($parts['host']) || isset($parts['user'])) {
        return null;
    }
    return in_array(strtolower($parts['host']), analyticsAllowedHosts(), true) ? $value : null;
}

function campaignNormalize(array $input, ?array $existing = null): array
{
    $errors = [];
    $statuses = campaignStatuses();
    $name = trim(mb_substr((string) ($input['name'] ?? ''), 0, 120));
    $slug = campaignSlugify((string) ($input['slug'] ?? '') ?: $name);
    $target = campaignNormalizeTarget((string) ($input['target_url'] ?? ''));
    $source = (string) analyticsCleanUtm($input['utm_source'] ?? '', 80);
    $medium = (string) analyticsCleanUtm($input['utm_medium'] ?? '', 80);
    $utmCampaign = (string) analyticsCleanUtm(($input['utm_campaign'] ?? '') ?: $slug, 120);
    $status = (string) ($input['status'] ?? 'draft');
    $starts = trim((string) ($input['starts_on'] ?? ''));
    $ends = trim((string) ($input['ends_on'] ?? ''));
    $goalMetric = (string) ($input['goal_metric'] ?? '');
    $goalTarget = (int) ($input['goal_target'] ?? 0);

    if ($name === '') {
 $errors[] = 'Le nom de la campagne est obligatoire.';
    }
    if ($slug === '') {
        $errors[] = 'Le slug est invalide (lettres, chiffres et tirets).';
    }
    if ($target === null) {
        $errors[] = 'La destination doit être un chemin du site (ex. /cv) ou une URL de ce domaine.';
    }
    if ($source === '' || $medium === '') {
        $errors[] = 'Les paramètres utm_source et utm_medium sont obligatoires.';
    }
    if ($utmCampaign === '') {
 $errors[] = 'Le paramètre utm_campaign est obligatoire.';
    }
    if (!isset($statuses[$status])) {
        $errors[] = 'Statut invalide.';
    }
    foreach (['starts_on' => $starts, 'ends_on' => $ends] as $field => $date) {
        if ($date !== '' && !DateTimeImmutable::createFromFormat('!Y-m-d', $date)) {
     $errors[] = 'Date invalide (' . ($field === 'starts_on' ? 'début' : 'fin') . ').';
        }
    }
    if ($starts !== '' && $ends !== '' && $ends < $starts) {
 $errors[] = 'La date de fin doit être postérieure à la date de début.';
    }
    $goals = (array) analyticsConfig('goal_metrics');
    if ($goalMetric !== '' && !isset($goals[$goalMetric])) {
        $errors[] = 'Objectif invalide.';
    }

    $data = [
 'name' => $name,
        'slug' => $slug,
        'target_url' => (string) $target,
        'utm_source' => $source,
        'utm_medium' => $medium,
        'utm_campaign' => $utmCampaign,
 'utm_term' => analyticsCleanUtm($input['utm_term'] ?? '', 120),
        'utm_content' => analyticsCleanUtm($input['utm_content'] ?? '', 120),
        'status' => $status,
 'starts_on' => $starts !== '' ? $starts : null,
        'ends_on' => $ends !== '' ? $ends : null,
        'goal_metric' => $goalMetric !== '' && $goalTarget > 0 ? $goalMetric : null,
        'goal_target' => $goalMetric !== '' && $goalTarget > 0 ? min($goalTarget, 10000000) : null,
        'notes' => trim(mb_substr((string) ($input['notes'] ?? ''), 0, 500)) ?: null,
    ];

    if (!$errors) {
 $pdo = analyticsDb();
        $id = (int) ($existing['id'] ?? 0);
 foreach (['slug' => 'Ce slug', 'utm_campaign' => 'Ce nom de campagne UTM'] as $column => $label) {
     $stmt = $pdo->prepare("SELECT COUNT(*) FROM analytics_campaigns WHERE $column = :v AND id <> :id");
     $stmt->execute(['v' => $data[$column], 'id' => $id]);
     if ((int) $stmt->fetchColumn() > 0) {
  $errors[] = $label . ' est déjà utilisé par une autre campagne.';
     }
        }
        if (in_array($data['slug'], ['api', 'admin', 'go'], true)) {
     $errors[] = 'Ce slug est réservé.';
        }
    }
    return [$data, $errors];
}

function campaignLoadAll(): array
{
    return analyticsQueryAll('SELECT * FROM analytics_campaigns ORDER BY FIELD(status, \'active\', \'paused\', \'draft\', \'archived\'), created_at DESC, id DESC');
}

function campaignLoad(int $id): ?array
{
    $rows = analyticsQueryAll('SELECT * FROM analytics_campaigns WHERE id = :id', ['id' => $id]);
    return $rows[0] ?? null;
}

function campaignLoadBySlug(string $slug): ?array
{
    $rows = analyticsQueryAll('SELECT * FROM analytics_campaigns WHERE slug = :s', ['s' => $slug]);
    return $rows[0] ?? null;
}

function campaignSave(array $data, ?int $id = null): int
{
    $pdo = analyticsDb();
    $now = date('Y-m-d H:i:s');
    if ($id === null) {
        $names = array_merge(array_keys($data), ['created_at', 'updated_at']);
        $stmt = $pdo->prepare('INSERT INTO analytics_campaigns (' . implode(', ', $names) . ') VALUES (:' . implode(', :', $names) . ')');
        $stmt->execute($data + ['created_at' => $now, 'updated_at' => $now]);
 analyticsCacheClear();
        return (int) $pdo->lastInsertId();
    }

    $assignments = array_map(static fn(string $column): string => "$column = :$column", array_keys($data));
    $stmt = $pdo->prepare('UPDATE analytics_campaigns SET ' . implode(', ', $assignments) . ', updated_at = :updated_at WHERE id = :id');
    $stmt->execute($data + ['updated_at' => $now, 'id' => $id]);
    analyticsCacheClear();
    return $id;
}

function campaignDelete(int $id): void
{
    $pdo = analyticsDb();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM analytics_campaign_clicks WHERE campaign_id = :id')->execute(['id' => $id]);
 foreach (['analytics_sessions', 'analytics_daily_sessions', 'analytics_daily_pages', 'analytics_daily_events'] as $table) {
     $pdo->prepare("UPDATE $table SET campaign_id = 0 WHERE campaign_id = :id")->execute(['id' => $id]);
        }
 $pdo->prepare('DELETE FROM analytics_campaigns WHERE id = :id')->execute(['id' => $id]);
 $pdo->commit();
        analyticsCacheClear();
    } catch (Throwable $exception) {
 if ($pdo->inTransaction()) {
     $pdo->rollBack();
        }
        throw $exception;
    }
}

function campaignIsLive(array $campaign, ?string $today = null): bool
{
    $today ??= date('Y-m-d');
    return $campaign['status'] === 'active'
        && ($campaign['starts_on'] === null || $campaign['starts_on'] <= $today)
        && ($campaign['ends_on'] === null || $campaign['ends_on'] >= $today);
}

function campaignStatusLabel(array $campaign): array
{
    $today = date('Y-m-d');
    if ($campaign['status'] === 'active' && $campaign['starts_on'] !== null && $campaign['starts_on'] > $today) {
 return ['Planifiée', 'is-scheduled'];
    }
    if ($campaign['status'] === 'active' && $campaign['ends_on'] !== null && $campaign['ends_on'] < $today) {
        return ['Terminée', 'is-off'];
    }
    return match ($campaign['status']) {
        'active' => ['Active', 'is-read'],
        'paused' => ['En pause', 'is-scheduled'],
        'archived' => ['Archivée', 'is-off'],
        default => ['Brouillon', 'is-draft'],
    };
}

function campaignRecordClick(PDO $pdo, array $campaign, string $channel, array $client, ?string $referrerHost): void
{
    $geo = analyticsGeoLookup($client['ip']);
    $pdo->prepare(
 'INSERT INTO analytics_campaign_clicks (campaign_id, clicked_at, click_date, channel, device_type, country, referrer_host, visitor_hash)
  VALUES (:c, :at, :d, :ch, :dev, :co, :ref, :v)'
    )->execute([
        'c' => (int) $campaign['id'],
        'at' => date('Y-m-d H:i:s'),
        'd' => date('Y-m-d'),
 'ch' => $channel === 'qr' ? 'qr' : 'link',
        'dev' => $client['ua_info']['device_type'],
 'co' => $geo['country'],
 'ref' => $referrerHost,
        'v' => $client['visitor'],
    ]);
}
