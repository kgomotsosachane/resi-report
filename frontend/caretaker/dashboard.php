<?php
require_once __DIR__ . '/../../includes/dash-helpers.php';

$skipLandlordCheck = true;
$user = require_caretaker();
$jobs = getCaretakerIssues((int) $user['id']);

$counts = ['todo' => 0, 'doing' => 0, 'done' => 0, 'urgent' => 0];
foreach ($jobs as $j) {
    if ($j['status'] === 'resolved') {
        $counts['done']++;
        continue;
    }
    $counts[$j['status'] === 'in_progress' ? 'doing' : 'todo']++;
    if ($j['urgency'] === 'urgent') {
        $counts['urgent']++;
    }
}
$openJobs = $counts['todo'] + $counts['doing'];

// Unresolved jobs only 
$attention = array_slice(array_values(array_filter($jobs, fn ($j) => $j['status'] !== 'resolved')), 0, 6);

$firstName     = explode(' ', trim($user['name']))[0];
$residenceName = getResidenceName((int) ($user['residence_id'] ?? 0)) ?: 'Your residence';
$userName      = $user['name'];

$root    = '../../';
$title   = 'Overview';
$active  = 'overview';
$heading = 'Hi ' . e($firstName);
$sub     = 'Here are the jobs assigned to you at ' . e($residenceName) . '.';
$nav     = caretaker_nav($openJobs);

include '../../includes/dash-top.php';
?>

<?php if ($counts['urgent'] > 0): ?>
<div class="dash-alert">
    <div>
        <strong><?= $counts['urgent'] ?> urgent job<?= $counts['urgent'] > 1 ? 's need' : ' needs' ?> your attention</strong>
        <span>Urgent jobs are at the top of the list below.</span>
    </div>
    <a href="issues.php" class="dbtn">See my issues</a>
</div>
<?php endif; ?>

<!-- Job counts -->
<div class="dash-stats">
    <div class="dcard stat"><span class="pill pill-assigned">To do</span><span class="stat-num"><?= $counts['todo'] ?></span><small>Waiting to start</small></div>
    <div class="dcard stat"><?= status_pill('in_progress') ?><span class="stat-num"><?= $counts['doing'] ?></span><small>Being fixed</small></div>
    <div class="dcard stat"><?= status_pill('resolved') ?><span class="stat-num"><?= $counts['done'] ?></span><small>Fixed so far</small></div>
    <div class="dcard stat"><span class="pill pill-urgent">Urgent</span><span class="stat-num"><?= $counts['urgent'] ?></span><small>Needs action today</small></div>
</div>

<!-- Needs attention -->
<section class="dcard dash-section">
    <div class="dcard-head">
        <h2>Needs attention</h2>
        <a href="issues.php" class="dlink">View all my issues</a>
    </div>

    <?php if (!$attention): ?>
        <p class="dcard-pad">Nothing needs attention right now. New jobs from your landlord will show here.</p>
    <?php else: ?>
    <table class="dt">
        <thead>
            <tr><th>Issue</th><th>Priority</th><th>Status</th><th>Reported by</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($attention as $j): ?>
            <tr class="<?= $j['urgency'] === 'urgent' ? 'is-urgent' : '' ?>">
                <td class="dt-main" data-label="Issue">
                    <strong><?= e($j['title']) ?></strong>
                    <small>Room <?= e($j['room']) ?><?= !empty($j['location']) ? ' &middot; ' . e($j['location']) : '' ?> &middot; <?= e(timeAgo($j['created_at'])) ?></small>
                </td>
                <td data-label="Priority"><?= priority_pill($j['urgency']) ?></td>
                <td data-label="Status"><?= status_pill($j['status']) ?></td>
                <td data-label="Reported by"><?= e($j['resident_name']) ?></td>
                <td class="dt-actions"><a href="issue.php?id=<?= (int) $j['id'] ?>" class="dbtn dbtn-sm">Open</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<?php include '../../includes/dash-bottom.php'; ?>