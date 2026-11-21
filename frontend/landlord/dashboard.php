<?php

require_once __DIR__ . '/../../includes/dashboard-data.php';
require_once __DIR__ . '/../../includes/dash-helpers.php';

$user        = require_landlord();             
$residence   = landlord_residence($user);       
$residenceId = (int) $residence['id'];

$landlordName  = explode(' ', trim($user['name']))[0];
$residenceName = $residence['name'];

$rooms     = dashRoomStats($residenceId, (int) $residence['total_rooms']);
$counts    = dashIssueCounts($residenceId);
$pending   = dashPendingResidents($residenceId);
$attention = dashAttentionIssues($residenceId, 6);

$pendingCount = count($pending);
$percentFull  = $rooms['total'] > 0 ? (int) round($rooms['occupied'] / $rooms['total'] * 100) : 0;

$root    = '../../';
$title   = 'Dashboard';
$active  = 'overview';
$heading = 'Hi ' . e($landlordName);
$sub     = 'Here is what is happening at ' . e($residenceName) . '.';
$menuCounts = ['issues' => $counts['open'], 'residents' => $pendingCount];

include '../../includes/dash-top.php';
?>

<?php if ($pendingCount > 0): ?>
<div class="dash-alert">
    <div>
        <strong><?= $pendingCount ?> resident<?= $pendingCount > 1 ? 's are' : ' is' ?> waiting for your approval</strong>
        <span>Approve them so they can report problems for your residence.</span>
    </div>
    <a href="residents.php" class="dbtn">Review requests</a>
</div>
<?php endif; ?>

<?php if (!getCaretakers($residenceId, true)): ?>
<div class="dash-alert">
    <div>
        <strong>You haven't added any caretakers yet</strong>
        <span>Create a login for each caretaker or house representative so you can assign them issues.</span>
    </div>
    <a href="caretakers.php" class="dbtn">Add a caretaker</a>
</div>
<?php endif; ?>

<!-- Issue counts -->
<div class="dash-stats">
    <div class="dcard stat"><?= status_pill('open') ?><span class="stat-num"><?= (int) $counts['open'] ?></span><small>Waiting to be handled</small></div>
    <div class="dcard stat"><?= status_pill('assigned') ?><span class="stat-num"><?= (int) $counts['assigned'] ?></span><small>Waiting to start</small></div>
    <div class="dcard stat"><?= status_pill('in_progress') ?><span class="stat-num"><?= (int) $counts['in_progress'] ?></span><small>Being fixed</small></div>
    <div class="dcard stat"><?= status_pill('resolved') ?><span class="stat-num"><?= (int) $counts['resolved'] ?></span><small>Fixed so far</small></div>
    <div class="dcard stat"><span class="pill pill-urgent">Urgent</span><span class="stat-num"><?= (int) $counts['urgent'] ?></span><small>Needs action today</small></div>
</div>

<div class="dgrid dgrid-overview">

    <!-- Needs attention -->
    <section class="dcard">
        <div class="dcard-head">
            <h2>Needs attention</h2>
            <a href="issues.php" class="dlink">View all issues</a>
        </div>

        <?php if (!$attention): ?>
            <p class="dcard-pad">Nothing needs attention right now.</p>
        <?php else: ?>
        <table class="dt">
            <thead>
                <tr><th>Issue</th><th>Priority</th><th>Status</th><th>Assigned to</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($attention as $i): ?>
                <tr class="<?= $i['priority'] === 'urgent' ? 'is-urgent' : '' ?>">
                    <td class="dt-main" data-label="Issue">
                        <strong><?= e($i['title']) ?></strong>
                        <small><?= e($i['where']) ?> &middot; <?= $i['overdue'] ? '<span class="overdue">' . e($i['wait']) . ', overdue</span>' : e($i['wait']) ?></small>
                    </td>
                    <td data-label="Priority"><?= priority_pill($i['priority']) ?></td>
                    <td data-label="Status"><?= status_pill($i['status']) ?></td>
                    <td data-label="Assigned to"><?= $i['assigned'] ? e($i['assigned']) : '<span class="unassigned">Unassigned</span>' ?></td>
                    <td class="dt-actions">
                        <a href="issue.php?id=<?= (int) $i['id'] ?>" class="dbtn dbtn-sm <?= $i['assigned'] ? 'dbtn-outline' : '' ?>"><?= $i['assigned'] ? 'View' : 'Assign' ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </section>

    <div>
        <!-- Rooms -->
        <section class="dcard dcard-pad">
            <h2>Rooms</h2>
            <div class="room-count"><b><?= (int) $rooms['occupied'] ?></b> <span>of <?= (int) $rooms['total'] ?> rooms have an approved resident</span></div>
            <div class="room-bar"><span style="width: <?= $percentFull ?>%"></span></div>
            <div class="room-legend"><span><?= max(0, $rooms['total'] - $rooms['occupied']) ?> rooms free</span><span><?= $percentFull ?>% full</span></div>
        </section>

        <!-- Pending requests -->
        <section class="dcard dash-section">
            <div class="dcard-head">
                <h2>Pending requests</h2>
                <a href="residents.php" class="dlink">See all</a>
            </div>
            <?php if (!$pending): ?>
                <p class="dcard-pad">No residents are waiting for approval.</p>
            <?php else: ?>
            <ul class="plist">
                <?php foreach (array_slice($pending, 0, 2) as $p): ?>
                <li>
                    <div>
                        <strong><?= e($p['name']) ?></strong>
                        <small>Requested room <?= e($p['room']) ?></small>
                        <?php if ($p['problem']): ?><small class="unassigned"><?= e($p['problem']) ?></small><?php endif; ?>
                    </div>
                    <a href="residents.php" class="dbtn dbtn-sm <?= $p['problem'] ? 'dbtn-outline' : '' ?>"><?= $p['problem'] ? 'Review' : 'Approve' ?></a>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>
    </div>

</div>

<?php include '../../includes/dash-bottom.php'; ?>