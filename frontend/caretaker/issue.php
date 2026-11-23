<?php
require_once __DIR__ . '/../../includes/dash-helpers.php';

$skipLandlordCheck = true;
$user = require_caretaker();

$issueId = (int) ($_GET['id'] ?? 0);
$issue   = getCaretakerIssue($issueId, (int) $user['id']);

// Not found, or not assigned to this caretaker
if (!$issue) {
    header('Location: issues.php?done=invalid');
    exit;
}

$history  = getIssueHistory($issueId);
$openJobs = count(array_filter(getCaretakerIssues((int) $user['id']), fn ($j) => $j['status'] !== 'resolved'));

$notices = [
    'updated' => ['Job updated. The resident and your landlord have been told.', false],
    'invalid' => ['That did not go through. Please try again.', true],
    'server'  => ['Something went wrong on our side. Please try again.', true],
];
[$notice, $noticeIsError] = $notices[$_GET['done'] ?? ''] ?? ['', false];

$residenceName = getResidenceName((int) ($user['residence_id'] ?? 0)) ?: 'Your residence';
$userName      = $user['name'];

$root    = '../../';
$title   = $issue['title'];
$active  = 'issues';
$heading = e($issue['title']);
$sub     = 'Room ' . e($issue['room']) . (!empty($issue['location']) ? ' &middot; ' . e($issue['location']) : '') . ' &middot; reported ' . e(timeAgo($issue['created_at']));
$nav     = caretaker_nav($openJobs);

include '../../includes/dash-top.php';
?>

<?php if ($notice): ?>
<div class="dash-alert" role="<?= $noticeIsError ? 'alert' : 'status' ?>"><div><strong><?= e($notice) ?></strong></div></div>
<?php endif; ?>

<div class="job-grid">

    <!-- The problem -->
    <section class="dcard dcard-pad">
        <div class="job-pills">
            <?= status_pill($issue['status']) ?>
            <?= priority_pill($issue['urgency']) ?>
            <span class="pill pill-normal"><?= e($issue['category']) ?></span>
        </div>

        <p class="job-label" style="margin-top:0">What is wrong</p>
        <p class="job-text"><?= nl2br(e($issue['description'])) ?></p>

        <p class="job-label">Reported by</p>
        <p class="job-text"><?= e($issue['resident_name']) ?>, room <?= e($issue['room']) ?></p>

        <?php if (!empty($issue['photo_path'])): ?>
            <a class="job-photo" href="../../<?= e($issue['photo_path']) ?>" target="_blank" rel="noopener">
                <img src="../../<?= e($issue['photo_path']) ?>" alt="Photo of the problem">
            </a>
        <?php endif; ?>
    </section>

    <div>
        <!-- Update -->
        <section class="dcard dcard-pad">
            <h2>Update this job</h2>

            <?php if ($issue['status'] === 'resolved'): ?>
                <p>You marked this job as resolved. If the resident says it is still broken, it will come back to your landlord.</p>
                <?php if (!empty($issue['staff_note'])): ?>
                    <p class="job-label">Your note</p>
                    <p class="job-text"><?= e($issue['staff_note']) ?></p>
                <?php endif; ?>
            <?php else: ?>
            <form method="post" action="../../backend/caretaker-job-update.php" class="job-form">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $issue['id'] ?>">

                <label for="status">Status</label>
                <select id="status" name="status">
                    <?php foreach (['assigned' => 'To do', 'in_progress' => 'In progress', 'resolved' => 'Resolved'] as $value => $label): ?>
                        <option value="<?= $value ?>" <?= $issue['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="note">Note for the resident (optional)</label>
                <textarea id="note" name="note" maxlength="255"
                          placeholder="e.g. parts ordered"><?= e($issue['staff_note'] ?? '') ?></textarea>

                <button class="dbtn" type="submit">Save update</button>
            </form>
            <?php endif; ?>
        </section>

        <!-- History -->
        <section class="dcard dcard-pad dash-section">
            <h2>History</h2>
            <?php if (!$history): ?>
                <p>No updates yet.</p>
            <?php else: ?>
            <ul class="timeline">
                <?php foreach ($history as $h): ?>
                <li>
                    <strong><?= e(describeIssueEvent($h)) ?></strong>
                    <?php if (!empty($h['note']) && $h['kind'] !== 'assigned'): ?><small><?= e($h['note']) ?></small><?php endif; ?>
                    <small><?= e(timeAgo($h['created_at'])) ?></small>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>
    </div>

</div>

<p><a href="issues.php" class="dlink">&larr; Back to my issues</a></p>

<?php include '../../includes/dash-bottom.php'; ?>