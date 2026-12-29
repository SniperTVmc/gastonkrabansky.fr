<?php

$items = adminLoadRealisations();
$saved = isset($_GET['saved']);
$deleted = isset($_GET['deleted']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La session a expiré. Rechargez la page et recommencez.';
    } elseif (adminDeleteRealisation(trim((string) ($_POST['id'] ?? '')))) {
        header('Location: /admin/realisations?deleted=1');
        exit;
    } else {
        $error = 'Impossible de supprimer cette réalisation.';
    }
}
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper">
        <div class="admin-page-heading admin-realisation-heading">
            <div>
                <span class="admin-eyebrow">Gestion des contenus · BTS SIO</span>
                <h1>Réalisations</h1>
                <p>Modifiez les projets présentés sur le site et les compétences associées.</p>
            </div>
            <a class="btn btn-fill" href="/admin/realisations/new"><i class="fas fa-plus" aria-hidden="true"></i> Ajouter une réalisation</a>
        </div>

        <?php if ($saved): ?>
            <div class="admin-notice admin-notice-success" role="status">La réalisation a été enregistrée.</div>
        <?php endif; ?>
        <?php if ($deleted): ?>
            <div class="admin-notice admin-notice-success" role="status">La réalisation a été supprimée.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="admin-notice admin-notice-warning" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <section class="admin-card admin-project-library" aria-label="Réalisations enregistrées">
            <div class="admin-realisation-list-heading">
                <div>
                    <span class="admin-eyebrow">Bibliothèque</span>
                    <h2>Vos réalisations</h2>
                    <p>Les fiches sont affichées sur le site selon leur rang.</p>
                </div>
                <span class="admin-realisation-count"><i class="fas fa-layer-group" aria-hidden="true"></i> <?= count($items) ?> fiche<?= count($items) > 1 ? 's' : '' ?></span>
            </div>
            <?php if (!$items): ?>
                <div class="admin-empty-state admin-realisation-empty">
                    <i class="fas fa-folder-open" aria-hidden="true"></i>
                    <h3>Aucune réalisation pour le moment</h3>
                    <p>Ajoutez une première fiche pour la présenter sur le site.</p>
                    <a class="btn btn-outline sm" href="/admin/realisations/new"><i class="fas fa-plus" aria-hidden="true"></i> Créer une réalisation</a>
                </div>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <?php $id = (string) ($item['id'] ?? ''); ?>
                    <article class="admin-realisation-row">
                        <div class="admin-realisation-row-main">
                            <span class="admin-realisation-row-icon">
                                <i class="<?= htmlspecialchars((string) ($item['icon'] ?? 'fas fa-laptop-code'), ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                            </span>
                            <div class="admin-realisation-row-copy">
                                <div class="admin-realisation-row-title">
                                    <h3><?= htmlspecialchars((string) ($item['title'] ?? $id), ENT_QUOTES, 'UTF-8') ?></h3>
                                    <code><?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?></code>
                                </div>
                                <div class="admin-realisation-row-meta">
                                    <span><i class="far fa-calendar" aria-hidden="true"></i> <?= htmlspecialchars((string) ($item['period'] ?? 'Période non renseignée'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span><i class="fas fa-arrow-down-1-9" aria-hidden="true"></i> Rang <?= (int) ($item['rank'] ?? 0) ?></span>
                                </div>
                                <?php if (!empty($item['updated_at'])): ?>
                                    <small class="admin-updated-at"><i class="far fa-clock" aria-hidden="true"></i> Modifiée le <?= htmlspecialchars(adminFormatUpdatedAt((string) $item['updated_at']), ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="admin-row-actions">
                            <a class="btn btn-outline sm" href="/admin/realisations/<?= rawurlencode($id) ?>"><i class="fas fa-pen" aria-hidden="true"></i> Modifier</a>
                            <form method="post" class="admin-delete-form" data-confirm="Supprimer définitivement cette réalisation ?">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="id" value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn btn-danger sm" type="submit"><i class="fas fa-trash" aria-hidden="true"></i> Supprimer</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</div>
