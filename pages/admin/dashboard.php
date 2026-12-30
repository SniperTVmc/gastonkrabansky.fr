<?php

$contactStats = adminContactMessageStats();
$recentMessages = adminLoadRecentContactMessages(4);
$typeLabels = [
    'project' => 'Projet',
    'professional' => 'Opportunité professionnelle',
    'question' => 'Question ou suggestion',
    'other' => 'Autre',
];
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$collections = [
    [
        'label' => 'Réalisations',
        'single' => 'Réalisation',
        'group' => 'BTS SIO',
        'icon' => 'fa-briefcase',
        'url' => '/admin/realisations',
        'items' => adminLoadRealisations(),
    ],
    [
        'label' => 'Veilles',
        'single' => 'Veille',
        'group' => 'BTS SIO',
        'icon' => 'fa-lightbulb',
        'url' => '/admin/veilles',
        'items' => adminLoadVeilles(),
    ],
    [
        'label' => 'Projets',
        'single' => 'Projet',
        'group' => 'Portfolio',
        'icon' => 'fa-diagram-project',
        'url' => '/admin/projets',
        'items' => adminLoadProjets(),
    ],
    [
        'label' => 'Expériences',
        'single' => 'Expérience',
        'group' => 'Portfolio',
        'icon' => 'fa-route',
        'url' => '/admin/experiences',
        'items' => adminLoadExperiences(),
    ],
];

