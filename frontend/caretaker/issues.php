<?php
require_once __DIR__ . '/../../includes/dash-helpers.php';

$skipLandlordCheck = true;
$user = require_caretaker();
$jobs = getCaretakerIssues((int) $user['id']);

$openJobs = count(array_filter($jobs, fn ($j) => $j['status'] !== 'resolved'));

$q      = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? '');

$shown = array_values(array_filter($jobs, function ($j) use ($q, $status) {
    if ($status === 'todo' && !in_array($j['status'], ['open', 'assigned'], true)) {
        return false;
    }
    if (in_array($status, ['in_progress', 'resolved'], true) && $j['status'] !== $status) {
        return false;
    }
    if ($q !== '') {
        $text = mb_strtolower(implode(' ', [$j['title'], $j['description'], $j['room'], $j['category'], $j['resident_name']]));
        if (!str_contains($text, mb_strtolower($q))) {
            return false;
        }
    }
    return true;
}));

$notice = [
    'invalid' => 'That job was not found or is not assigned to you.',
][$_GET['done'] ?? ''] ?? '';

$residenceName = getResidenceName((int) ($user['residence_id'] ?? 0)) ?: 'Your residence';
$userName      = $user['name'];

$root    = '../../';
$title   = 'My issues';
$active  = 'issues';
$heading = 'My issues';
$sub     = 'The problems your landlord has assigned to you.';
$nav     = caretaker_nav($openJobs);

include '../../includes/dash-top.php';
?>

<?php if ($notice): ?>
<div class="dash-alert" role="alert"><div><strong><?= e($notice) ?></strong></div></div>
<?php endif; ?>

<section class="dcard dcard-pad">
    <form method="get" class="care-filter">
        <div class="f">
            <label for="q">Search</label>
            <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Title, room, category or resident">
        </div>
        <div class="f">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All</option>
                <option value="todo" <?= $status === 'todo' ? 'selected' : '' ?>>To do</option>
                <option value="in_progress" <?= $status === 'in_progress' ? 'selected' : '' ?>>In progress</option>
                <option value="resolved" <?= $status === 'resolved' ? 'selected' : '' ?>>Resolved</option>
            </select>
        </div>
        <button class="dbtn" type="submit">Filter</button>
    </form>
</section>

<section class="dcard dash-section">
    <div class="dcard-head">
        <h2><?= count($shown) ?> issue<?= count($shown) === 1 ? '' : 's' ?></h2>
        <?php if ($q !== '' || $status !== ''): ?><a href="issues.php" class="dlink">Clear filters</a><?php endif; ?>
    </div>

    <?php if (!$shown): ?>
        <p class="dcard-pad"><?= $jobs ? 'No issues match your search.' : 'No jobs have been assigned to you yet. When your landlord assigns one, it will show here.' ?></p>
    <?php else: ?>
    <table class="dt">
        <thead>
            <tr><th>Issue</th><th>Priority</th><th>Status</th><th>Reported by</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($shown as $j): ?>
            <tr class="<?= $j['urgency'] === 'urgent' && $j['status'] !== 'resolved' ? 'is-urgent' : '' ?>">
                <td class="dt-main" data-label="Issue">
                    <strong><?= e($j['title']) ?></strong>
                    <small>Room <?= e($j['room']) ?><?= !empty($j['location']) ? ' &middot; ' . e($j['location']) : '' ?> &middot; <?= e($j['category']) ?> &middot; <?= e(timeAgo($j['created_at'])) ?></small>
                </td>
                <td data-label="Priority"><?= priority_pill($j['urgency']) ?></td>
                <td data-label="Status"><?= status_pill($j['status']) ?></td>
                <td data-label="Reported by"><?= e($j['resident_name']) ?></td>
                <td class="dt-actions"><a href="issue.php?id=<?= (int) $j['id'] ?>" class="dbtn dbtn-sm <?= $j['status'] === 'resolved' ? 'dbtn-outline' : '' ?>"><?= $j['status'] === 'resolved' ? 'View' : 'Open' ?></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<?php include '../../includes/dash-bottom.php'; ?>