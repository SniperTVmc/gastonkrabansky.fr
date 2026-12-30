<?php

$items = adminLoadExperiences();
$categories = adminExperienceCategories();
$groups = [
    'work' => [
        'title' => 'Expériences professionnelles',
        'description' => 'Stages et emplois affichés dans l’onglet « Professionnel » de la page Expériences.',
        'icon' => 'fa-briefcase',
    ],
    'school' => [
        'title' => 'Parcours scolaire',
        'description' => 'Formations et diplômes affichés dans l’onglet « Scolaire » de la page Expériences.',
        'icon' => 'fa-graduation-cap',
    ],
];
$itemsByCategory = ['work' => [], 'school' => []];
foreach ($items as $item) {
    $itemsByCategory[(string) ($item['category'] ?? 'school')][] = $item;
}
$saved = isset($_GET['saved']);
$deleted = isset($_GET['deleted']);
$error = '';
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La session a expiré. Rechargez la page et recommencez.';
    } elseif (adminDeleteExperience(trim((string) ($_POST['id'] ?? '')))) {
        header('Location: /admin/experiences?deleted=1');
        exit;
    } else {
        $error = 'Impossible de supprimer cette expérience.';
    }
}
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper">
        <div class="admin-page-heading admin-realisation-heading">
            <div>
                <span class="admin-eyebrow">Gestion des contenus · Portfolio</span>
                <h1>Expériences</h1>
                <p>Modifiez les expériences professionnelles et scolaires affichées dans votre parcours.</p>
            </div>
            <a class="btn btn-fill" href="/admin/experiences/new"><i class="fas fa-plus" aria-hidden="true"></i> Ajouter une expérience</a>
        </div>

        <?php if ($saved): ?>
            <div class="admin-notice admin-notice-success" role="status">L’expérience a été enregistrée.</div>
        <?php endif; ?>
        <?php if ($deleted): ?>
            <div class="admin-notice admin-notice-success" role="status">L’expérience a été supprimée.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="admin-notice admin-notice-warning" role="alert"><?= $e($error) ?></div>
        <?php endif; ?>

        <?php foreach ($groups as $category => $group): ?>
            <?php $groupItems = $itemsByCategory[$category] ?? []; ?>
            <section class="admin-card admin-project-library" aria-label="<?= $e($group['title']) ?>">
                <div class="admin-realisation-list-heading">
                    <div>
                        <span class="admin-eyebrow"><?= $e($categories[$category] ?? $category) ?></span>
                        <h2><?= $e($group['title']) ?></h2>
                        <p><?= $e($group['description']) ?> Triées par rang décroissant.</p>
                    </div>
                    <div class="admin-row-actions">
                        <span class="admin-realisation-count"><i class="fas <?= $e($group['icon']) ?>" aria-hidden="true"></i> <?= count($groupItems) ?> fiche<?= count($groupItems) > 1 ? 's' : '' ?></span>
                        <a class="btn btn-outline sm" href="/admin/experiences/new?type=<?= $e($category) ?>"><i class="fas fa-plus" aria-hidden="true"></i> Ajouter</a>
                    </div>
                </div>
                <?php if (!$groupItems): ?>
                    <div class="admin-empty-state admin-realisation-empty">
                        <i class="fas fa-folder-open" aria-hidden="true"></i>
                        <h3>Aucune fiche pour le moment</h3>
                        <p>Ajoutez une première fiche pour remplir cette section du parcours.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($groupItems as $item): ?>
                        <?php $id = (string) ($item['id'] ?? ''); ?>
                        <article class="admin-realisation-row">
                            <div class="admin-realisation-row-main">
                                <span class="admin-realisation-row-icon"><i class="fas <?= $e($group['icon']) ?>" aria-hidden="true"></i></span>
                                <div class="admin-realisation-row-copy">
                                    <div class="admin-realisation-row-title">
                                        <h3><?= $e($item['title'] ?? $id) ?></h3>
                                        <code><?= $e($id) ?></code>
                                    </div>
                                    <div class="admin-realisation-row-meta">
                                        <span><i class="far fa-calendar" aria-hidden="true"></i> <?= $e($item['meta']['period'] ?? 'Période non renseignée') ?></span>
                                        <?php if (!empty($item['meta']['location'])): ?>
                                            <span><i class="fas fa-location-dot" aria-hidden="true"></i> <?= $e($item['meta']['location']) ?></span>
                                        <?php endif; ?>
                                        <span><i class="fas fa-arrow-down-1-9" aria-hidden="true"></i> Rang <?= (int) ($item['rank'] ?? 0) ?></span>
                                    </div>
                                    <?php if (!empty($item['updated_at'])): ?>
                                        <small class="admin-updated-at"><i class="far fa-clock" aria-hidden="true"></i> Modifiée le <?= $e(adminFormatUpdatedAt((string) $item['updated_at'])) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="admin-row-actions">
                                <a class="btn btn-outline sm" href="/admin/experiences/<?= rawurlencode($id) ?>"><i class="fas fa-pen" aria-hidden="true"></i> Modifier</a>
                                <form method="post" class="admin-delete-form" data-confirm="Supprimer définitivement cette expérience ?">
                                    <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>">
                                    <input type="hidden" name="id" value="<?= $e($id) ?>">
                                    <button class="btn btn-danger sm" type="submit"><i class="fas fa-trash" aria-hidden="true"></i> Supprimer</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </main>
</div>
