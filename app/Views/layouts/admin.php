<!DOCTYPE html>
<html lang="fr">
<?php require $viewRoot . '/partials/admin-head.php'; ?>
<body data-page="<?= htmlspecialchars($pageName, ENT_QUOTES, 'UTF-8') ?>">
<?php if ($pageName === 'admin-login'): ?>
    <?= $content ?>
<?php else: ?>
    <?php require $viewRoot . '/partials/admin-navigation.php'; ?>
    <div class="admin-main-content">
        <?= $content ?>
        <?php require $viewRoot . '/partials/admin-footer.php'; ?>
    </div>
<?php endif; ?>
</body>
</html>
