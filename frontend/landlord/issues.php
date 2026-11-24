<?php

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/dashboard-data.php';
require_once __DIR__ . '/../../includes/dash-helpers.php';

$user        = require_landlord();
$residence   = landlord_residence($user);
$residenceId = (int) $residence['id'];

$landlordName  = explode(' ', trim($user['name']))[0];
$residenceName = $residence['name'];

$filters = [
    'q'        => trim((string) ($_GET['q'] ?? '')),
    'status'   => (string) ($_GET['status'] ?? ''),
    'priority' => (string) ($_GET['priority'] ?? ''),
    'assigned' => trim((string) ($_GET['assigned'] ?? '')),
];
$hasFilters = (bool) array_filter($filters, fn ($v) => $v !== '');

$issues    = searchResidenceIssues($residenceId, $filters);
$shown     = count($issues);
$total     = countResidenceIssues($residenceId);
$assignees = getResidenceAssignees($residenceId);

$statuses = ['open' => 'Open', 'assigned' => 'Assigned', 'in_progress' => 'In progress', 'resolved' => 'Resolved'];

/* ---------- Page layout ---------- */
$counts  = dashIssueCounts($residenceId);
$pending = dashPendingResidents($residenceId);

$root       = '../../';
$title      = 'Issues';
$active     = 'issues';
$heading    = 'Issues';
$sub        = 'Every problem your residents have reported.';
$menuCounts = ['issues' => $counts['open'], 'residents' => count($pending)];

include '../../includes/dash-top.php';
?>

<!-- Search and filters -->
<form method="get" class="dfilters dfilters-issues">

    <div class="dfield">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Room, resident or keyword">
    </div>

    <div class="dfield">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All</option>
            <?php foreach ($statuses as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="dfield">
        <label for="priority">Priority</label>
        <select id="priority" name="priority">
            <option value="">All</option>
            <option value="urgent" <?= $filters['priority'] === 'urgent' ? 'selected' : '' ?>>Urgent</option>
            <option value="normal" <?= $filters['priority'] === 'normal' ? 'selected' : '' ?>>Normal</option>
        </select>
    </div>

    <div class="dfield">
        <label for="assigned">Assigned to</label>
        <select id="assigned" name="assigned">
            <option value="">Anyone</option>
            <option value="unassigned" <?= $filters['assigned'] === 'unassigned' ? 'selected' : '' ?>>Unassigned</option>
            <?php foreach ($assignees as $name): ?>
                <option value="<?= e($name) ?>" <?= $filters['assigned'] === $name ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <button type="submit" class="dbtn">Filter</button>
</form>

<!-- Results -->
<section class="dcard dash-section">
<?php if (!$issues): ?>
    <p class="dcard-pad"><?= $hasFilters ? 'No issues match your filters.' : 'No issues have been reported yet.' ?></p>
<?php else: ?>
    <table class="dt">
        <thead>
            <tr><th>Issue</th><th>Priority</th><th>Status</th><th>Assigned to</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($issues as $i): ?>
            <?php $isUrgent = $i['urgency'] === 'urgent' && $i['status'] !== 'resolved'; ?>
            <tr class="<?= $isUrgent ? 'is-urgent' : '' ?>">
                <td class="dt-main" data-label="Issue">
                    <strong><?= e($i['title']) ?></strong>
                    <small>
                        Room <?= e((string) $i['room']) ?> &middot; <?= e($i['category']) ?>
                        &middot; <?= e($i['full_name']) ?> &middot; <?= e(timeAgo($i['created_at'])) ?>
                    </small>
                </td>
                <td data-label="Priority"><?= priority_pill($i['urgency']) ?></td>
                <td data-label="Status"><?= status_pill($i['status']) ?></td>
                <td data-label="Assigned to">
                    <?= $i['assigned_to'] ? e($i['assigned_to']) : '<span class="unassigned">Unassigned</span>' ?>
                </td>
                <td class="dt-actions">
                    <a href="issue.php?id=<?= (int) $i['id'] ?>" class="dbtn dbtn-sm <?= $i['assigned_to'] ? 'dbtn-outline' : '' ?>">
                        <?= $i['assigned_to'] ? 'View' : 'Assign' ?>
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</section>

<p class="dash-section">
    Showing <?= $shown ?> of <?= $total ?> issue<?= $total === 1 ? '' : 's' ?>. Unassigned issues are marked in red.
    <?php if ($hasFilters): ?> <a href="issues.php" class="dlink">Clear filters</a><?php endif; ?>
</p>

<?php include '../../includes/dash-bottom.php'; ?>