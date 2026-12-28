<?php if ($page_heading): ?>
    <div class="page-header">
        <h1><?= htmlspecialchars($page_heading['before'], ENT_QUOTES, 'UTF-8') ?><span><?= htmlspecialchars($page_heading['highlight'], ENT_QUOTES, 'UTF-8') ?></span><?= htmlspecialchars($page_heading['after'] ?? '', ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= $page_description ?></p>
    </div>
<?php endif; ?>
