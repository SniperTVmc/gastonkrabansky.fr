<?php

$contactStats = adminContactMessageStats();
$recentMessages = adminLoadRecentContactMessages(5);
$realisationCount = count(adminLoadRealisations());
$veilleCount = count(adminLoadVeilles());
$typeLabels = [
    'project' => 'Projet',
    'professional' => 'Opportunité professionnelle',
    'question' => 'Question ou suggestion',
    'other' => 'Autre',
];
$escapeDashboard = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper admin-dashboard">
        <header class="admin-dashboard-heading">
            <div>
                <span class="admin-eyebrow">Vue d’ensemble</span>
                <h1>Bonjour, <?= $escapeDashboard((string) ($_SESSION['admin_user'] ?? 'administrateur')) ?></h1>
                <p>Voici les derniers éléments à consulter sur votre site.</p>
            </div>
            <a class="btn btn-fill" href="/admin/messages"><i class="fas fa-inbox"></i> Ouvrir la boîte de réception</a>
        </header>

        <section class="admin-overview-stats" aria-label="Résumé de l’activité">
            <a class="admin-card admin-overview-stat" href="/admin/messages?filter=unread">
                <span class="admin-overview-icon"><i class="fas fa-envelope"></i></span>
                <span class="admin-overview-label">Messages non lus</span>
                <strong><?= $contactStats['unread'] ?></strong>
                <span class="admin-overview-detail">sur <?= $contactStats['total'] ?> message<?= $contactStats['total'] > 1 ? 's' : '' ?> reçu<?= $contactStats['total'] > 1 ? 's' : '' ?></span>
            </a>
            <a class="admin-card admin-overview-stat" href="/admin/messages">
                <span class="admin-overview-icon"><i class="fas fa-inbox"></i></span>
                <span class="admin-overview-label">Messages reçus</span>
                <strong><?= $contactStats['total'] ?></strong>
                <span class="admin-overview-detail">Tous les messages de la boîte de réception</span>
            </a>
            <a class="admin-card admin-overview-stat" href="/admin/realisations">
                <span class="admin-overview-icon"><i class="fas fa-briefcase"></i></span>
                <span class="admin-overview-label">Réalisations</span>
                <strong><?= $realisationCount ?></strong>
                <span class="admin-overview-detail">Fiches BTS SIO enregistrées</span>
            </a>
            <a class="admin-card admin-overview-stat" href="/admin/veilles">
                <span class="admin-overview-icon"><i class="fas fa-lightbulb"></i></span>
                <span class="admin-overview-label">Veilles technologiques</span>
                <strong><?= $veilleCount ?></strong>
                <span class="admin-overview-detail">Fiches BTS SIO enregistrées</span>
            </a>
        </section>

        <div class="admin-dashboard-columns">
            <section class="admin-card admin-recent-card">
                <div class="admin-section-heading">
                    <div>
                        <span class="admin-eyebrow">Activité récente</span>
                        <h2>Messages reçus</h2>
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
                                        <strong><?= $escapeDashboard((string) ($message['subject'] ?: 'Demande de contact')) ?></strong>
                                        <span class="admin-status-pill <?= $isUnread ? 'is-unread' : 'is-read' ?>">
                                            <i class="<?= $isUnread ? 'fas fa-envelope' : 'fas fa-check-circle' ?>" aria-hidden="true"></i>
                                            <?= $isUnread ? 'Non lu' : 'Lu' ?>
                                        </span>
                                    </span>
                                    <span class="admin-recent-message-meta">
                                        <?= $escapeDashboard((string) $message['name']) ?>
                                        <span aria-hidden="true">·</span>
                                        <?= $escapeDashboard($typeLabels[$message['message_type']] ?? (string) $message['message_type']) ?>
                                        <span aria-hidden="true">·</span>
                                        <?= $escapeDashboard(contactFormatDate((string) $message['created_at'])) ?>
                                    </span>
                                </span>
                                <i class="fas fa-chevron-right admin-recent-message-arrow" aria-hidden="true"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="admin-card admin-shortcuts-card">
                <span class="admin-eyebrow">Raccourcis</span>
                <h2>Gérer le site</h2>
                <a class="admin-shortcut" href="/admin/messages?filter=unread">
                    <span><i class="fas fa-inbox"></i></span>
                    <span><strong>Messages à traiter</strong><small><?= $contactStats['unread'] ?> non lu<?= $contactStats['unread'] > 1 ? 's' : '' ?></small></span>
                    <i class="fas fa-arrow-right"></i>
                </a>
                <a class="admin-shortcut" href="/admin/realisations">
                    <span><i class="fas fa-briefcase"></i></span>
                    <span><strong>Réalisations</strong><small>Modifier le portfolio BTS SIO</small></span>
                    <i class="fas fa-arrow-right"></i>
                </a>
                <a class="admin-shortcut" href="/admin/veilles">
                    <span><i class="fas fa-lightbulb"></i></span>
                    <span><strong>Veilles technologiques</strong><small>Gérer les contenus de veille</small></span>
                    <i class="fas fa-arrow-right"></i>
                </a>
                <div class="admin-dashboard-tip">
                    <i class="fas fa-circle-info" aria-hidden="true"></i>
                    <p>Le statut d’une notification ne change pas celui du message associé.</p>
                </div>
            </section>
        </div>
    </main>
</div>
