<?php

$typeLabels = [
    'project' => 'Projet',
    'professional' => 'Opportunité professionnelle',
    'question' => 'Question ou suggestion',
    'other' => 'Autre',
];
$sortLabels = [
    'newest' => 'Plus récents',
    'oldest' => 'Plus anciens',
    'subject_asc' => 'Titre : A à Z',
    'subject_desc' => 'Titre : Z à A',
];
$searchValue = $_GET['q'] ?? '';
$search = is_string($searchValue) ? trim($searchValue) : '';
$typeValue = $_GET['type'] ?? '';
$selectedType = is_string($typeValue) && isset($typeLabels[$typeValue]) ? $typeValue : '';
$sortValue = $_GET['sort'] ?? 'newest';
$selectedSort = is_string($sortValue) && isset($sortLabels[$sortValue]) ? $sortValue : 'newest';
$filterValue = $_GET['filter'] ?? '';
$statusFilter = $filterValue === 'unread' ? 'unread' : 'all';

$messages = adminLoadContactMessages($search, $selectedType, $statusFilter, $selectedSort);
$stats = adminContactMessageStats();
$escapeAdmin = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$filterUrl = static function (string $status) use ($search, $selectedType, $selectedSort): string {
    $parameters = [];
    if ($search !== '') {
        $parameters['q'] = $search;
    }
    if ($selectedType !== '') {
        $parameters['type'] = $selectedType;
    }
    if ($selectedSort !== 'newest') {
        $parameters['sort'] = $selectedSort;
    }
    if ($status === 'unread') {
        $parameters['filter'] = 'unread';
    }
    return '/admin/messages' . ($parameters ? '?' . http_build_query($parameters) : '');
};
$hasSearchFilters = $search !== '' || $selectedType !== '' || $selectedSort !== 'newest';
$clearFiltersUrl = $statusFilter === 'unread' ? '/admin/messages?filter=unread' : '/admin/messages';
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper">
        <div class="admin-page-heading admin-messages-heading">
            <div>
                <span class="admin-eyebrow">Boîte de réception</span>
                <h1>Messages de contact</h1>
                <p>Recherchez dans les titres, le contenu et les coordonnées des expéditeurs.</p>
            </div>
            <nav class="admin-message-tabs" aria-label="Filtrer par statut de lecture">
                <a href="<?= $escapeAdmin($filterUrl('all')) ?>" class="<?= $statusFilter === 'all' ? 'active' : '' ?>" <?= $statusFilter === 'all' ? 'aria-current="page"' : '' ?>>
                    Tous les messages <span><?= $stats['total'] ?></span>
                </a>
                <a href="<?= $escapeAdmin($filterUrl('unread')) ?>" class="<?= $statusFilter === 'unread' ? 'active' : '' ?>" <?= $statusFilter === 'unread' ? 'aria-current="page"' : '' ?>>
                    Non lus <span><?= $stats['unread'] ?></span>
                </a>
            </nav>
        </div>

        <form class="admin-message-search" method="get" action="/admin/messages">
            <?php if ($statusFilter === 'unread'): ?><input type="hidden" name="filter" value="unread"><?php endif; ?>
            <label class="admin-search-input">
                <span class="sr-only">Rechercher dans les messages</span>
                <i class="fas fa-search" aria-hidden="true"></i>
                <input type="search" name="q" value="<?= $escapeAdmin($search) ?>" maxlength="150" placeholder="Titre, contenu, nom ou e-mail">
            </label>
            <label class="admin-filter-control">
                <span>Type</span>
                <select name="type">
                    <option value="">Tous les types</option>
                    <?php foreach ($typeLabels as $value => $label): ?>
                        <option value="<?= $escapeAdmin($value) ?>" <?= $selectedType === $value ? 'selected' : '' ?>><?= $escapeAdmin($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="admin-filter-control">
                <span>Trier par</span>
                <select name="sort">
                    <?php foreach ($sortLabels as $value => $label): ?>
                        <option value="<?= $escapeAdmin($value) ?>" <?= $selectedSort === $value ? 'selected' : '' ?>><?= $escapeAdmin($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn btn-fill sm"><i class="fas fa-filter" aria-hidden="true"></i> Appliquer</button>
            <?php if ($hasSearchFilters): ?>
                <a class="admin-clear-filters" href="<?= $escapeAdmin($clearFiltersUrl) ?>">Effacer</a>
            <?php endif; ?>
        </form>

        <?php if (isset($_GET['deleted'])): ?><div class="admin-notice admin-notice-success" role="status">Le message a été supprimé définitivement.</div><?php endif; ?>

        <p class="admin-result-count">
            <?= count($messages) ?> résultat<?= count($messages) > 1 ? 's' : '' ?>
            <?php if ($search !== ''): ?>pour « <?= $escapeAdmin($search) ?> »<?php endif; ?>
        </p>

        <section class="admin-card admin-contact-list" aria-label="Messages reçus">
            <?php if (!$messages): ?>
                <div class="admin-empty-state">
                    <i class="far fa-envelope-open" aria-hidden="true"></i>
                    <?php if ($hasSearchFilters): ?>
                        <h2>Aucun résultat</h2>
                        <p>Essayez d’autres mots-clés ou modifiez les filtres.</p>
                        <a class="btn btn-outline sm" href="<?= $escapeAdmin($clearFiltersUrl) ?>">Réinitialiser les filtres</a>
                    <?php elseif ($statusFilter === 'unread'): ?>
                        <h2>Aucun message non lu</h2>
                        <p>Tous les messages reçus ont été consultés.</p>
                    <?php else: ?>
                        <h2>Aucun message pour le moment</h2>
                        <p>Les messages envoyés via le formulaire apparaîtront ici.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $message): ?>
                    <?php $isUnread = $message['read_at'] === null; ?>
                    <article class="admin-contact-row <?= $isUnread ? 'is-unread' : 'is-read' ?>">
                        <div class="admin-contact-row-heading">
                            <h2><?= $escapeAdmin((string) ($message['subject'] ?: 'Demande de contact')) ?></h2>
                            <div class="admin-contact-badges">
                                <span class="admin-category-pill"><?= $escapeAdmin($typeLabels[$message['message_type']] ?? (string) $message['message_type']) ?></span>
                                <span class="admin-status-pill <?= $isUnread ? 'is-unread' : 'is-read' ?>">
                                    <i class="<?= $isUnread ? 'fas fa-envelope' : 'fas fa-check-circle' ?>" aria-hidden="true"></i>
                                    <?= $isUnread ? 'Non lu' : 'Lu' ?>
                                </span>
                            </div>
                        </div>
                        <p class="admin-contact-sender">
                            <strong><?= $escapeAdmin((string) $message['name']) ?></strong>
                            <span aria-hidden="true">·</span>
                            <a href="mailto:<?= $escapeAdmin((string) $message['email']) ?>"><?= $escapeAdmin((string) $message['email']) ?></a>
                        </p>
                        <p class="admin-contact-excerpt"><?= $escapeAdmin((string) $message['message']) ?></p>
                        <div class="admin-contact-row-footer">
                            <time datetime="<?= $escapeAdmin((string) $message['created_at']) ?>">
                                <i class="far fa-clock" aria-hidden="true"></i>
                                <?= $escapeAdmin(contactFormatDate((string) $message['created_at'])) ?>
                            </time>
                            <a class="btn btn-outline sm" href="/admin/messages/<?= (int) $message['id'] ?>">
                                Lire le message <i class="fas fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</div>
