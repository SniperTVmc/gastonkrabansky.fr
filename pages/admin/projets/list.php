<?php

$items = adminLoadProjets();
$saved = isset($_GET['saved']);
$deleted = isset($_GET['deleted']);
$error = '';
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La session a expiré. Rechargez la page et recommencez.';
    } elseif (adminDeleteProjet(trim((string) ($_POST['id'] ?? '')))) {
        header('Location: /admin/projets?deleted=1');
        exit;
    } else {
        $error = 'Impossible de supprimer ce projet.';
    }
}
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper">
        <div class="admin-page-heading admin-realisation-heading">
            <div>
                <span class="admin-eyebrow">Gestion des contenus · Portfolio</span>
                <h1>Projets</h1>
                <p>Modifiez les projets, leurs technologies et leurs sections affichés sur le site.</p>
            </div>
            <a class="btn btn-fill" href="/admin/projets/new"><i class="fas fa-plus" aria-hidden="true"></i> Ajouter un projet</a>
        </div>

        <?php if ($saved): ?>
            <div class="admin-notice admin-notice-success" role="status">Le projet a été enregistré.</div>
        <?php endif; ?>
        <?php if ($deleted): ?>
            <div class="admin-notice admin-notice-success" role="status">Le projet a été supprimé.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="admin-notice admin-notice-warning" role="alert"><?= $e($error) ?></div>
        <?php endif; ?>

        <section class="admin-card admin-project-library" aria-label="Projets enregistrés">
            <div class="admin-realisation-list-heading">
                <div>
                    <span class="admin-eyebrow">Bibliothèque</span>
                    <h2>Vos projets</h2>
                    <p>Les fiches sont affichées selon leur rang, du plus élevé au plus faible.</p>
                </div>
                <span class="admin-realisation-count"><i class="fas fa-layer-group" aria-hidden="true"></i> <?= count($items) ?> fiche<?= count($items) > 1 ? 's' : '' ?></span>
            </div>
            <?php if (!$items): ?>
                <div class="admin-empty-state admin-realisation-empty">
                    <i class="fas fa-folder-open" aria-hidden="true"></i>
                    <h3>Aucun projet pour le moment</h3>
                    <p>Ajoutez un premier projet pour le présenter sur le site.</p>
                    <a class="btn btn-outline sm" href="/admin/projets/new"><i class="fas fa-plus" aria-hidden="true"></i> Créer un projet</a>
                </div>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <?php
                        $id = (string) ($item['id'] ?? '');
                        $period = (string) (($item['stat_tags'][0] ?? '') ?: 'Période non renseignée');
                        $technologies = implode(', ', array_map('strval', (array) ($item['tech_tags'] ?? [])));
                    ?>
                    <article class="admin-realisation-row">
                        <div class="admin-realisation-row-main">
                            <span class="admin-realisation-row-icon"><i class="fas fa-diagram-project" aria-hidden="true"></i></span>
                            <div class="admin-realisation-row-copy">
                                <div class="admin-realisation-row-title">
                                    <h3><?= $e($item['title'] ?? $id) ?></h3>
                                    <code><?= $e($id) ?></code>
                                </div>
                                <div class="admin-realisation-row-meta">
                                    <span><i class="far fa-calendar" aria-hidden="true"></i> <?= $e($period) ?></span>
                                    <?php if ($technologies !== ''): ?>
                                        <span><i class="fas fa-code" aria-hidden="true"></i> <?= $e($technologies) ?></span>
                                    <?php endif; ?>
                                    <span><i class="fas fa-arrow-down-1-9" aria-hidden="true"></i> Rang <?= (int) ($item['rank'] ?? 0) ?></span>
                                </div>
                                <?php if (!empty($item['updated_at'])): ?>
                                    <small class="admin-updated-at"><i class="far fa-clock" aria-hidden="true"></i> Modifié le <?= $e(adminFormatUpdatedAt((string) $item['updated_at'])) ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="admin-row-actions">
                            <a class="btn btn-outline sm" href="/admin/projets/<?= rawurlencode($id) ?>"><i class="fas fa-pen" aria-hidden="true"></i> Modifier</a>
                            <form method="post" class="admin-delete-form" data-confirm="Supprimer définitivement ce projet ?">
                                <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>">
                                <input type="hidden" name="id" value="<?= $e($id) ?>">
                                <button class="btn btn-danger sm" type="submit"><i class="fas fa-trash" aria-hidden="true"></i> Supprimer</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</div>
