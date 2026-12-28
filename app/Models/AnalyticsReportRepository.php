<?php
declare(strict_types=1);

final class AnalyticsReportRepository
{
    public function __construct(private readonly ?PDO $pdo)
    {
    }

    public function report(string $section, mixed $requestedPeriod): array
    {
        $periods = [
            '24h' => ['days' => 1, 'label' => 'Dernières 24 heures'],
            '7j' => ['days' => 7, 'label' => '7 derniers jours'],
            '30j' => ['days' => 30, 'label' => '30 derniers jours'],
            '90j' => ['days' => 90, 'label' => '90 derniers jours'],
        ];
        $requestedPeriod = is_string($requestedPeriod) ? $requestedPeriod : '';
        $period = isset($periods[$requestedPeriod]) ? $requestedPeriod : '7j';
        $now = new DateTimeImmutable('now');
        $sinceDate = $now->modify('-' . $periods[$period]['days'] . ' days');
        $since = $sinceDate->format('Y-m-d H:i:s');
        $untilDate = $now;
        $periodLabel = $periods[$period]['label'];
        $escape = static fn($v): string => htmlspecialchars(
            (string) $v,
            ENT_QUOTES,
            'UTF-8'
        );
        $number = static fn($v): string => number_format((float) $v, 0, ',', ' ');
        $decimal = static fn($v): string => number_format((float) $v, 1, ',', ' ');
        $missing = [];
        $query = function (string $table, string $sql, array $params = []) use (
            &$missing
        ): array {
            if (!$this->pdo) {
                $missing[$table] = true;
                return [];
            }
            try {
                $s = $this->pdo->prepare($sql);
                $s->execute($params);
                return $s->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable) {
                $missing[$table] = true;
                return [];
            }
        };
        $scalar = static function (string $table, string $sql, array $params = []) use (
            $query
        ): float {
            $r = $query($table, $sql, $params);
            return (float) ($r[0]['value'] ?? 0);
        };
        $chartRows = static function (
            array $rows,
            string $label = 'Occurrences'
        ): array {
            return [
                'labels' => array_values(
                    array_map(static fn($r) => (string) ($r['label'] ?? ''), $rows)
                ),
                'datasets' => [
                    [
                        'label' => $label,
                        'data' => array_values(
                            array_map(
                                static fn($r) => (float) ($r['value'] ?? 0),
                                $rows
                            )
                        ),
                    ],
                ],
            ];
        };

        $base = [];
        if ($section === 'summary') {
            $base = [
                'views' => $scalar(
                    'analytics_events',
                    "SELECT COUNT(*) value FROM analytics_events WHERE event_type='page_view' AND occurred_at>=?",
                    [$since]
                ),
                'visitors' => $scalar(
                    'analytics_sessions',
                    'SELECT COUNT(DISTINCT visitor_key) value FROM analytics_sessions WHERE started_at>=?',
                    [$since]
                ),
                'sessions' => $scalar(
                    'analytics_sessions',
                    'SELECT COUNT(*) value FROM analytics_sessions WHERE started_at>=?',
                    [$since]
                ),
                'duration' => $scalar(
                    'analytics_sessions',
                    'SELECT COALESCE(AVG(duration_seconds),0) value FROM analytics_sessions WHERE started_at>=?',
                    [$since]
                ),
                'pages_session' => $scalar(
                    'analytics_sessions',
                    'SELECT COALESCE(AVG(page_view_count),0) value FROM analytics_sessions WHERE started_at>=?',
                    [$since]
                ),
                'bounce' => $scalar(
                    'analytics_sessions',
                    'SELECT COALESCE(AVG(page_view_count=1)*100,0) value FROM analytics_sessions WHERE started_at>=?',
                    [$since]
                ),
            ];
        }

        $report = match ($section) {
            'summary' => $this->summary($query, $since, $chartRows, $number),
            'acquisition' => $this->acquisition($query, $since, $chartRows),
            'audience' => $this->audience($query, $since, $chartRows),
            'content' => $this->content($query, $since, $chartRows, $number),
            'geography' => $this->geography($query, $since, $chartRows),
            'interactions' => $this->interactions($query, $since, $chartRows),
            'technology' => $this->technology($query, $since, $chartRows),
            default => throw new InvalidArgumentException('Section statistique inconnue.'),
        };

        return $report + compact('periods', 'period', 'periodLabel', 'sinceDate', 'untilDate', 'base', 'missing', 'escape', 'number', 'decimal');
    }

