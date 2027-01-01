<?php

function analyticsDevices(): array
{
    return ['desktop' => 'Ordinateur', 'mobile' => 'Mobile', 'tablet' => 'Tablette', 'tv' => 'TV'];
}

function analyticsRangeLabels(): array
{
    return ['today' => 'Aujourd’hui', '7d' => '7 jours', '30d' => '30 jours', '90d' => '90 jours', 'custom' => 'Personnalisé'];
}

function analyticsParseFilters(array $query): array
{
    $today = new DateTimeImmutable('today');
    $range = (string) ($query['range'] ?? '30d');
    if (!array_key_exists($range, analyticsRangeLabels())) {
        $range = '30d';
    }

    $to = $today;
    switch ($range) {
 case 'today':
     $from = $today;
     break;
        case '7d':
     $from = $today->modify('-6 days');
     break;
 case '90d':
     $from = $today->modify('-89 days');
     break;
        case 'custom':
     $customFrom = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($query['from'] ?? ''));
     $customTo = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($query['to'] ?? ''));
     if ($customFrom && $customTo && $customFrom <= $customTo) {
  $from = $customFrom;
  $to = min($customTo, $today);
  if ($from > $to) {
      $from = $to;
  }
  if ($from < $to->modify('-399 days')) {
      $from = $to->modify('-399 days');
  }
     } else {
  $range = '30d';
  $from = $today->modify('-29 days');
     }
     break;
        default:
     $from = $today->modify('-29 days');
    }

    $days = (int) $from->diff($to)->days + 1;
    $prevTo = $from->modify('-1 day');
    $prevFrom = $prevTo->modify('-' . ($days - 1) . ' days');

    $device = (string) ($query['device'] ?? '');
    $country = strtoupper((string) ($query['country'] ?? ''));

    return [
        'range' => $range,
        'from' => $from->format('Y-m-d'),
 'to' => $to->format('Y-m-d'),
        'prev_from' => $prevFrom->format('Y-m-d'),
 'prev_to' => $prevTo->format('Y-m-d'),
        'days' => $days,
        'compare' => ($query['compare'] ?? '1') !== '0',
        'campaign' => max(0, (int) ($query['campaign'] ?? 0)),
 'source' => (string) analyticsCleanUtm($query['source'] ?? null, 80),
 'device' => array_key_exists($device, analyticsDevices()) ? $device : '',
 'country' => preg_match('/^[A-Z]{2}$/', $country) ? $country : '',
 'page' => (string) analyticsCleanPath($query['page'] ?? null),
    ];
}

function analyticsFilterQuery(array $f, array $override = []): string
{
    $params = [
 'range' => $f['range'],
 'from' => $f['range'] === 'custom' ? $f['from'] : null,
 'to' => $f['range'] === 'custom' ? $f['to'] : null,
        'compare' => $f['compare'] ? null : '0',
 'campaign' => $f['campaign'] ?: null,
        'source' => $f['source'] ?: null,
 'device' => $f['device'] ?: null,
        'country' => $f['country'] ?: null,
        'page' => $f['page'] ?: null,
    ];
    foreach ($override as $key => $value) {
        $params[$key] = $value;
    }
    return http_build_query(array_filter($params, static fn($v): bool => $v !== null && $v !== ''));
}

function analyticsHasDimensionFilters(array $f): bool
{
    return $f['campaign'] > 0 || $f['source'] !== '' || $f['device'] !== '' || $f['country'] !== '' || $f['page'] !== '';
}

function analyticsDimClause(array $f, ?string $pathSql, array &$params, string $prefix = ''): string
{
    $sql = '';
    if ($f['campaign'] > 0) {
        $sql .= " AND {$prefix}campaign_id = :f_campaign";
        $params['f_campaign'] = $f['campaign'];
    }
    if ($f['source'] !== '') {
 $sql .= " AND {$prefix}source = :f_source";
 $params['f_source'] = $f['source'];
    }
 if ($f['device'] !== '') {
        $sql .= " AND {$prefix}device_type = :f_device";
 $params['f_device'] = $f['device'];
    }
    if ($f['country'] !== '') {
        $sql .= " AND {$prefix}country = :f_country";
        $params['f_country'] = $f['country'];
    }
    if ($f['page'] !== '' && $pathSql !== null) {
        $sql .= " AND $pathSql = :f_page";
 $params['f_page'] = $f['page'];
    }
    return $sql;
}

function analyticsQueryAll(string $sql, array $params = []): array
{
    $stmt = analyticsDb()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function analyticsDelta($current, $previous): ?float
{
    return (float) $previous > 0 ? (((float) $current - (float) $previous) / (float) $previous) * 100 : null;
}

function analyticsFormatDuration(float $seconds): string
{
    $seconds = (int) round($seconds);
    if ($seconds < 60) {
        return $seconds . ' s';
    }
    return intdiv($seconds, 60) . ' min ' . str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT) . ' s';
}

