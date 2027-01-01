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

function campaignChannelGroups(): array
{
    return [
        'social' => [
     'label' => 'Réseaux sociaux',
     'icon' => 'fa-share-nodes',
     'hint' => 'Publications, stories, bio de profil… Le média sera « social » : tous ces canaux sont comparables entre eux dans les statistiques.',
     'channels' => [
         'linkedin' => ['LinkedIn', 'linkedin', 'social', 'Publication LinkedIn'],
  'instagram' => ['Instagram', 'instagram', 'social', 'Publication Instagram'],
  'facebook' => ['Facebook', 'facebook', 'social', 'Publication Facebook'],
  'x' => ['X (Twitter)', 'x', 'social', 'Publication X'],
  'tiktok' => ['TikTok', 'tiktok', 'social', 'Vidéo TikTok'],
  'youtube' => ['YouTube', 'youtube', 'social', 'Vidéo YouTube'],
  'discord' => ['Discord', 'discord', 'social', 'Message Discord'],
  'reddit' => ['Reddit', 'reddit', 'social', 'Publication Reddit'],
  'social-other' => ['Autre réseau', '', 'social', ''],
     ],
        ],
 'pro' => [
     'label' => 'Plateformes pro & dev',
     'icon' => 'fa-briefcase',
     'hint' => 'Liens placés sur un profil ou une page externe (portfolio, dépôt de code, plateforme d’emploi). Le média sera « referral » (site référent).',
     'channels' => [
         'github' => ['GitHub', 'github', 'referral', 'Profil GitHub'],
  'gitlab' => ['GitLab', 'gitlab', 'referral', 'Profil GitLab'],
  'wttj' => ['Welcome to the Jungle', 'welcometothejungle', 'referral', 'Profil Welcome to the Jungle'],
  'indeed' => ['Indeed', 'indeed', 'referral', 'Profil Indeed'],
  'malt' => ['Malt', 'malt', 'referral', 'Profil Malt'],
  'ecole' => ['Site de l’école', 'ecole', 'referral', 'Lien site de l’école'],
  'pro-other' => ['Autre site', '', 'referral', ''],
     ],
        ],
 'direct' => [
     'label' => 'Candidatures & messages',
     'icon' => 'fa-envelope-open-text',
     'hint' => 'Liens envoyés directement à une personne : e-mail, CV, lettre, messagerie. Utile pour savoir si un recruteur a vraiment ouvert votre lien.',
     'channels' => [
  'email' => ['E-mail', 'email', 'email', 'Envoi par e-mail'],
  'signature' => ['Signature e-mail', 'signature', 'email', 'Signature e-mail'],
  'cv-pdf' => ['CV (PDF)', 'cv', 'document', 'Lien dans le CV'],
  'lettre' => ['Lettre de motivation', 'lettre', 'document', 'Lettre de motivation'],
  'candidature' => ['Candidature / stage', 'candidature', 'referral', 'Candidature'],
  'messagerie' => ['WhatsApp / SMS', 'messagerie', 'message', 'Message privé'],
     ],
 ],
        'offline' => [
     'label' => 'Imprimés & hors ligne',
     'icon' => 'fa-qrcode',
     'hint' => 'Supports physiques, en général avec le QR code : les scans sont comptés à part des clics sur le lien.',
     'channels' => [
         'carte-visite' => ['Carte de visite', 'carte-visite', 'print', 'Carte de visite'],
  'affiche' => ['Affiche / flyer', 'affiche', 'print', 'Affiche'],
  'evenement' => ['Salon / événement', 'evenement', 'offline', 'Salon'],
  'soutenance' => ['Soutenance / oral', 'soutenance', 'offline', 'Soutenance'],
  'qr' => ['QR code (autre)', 'qr', 'print', 'QR code'],
     ],
        ],
    ];
}

function campaignFindChannel(string $source, string $medium): ?array
{
    if ($source === '' && $medium === '') {
        return null;
    }
    $fallback = null;
    foreach (campaignChannelGroups() as $groupKey => $group) {
 foreach ($group['channels'] as $channelKey => [, $channelSource, $channelMedium]) {
     if ($channelSource !== '' && $channelSource === $source && $channelMedium === $medium) {
  return [$groupKey, $channelKey];
     }
     if ($channelSource === '' && $channelMedium === $medium && $fallback === null) {
         $fallback = [$groupKey, $channelKey];
     }
        }
    }
    return $fallback;
}

function campaignUniqueSlug(string $base): string
{
    $base = campaignSlugify($base) ?: 'campagne';
    $base = mb_substr($base, 0, 72);
    $stmt = analyticsDb()->prepare('SELECT COUNT(*) FROM analytics_campaigns WHERE slug = :v OR utm_campaign = :v2');
    for ($i = 1; $i < 200; $i++) {
 $candidate = $i === 1 ? $base : $base . '-' . $i;
        if (in_array($candidate, ['api', 'admin', 'go'], true)) {
     continue;
        }
        $stmt->execute(['v' => $candidate, 'v2' => $candidate]);
        if ((int) $stmt->fetchColumn() === 0) {
     return $candidate;
        }
    }
    return $base . '-' . bin2hex(random_bytes(2));
}

function campaignDuplicateForm(array $campaign): array
{
    $slug = campaignUniqueSlug(preg_replace('/-copie(-\d+)?$/', '', (string) $campaign['slug']) . '-copie');
    return [
        'name' => mb_substr(trim((string) $campaign['name']) . ' (copie)', 0, 120),
 'slug' => $slug,
        'target_url' => (string) $campaign['target_url'],
        'utm_source' => (string) $campaign['utm_source'],
        'utm_medium' => (string) $campaign['utm_medium'],
 'utm_campaign' => $slug,
        'utm_term' => (string) ($campaign['utm_term'] ?? ''),
 'utm_content' => (string) ($campaign['utm_content'] ?? ''),
        'status' => 'draft',
 'starts_on' => '',
        'ends_on' => '',
 'goal_metric' => (string) ($campaign['goal_metric'] ?? ''),
        'goal_target' => (string) ($campaign['goal_target'] ?? ''),
 'notes' => (string) ($campaign['notes'] ?? ''),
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
