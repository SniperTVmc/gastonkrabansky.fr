<?php

function contactVerifyCaptcha(string $token): bool
{
    $secret = getenv('HCAPTCHA_SECRET_KEY') ?: '';
    if ($secret === '' || $token === '') {
        return false;
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query([
                'secret' => $secret,
                'response' => $token,
                'remoteip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ]),
            'timeout' => 8,
            'ignore_errors' => true,
        ],
    ]);
    $response = @file_get_contents('https://api.hcaptcha.com/siteverify', false, $context);
    if (!is_string($response)) {
        return false;
    }

    $result = json_decode($response, true);
    return is_array($result) && ($result['success'] ?? false) === true;
}

function createNotification(PDO $pdo, int $userId, string $type, string $title, string $message, ?string $link = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, type, title, message, link)
         VALUES (:user_id, :type, :title, :message, :link)'
    );
    $stmt->execute([
        'user_id' => $userId,
        'type' => $type,
        'title' => $title,
        'message' => $message,
        'link' => $link,
    ]);
}

function contactSaveMessage(array $message): void
{
    $pdo = databaseConnection();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO contact_messages (name, email, subject, message_type, message)
             VALUES (:name, :email, :subject, :message_type, :message)'
        );
        $stmt->execute($message);
        $messageId = (int) $pdo->lastInsertId();

        $users = $pdo->query('SELECT id FROM users')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($users as $userId) {
            createNotification(
                $pdo,
                (int) $userId,
                'contact_message',
                'Nouveau message de contact',
                $message['name'] . ' — ' . $message['subject'],
                '/admin/messages/' . $messageId
            );
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function adminNotificationUserId(?PDO $pdo = null): ?int
{
    $pdo = $pdo ?? databaseConnection();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username');
    $stmt->execute(['username' => (string) ($_SESSION['admin_user'] ?? '')]);
    $userId = $stmt->fetchColumn();
    return $userId === false ? null : (int) $userId;
}

function adminUnreadNotificationCount(): int
{
    $pdo = databaseConnection();
    $userId = adminNotificationUserId($pdo);
    if ($userId === null) {
        return 0;
    }

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND read_at IS NULL'
    );
    $stmt->execute(['user_id' => $userId]);
    return (int) $stmt->fetchColumn();
}

function adminLoadNotifications(bool $unreadOnly = false, int $limit = 100): array
{
    $pdo = databaseConnection();
    $userId = adminNotificationUserId($pdo);
    if ($userId === null) {
        return [];
    }

    $limit = max(1, min($limit, 100));
    $sql = 'SELECT id, type, title, message, link, read_at, created_at
            FROM notifications WHERE user_id = :user_id';
    if ($unreadOnly) {
        $sql .= ' AND read_at IS NULL';
    }
    $sql .= ' ORDER BY created_at DESC, id DESC LIMIT ' . $limit;
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['user_id' => $userId]);
    return $stmt->fetchAll();
}

function adminNotificationWidgetData(): array
{
    $pdo = databaseConnection();
    $userId = adminNotificationUserId($pdo);
    if ($userId === null) {
        return ['unread_count' => 0, 'notifications' => []];
    }

    $countStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND read_at IS NULL'
    );
    $countStmt->execute(['user_id' => $userId]);

    $notificationStmt = $pdo->prepare(
        'SELECT id, type, title, message, link, read_at, created_at
         FROM notifications
         WHERE user_id = :user_id AND read_at IS NULL
         ORDER BY created_at DESC, id DESC LIMIT 4'
    );
    $notificationStmt->execute(['user_id' => $userId]);
    return [
        'unread_count' => (int) $countStmt->fetchColumn(),
        'notifications' => $notificationStmt->fetchAll(),
    ];
}

function adminMarkAllNotificationsRead(): int
{
    $pdo = databaseConnection();
    $userId = adminNotificationUserId($pdo);
    if ($userId === null) {
        return 0;
    }

    $stmt = $pdo->prepare(
        'UPDATE notifications SET read_at = :read_at WHERE user_id = :user_id AND read_at IS NULL'
    );
    $stmt->execute([
        'read_at' => date('Y-m-d H:i:s'),
        'user_id' => $userId,
    ]);
    return $stmt->rowCount();
}