function analyticsFormatNumber($value): string
{
    return number_format((float) $value, 0, ',', "\u{202F}");
}

function analyticsFormatPercent(float $value, int $decimals = 1): string
{
    return number_format($value, $decimals, ',', ' ') . ' %';
}

function analyticsDayRange(string $from, string $to): array
{
    $days = [];
    $period = new DatePeriod(new DateTimeImmutable($from), new DateInterval('P1D'), (new DateTimeImmutable($to))->modify('+1 day'));
    foreach ($period as $day) {
        $days[] = $day->format('Y-m-d');
    }
    return $days;
}

function analyticsKpis(array $f, string $from, string $to): array
{
    $params = ['from' => $from, 'to' => $to];
    $where = analyticsDimClause($f, 'entry_path', $params);
    $row = analyticsQueryAll(
        "SELECT COALESCE(SUM(sessions),0) AS sessions, COALESCE(SUM(visitors),0) AS visitors, COALESCE(SUM(bounces),0) AS bounces,
         COALESCE(SUM(duration_s),0) AS duration, COALESCE(SUM(f_cv_dl),0) AS cv_downloads,
 COALESCE(SUM(f_contact_start),0) AS contact_started, COALESCE(SUM(f_contact_sent),0) AS contact_sent
         FROM analytics_daily_sessions WHERE day BETWEEN :from AND :to $where",
        $params
    )[0];

    $params = ['from' => $from, 'to' => $to];
    $where = analyticsDimClause($f, 'path', $params);
    $pageviews = (int) (analyticsQueryAll(
        "SELECT COALESCE(SUM(pageviews),0) AS pv FROM analytics_daily_pages WHERE day BETWEEN :from AND :to $where",
        $params
    )[0]['pv'] ?? 0);

    $events = [];
    foreach (analyticsQueryAll(
 "SELECT event_type, COALESCE(SUM(hits),0) AS hits FROM analytics_daily_events WHERE day BETWEEN :from AND :to $where GROUP BY event_type",
        $params
    ) as $eventRow) {
        $events[$eventRow['event_type']] = (int) $eventRow['hits'];
    }

    $sessions = (int) $row['sessions'];
    $visitorStats = analyticsVisitorStats($f, $from, $to);
    return [
 'sessions' => $sessions,
 'visitors' => $visitorStats['visitors'],
        'returning' => $visitorStats['returning'],
        'pageviews' => $pageviews,
 'avg_duration' => $sessions > 0 ? (int) $row['duration'] / $sessions : 0,
        'bounce_rate' => $sessions > 0 ? (int) $row['bounces'] / $sessions * 100 : 0,
        'pages_per_session' => $sessions > 0 ? $pageviews / $sessions : 0,
 'cv_downloads' => (int) $row['cv_downloads'],
 'contact_started' => (int) $row['contact_started'],
        'contact_sent' => (int) $row['contact_sent'],
        'clicks' => $events['click'] ?? 0,
        'outbound' => $events['outbound'] ?? 0,
        'not_found' => $events['not_found'] ?? 0,
    ];
}

function analyticsSeries(array $f, string $from, string $to): array
{
    $days = analyticsDayRange($from, $to);
    $series = ['labels' => $days, 'sessions' => array_fill(0, count($days), 0), 'visitors' => array_fill(0, count($days), 0), 'pageviews' => array_fill(0, count($days), 0)];
    $index = array_flip($days);

    $params = ['from' => $from, 'to' => $to];
    $where = analyticsDimClause($f, 'entry_path', $params);
    foreach (analyticsQueryAll(
        "SELECT day, SUM(sessions) AS s, SUM(visitors) AS v FROM analytics_daily_sessions WHERE day BETWEEN :from AND :to $where GROUP BY day",
        $params
    ) as $row) {
        $i = $index[$row['day']] ?? null;
        if ($i !== null) {
     $series['sessions'][$i] = (int) $row['s'];
     $series['visitors'][$i] = (int) $row['v'];
 }
    }

    $params = ['from' => $from, 'to' => $to];
    $where = analyticsDimClause($f, 'path', $params);
    foreach (analyticsQueryAll(
 "SELECT day, SUM(pageviews) AS pv FROM analytics_daily_pages WHERE day BETWEEN :from AND :to $where GROUP BY day",
 $params
    ) as $row) {
 $i = $index[$row['day']] ?? null;
 if ($i !== null) {
     $series['pageviews'][$i] = (int) $row['pv'];
 }
    }
    return $series;
}