$recentChanges = [];
foreach ($collections as $collection) {
    foreach ($collection['items'] as $item) {
        $timestamp = strtotime((string) ($item['updated_at'] ?? ''));
        if ($timestamp === false) {
            continue;
        }
        $id = (string) ($item['id'] ?? '');
        $title = trim(strip_tags((string) ($item['title'] ?? '')));
        $recentChanges[] = [
            'timestamp' => $timestamp,
            'title' => $title !== '' ? $title : $id,
            'single' => $collection['single'],
            'group' => $collection['group'],
            'icon' => $collection['icon'],
            'url' => $collection['url'] . '/' . rawurlencode($id),
            'updated_at' => (string) $item['updated_at'],
        ];
    }
}
usort($recentChanges, static fn(array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']);
$recentChanges = array_slice($recentChanges, 0, 5);

$quickActions = [
    ['/admin/realisations/new', 'Réalisation', 'fa-briefcase'],
    ['/admin/veilles/new', 'Veille', 'fa-lightbulb'],
    ['/admin/projets/new', 'Projet', 'fa-diagram-project'],
    ['/admin/experiences/new', 'Expérience', 'fa-route'],
];
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper admin-dashboard">
        <header class="admin-dashboard-heading">
            <div>
                <span class="admin-eyebrow">Vue d’ensemble</span>
                <h1>Bonjour, <?= $e($_SESSION['admin_user'] ?? 'administrateur') ?></h1>
            </div>
            <a class="btn btn-fill" href="/admin/messages"><i class="fas fa-inbox"></i> Ouvrir la boîte de réception</a>
        </header>

        <section class="admin-overview-stats" aria-label="Résumé de l’activité">
            <a class="admin-card admin-overview-stat<?= $contactStats['unread'] > 0 ? ' is-highlight' : '' ?>" href="/admin/messages?filter=unread">
                <span class="admin-overview-icon"><i class="fas fa-envelope"></i></span>
                <span class="admin-overview-label">Messages non lus</span>
                <strong><?= $contactStats['unread'] ?></strong>
                <span class="admin-overview-detail">sur <?= $contactStats['total'] ?> reçu<?= $contactStats['total'] > 1 ? 's' : '' ?></span>
            </a>
            <?php foreach ($collections as $collection): ?>
                <a class="admin-card admin-overview-stat" href="<?= $e($collection['url']) ?>">
                    <span class="admin-overview-icon"><i class="fas <?= $e($collection['icon']) ?>"></i></span>
                    <span class="admin-overview-label"><?= $e($collection['label']) ?></span>
                    <strong><?= count($collection['items']) ?></strong>
                    <span class="admin-overview-detail"><?= $e($collection['group']) ?></span>
                </a>
            <?php endforeach; ?>
        </section>

        <div class="admin-dashboard-columns">
            <section class="admin-card admin-recent-card">
                <div class="admin-section-heading">
                    <div>
                        <span class="admin-eyebrow">Boîte de réception</span>
                        <h2>Derniers messages</h2>
                    </div>
                    <a href="/admin/messages">Tous les messages <i class="fas fa-arrow-right"></i></a>
                </div>

                <?php if (!$recentMessages): ?>
                    <div class="admin-empty-state">
                        <i class="far fa-envelope-open" aria-hidden="true"></i>
                        <h2>Votre boîte est vide</h2>
                        <p>Les nouveaux messages du formulaire apparaîtront ici.</p>
                    </div>
                <?php else: ?>
                    <div class="admin-recent-list">
                        <?php foreach ($recentMessages as $message): ?>
                            <?php $isUnread = $message['read_at'] === null; ?>
                            <a class="admin-recent-message <?= $isUnread ? 'is-unread' : '' ?>" href="/admin/messages/<?= (int) $message['id'] ?>">
                                <span class="admin-recent-message-icon"><i class="<?= $isUnread ? 'fas fa-envelope' : 'far fa-envelope-open' ?>" aria-hidden="true"></i></span>
                                <span class="admin-recent-message-content">
                                    <span class="admin-recent-message-title">
                                        <strong><?= $e($message['subject'] ?: 'Demande de contact') ?></strong>
                                        <span class="admin-status-pill <?= $isUnread ? 'is-unread' : 'is-read' ?>">
                                            <i class="<?= $isUnread ? 'fas fa-envelope' : 'fas fa-check-circle' ?>" aria-hidden="true"></i>
                                            <?= $isUnread ? 'Non lu' : 'Lu' ?>
                                        </span>
                                    </span>
                                    <span class="admin-recent-message-meta">
                                        <?= $e($message['name']) ?>
                                        <span aria-hidden="true">·</span>
                                        <?= $e($typeLabels[$message['message_type']] ?? $message['message_type']) ?>
                                        <span aria-hidden="true">·</span>
                                        <?= $e(contactFormatDate((string) $message['created_at'])) ?>
                                    </span>
                                </span>
                                <i class="fas fa-chevron-right admin-recent-message-arrow" aria-hidden="true"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <div class="admin-dashboard-side">
                <section class="admin-card admin-recent-card">
                    <div class="admin-section-heading">
                        <div>
                            <span class="admin-eyebrow">Contenus</span>
                            <h2>Dernières modifications</h2>
                        </div>
                    </div>
                    <?php if (!$recentChanges): ?>
                        <div class="admin-empty-state">
                            <i class="far fa-clock" aria-hidden="true"></i>
                            <p>Les fiches modifiées récemment apparaîtront ici.</p>
                        </div>
                    <?php else: ?>
                        <div class="admin-recent-list">
                            <?php foreach ($recentChanges as $change): ?>
                                <a class="admin-recent-message" href="<?= $e($change['url']) ?>">
                                    <span class="admin-recent-message-icon"><i class="fas <?= $e($change['icon']) ?>" aria-hidden="true"></i></span>
                                    <span class="admin-recent-message-content">
                                        <span class="admin-recent-message-title"><strong><?= $e($change['title']) ?></strong></span>
                                        <span class="admin-recent-message-meta">
                                            <?= $e($change['single']) ?>
                                            <span aria-hidden="true">·</span>
                                            <?= $e($change['group']) ?>
                                            <span aria-hidden="true">·</span>
                                            <?= $e(adminFormatUpdatedAt($change['updated_at'])) ?>
                                        </span>
                                    </span>
                                    <i class="fas fa-chevron-right admin-recent-message-arrow" aria-hidden="true"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="admin-card admin-recent-card">
                    <div class="admin-section-heading">
                        <div>
                            <span class="admin-eyebrow">Raccourcis</span>
                            <h2>Ajouter un contenu</h2>
                        </div>
                    </div>
                    <div class="admin-quick-actions">
                        <?php foreach ($quickActions as [$actionUrl, $actionLabel, $actionIcon]): ?>
                            <a class="btn btn-outline sm" href="<?= $e($actionUrl) ?>"><i class="fas <?= $e($actionIcon) ?>" aria-hidden="true"></i> <?= $e($actionLabel) ?></a>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>
        </div>
    </main>
</div>
