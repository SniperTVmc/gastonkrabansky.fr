<?php

$notifications = adminLoadNotifications();
$unreadCount = adminUnreadNotificationCount();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La session a expiré. Rechargez la page et recommencez.';
    } elseif (($_POST['action'] ?? '') === 'mark_all') {
        adminMarkAllNotificationsRead();
        header('Location: /admin/notifications?updated=1');
        exit;
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        if ($id < 1 || !in_array($status, ['read', 'unread'], true)) {
            $error = 'Notification ou statut invalide.';
        } elseif (!adminSetNotificationRead($id, $status === 'read')) {
            $error = 'La notification n’a pas pu être modifiée.';
        } else {
            header('Location: /admin/notifications?updated=1');
            exit;
        }
    }
}
$escapeAdmin = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper">
        <div class="admin-page-heading">
            <div>
                <span class="admin-eyebrow">Centre de notifications</span>
                <h1>Notifications</h1>
                <p>Leur statut est indépendant du statut de lecture des formulaires.</p>
            </div>
            <form method="post" class="admin-inline-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="mark_all">
                <button type="submit" class="btn btn-outline sm" <?= $unreadCount === 0 ? 'disabled' : '' ?>>Tout marquer comme lues</button>
            </form>
        </div>

        <?php if (isset($_GET['updated'])): ?><div class="admin-notice admin-notice-success" role="status">La notification a été mise à jour.</div><?php endif; ?>
        <?php if ($error !== ''): ?><div class="admin-notice admin-notice-warning" role="alert"><?= $escapeAdmin($error) ?></div><?php endif; ?>

        <div class="admin-card admin-realisation-list">
            <?php if (!$notifications): ?>
                <div class="admin-empty-state">
                    <i class="far fa-bell-slash" aria-hidden="true"></i>
                    <h2>Aucune notification</h2>
                    <p>Les nouveaux événements du site apparaîtront ici.</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                    <article class="admin-realisation-row <?= $notification['read_at'] === null ? 'is-unread' : '' ?>">
                        <div>
                            <h2>
                                <span class="admin-list-title"><?= $escapeAdmin((string) $notification['title']) ?></span>
                                <span class="admin-status-pill <?= $notification['read_at'] === null ? 'is-unread' : 'is-read' ?>">
                                    <i class="<?= $notification['read_at'] === null ? 'fas fa-bell' : 'fas fa-check-circle' ?>" aria-hidden="true"></i>
                                    <?= $notification['read_at'] === null ? 'Non lue' : 'Lue' ?>
                                </span>
                            </h2>
                            <p><?= $escapeAdmin((string) $notification['message']) ?></p>
                            <small class="admin-updated-at"><?= $escapeAdmin(contactFormatDate((string) $notification['created_at'])) ?></small>
                            <?php if (str_starts_with((string) $notification['link'], '/') && !str_starts_with((string) $notification['link'], '//') && !str_contains((string) $notification['link'], '\\')): ?>
                                <p><a href="<?= $escapeAdmin((string) $notification['link']) ?>">Ouvrir</a></p>
                            <?php endif; ?>
                        </div>
                        <form method="post" class="admin-notification-status">
                            <input type="hidden" name="csrf_token" value="<?= $escapeAdmin(adminCsrfToken()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $notification['id'] ?>">
                            <input type="hidden" name="status" value="<?= $notification['read_at'] === null ? 'read' : 'unread' ?>">
                            <button type="submit" class="btn btn-outline sm">
                                <?= $notification['read_at'] === null ? 'Marquer comme lue' : 'Marquer comme non lue' ?>
                            </button>
                        </form>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>