    private function summary(callable $query, string $since, callable $chartRows, callable $number): array
    {
        $title = 'Synthèse analytique';
        $trend = $query(
            'analytics_events',
            "SELECT DATE(occurred_at) label,COUNT(*) value FROM analytics_events WHERE event_type='page_view' AND occurred_at>=? GROUP BY DATE(occurred_at) ORDER BY DATE(occurred_at)",
            [$since]
        );
        $pages = $query(
            'analytics_events',
            "SELECT COALESCE(page_url,'/') label,COUNT(*) value FROM analytics_events WHERE event_type='page_view' AND occurred_at>=? GROUP BY page_url ORDER BY value DESC LIMIT 10",
            [$since]
        );
        $devices = $query(
            'analytics_sessions',
            "SELECT COALESCE(device_type,'unknown') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY device_type ORDER BY value DESC",
            [$since]
        );
        $languages = $query(
            'analytics_sessions',
            "SELECT COALESCE(NULLIF(language,''),'unknown') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY language ORDER BY value DESC LIMIT 8",
            [$since]
        );
        $charts = [
            ['title' => 'Évolution des vues', 'type' => 'line'] +
            $chartRows($trend, 'Vues'),
            ['title' => 'Appareils', 'type' => 'doughnut'] +
            $chartRows($devices, 'Sessions'),
            ['title' => 'Langues', 'type' => 'doughnut'] +
            $chartRows($languages, 'Sessions'),
        ];
        $tables = [
            [
                'title' => 'Pages les plus vues',
                'columns' => ['Page', 'Vues'],
                'rows' => array_map(
                    static fn($r) => [$r['label'], $number($r['value'])],
                    $pages
                ),
            ],
        ];

        return compact('title', 'charts', 'tables');
    }

    private function acquisition(callable $query, string $since, callable $chartRows): array
    {
        $title = 'Acquisition';
        $sources = $query(
            'analytics_sessions',
            "SELECT COALESCE(NULLIF(utm_source,''),NULLIF(referrer_host,''),'Direct') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY label ORDER BY value DESC LIMIT 12",
            [$since]
        );
        $mediums = $query(
            'analytics_sessions',
            "SELECT COALESCE(NULLIF(utm_medium,''),'Non défini') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY utm_medium ORDER BY value DESC LIMIT 12",
            [$since]
        );
        $campaigns = $query(
            'analytics_sessions',
            "SELECT COALESCE(NULLIF(utm_campaign,''),'Sans campagne') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY utm_campaign ORDER BY value DESC LIMIT 12",
            [$since]
        );
        $charts = [
            ['title' => 'Sources', 'type' => 'bar'] + $chartRows($sources, 'Sessions'),
            ['title' => 'Supports UTM', 'type' => 'doughnut'] +
            $chartRows($mediums, 'Sessions'),
            ['title' => 'Campagnes', 'type' => 'bar'] +
            $chartRows($campaigns, 'Sessions'),
        ];

        return compact('title', 'charts');
    }

    private function audience(callable $query, string $since, callable $chartRows): array
    {
        $title = 'Audience';
        $returning = $query(
            'analytics_sessions',
            "SELECT IF(is_returning=1,'Récurrents','Nouveaux') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY is_returning",
            [$since]
        );
        $depth = $query(
            'analytics_sessions',
            "SELECT CASE WHEN page_view_count=1 THEN '1 page' WHEN page_view_count BETWEEN 2 AND 3 THEN '2–3 pages' ELSE '4+ pages' END label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY label ORDER BY page_view_count",
            [$since]
        );
        $hours = $query(
            'analytics_sessions',
            'SELECT HOUR(started_at) label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY HOUR(started_at) ORDER BY HOUR(started_at)',
            [$since]
        );
        $charts = [
            ['title' => 'Nouveaux et récurrents', 'type' => 'doughnut'] +
            $chartRows($returning, 'Sessions'),
            ['title' => 'Profondeur de navigation', 'type' => 'bar'] +
            $chartRows($depth, 'Sessions'),
            ['title' => 'Sessions par heure', 'type' => 'line'] +
            $chartRows($hours, 'Sessions'),
        ];

        return compact('title', 'charts');
    }

