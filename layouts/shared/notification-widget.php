<?php

$notificationData = adminNotificationWidgetData();
$notificationCount = $notificationData['unread_count'];
$notificationPreview = $notificationData['notifications'];
$notificationWidgetId = $notificationWidgetId ?? 'notification-widget';
$notificationWidgetClass = $notificationWidgetClass ?? 'notification-widget--navbar';
$escapeNotification = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<div class="notification-widget <?= $escapeNotification($notificationWidgetClass) ?>" data-notification-widget>
    <button
        type="button"
        class="notification-trigger"
        aria-expanded="false"
        aria-controls="<?= $escapeNotification($notificationWidgetId) ?>-menu"
        aria-label="Notifications, <?= $notificationCount ?> notification<?= $notificationCount > 1 ? 's' : '' ?> non lue<?= $notificationCount > 1 ? 's' : '' ?>"
        title="Notifications"
    >
        <i class="fas fa-bell" aria-hidden="true"></i>
        <?php if ($notificationCount > 0): ?>
            <span class="notification-badge"><?= $notificationCount > 9 ? '9+' : $notificationCount ?></span>
        <?php endif; ?>
    </button>

    <section class="notification-menu" id="<?= $escapeNotification($notificationWidgetId) ?>-menu" hidden aria-label="Notifications non lues">
        <div class="notification-menu-heading">
            <h2>Notifications</h2>
            <?php if ($notificationCount > 0): ?><span><?= $notificationCount ?> non lue<?= $notificationCount > 1 ? 's' : '' ?></span><?php endif; ?>
        </div>

        <?php if (!$notificationPreview): ?>
            <p class="notification-empty"><i class="far fa-bell-slash" aria-hidden="true"></i> Pas de notification non lue.</p>
        <?php else: ?>
            <div class="notification-preview-list">
                <?php foreach ($notificationPreview as $notification): ?>
                    <article class="notification-preview">
                        <strong><?= $escapeNotification((string) $notification['title']) ?></strong>
                        <p><?= $escapeNotification((string) $notification['message']) ?></p>
                        <?php
                            $notificationLink = (string) ($notification['link'] ?? '');
                            $isLocalNotificationLink = str_starts_with($notificationLink, '/')
                                && !str_starts_with($notificationLink, '//')
                                && !str_contains($notificationLink, '\\');
                        ?>
                        <?php if ($isLocalNotificationLink): ?>
                            <a href="<?= $escapeNotification($notificationLink) ?>">Consulter <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <form method="post" action="/admin/notifications" class="notification-mark-all">
                <input type="hidden" name="csrf_token" value="<?= $escapeNotification(adminCsrfToken()) ?>">
                <input type="hidden" name="action" value="mark_all">
                <button type="submit">Tout marquer comme lu</button>
            </form>
        <?php endif; ?>

        <?php if ($notificationWidgetClass === 'notification-widget--account' || $notificationCount > 4): ?>
            <a class="notification-view-all" href="/admin/notifications">Voir toutes les notifications</a>
        <?php endif; ?>
    </section>
</div>
