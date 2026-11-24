<?php
declare(strict_types=1);

// ---- History ----

// Add a line to the issue history
function logIssueEvent(int $issueId, ?int $authorId, string $kind, ?string $status = null, ?string $note = null): void
{
    try {
        $note = $note !== null ? trim($note) : '';
        getDB()->prepare(
            'INSERT INTO issue_updates (issue_id, author_id, kind, status, note) VALUES (?, ?, ?, ?, ?)'
        )->execute([$issueId, $authorId, $kind, $status, $note !== '' ? mb_substr($note, 0, 500) : null]);
    } catch (Throwable $e) {
        error_log('logIssueEvent failed (run database/features.sql?): ' . $e->getMessage());
    }
}

// History of an issue, oldest first
function getIssueHistory(int $issueId): array
{
    try {
        $stmt = getDB()->prepare(
            'SELECT h.kind, h.status, h.note, h.created_at, u.full_name, u.role
             FROM issue_updates h
             LEFT JOIN users u ON u.id = h.author_id
             WHERE h.issue_id = ?
             ORDER BY h.created_at, h.id'
        );
        $stmt->execute([$issueId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('getIssueHistory failed (run database/features.sql?): ' . $e->getMessage());
        return [];
    }
}

function describeIssueEvent(array $event): string
{
    $labels = ['open' => 'open', 'assigned' => 'assigned', 'in_progress' => 'in progress', 'resolved' => 'resolved'];

    return match ($event['kind']) {
        'reported'  => 'Reported' . (!empty($event['full_name']) ? ' by ' . $event['full_name'] : ''),
        'assigned'  => !empty($event['note']) ? 'Assigned to ' . $event['note'] : 'Unassigned',
        'status'    => 'Marked ' . ($labels[$event['status'] ?? ''] ?? (string) $event['status']),
        'confirmed' => 'Resident confirmed it is fixed',
        'reopened'  => 'Resident reopened the issue',
        default     => 'Update',
    };
}