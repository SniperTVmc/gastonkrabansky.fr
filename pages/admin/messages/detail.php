<?php

$messageId = (int) ($routeParams['id'] ?? 0);
$message = adminLoadContactMessage($messageId);
if (!$message) {
    $page_not_found = true;
    return;
}

$error = '';
$updated = isset($_GET['updated']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La session a expiré. Rechargez la page et recommencez.';
    } elseif (($_POST['action'] ?? '') === 'delete') {
        if (adminDeleteContactMessage($messageId)) {
     header('Location: /admin/messages?deleted=1');
     exit;
        }
        $error = 'Le message n’a pas pu être supprimé.';
    } else {
        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['read', 'unread'], true)) {
     $error = 'Statut de lecture invalide.';
        } elseif (!adminSetContactMessageRead($messageId, $status === 'read')) {
            $error = 'Le statut du message n’a pas pu être modifié.';
        } else {
     header('Location: /admin/messages/' . $messageId . '?updated=1');
            exit;
 }
    }
}

$typeLabels = [
    'project' => 'Projet',
    'professional' => 'Opportunité professionnelle',
    'question' => 'Question ou suggestion',
    'other' => 'Autre',
];
$replySubject = 'Re: ' . ((string) $message['subject'] !== '' ? (string) $message['subject'] : 'Demande de contact');
$replyBody = 'Bonjour ' . (string) $message['name'] . ',' . "\r\n\r\n";
$mailto = 'mailto:' . rawurlencode((string) $message['email'])
    . '?subject=' . rawurlencode($replySubject)
    . '&body=' . rawurlencode($replyBody);
$isRead = $message['read_at'] !== null;
$escapeAdmin = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper">
 <a href="/admin/messages" class="admin-back-link"><i class="fas fa-arrow-left" aria-hidden="true"></i> Retour à la boîte de réception</a>
 <div class="admin-message-heading">
     <div class="admin-message-heading-copy">
  <div class="admin-message-labels">
      <span class="admin-eyebrow">Message de contact</span>
      <span class="admin-category-pill"><?= $escapeAdmin($typeLabels[$message['message_type']] ?? (string) $message['message_type']) ?></span>
      <span class="admin-status-pill <?= $isRead ? 'is-read' : 'is-unread' ?>">
          <i class="<?= $isRead ? 'fas fa-check-circle' : 'fas fa-envelope' ?>" aria-hidden="true"></i>
   <?= $isRead ? 'Lu' : 'Non lu' ?>
      </span>
         </div>
         <h1><?= $escapeAdmin((string) ($message['subject'] ?: 'Demande de contact')) ?></h1>
         <p>Envoyé par <strong><?= $escapeAdmin((string) $message['name']) ?></strong> · <?= $escapeAdmin(contactFormatDate((string) $message['created_at'])) ?></p>
     </div>
     <a class="btn btn-fill admin-reply-button" href="<?= $escapeAdmin($mailto) ?>" target="_blank" rel="noopener noreferrer">
         <i class="fas fa-reply" aria-hidden="true"></i> Répondre par e-mail
     </a>
        </div>

 <?php if ($updated): ?><div class="admin-notice admin-notice-success" role="status">Le statut du message a été mis à jour.</div><?php endif; ?>
        <?php if ($error !== ''): ?><div class="admin-notice admin-notice-warning" role="alert"><?= $escapeAdmin($error) ?></div><?php endif; ?>

        <section class="admin-card admin-message-detail">
     <dl class="admin-message-meta">
         <div><dt>Nom / entreprise</dt><dd><?= $escapeAdmin((string) $message['name']) ?></dd></div>
         <div><dt>Adresse e-mail</dt><dd><a href="mailto:<?= $escapeAdmin((string) $message['email']) ?>"><?= $escapeAdmin((string) $message['email']) ?></a></dd></div>
     </dl>
     <h2>Contenu du message</h2>
     <div class="admin-message-body"><?= nl2br($escapeAdmin((string) $message['message'])) ?></div>
     <div class="admin-message-actions">
         <form method="post" class="admin-message-status">
      <input type="hidden" name="csrf_token" value="<?= $escapeAdmin(adminCsrfToken()) ?>">
      <input type="hidden" name="status" value="<?= $isRead ? 'unread' : 'read' ?>">
      <button type="submit" class="btn btn-outline sm">
          <?= $isRead ? 'Marquer comme non lu' : 'Marquer comme lu' ?>
      </button>
         </form>
  <form method="post" class="admin-delete-form" data-confirm="Supprimer définitivement ce message ? Cette action est irréversible.">
      <input type="hidden" name="csrf_token" value="<?= $escapeAdmin(adminCsrfToken()) ?>">
      <input type="hidden" name="action" value="delete">
      <button type="submit" class="btn btn-danger sm"><i class="fas fa-trash" aria-hidden="true"></i> Supprimer</button>
         </form>
            </div>
 </section>
    </main>
</div>