function adminSetNotificationRead(int $id, bool $isRead): bool
{
    $pdo = databaseConnection();
    $userId = adminNotificationUserId($pdo);
    if ($userId === null) {
        return false;
    }

    $stmt = $pdo->prepare(
        'UPDATE notifications SET read_at = :read_at WHERE id = :id AND user_id = :user_id'
    );
    $stmt->execute([
        'read_at' => $isRead ? date('Y-m-d H:i:s') : null,
        'id' => $id,
        'user_id' => $userId,
    ]);
    return $stmt->rowCount() > 0;
}

function adminContactMessageFilterSql(string $search, string $type, string $status, array &$parameters): string
{
    $conditions = [];
    if ($status === 'unread') {
        $conditions[] = 'read_at IS NULL';
    }

    if (in_array($type, ['project', 'professional', 'question', 'other'], true)) {
        $conditions[] = 'message_type = :message_type';
        $parameters['message_type'] = $type;
    }

    $search = trim($search);
    if ($search !== '') {
        $pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $conditions[] = "(subject LIKE :search_subject ESCAPE '!'
            OR message LIKE :search_message ESCAPE '!'
            OR name LIKE :search_name ESCAPE '!'
            OR email LIKE :search_email ESCAPE '!')";
        $parameters['search_subject'] = $pattern;
        $parameters['search_message'] = $pattern;
        $parameters['search_name'] = $pattern;
        $parameters['search_email'] = $pattern;
    }

    return $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
}

function adminLoadContactMessages(
    string $search = '',
    string $type = '',
    string $status = 'all',
    string $sort = 'newest'
): array {
    $sorts = [
        'newest' => 'created_at DESC, id DESC',
        'oldest' => 'created_at ASC, id ASC',
        'subject_asc' => 'subject ASC, id DESC',
        'subject_desc' => 'subject DESC, id DESC',
    ];
    $parameters = [];
    $where = adminContactMessageFilterSql($search, $type, $status, $parameters);
    $orderBy = $sorts[$sort] ?? $sorts['newest'];
    $stmt = databaseConnection()->prepare(
        'SELECT id, name, email, subject, message_type, message, created_at, read_at
         FROM contact_messages' . $where . ' ORDER BY ' . $orderBy
    );
    $stmt->execute($parameters);
    return $stmt->fetchAll();
}

function adminContactMessageStats(): array
{
    $result = databaseConnection()->query(
        'SELECT COUNT(*) AS total, COALESCE(SUM(read_at IS NULL), 0) AS unread
         FROM contact_messages'
    )->fetch();
    return [
        'total' => (int) ($result['total'] ?? 0),
        'unread' => (int) ($result['unread'] ?? 0),
    ];
}

function adminLoadRecentContactMessages(int $limit = 5): array
{
    $limit = max(1, min($limit, 20));
    $stmt = databaseConnection()->query(
        'SELECT id, name, email, subject, message_type, created_at, read_at
         FROM contact_messages ORDER BY created_at DESC, id DESC LIMIT ' . $limit
    );
    return $stmt->fetchAll();
}

function adminLoadContactMessage(int $id): ?array
{
    $stmt = databaseConnection()->prepare(
        'SELECT id, name, email, subject, message_type, message, created_at, read_at
         FROM contact_messages WHERE id = :id'
    );
    $stmt->execute(['id' => $id]);
    $message = $stmt->fetch();
    return $message ?: null;
}

function adminSetContactMessageRead(int $id, bool $isRead): bool
{
    $stmt = databaseConnection()->prepare(
        'UPDATE contact_messages SET read_at = :read_at WHERE id = :id'
    );
    $stmt->execute([
        'read_at' => $isRead ? date('Y-m-d H:i:s') : null,
        'id' => $id,
    ]);
    return $stmt->rowCount() > 0;
}

function adminDeleteContactMessage(int $id): bool
{
    $pdo = databaseConnection();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('DELETE FROM contact_messages WHERE id = :id');
 $stmt->execute(['id' => $id]);
        $deleted = $stmt->rowCount() > 0;

        $pdo->prepare("DELETE FROM notifications WHERE type = 'contact_message' AND link = :link")
            ->execute(['link' => '/admin/messages/' . $id]);

        $pdo->commit();
 return $deleted;
    } catch (Throwable $exception) {
 if ($pdo->inTransaction()) {
     $pdo->rollBack();
 }
        error_log('Unable to delete contact message: ' . $exception->getMessage());
        return false;
    }
}

function contactFormatDate(string $value): string
{
    $date = DateTime::createFromFormat('Y-m-d H:i:s', $value);
    return $date ? $date->format('d/m/Y à H:i') : $value;
}