function analyticsTopPages(array $f, string $from, string $to, int $limit = 12): array
{
    $params = ['from' => $from, 'to' => $to];
    $where = analyticsDimClause($f, 'path', $params);
    $rows = analyticsQueryAll(
 "SELECT path, SUM(pageviews) AS pageviews, SUM(sessions) AS sessions, SUM(duration_s) AS duration, SUM(duration_n) AS duration_n, SUM(scroll75) AS scroll75
         FROM analytics_daily_pages WHERE day BETWEEN :from AND :to $where
         GROUP BY path ORDER BY pageviews DESC, path ASC LIMIT " . (int) $limit,
        $params
    );
    foreach ($rows as &$row) {
        $row['avg_duration'] = (int) $row['duration_n'] > 0 ? (int) $row['duration'] / (int) $row['duration_n'] : 0;
        $row['scroll_rate'] = (int) $row['pageviews'] > 0 ? (int) $row['scroll75'] / (int) $row['pageviews'] * 100 : 0;
    }
    unset($row);
    return $rows;
}

function analyticsTopEvents(array $f, string $from, string $to, string $type, int $limit = 10): array
{
    $params = ['from' => $from, 'to' => $to, 'type' => $type];
    $where = analyticsDimClause($f, 'path', $params);
    return analyticsQueryAll(
        "SELECT event_name AS label, SUM(hits) AS hits, SUM(sessions) AS sessions
         FROM analytics_daily_events WHERE day BETWEEN :from AND :to AND event_type = :type $where
  GROUP BY event_name ORDER BY hits DESC, label ASC LIMIT " . (int) $limit,
 $params
    );
}

function analyticsTopSources(array $f, string $from, string $to, int $limit = 10): array
{
    $params = ['from' => $from, 'to' => $to];
    $where = analyticsDimClause($f, 'entry_path', $params);
    return analyticsQueryAll(
        "SELECT source, medium, SUM(sessions) AS sessions, SUM(visitors) AS visitors, SUM(duration_s) AS duration,
         SUM(f_cv_dl) AS cv_downloads, SUM(f_contact_sent) AS contact_sent
  FROM analytics_daily_sessions WHERE day BETWEEN :from AND :to $where
         GROUP BY source, medium ORDER BY sessions DESC, source ASC LIMIT " . (int) $limit,
        $params
    );
}

function analyticsBreakdown(array $f, string $from, string $to, string $column, int $limit = 8): array
{
    if (!in_array($column, ['country', 'device_type'], true)) {
        return [];
    }
    $params = ['from' => $from, 'to' => $to];
    $where = analyticsDimClause($f, 'entry_path', $params);
    return analyticsQueryAll(
        "SELECT $column AS label, SUM(sessions) AS value FROM analytics_daily_sessions
  WHERE day BETWEEN :from AND :to $where GROUP BY $column ORDER BY value DESC LIMIT " . (int) $limit,
 $params
    );
}

function analyticsRawBreakdown(array $f, string $from, string $to, string $column, int $limit = 8): array
{
    if (!in_array($column, ['os', 'browser', 'region', 'city', 'language'], true)) {
 return [];
    }
    $params = ['from' => $from, 'to' => $to];
    $where = analyticsDimClause($f, 's.entry_path', $params, 's.');
    return analyticsQueryAll(
        "SELECT s.$column AS label, COUNT(*) AS value FROM analytics_sessions s
         WHERE s.started_on BETWEEN :from AND :to AND s.$column IS NOT NULL AND s.$column <> '' $where
         GROUP BY s.$column ORDER BY value DESC LIMIT " . (int) $limit,
 $params
    );
}

function analyticsTransitions(array $f, string $from, string $to, int $limit = 10): array
{
    $params = ['from' => $from, 'to' => $to];
    $where = analyticsDimClause($f, null, $params, 's.');
    if ($f['page'] !== '') {
 $where .= ' AND (e.path = :f_page OR e.prev_path = :f_page)';
        $params['f_page'] = $f['page'];
    }
    return analyticsQueryAll(
        "SELECT e.prev_path AS from_path, e.path AS to_path, COUNT(*) AS hits
  FROM analytics_events e JOIN analytics_sessions s ON s.id = e.session_id
  WHERE e.event_date BETWEEN :from AND :to AND e.event_type = 'page_view'
         AND e.prev_path IS NOT NULL AND e.prev_path <> e.path $where
         GROUP BY e.prev_path, e.path ORDER BY hits DESC LIMIT " . (int) $limit,
        $params
    );
}

