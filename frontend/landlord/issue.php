<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/dashboard-data.php';
require_once __DIR__ . '/../../includes/dash-helpers.php';

$user        = require_landlord();
$residence   = landlord_residence($user);
$residenceId = (int) $residence['id'];

$landlordName  = explode(' ', trim($user['name']))[0];
$residenceName = $residence['name'];

$issueId = (int) ($_GET['id'] ?? $_POST['issue_id'] ?? 0);
$issue   = getResidenceIssue($issueId, $residenceId);

if (!$issue) {
    header('Location: issues.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Your session expired. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';

        try {
            if ($action === 'assign') {
                assignIssue($issueId, $residenceId, (string) ($_POST['assigned_to'] ?? ''));
                header('Location: issue.php?id=' . $issueId . '&saved=1');
                exit;
            }

            if ($action === 'status') {
                $ok = updateIssueStatus(
                    $issueId,
                    $residenceId,
                    (string) ($_POST['status'] ?? ''),
                    trim((string) ($_POST['note'] ?? ''))
                );
                if ($ok) {
                    header('Location: issue.php?id=' . $issueId . '&saved=1');
                    exit;
                }
                $error = 'Choose a valid status.';
            }
        } catch (Throwable $e) {
            error_log('Issue update failed: ' . $e->getMessage());
            $error = 'Could not save that change. Please try again.';
        }
    }
}

$statuses = ['open' => 'Open', 'assigned' => 'Assigned', 'in_progress' => 'In progress', 'resolved' => 'Resolved'];

$counts  = dashIssueCounts($residenceId);
$pending = dashPendingResidents($residenceId);

$root       = '../../';
$title      = 'Issue';
$active     = 'issues';
$heading    = e($issue['title']);
$sub        = e($issue['category']) . ' &middot; Room ' . e($issue['room']) . ' &middot; reported ' . e(timeAgo($issue['created_at']));
$menuCounts = ['issues' => $counts['open'], 'residents' => count($pending)];

include '../../includes/dash-top.php';
?>

<?php if (isset($_GET['saved'])): ?>
    <div class="dash-alert">
        <div><strong>Saved.</strong> <span>The resident can now see the update.</span></div>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="dash-alert">
        <div><strong><?= e($error) ?></strong></div>
    </div>
<?php endif; ?>

<div class="dgrid dgrid-detail">

    <!-- Details -->
    <section class="dcard">
        <div class="dcard-head">
            <h2>Details</h2>
            <a href="issues.php" class="dlink">Back to all issues</a>
        </div>

        <div class="dcard-pad issue-detail">
            <p>
                <?= status_pill($issue['status']) ?>
                <?= priority_pill($issue['urgency']) ?>
            </p>

            <p><strong>Reported by:</strong> <?= e($issue['full_name']) ?> (Room <?= e($issue['room']) ?>)</p>
            <p><strong>Email:</strong> <a href="mailto:<?= e($issue['email']) ?>" class="dlink"><?= e($issue['email']) ?></a></p>
            <p><strong>Assigned to:</strong> <?= $issue['assigned_to'] ? e($issue['assigned_to']) : '<span class="unassigned">Unassigned</span>' ?></p>
            <?php if ($issue['staff_note']): ?>
                <p><strong>Note to resident:</strong> <?= e($issue['staff_note']) ?></p>
            <?php endif; ?>
            <?php if ($issue['resolved_at']): ?>
                <p><strong>Resolved:</strong> <?= e(timeAgo($issue['resolved_at'])) ?></p>
            <?php endif; ?>

            <h3>Description</h3>
            <p><?= nl2br(e($issue['description'])) ?></p>

            <?php if ($issue['photo_path']): ?>
                <h3>Photo</h3>
                <a href="<?= e($root . $issue['photo_path']) ?>" target="_blank" rel="noopener">
                    <img src="<?= e($root . $issue['photo_path']) ?>" alt="Photo of the problem" class="issue-photo">
                </a>
            <?php endif; ?>
        </div>
    </section>

    <div>
        <!-- Assign -->
        <section class="dcard dcard-pad">
            <h2>Assign</h2>
            <form method="post" class="dform issue-form">
                <?= csrfField() ?>
                <input type="hidden" name="issue_id" value="<?= (int) $issue['id'] ?>">
                <input type="hidden" name="action" value="assign">

                <div class="dfield">
                    <label for="assigned_to">Who is fixing it?</label>
                    <input type="text" id="assigned_to" name="assigned_to" maxlength="100"
                        placeholder="e.g. Mr Dlamini" value="<?= e($issue['assigned_to'] ?? '') ?>">
                    <small>Saving a name moves an open issue to Assigned.</small>
                </div>

                <button type="submit" class="dbtn dbtn-block">Save assignment</button>
            </form>
        </section>

        <!-- Status -->
        <section class="dcard dcard-pad dash-section">
            <h2>Update status</h2>
            <form method="post" class="dform issue-form">
                <?= csrfField() ?>
                <input type="hidden" name="issue_id" value="<?= (int) $issue['id'] ?>">
                <input type="hidden" name="action" value="status">

                <div class="dfield">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <?php foreach ($statuses as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $issue['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="dfield">
                    <label for="note">Note for the resident</label>
                    <textarea id="note" name="note" maxlength="500"
                        placeholder="e.g. A plumber is booked for tomorrow morning."><?= e($issue['staff_note'] ?? '') ?></textarea>
                    <small>The resident sees this on their My issues page.</small>
                </div>

                <button type="submit" class="dbtn dbtn-block">Save update</button>
            </form>
        </section>
    </div>

</div>

<?php include '../../includes/dash-bottom.php'; ?>