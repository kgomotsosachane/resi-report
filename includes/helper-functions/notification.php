<?php
declare(strict_types=1);

// ---- Notifications ----

// Save a notification for one user
function addNotification(int $userId, string $type, string $title, string $body = '', ?string $link = null, ?int $issueId = null): void
{
    try {
        getDB()->prepare(
            'INSERT INTO notifications (user_id, issue_id, type, title, body, link) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $userId,
            $issueId,
            $type,
            mb_substr($title, 0, 150),
            $body !== '' ? mb_substr($body, 0, 300) : null,
            $link,
        ]);

        if (NOTIFY_BY_EMAIL) {
            $stmt = getDB()->prepare('SELECT email FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            $email = (string) $stmt->fetchColumn();
            if ($email !== '') {
                @mail($email, 'ResiReport: ' . $title, $body . "\n\nOpen ResiReport to see the details.", 'From: no-reply@resireport.local');
            }
        }
    } catch (Throwable $e) {
        error_log('addNotification failed (run database/features.sql?): ' . $e->getMessage());
    }
}

// Notify every landlord of a residence
function notifyResidenceLandlords(int $residenceId, string $type, string $title, string $body = '', ?string $link = null, ?int $issueId = null): void
{
    try {
        $stmt = getDB()->prepare('SELECT id FROM users WHERE residence_id = ? AND role IN ("landlord", "admin")');
        $stmt->execute([$residenceId]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $landlordId) {
            addNotification((int) $landlordId, $type, $title, $body, $link, $issueId);
        }
    } catch (Throwable $e) {
        error_log('notifyResidenceLandlords failed: ' . $e->getMessage());
    }
}

// Number of unread notifications
function countUnreadNotifications(int $userId): int
{
    try {
        $stmt = getDB()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

// Latest notifications for a user
function getNotifications(int $userId, int $limit = 30): array
{
    try {
        $stmt = getDB()->prepare(
            'SELECT id, type, title, body, link, is_read, created_at
             FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

// Mark all as read
function markNotificationsRead(int $userId): void
{
    try {
        getDB()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0')->execute([$userId]);
    } catch (Throwable $e) {
        error_log('markNotificationsRead failed: ' . $e->getMessage());
    }
}