function analyticsFunnel(array $f, string $from, string $to, string $key): array
{
    $funnels = (array) analyticsConfig('funnels');
    $steps = $funnels[$key]['steps'] ?? [];
    if (!$steps) {
        return [];
    }
    $columns = [];
    foreach ($steps as [$column]) {
        if (preg_match('/^(sessions|f_[a-z_]+)$/', $column)) {
     $columns[] = "COALESCE(SUM($column),0) AS $column";
 }
    }
    $params = ['from' => $from, 'to' => $to];
    $where = analyticsDimClause($f, 'entry_path', $params);
    $totals = analyticsQueryAll(
        'SELECT ' . implode(', ', $columns) . " FROM analytics_daily_sessions WHERE day BETWEEN :from AND :to $where",
        $params
    )[0] ?? [];

    $result = [];
    $first = (int) ($totals['sessions'] ?? 0);
    $previous = $first;
    foreach ($steps as $i => [$column, $label]) {
        $count = (int) ($totals[$column] ?? 0);
        if ($i > 0) {
     $count = min($count, $previous);
 }
        $result[] = [
     'label' => $label,
     'count' => $count,
     'of_total' => $first > 0 ? $count / $first * 100 : 0,
     'of_previous' => $previous > 0 ? $count / $previous * 100 : 0,
        ];
        $previous = $count;
    }
    return $result;
}

function analyticsFilterOptions(string $from, string $to): array
{
    $params = ['from' => $from, 'to' => $to];
    return [
        'campaigns' => analyticsQueryAll('SELECT id, name FROM analytics_campaigns ORDER BY name ASC'),
        'sources' => array_column(analyticsQueryAll(
     'SELECT source FROM analytics_daily_sessions WHERE day BETWEEN :from AND :to GROUP BY source ORDER BY SUM(sessions) DESC LIMIT 40',
     $params
 ), 'source'),
        'countries' => array_column(analyticsQueryAll(
     'SELECT country FROM analytics_daily_sessions WHERE day BETWEEN :from AND :to GROUP BY country ORDER BY SUM(sessions) DESC LIMIT 60',
     $params
        ), 'country'),
        'pages' => array_column(analyticsQueryAll(
     'SELECT path FROM analytics_daily_pages WHERE day BETWEEN :from AND :to GROUP BY path ORDER BY SUM(pageviews) DESC LIMIT 60',
     $params
 ), 'path'),
    ];
}

function analyticsOverview(array $f): array
{
    $overview = [
 'kpis' => analyticsKpis($f, $f['from'], $f['to']),
        'series' => analyticsSeries($f, $f['from'], $f['to']),
        'prev_kpis' => null,
 'prev_series' => null,
        'pages' => analyticsTopPages($f, $f['from'], $f['to']),
        'buttons' => analyticsTopEvents($f, $f['from'], $f['to'], 'click'),
        'outbound' => analyticsTopEvents($f, $f['from'], $f['to'], 'outbound', 8),
        'downloads' => analyticsTopEvents($f, $f['from'], $f['to'], 'download', 8),
 'contact' => analyticsTopEvents($f, $f['from'], $f['to'], 'contact', 6),
        'not_found' => analyticsTopEvents($f, $f['from'], $f['to'], 'not_found', 8),
 'sources' => analyticsTopSources($f, $f['from'], $f['to']),
        'countries' => analyticsBreakdown($f, $f['from'], $f['to'], 'country'),
        'devices' => analyticsBreakdown($f, $f['from'], $f['to'], 'device_type'),
        'os' => analyticsRawBreakdown($f, $f['from'], $f['to'], 'os', 6),
 'browsers' => analyticsRawBreakdown($f, $f['from'], $f['to'], 'browser', 6),
        'regions' => analyticsRawBreakdown($f, $f['from'], $f['to'], 'region', 8),
        'cities' => analyticsRawBreakdown($f, $f['from'], $f['to'], 'city', 8),
        'transitions' => analyticsTransitions($f, $f['from'], $f['to']),
        'consent' => analyticsConsentStats($f['from'], $f['to']),
        'funnels' => [
     'recruiter' => analyticsFunnel($f, $f['from'], $f['to'], 'recruiter'),
     'bts' => analyticsFunnel($f, $f['from'], $f['to'], 'bts'),
 ],
    ];
    if ($f['compare']) {
        $overview['prev_kpis'] = analyticsKpis($f, $f['prev_from'], $f['prev_to']);
        $overview['prev_series'] = analyticsSeries($f, $f['prev_from'], $f['prev_to']);
    }
    return $overview;
}

function analyticsVisitorStats(array $f, string $from, string $to): array
{
    $params = ['from' => $from, 'to' => $to];
    $where = analyticsDimClause($f, 's.entry_path', $params, 's.');
    $row = analyticsQueryAll(
 "SELECT COUNT(DISTINCT COALESCE(s.visitor_key, s.visitor_hash)) AS visitors,
         COUNT(DISTINCT CASE WHEN s.returning_visitor = 1 THEN s.visitor_key END) AS returning_visitors
         FROM analytics_sessions s WHERE s.started_on BETWEEN :from AND :to $where",
        $params
    )[0] ?? [];
    return ['visitors' => (int) ($row['visitors'] ?? 0), 'returning' => (int) ($row['returning_visitors'] ?? 0)];
}

