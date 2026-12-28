<!DOCTYPE html>
<html lang="fr">
<?php include $viewRoot . '/partials/head.php'; ?>
<body data-page="<?= htmlspecialchars($page_data_name, ENT_QUOTES, 'UTF-8') ?>">
<?php include $viewRoot . '/partials/site-navigation.php'; ?>
<?= $content ?>
<?php include $viewRoot . '/partials/site-footer.php'; ?>
<?php include $viewRoot . '/partials/page-scripts.php'; ?>
</body>
</html>
