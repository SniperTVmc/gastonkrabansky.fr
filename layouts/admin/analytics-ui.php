<?php

if (!function_exists('analyticsE')) {
    function analyticsE($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    function analyticsUiDelta($current, $previous, bool $lowerIsBetter = false): string
    {
        if ($previous === null) {
     return '';
 }
        $delta = analyticsDelta($current, $previous);
        if ($delta === null) {
     return (float) $current > 0
  ? '<span class="an-delta is-new" title="Aucune donnée sur la période précédente">nouveau</span>'
  : '<span class="an-delta is-flat">—</span>';
        }
        if (abs($delta) < 0.05) {
     return '<span class="an-delta is-flat"><i class="fas fa-minus" aria-hidden="true"></i> 0 %</span>';
        }
 $up = $delta > 0;
        $good = $lowerIsBetter ? !$up : $up;
        return '<span class="an-delta ' . ($good ? 'is-good' : 'is-bad') . '" title="vs période précédente">'
     . '<i class="fas ' . ($up ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down') . '" aria-hidden="true"></i> '
     . ($up ? '+' : '') . number_format($delta, 1, ',', ' ') . ' %</span>';
    }

    function analyticsUiKpi(string $icon, string $label, string $value, string $deltaHtml = '', string $detail = ''): string
    {
        return '<div class="admin-card admin-overview-stat an-kpi">'
     . '<span class="admin-overview-icon"><i class="fas ' . analyticsE($icon) . '" aria-hidden="true"></i></span>'
     . '<span class="admin-overview-label">' . analyticsE($label) . '</span>'
     . '<strong>' . analyticsE($value) . '</strong>'
     . '<span class="admin-overview-detail">' . $deltaHtml . ($detail !== '' ? ' <span>' . analyticsE($detail) . '</span>' : '') . '</span>'
     . '</div>';
    }

    function analyticsUiBars(array $rows, string $empty = 'Aucune donnée sur cette période.', ?callable $labelFormatter = null): string
    {
        if (!$rows) {
     return '<p class="an-empty">' . analyticsE($empty) . '</p>';
        }
        $max = max(1, ...array_map(static fn(array $r): int => (int) $r['value'], $rows));
        $html = '<ul class="an-bars">';
        foreach ($rows as $row) {
     $label = $labelFormatter ? $labelFormatter((string) $row['label']) : (string) $row['label'];
     $width = max(2, round((int) $row['value'] / $max * 100));
     $html .= '<li><span class="an-bars-label" title="' . analyticsE($label) . '">' . analyticsE($label) . '</span>'
  . '<span class="an-bars-track"><span class="an-bars-fill" style="width:' . $width . '%"></span></span>'
  . '<span class="an-bars-value">' . analyticsE(analyticsFormatNumber($row['value'])) . '</span>'
  . (isset($row['meta']) ? '<small class="an-bars-meta">' . analyticsE($row['meta']) . '</small>' : '') . '</li>';
        }
        return $html . '</ul>';
    }

    function analyticsUiFunnel(array $steps): string
    {
 if (!$steps || array_sum(array_column($steps, 'count')) === 0) {
     return '<p class="an-empty">Pas encore assez de sessions pour construire ce parcours.</p>';
        }
        $html = '<ol class="an-funnel">';
        foreach ($steps as $i => $step) {
     $html .= '<li><div class="an-funnel-head"><strong>' . analyticsE($step['label']) . '</strong>'
  . '<span>' . analyticsE(analyticsFormatNumber($step['count'])) . '</span></div>'
  . '<div class="an-funnel-track"><span class="an-funnel-fill" style="width:' . max(1.5, round($step['of_total'], 1)) . '%"></span></div>'
  . '<small>' . analyticsE(analyticsFormatPercent($step['of_total'])) . ' des visites'
  . ($i > 0 ? ' · ' . analyticsE(analyticsFormatPercent($step['of_previous'])) . ' de l’étape précédente' : '') . '</small></li>';
 }
        return $html . '</ol>';
    }

    function analyticsUiRangeBar(array $f, string $action, array $extraHidden = []): string
    {
        $labels = analyticsRangeLabels();
        $keep = ['campaign' => $f['campaign'] ?: '', 'source' => $f['source'], 'device' => $f['device'], 'country' => $f['country'], 'page' => $f['page']];
        $html = '<nav class="admin-message-tabs an-range" aria-label="Période">';
        foreach ($labels as $key => $label) {
     if ($key === 'custom') {
  continue;
     }
     $query = analyticsFilterQuery($f, ['range' => $key, 'from' => null, 'to' => null]);
     $html .= '<a href="' . analyticsE($action . '?' . $query) . '" class="' . ($f['range'] === $key ? 'active' : '') . '"'
  . ($f['range'] === $key ? ' aria-current="true"' : '') . '>' . analyticsE($label) . '</a>';
 }
        $html .= '<a href="#custom-range" class="' . ($f['range'] === 'custom' ? 'active' : '') . '" data-custom-range-toggle>' . analyticsE($labels['custom']) . '</a></nav>';

        $html .= '<form class="an-custom-range" id="custom-range" method="get" action="' . analyticsE($action) . '"' . ($f['range'] === 'custom' ? '' : ' hidden') . '>'
     . '<input type="hidden" name="range" value="custom">';
        foreach ($keep + $extraHidden as $name => $value) {
     if ($value !== '' && $value !== null) {
  $html .= '<input type="hidden" name="' . analyticsE($name) . '" value="' . analyticsE($value) . '">';
     }
 }
        $html .= '<label class="admin-filter-control"><span>Du</span><input type="date" name="from" value="' . analyticsE($f['from']) . '" max="' . date('Y-m-d') . '"></label>'
     . '<label class="admin-filter-control"><span>Au</span><input type="date" name="to" value="' . analyticsE($f['to']) . '" max="' . date('Y-m-d') . '"></label>'
     . '<input type="hidden" name="compare" value="' . ($f['compare'] ? '1' : '0') . '">'
     . '<button type="submit" class="btn btn-fill sm"><i class="fas fa-check" aria-hidden="true"></i> Appliquer</button></form>';
 return $html;
    }

    function analyticsUiPeriodLabel(array $f): string
    {
        $fmt = static fn(string $d): string => date('d/m/Y', strtotime($d));
        return $f['from'] === $f['to'] ? $fmt($f['from']) : $fmt($f['from']) . ' → ' . $fmt($f['to']);
    }

    function analyticsUiPrevLabel(array $f): string
    {
        $fmt = static fn(string $d): string => date('d/m/Y', strtotime($d));
        return $fmt($f['prev_from']) . ' → ' . $fmt($f['prev_to']);
    }

    function analyticsUiInfo(string $html, string $align = 'start'): string
    {
        return '<span class="an-info' . ($align === 'end' ? ' is-end' : '') . '" tabindex="0" role="note" aria-label="Plus d’informations">'
     . '<i class="fas fa-circle-info" aria-hidden="true"></i><span class="an-info-pop">' . $html . '</span></span>';
    }

    function analyticsUiSection(string $icon, string $title, string $description = '', string $tools = ''): string
    {
        return '<section class="an-section" aria-label="' . analyticsE($title) . '">'
     . '<header class="an-section-head"><span class="an-section-icon"><i class="fas ' . analyticsE($icon) . '" aria-hidden="true"></i></span>'
     . '<div><h2>' . analyticsE($title) . '</h2>' . ($description !== '' ? '<p>' . analyticsE($description) . '</p>' : '') . '</div>'
     . ($tools !== '' ? '<div class="an-section-tools">' . $tools . '</div>' : '') . '</header>';
    }

    function analyticsUiSectionEnd(): string
    {
        return '</section>';
    }

    function analyticsUiSkeleton(string $type = 'section', int $rows = 2): string
    {
        $html = '<div class="an-skel" role="status"><span class="an-sr-only">Chargement des statistiques…</span>';
 if ($type === 'top') {
     $html .= '<div class="an-skel-kpis">' . str_repeat('<span class="an-skel-block is-kpi"></span>', 8) . '</div>'
  . '<div class="an-skel-row"><span class="an-skel-block is-chart"></span><span class="an-skel-block is-chart"></span></div>';
 } else {
     $html .= str_repeat('<div class="an-skel-row"><span class="an-skel-block is-card"></span><span class="an-skel-block is-card"></span></div>', max(1, $rows));
        }
        return $html . '</div>';
    }

    function analyticsUiStatusPill(array $campaign): string
    {
        [$label, $class] = campaignStatusLabel($campaign);
        return '<span class="admin-status-pill ' . $class . '">' . analyticsE($label) . '</span>';
    }

    function analyticsUiRefreshButton(string $label = 'Actualiser', string $class = 'btn btn-outline sm'): string
    {
 $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/admin/dashboard'), PHP_URL_PATH);
        return '<form method="post" action="/admin/analytics/refresh-cache" class="an-inline-form" data-confirm-refresh>'
     . '<input type="hidden" name="csrf_token" value="' . analyticsE(adminCsrfToken()) . '">'
     . '<input type="hidden" name="return" value="' . analyticsE($path) . '">'
     . '<button type="submit" class="' . analyticsE($class) . '" title="Vider le cache et recalculer les statistiques">'
     . '<i class="fas fa-arrows-rotate" aria-hidden="true"></i>' . ($label !== '' ? ' ' . analyticsE($label) : '') . '</button></form>';
    }

    function analyticsUiRefreshNotice(): string
    {
 if (!isset($_GET['refreshed'])) {
     return '';
        }
        return $_GET['refreshed'] === '1'
     ? '<div class="admin-notice admin-notice-success" role="status"><i class="fas fa-arrows-rotate" aria-hidden="true"></i> Cache vidé : les statistiques ont été recalculées à l’instant.</div>'
     : '<div class="admin-notice admin-notice-warning" role="alert">L’actualisation a échoué. Consultez le journal d’erreurs du serveur.</div>';
    }

    function analyticsUiNotInstalled(): string
    {
        $missing = analyticsMissingTables();
        return '<section class="admin-card admin-empty-state an-install">'
     . '<i class="fas fa-database" aria-hidden="true"></i>'
     . '<h2>Base de données mal configurée</h2>'
     . '<p>Les tables du site sont absentes ou incomplètes' . ($missing ? ' (' . analyticsE(implode(', ', $missing)) . ')' : '') . '.</p>'
     . '<p>Importez <code>database.sql</code> dans la base : <code>mysql -u UTILISATEUR -p NOM_DE_LA_BASE &lt; database.sql</code></p>'
     . ''
     . '</section>';
    }
}