function analyticsConsentStats(string $from, string $to): array
{
    $decisions = ['accept' => 0, 'refuse' => 0];
    foreach (analyticsQueryAll(
        'SELECT decision, COALESCE(SUM(hits),0) AS hits FROM analytics_consent_daily WHERE day BETWEEN :from AND :to GROUP BY decision',
        ['from' => $from, 'to' => $to]
    ) as $row) {
        $decisions[$row['decision']] = (int) $row['hits'];
    }
    $total = $decisions['accept'] + $decisions['refuse'];
    $anonPages = analyticsQueryAll(
 'SELECT path AS label, SUM(hits) AS value FROM analytics_anon_daily WHERE day BETWEEN :from AND :to GROUP BY path ORDER BY value DESC LIMIT 6',
        ['from' => $from, 'to' => $to]
    );
    $anonTotal = (int) (analyticsQueryAll(
 'SELECT COALESCE(SUM(hits),0) AS c FROM analytics_anon_daily WHERE day BETWEEN :from AND :to',
        ['from' => $from, 'to' => $to]
    )[0]['c'] ?? 0);
    return [
        'accept' => $decisions['accept'],
        'refuse' => $decisions['refuse'],
 'rate' => $total > 0 ? $decisions['accept'] / $total * 100 : null,
        'anon_pageviews' => $anonTotal,
        'anon_pages' => $anonPages,
    ];
}

function analyticsCampaignStats(array $campaign, string $from, string $to): array
{
    $id = (int) $campaign['id'];
    $days = analyticsDayRange($from, $to);
    $index = array_flip($days);

    $clicksByDay = array_fill(0, count($days), 0);
    $sessionsByDay = array_fill(0, count($days), 0);
    $clicks = 0;
    $qr = 0;
    foreach (analyticsQueryAll(
        'SELECT click_date, channel, COUNT(*) AS c FROM analytics_campaign_clicks
         WHERE campaign_id = :id AND click_date BETWEEN :from AND :to GROUP BY click_date, channel',
 ['id' => $id, 'from' => $from, 'to' => $to]
    ) as $row) {
 $clicks += (int) $row['c'];
        $qr += $row['channel'] === 'qr' ? (int) $row['c'] : 0;
        if (isset($index[$row['click_date']])) {
     $clicksByDay[$index[$row['click_date']]] += (int) $row['c'];
        }
    }

    $sessionRow = analyticsQueryAll(
        'SELECT COALESCE(SUM(sessions),0) AS sessions, COALESCE(SUM(visitors),0) AS visitors, COALESCE(SUM(bounces),0) AS bounces,
         COALESCE(SUM(pageviews),0) AS pageviews, COALESCE(SUM(duration_s),0) AS duration, COALESCE(SUM(f_cv),0) AS cv_views,
         COALESCE(SUM(f_cv_dl),0) AS cv_downloads, COALESCE(SUM(f_contact),0) AS contact_views,
         COALESCE(SUM(f_contact_start),0) AS contact_started, COALESCE(SUM(f_contact_sent),0) AS contact_sent
         FROM analytics_daily_sessions WHERE campaign_id = :id AND day BETWEEN :from AND :to',
 ['id' => $id, 'from' => $from, 'to' => $to]
    )[0];
    foreach (analyticsQueryAll(
        'SELECT day, SUM(sessions) AS s FROM analytics_daily_sessions WHERE campaign_id = :id AND day BETWEEN :from AND :to GROUP BY day',
        ['id' => $id, 'from' => $from, 'to' => $to]
    ) as $row) {
 if (isset($index[$row['day']])) {
     $sessionsByDay[$index[$row['day']]] = (int) $row['s'];
        }
    }

    $topPages = analyticsQueryAll(
        'SELECT path, SUM(pageviews) AS pageviews, SUM(sessions) AS sessions, SUM(duration_s) AS duration, SUM(duration_n) AS duration_n
         FROM analytics_daily_pages WHERE campaign_id = :id AND day BETWEEN :from AND :to
         GROUP BY path ORDER BY pageviews DESC LIMIT 8',
        ['id' => $id, 'from' => $from, 'to' => $to]
    );
    foreach ($topPages as &$page) {
        $page['avg_duration'] = (int) $page['duration_n'] > 0 ? (int) $page['duration'] / (int) $page['duration_n'] : 0;
    }
    unset($page);

    $sessions = (int) $sessionRow['sessions'];
    return [
 'labels' => $days,
 'clicks' => $clicks,
        'clicks_qr' => $qr,
        'clicks_by_day' => $clicksByDay,
        'sessions_by_day' => $sessionsByDay,
 'sessions' => $sessions,
 'visitors' => (int) $sessionRow['visitors'],
        'pageviews' => (int) $sessionRow['pageviews'],
        'avg_duration' => $sessions > 0 ? (int) $sessionRow['duration'] / $sessions : 0,
        'bounce_rate' => $sessions > 0 ? (int) $sessionRow['bounces'] / $sessions * 100 : 0,
 'cv_views' => (int) $sessionRow['cv_views'],
        'cv_downloads' => (int) $sessionRow['cv_downloads'],
        'contact_views' => (int) $sessionRow['contact_views'],
        'contact_started' => (int) $sessionRow['contact_started'],
        'contact_sent' => (int) $sessionRow['contact_sent'],
        'top_pages' => $topPages,
        'landing_rate' => $clicks > 0 ? min(100, $sessions / $clicks * 100) : null,
    ];
}

