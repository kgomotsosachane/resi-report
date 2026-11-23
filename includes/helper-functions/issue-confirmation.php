<?php
declare(strict_types=1);

// ---- Confirm the fix ----

// One of the resident's own issues
function getUserIssue(int $issueId, int $userId): ?array
{
    $stmt = getDB()->prepare(
        'SELECT i.*, c.full_name AS caretaker_name
         FROM issues i
         LEFT JOIN users c ON c.id = i.assigned_user_id
         WHERE i.id = ? AND i.user_id = ? LIMIT 1'
    );
    $stmt->execute([$issueId, $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    if (!empty($row['caretaker_name'])) {
        $row['assigned_to'] = $row['caretaker_name'];
    }
    return $row;
}

// Resident confirm if their issue was fixed
function confirmIssueFixed(int $issueId, int $userId): bool
{
    $issue = getUserIssue($issueId, $userId);
    if (!$issue || $issue['status'] !== 'resolved' || !empty($issue['confirmed_at'])) {
        return false;
    }

    getDB()->prepare('UPDATE issues SET confirmed_at = NOW() WHERE id = ? AND user_id = ?')
           ->execute([$issueId, $userId]);

    logIssueEvent($issueId, $userId, 'confirmed', 'resolved', null);
    notifyResidenceLandlords(
        (int) $issue['residence_id'],
        'issue_confirmed',
        'Fix confirmed: ' . $issue['title'],
        'Room ' . $issue['room'] . ' confirmed the problem is sorted.',
        'landlord/issue.php?id=' . $issueId,
        $issueId
    );
    return true;
}

// Resident reopen issues if not resolved
function reopenIssue(int $issueId, int $userId, string $note = ''): bool
{
    $issue = getUserIssue($issueId, $userId);
    if (!$issue || $issue['status'] !== 'resolved' || !empty($issue['confirmed_at'])) {
        return false;
    }

    $note = mb_substr(trim($note), 0, 500);

    getDB()->prepare(
        'UPDATE issues SET status = "open", resolved_at = NULL, confirmed_at = NULL WHERE id = ? AND user_id = ?'
    )->execute([$issueId, $userId]);

    logIssueEvent($issueId, $userId, 'reopened', 'open', $note);
    notifyResidenceLandlords(
        (int) $issue['residence_id'],
        'issue_reopened',
        'Reopened: ' . $issue['title'],
        'Room ' . $issue['room'] . ' says it is not fixed' . ($note !== '' ? ': ' . $note : '.'),
        'landlord/issue.php?id=' . $issueId,
        $issueId
    );
    return true;
}