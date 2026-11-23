<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/dashboard-data.php';
require_once __DIR__ . '/../../includes/dash-helpers.php';

$user        = require_landlord();
$residence   = landlord_residence($user);
$residenceId = (int) $residence['id'];

$landlordName  = explode(' ', trim($user['name']))[0];
$residenceName = $residence['name'];

$tabs = ['pending', 'approved', 'rejected'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postTab = (string) ($_POST['tab'] ?? 'pending');
    if (!in_array($postTab, $tabs, true)) {
        $postTab = 'pending';
    }

    if (!verifyCsrf()) {
        $result = 'csrf';
    } else {
        try {
            $result = reviewResident(
                (int) ($_POST['resident_id'] ?? 0),
                $residenceId,
                (string) ($_POST['decision'] ?? '')
            );
        } catch (Throwable $e) {
            error_log('Review resident failed: ' . $e->getMessage());
            $result = 'server';
        }
    }

    header('Location: residents.php?tab=' . $postTab . '&done=' . urlencode($result));
    exit;
}

/* ---------- Filters ---------- */
$tab    = (string) ($_GET['tab'] ?? 'pending');
if (!in_array($tab, $tabs, true)) {
    $tab = 'pending';
}
$search = trim((string) ($_GET['q'] ?? ''));
$block  = strtoupper(trim((string) ($_GET['block'] ?? '')));

$statusCounts = countResidentsByStatus($residenceId);
$totalRooms    = (int) $residence['total_rooms'];
$roomsFull     = $totalRooms > 0 && $statusCounts['approved'] >= $totalRooms;
$blocks       = residenceBlocks($residenceId);
$residents    = findResidents($residenceId, $tab, $search, $block);

$messages = [
    'approved'   => 'Resident approved. They can now report problems.',
    'rejected'   => 'Resident rejected. Their room is free again.',
    'room_taken' => 'That room already has an approved resident, so this one cannot be approved.',
    'residence_full' => 'Every room already has an approved resident, so no more can be approved. Reject someone first, or raise the number of rooms in Settings.',
    'not_found'  => 'That resident could not be found.',
    'invalid'    => 'Something went wrong. Please try again.',
    'csrf'       => 'Your session expired. Please try again.',
    'server'     => 'Could not save that change. Please try again.',
];
$notice = $messages[$_GET['done'] ?? ''] ?? null;

$emptyText = [
    'pending'  => 'No residents are waiting for approval.',
    'approved' => 'No approved residents match.',
    'rejected' => 'No rejected residents.',
];


$counts = dashIssueCounts($residenceId);

$root       = '../../';
$title      = 'Residents';
$active     = 'residents';
$heading    = 'Residents';
$sub        = 'Approve new residents and keep track of who lives where.';
$menuCounts = ['issues' => $counts['open'], 'residents' => $statusCounts['pending']];

include '../../includes/dash-top.php';
?>

<?php if ($notice): ?>
    <div class="dash-alert"><div><strong><?= e($notice) ?></strong></div></div>
<?php endif; ?>

<?php if ($roomsFull): ?>
    <div class="dash-alert">
        <div>
            <strong>All <?= $totalRooms ?> rooms have an approved resident</strong>
            <span>No more residents can be approved until a room is freed up.</span>
        </div>
    </div>
<?php endif; ?>

<!-- Tabs -->
<nav class="dtabs" aria-label="Resident status">
    <?php foreach ($tabs as $t): ?>
        <a href="residents.php?tab=<?= e($t) ?>" class="<?= $tab === $t ? 'active' : '' ?>">
            <?= e(ucfirst($t)) ?> <span class="pill pill-normal"><?= (int) $statusCounts[$t] ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<!-- Search -->
<form method="get" class="dfilters">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">

    <div class="dfield">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search by name, room or email" aria-label="Search residents">
    </div>

    <div class="dfield">
        <select name="block" aria-label="Block">
            <option value="">All blocks</option>
            <?php foreach ($blocks as $b): ?>
                <option value="<?= e($b) ?>" <?= $block === $b ? 'selected' : '' ?>>Block <?= e($b) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <button type="submit" class="dbtn dbtn-outline">Search</button>
</form>

<!-- List -->
<section class="dcard dash-section">
<?php if (!$residents): ?>
    <p class="dcard-pad"><?= e($search !== '' || $block !== '' ? 'No residents match your search.' : $emptyText[$tab]) ?></p>
<?php else: ?>
    <table class="dt">
        <thead>
            <tr>
                <th>Resident</th>
                <th>Room</th>
                <th><?= $tab === 'pending' ? 'Requested' : 'Joined' ?></th>
                <th><?= $tab === 'pending' ? 'Room check' : 'Issues' ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($residents as $r): ?>
            <tr>
                <td class="dt-main" data-label="Resident">
                    <strong><?= e($r['full_name']) ?></strong>
                    <small><?= e($r['email']) ?></small>
                </td>

                <td data-label="Room"><?= e((string) $r['room']) ?></td>

                <td data-label="<?= $tab === 'pending' ? 'Requested' : 'Joined' ?>"><?= e(timeAgo($r['created_at'])) ?></td>

                <?php if ($tab === 'pending'): ?>
                    <td data-label="Room check">
                        <?php if ($r['room_taken']): ?>
                            <div class="dcheck dcheck-bad"><i>!</i><span>Room <?= e((string) $r['room']) ?> already has an approved resident</span></div>
                        <?php elseif ($roomsFull): ?>
                            <div class="dcheck dcheck-bad"><i>!</i><span>All <?= $totalRooms ?> rooms already have an approved resident</span></div>
                        <?php else: ?>
                            <div class="dcheck dcheck-ok"><i>&#10003;</i><span>Room is free</span></div>
                        <?php endif; ?>
                    </td>
                <?php else: ?>
                    <td data-label="Issues">
                        <?= (int) $r['total_issues'] ?> reported<?= (int) $r['open_issues'] > 0 ? ' &middot; ' . (int) $r['open_issues'] . ' open' : '' ?>
                    </td>
                <?php endif; ?>

                <td class="dt-actions">
                    <form method="post" class="inline-form">
                        <?= csrfField() ?>
                        <input type="hidden" name="resident_id" value="<?= (int) $r['id'] ?>">
                        <input type="hidden" name="tab" value="<?= e($tab) ?>">

                        <?php if ($tab !== 'approved'): ?>
                            <button type="submit" name="decision" value="approve" class="dbtn dbtn-sm"
                                <?= ($r['room_taken'] || $roomsFull) ? 'disabled' : '' ?>>Approve</button>
                        <?php endif; ?>

                        <?php if ($tab !== 'rejected'): ?>
                            <button type="submit" name="decision" value="reject" class="dbtn dbtn-sm dbtn-danger"
                                <?= $tab === 'approved' ? 'onclick="return confirm(\'Reject this resident? They will not be able to report problems.\');"' : '' ?>>Reject</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</section>

<div class="dcard dnote">
    <div class="dnote-i">i</div>
    <div>
        <strong>Why residents need your approval</strong>
        <p>A resident can only report problems after you approve them, and each room can belong to only one resident. This keeps duplicates and people who do not live there out.</p>
    </div>
</div>

<?php include '../../includes/dash-bottom.php'; ?>