function analyticsCampaignGoalProgress(array $campaign, array $stats): ?array
{
    $metric = (string) ($campaign['goal_metric'] ?? '');
    $target = (int) ($campaign['goal_target'] ?? 0);
    $labels = (array) analyticsConfig('goal_metrics');
    if ($metric === '' || $target <= 0 || !isset($labels[$metric])) {
 return null;
    }
    $current = (int) ($stats[$metric] ?? 0);
    return ['label' => $labels[$metric], 'current' => $current, 'target' => $target, 'percent' => min(100, $current / $target * 100)];
}

function analyticsCampaignTotals(string $from, string $to): array
{
    $totals = [];
    foreach (analyticsQueryAll(
 'SELECT campaign_id, COUNT(*) AS c FROM analytics_campaign_clicks WHERE click_date BETWEEN :from AND :to GROUP BY campaign_id',
        ['from' => $from, 'to' => $to]
    ) as $row) {
        $totals[(int) $row['campaign_id']]['clicks'] = (int) $row['c'];
    }
    foreach (analyticsQueryAll(
 'SELECT campaign_id, SUM(sessions) AS s, SUM(f_cv_dl) AS cv, SUM(f_contact_sent) AS sent
  FROM analytics_daily_sessions WHERE campaign_id > 0 AND day BETWEEN :from AND :to GROUP BY campaign_id',
        ['from' => $from, 'to' => $to]
    ) as $row) {
        $totals[(int) $row['campaign_id']]['sessions'] = (int) $row['s'];
        $totals[(int) $row['campaign_id']]['cv'] = (int) $row['cv'];
        $totals[(int) $row['campaign_id']]['sent'] = (int) $row['sent'];
    }
    return $totals;
}

function analyticsEasterCounts(string $from, string $to): array
{
    $counts = [];
    foreach (analyticsQueryAll(
 "SELECT event_name, COUNT(*) AS total, COUNT(DISTINCT session_id) AS sessions, MIN(created_at) AS first_at, MAX(created_at) AS last_at
         FROM analytics_events WHERE event_type = 'easter' AND event_date BETWEEN :from AND :to GROUP BY event_name",
        ['from' => $from, 'to' => $to]
    ) as $row) {
 $counts[$row['event_name']] = $row;
    }
    return $counts;
}

function analyticsEasterSecretCounts(array $secret, array $eventCounts, string $from, string $to): array
{
    if (!empty($secret['derived'])) {
        [$type, $name, $path] = $secret['derived'];
 $row = analyticsQueryAll(
     'SELECT COUNT(*) AS total, COUNT(DISTINCT session_id) AS sessions, MIN(created_at) AS first_at, MAX(created_at) AS last_at
      FROM analytics_events WHERE event_type = :t AND event_name = :n AND path = :p AND event_date BETWEEN :from AND :to',
     ['t' => $type, 'n' => $name, 'p' => $path, 'from' => $from, 'to' => $to]
        )[0];
        return ['total' => (int) $row['total'], 'sessions' => (int) $row['sessions'], 'first_at' => $row['first_at'], 'last_at' => $row['last_at']];
    }
    $total = 0;
    $sessions = 0;
    $first = null;
    $last = null;
    foreach ((array) ($secret['events'] ?? []) as $name) {
        if (!isset($eventCounts[$name])) {
     continue;
 }
        $total += (int) $eventCounts[$name]['total'];
        $sessions = max($sessions, (int) $eventCounts[$name]['sessions']);
        $first = $first === null || $eventCounts[$name]['first_at'] < $first ? $eventCounts[$name]['first_at'] : $first;
        $last = $last === null || $eventCounts[$name]['last_at'] > $last ? $eventCounts[$name]['last_at'] : $last;
    }
    return ['total' => $total, 'sessions' => $sessions, 'first_at' => $first, 'last_at' => $last];
}

