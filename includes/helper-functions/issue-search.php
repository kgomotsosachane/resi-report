<?php
declare(strict_types=1);

// ---- Issue search and filters  ----

function issueFilterSql(int $residenceId, array $f, array &$params): string
{
    $where  = 'i.residence_id = :rid';
    $params = ['rid' => $residenceId];

    $q = trim((string) ($f['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $where .= ' AND (i.title LIKE :q1 OR i.description LIKE :q2 OR i.room LIKE :q3
                         OR i.category LIKE :q4 OR u.full_name LIKE :q5)';
        $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like];
    }

    $status = (string) ($f['status'] ?? '');
    if (in_array($status, ['open', 'assigned', 'in_progress', 'resolved'], true)) {
        $where .= ' AND i.status = :status';
        $params['status'] = $status;
    }

    $priority = (string) ($f['priority'] ?? '');
    if (in_array($priority, issueUrgencies(), true)) {
        $where .= ' AND i.urgency = :urgency';
        $params['urgency'] = $priority;
    }

    $assigned = trim((string) ($f['assigned'] ?? ''));
    if ($assigned === 'unassigned') {
        $where .= ' AND i.assigned_user_id IS NULL AND (i.assigned_to IS NULL OR i.assigned_to = "")';
    } elseif ($assigned !== '') {
        $where .= ' AND (c.full_name = :assigned1 OR (i.assigned_user_id IS NULL AND i.assigned_to = :assigned2))';
        $params['assigned1'] = $assigned;
        $params['assigned2'] = $assigned;
    }

    return $where;
}

// Search issues by status, priority and assignee
function searchResidenceIssues(int $residenceId, array $filters = [], int $limit = 200): array
{
    $params = [];
    $where  = issueFilterSql($residenceId, $filters, $params);

    $stmt = getDB()->prepare(
        'SELECT i.id, i.title, i.category, i.room, i.urgency, i.status,
                COALESCE(c.full_name, i.assigned_to) AS assigned_to,
                i.created_at, i.resolved_at, u.full_name
         FROM issues i
         JOIN users u ON u.id = i.user_id
         LEFT JOIN users c ON c.id = i.assigned_user_id
         WHERE ' . $where . '
         ORDER BY i.status = "resolved", i.urgency = "urgent" DESC, i.created_at DESC
         LIMIT ' . (int) $limit
    );
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Count issues that match the same filters
function countResidenceIssues(int $residenceId, array $filters = []): int
{
    $params = [];
    $where  = issueFilterSql($residenceId, $filters, $params);

    $stmt = getDB()->prepare(
        'SELECT COUNT(*) FROM issues i
         JOIN users u ON u.id = i.user_id
         LEFT JOIN users c ON c.id = i.assigned_user_id
         WHERE ' . $where
    );
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function getResidenceAssignees(int $residenceId): array
{
    $stmt = getDB()->prepare(
        'SELECT DISTINCT COALESCE(c.full_name, i.assigned_to) AS assignee
         FROM issues i
         LEFT JOIN users c ON c.id = i.assigned_user_id
         WHERE i.residence_id = ?
           AND (i.assigned_user_id IS NOT NULL OR (i.assigned_to IS NOT NULL AND i.assigned_to <> ""))
         ORDER BY assignee'
    );
    $stmt->execute([$residenceId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}