    private function content(callable $query, string $since, callable $chartRows, callable $number): array
    {
        $title = 'Contenu';
        $pages = $query(
            'analytics_events',
            "SELECT COALESCE(page_url,'/') label,COUNT(*) value FROM analytics_events WHERE event_type='page_view' AND occurred_at>=? GROUP BY page_url ORDER BY value DESC LIMIT 20",
            [$since]
        );
        $entries = $query(
            'analytics_sessions',
            "SELECT COALESCE(entry_url,landing_page,'/') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY label ORDER BY value DESC LIMIT 10",
            [$since]
        );
        $exits = $query(
            'analytics_sessions',
            "SELECT COALESCE(exit_url,'/') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY label ORDER BY value DESC LIMIT 10",
            [$since]
        );
        $trend = $query(
            'analytics_events',
            "SELECT DATE(occurred_at) label,COUNT(*) value FROM analytics_events WHERE event_type='page_view' AND occurred_at>=? GROUP BY DATE(occurred_at) ORDER BY DATE(occurred_at)",
            [$since]
        );
        $charts = [
            ['title' => 'Pages vues', 'type' => 'bar'] + $chartRows($pages, 'Vues'),
            ['title' => 'Évolution des pages vues', 'type' => 'line'] +
            $chartRows($trend, 'Vues'),
        ];
        $tables = [
            [
                'title' => 'Pages d’entrée',
                'columns' => ['Page', 'Sessions'],
                'rows' => array_map(
                    static fn($r) => [$r['label'], $number($r['value'])],
                    $entries
                ),
            ],
            [
                'title' => 'Pages de sortie',
                'columns' => ['Page', 'Sessions'],
                'rows' => array_map(
                    static fn($r) => [$r['label'], $number($r['value'])],
                    $exits
                ),
            ],
        ];

        return compact('title', 'charts', 'tables');
    }

    private function geography(callable $query, string $since, callable $chartRows): array
    {
        $title = 'Géographie';
        $countries = $query(
            'analytics_sessions',
            "SELECT COALESCE(NULLIF(country_code,''),'Inconnu') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY country_code ORDER BY value DESC LIMIT 20",
            [$since]
        );
        $languages = $query(
            'analytics_sessions',
            "SELECT COALESCE(NULLIF(language,''),'Inconnue') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY language ORDER BY value DESC LIMIT 12",
            [$since]
        );
        $regions = $query(
            'analytics_sessions',
            "SELECT COALESCE(NULLIF(region,''),'Inconnue') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY region ORDER BY value DESC LIMIT 12",
            [$since]
        );
        $charts = [
            ['title' => 'Pays', 'type' => 'bar'] + $chartRows($countries, 'Sessions'),
            ['title' => 'Langues', 'type' => 'doughnut'] +
            $chartRows($languages, 'Sessions'),
            ['title' => 'Régions', 'type' => 'bar'] + $chartRows($regions, 'Sessions'),
        ];

        return compact('title', 'charts');
    }

    private function interactions(callable $query, string $since, callable $chartRows): array
    {
        $title = 'Interactions';
        $types = $query(
            'analytics_events',
            "SELECT event_type label,COUNT(*) value FROM analytics_events WHERE event_type<>'page_view' AND occurred_at>=? GROUP BY event_type ORDER BY value DESC LIMIT 20",
            [$since]
        );
        $targets = $query(
            'analytics_events',
            "SELECT COALESCE(NULLIF(target_label,''),NULLIF(target_id,''),target_type,'Sans libellé') label,COUNT(*) value FROM analytics_events WHERE event_type<>'page_view' AND occurred_at>=? GROUP BY label ORDER BY value DESC LIMIT 20",
            [$since]
        );
        $charts = [
            ['title' => 'Types d’événement', 'type' => 'bar'] +
            $chartRows($types, 'Événements'),
            ['title' => 'Cibles les plus utilisées', 'type' => 'bar'] +
            $chartRows($targets, 'Interactions'),
        ];

        return compact('title', 'charts');
    }

    private function technology(callable $query, string $since, callable $chartRows): array
    {
        $title = 'Technologie';
        $devices = $query(
            'analytics_sessions',
            "SELECT COALESCE(device_type,'unknown') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY device_type ORDER BY value DESC",
            [$since]
        );
        $browsers = $query(
            'analytics_sessions',
            "SELECT COALESCE(NULLIF(browser_name,''),'unknown') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY browser_name ORDER BY value DESC LIMIT 12",
            [$since]
        );
        $os = $query(
            'analytics_sessions',
            "SELECT COALESCE(NULLIF(os_name,''),'unknown') label,COUNT(*) value FROM analytics_sessions WHERE started_at>=? GROUP BY os_name ORDER BY value DESC LIMIT 12",
            [$since]
        );
        $charts = [
            ['title' => 'Appareils', 'type' => 'doughnut'] +
            $chartRows($devices, 'Sessions'),
            ['title' => 'Navigateurs', 'type' => 'bar'] +
            $chartRows($browsers, 'Sessions'),
            ['title' => 'Systèmes d’exploitation', 'type' => 'bar'] +
            $chartRows($os, 'Sessions'),
        ];

        return compact('title', 'charts');
    }
}