function analyticsEasterReport(array $f): array
{
    $from = $f['from'];
    $to = $f['to'];
    $secrets = (array) analyticsConfig('easter_secrets');
    $current = analyticsEasterCounts($from, $to);
    $previous = $f['compare'] ? analyticsEasterCounts($f['prev_from'], $f['prev_to']) : [];

    $sessionsTotal = (int) analyticsQueryAll(
        'SELECT COUNT(*) AS c FROM analytics_sessions WHERE started_on BETWEEN :from AND :to',
 ['from' => $from, 'to' => $to]
    )[0]['c'];

    $rows = [];
    foreach ($secrets as $key => $secret) {
 $stats = !empty($secret['untracked']) ? ['total' => 0, 'sessions' => 0, 'first_at' => null, 'last_at' => null]
     : analyticsEasterSecretCounts($secret, $current, $from, $to);
 $prevStats = ($f['compare'] && empty($secret['untracked']))
     ? analyticsEasterSecretCounts($secret, $previous, $f['prev_from'], $f['prev_to'])
     : null;
 $feature = (string) ($secret['setting'] ?? 'enabled');
        $rows[$key] = $secret + $stats + [
     'key' => $key,
     'rate' => $sessionsTotal > 0 ? $stats['sessions'] / $sessionsTotal * 100 : 0,
     'prev_sessions' => $prevStats['sessions'] ?? null,
     'delta' => $prevStats !== null ? analyticsDelta($stats['sessions'], $prevStats['sessions']) : null,
     'enabled' => $feature === 'enabled' ? easterEnabled() : easterEnabled($feature),
 ];
    }

    $sessionsOf = static fn(string $name): int => (int) ($current[$name]['sessions'] ?? 0);
    $funnel = [
        ['Approche de la luciole (survol)', $sessionsOf('hero_firefly_hover')],
        ['Luciole cliquée', $sessionsOf('hero_firefly_click')],
 ['Page /firefly ouverte', $sessionsOf('firefly_open')],
        ['Journal ouvert', $sessionsOf('journal_open')],
        ['Journal terminé', $sessionsOf('journal_end')],
    ];
    $funnelRows = [];
    $funnelBase = max(1, ...array_column($funnel, 1));
    foreach ($funnel as $i => [$label, $count]) {
        $funnelRows[] = [
     'label' => $label,
     'count' => $count,
     'of_total' => $count / $funnelBase * 100,
     'of_previous' => $i > 0 && $funnel[$i - 1][1] > 0 ? min(100, $count / $funnel[$i - 1][1] * 100) : 0,
 ];
    }

    $opened = $sessionsOf('firefly_open');
    $completion = $opened > 0 ? min(100, $sessionsOf('journal_end') / $opened * 100) : null;
    $engagement = $sessionsOf('journal_open') > 0 ? min(100, $sessionsOf('journal_end') / $sessionsOf('journal_open') * 100) : null;

    $entryPaths = analyticsQueryAll(
        "SELECT COALESCE(target, 'inconnu') AS label, COUNT(DISTINCT session_id) AS value FROM analytics_events
  WHERE event_type = 'easter' AND event_name = 'firefly_open' AND event_date BETWEEN :from AND :to
  GROUP BY label ORDER BY value DESC",
 ['from' => $from, 'to' => $to]
    );

    $days = analyticsDayRange($from, $to);
    $index = array_flip($days);
    $trendRaw = analyticsQueryAll(
 "SELECT event_date, event_name, COUNT(DISTINCT session_id) AS c FROM analytics_events
         WHERE event_type = 'easter' AND event_date BETWEEN :from AND :to GROUP BY event_date, event_name",
        ['from' => $from, 'to' => $to]
    );
    $trend = ['labels' => $days, 'series' => []];
    foreach ($secrets as $key => $secret) {
 if (!empty($secret['derived']) || !empty($secret['untracked'])) {
     continue;
 }
        $trend['series'][$key] = ['label' => $secret['label'], 'data' => array_fill(0, count($days), 0)];
        foreach ($trendRaw as $row) {
     if (in_array($row['event_name'], (array) $secret['events'], true) && isset($index[$row['event_date']])) {
  $trend['series'][$key]['data'][$index[$row['event_date']]] += (int) $row['c'];
     }
        }
    }

    $discoveryEvents = ['hero_firefly_click', 'firefly_open', 'journal_open', 'journal_end'];
    $in = implode(',', array_fill(0, count($discoveryEvents), '?'));
    $stmt = analyticsDb()->prepare(
 "SELECT e.created_at, e.event_name, e.target, s.country, s.device_type, s.source
  FROM analytics_events e JOIN analytics_sessions s ON s.id = e.session_id
  WHERE e.event_type = 'easter' AND e.event_name IN ($in) ORDER BY e.id DESC LIMIT 15"
    );
    $stmt->execute($discoveryEvents);

    return [
        'sessions_total' => $sessionsTotal,
 'secrets' => $rows,
 'funnel' => $funnelRows,
 'completion' => $completion,
        'engagement' => $engagement,
        'entry_paths' => $entryPaths,
        'trend' => $trend,
        'recent' => $stmt->fetchAll(),
 'discoverers' => max(array_map(static fn(array $r): int => !empty($r['untracked']) ? 0 : (int) $r['sessions'], $rows) ?: [0]),
    ];
}

function analyticsEasterLabels(): array
{
    return [
        'hero_firefly_hover' => 'Survol de la luciole',
        'hero_firefly_click' => 'Luciole cliquée',
        'firefly_open' => 'Page /firefly ouverte',
        'journal_open' => 'Journal ouvert',
 'journal_end' => 'Journal terminé',
    ];
}

function analyticsEasterEntryLabels(): array
{
    return [
        'luciole-accueil' => 'Clic sur la luciole (accueil)',
        'acces-direct' => 'Accès direct / lien partagé',
        'navigation-interne' => 'Navigation interne',
        'inconnu' => 'Inconnu',
    ];
}

function analyticsCsvCell($value): string
{
    $value = (string) $value;
    if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
 $value = "'" . $value;
    }
    return $value;
}

function analyticsCsvDatasets(): array
{
    return [
        'overview' => 'Série quotidienne',
 'pages' => 'Pages',
 'events' => 'Événements (boutons, liens, téléchargements)',
 'sources' => 'Sources',
        'countries' => 'Pays',
        'campaigns' => 'Campagnes',
        'easter' => 'Easter eggs',
    ];
}

function analyticsCsvDataset(string $dataset, array $f): array
{
    $from = $f['from'];
    $to = $f['to'];
    $stamp = $from . '_' . $to;

    switch ($dataset) {
        case 'pages':
     $rows = array_map(static fn(array $r): array => [$r['path'], $r['pageviews'], $r['sessions'], round($r['avg_duration']), round($r['scroll_rate'], 1)],
  analyticsTopPages($f, $from, $to, 500));
     return ["pages_$stamp.csv", ['Page', 'Pages vues', 'Sessions', 'Durée moyenne (s)', 'Scroll >= 75 % (%)'], $rows];

        case 'events':
     $rows = [];
     foreach (['click', 'outbound', 'download', 'contact', 'not_found', 'scroll'] as $type) {
  foreach (analyticsTopEvents($f, $from, $to, $type, 200) as $r) {
      $rows[] = [$type, $r['label'], $r['hits'], $r['sessions']];
  }
     }
     return ["evenements_$stamp.csv", ['Type', 'Nom', 'Occurrences', 'Sessions'], $rows];

 case 'sources':
     $rows = array_map(static fn(array $r): array => [$r['source'], $r['medium'], $r['sessions'], $r['visitors'], $r['cv_downloads'], $r['contact_sent']],
  analyticsTopSources($f, $from, $to, 500));
     return ["sources_$stamp.csv", ['Source', 'Média', 'Sessions', 'Visiteurs', 'CV téléchargés', 'Messages envoyés'], $rows];

        case 'countries':
     $rows = array_map(static fn(array $r): array => [$r['label'], analyticsCountryName((string) $r['label']), $r['value']],
  analyticsBreakdown($f, $from, $to, 'country', 300));
     return ["pays_$stamp.csv", ['Code', 'Pays', 'Sessions'], $rows];

        case 'campaigns':
     $totals = analyticsCampaignTotals($from, $to);
     $rows = [];
     foreach (analyticsQueryAll('SELECT id, name, slug, status, utm_source, utm_medium, utm_campaign FROM analytics_campaigns ORDER BY name') as $c) {
  $t = $totals[(int) $c['id']] ?? [];
  $rows[] = [$c['name'], $c['slug'], $c['status'], $c['utm_source'], $c['utm_medium'], $c['utm_campaign'], $t['clicks'] ?? 0, $t['sessions'] ?? 0, $t['cv'] ?? 0, $t['sent'] ?? 0];
     }
     return ["campagnes_$stamp.csv", ['Nom', 'Slug', 'Statut', 'Source', 'Média', 'Campagne UTM', 'Clics', 'Sessions', 'CV téléchargés', 'Messages envoyés'], $rows];

        case 'easter':
     $report = analyticsEasterReport($f);
     $rows = [];
     foreach ($report['secrets'] as $secret) {
  $rows[] = [$secret['label'], $secret['where'], $secret['sessions'], $secret['total'], round($secret['rate'], 2), $secret['first_at'], $secret['last_at']];
     }
     return ["easter-eggs_$stamp.csv", ['Secret', 'Emplacement', 'Sessions', 'Occurrences', 'Taux de découverte (%)', 'Première', 'Dernière'], $rows];

        default:
     $series = analyticsSeries($f, $from, $to);
     $rows = [];
     foreach ($series['labels'] as $i => $day) {
  $rows[] = [$day, $series['sessions'][$i], $series['visitors'][$i], $series['pageviews'][$i]];
     }
     return ["serie-quotidienne_$stamp.csv", ['Jour', 'Sessions', 'Visiteurs', 'Pages vues'], $rows];
    }
}
