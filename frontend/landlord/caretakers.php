<?php
require_once __DIR__ . '/../../includes/dashboard-data.php';
require_once __DIR__ . '/../../includes/dash-helpers.php';
require_once __DIR__ . '/../../includes/caretaker-mail.php';

$user        = require_landlord();
$residence   = landlord_residence($user);
$residenceId = (int) $residence['id'];

$landlordName  = explode(' ', trim($user['name']))[0];
$residenceName = $residence['name'];

$caretakers = getCaretakers($residenceId);

$fresh = $_SESSION['new_caretaker'] ?? null;
unset($_SESSION['new_caretaker']);

// What they typed if creating failed
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

$notice = [
    'created'     => 'Caretaker account created.',
    'reset'       => 'New temporary password created.',
    'deactivated' => 'Caretaker switched off. They can no longer log in or be assigned issues.',
    'activated'   => 'Caretaker switched back on.',
    'empty'       => 'Enter the caretaker\'s name and email.',
    'name'        => 'That name is too long (100 characters max).',
    'email'       => 'Enter a valid email address.',
    'phone'       => 'Enter a valid phone number, for example 082 123 4567.',
    'exists'      => 'An account with that email already exists.',
    'server'      => 'Something went wrong on our side. Please try again.',
    'invalid'     => 'That did not go through. Please try again.',
][$_GET['done'] ?? ''] ?? '';
$noticeIsError = $notice !== '' && !in_array($_GET['done'] ?? '', ['created', 'reset', 'deactivated', 'activated'], true);

$root    = '../../';
$title   = 'Caretakers';
$active  = 'caretakers';
$heading = 'Caretakers';
$sub     = 'Add the people who fix problems at ' . e($residence['name']) . '. You can then assign issues to them.';
$menuCounts = ['issues' => dashIssueCounts($residenceId)['open'], 'residents' => countResidentsByStatus($residenceId)['pending']];
include '../../includes/dash-top.php';
?>

<?php if ($notice): ?>
    <div class="dash-alert" role="<?= $noticeIsError ? 'alert' : 'status' ?>">
        <div><strong><?= e($notice) ?></strong></div>
    </div>
<?php endif; ?>

<?php if ($fresh && !empty($fresh['emailed'])): ?>
    <div class="dash-alert" role="status">
        <div>
            <strong><?= !empty($fresh['reset']) ? 'New login details sent to ' : 'Login details sent to ' ?><?= e($fresh['name']) ?></strong>
        </div>
    </div>
<?php elseif ($fresh): ?>
    <div class="dash-alert" role="alert">
        <div>
            <strong>We could not email <?= e($fresh['name']) ?></strong>
        </div>
    </div>
<?php endif; ?>

<!-- Add a caretaker -->
<section class="dcard dcard-pad">
    <h2>Add a caretaker</h2>

    <form method="post" action="../../backend/caretaker-actions.php" class="care-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">

        <div class="care-field care-field-full">
            <label for="c-name">Full name</label>
            <input type="text" id="c-name" name="name" maxlength="100" autocomplete="off"
                value="<?= e($old['name'] ?? '') ?>" required>
        </div>

        <div class="care-field">
            <label for="c-email">Email</label>
            <input type="email" id="c-email" name="email" autocomplete="off"
                value="<?= e($old['email'] ?? '') ?>" required>
            <span class="care-hint">They will use this to log in.</span>
        </div>

        <div class="care-field">
            <label for="speciality">Speciality</label>
            <select id="speciality" name="speciality">
                <option value="">All categories</option>
                <?php foreach (issueCategories() as $cat): ?>
                    <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="care-form-actions">
            <p>They must choose their own password at first login.</p>
            <button class="dbtn" type="submit">Create account</button>
        </div>
    </form>
</section>

<!-- Caretakers -->
<section class="dcard dash-section">
    <div class="dcard-head">
        <h2>Your caretakers</h2>
    </div>

    <?php if (!$caretakers): ?>
        <p class="dcard-pad">You have not added any caretakers yet. Add one above, then pick them when assigning an issue.</p>
    <?php else: ?>
        <table class="dt">
            <thead>
                <tr>
                    <th>Caretaker</th>
                    <th>Open jobs</th>
                    <th>Status</th>
                    <th>Speciality</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($caretakers as $c): ?>
                    <tr>
                        <td class="dt-main" data-label="Caretaker"><strong><?= e($c['name']) ?></strong><small><?= e($c['email']) ?></small></td>
                        <td data-label="Open jobs"><?= $c['open_jobs'] ?></td>
                        <td data-label="Status"><span class="pill <?= $c['active'] ? 'pill-resolved' : 'pill-normal' ?>"><?= $c['active'] ? 'Active' : 'Switched off' ?></span></td>
                        <td> 
                            <form method="post" action="../../backend/set-caretaker-speciality.php">
                                <?= csrfField() ?>
                                <input type="hidden" name="caretaker_id" value="<?= (int) $c['id'] ?>">
                                <select name="speciality" class="speciality-select" onchange="this.form.submit()">
                                    <option value="">All categories</option>
                                    <?php foreach (issueCategories() as $cat): ?>
                                        <option value="<?= e($cat) ?>" <?= $c['speciality'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td class="dt-actions">
                            <form method="post" action="../../backend/caretaker-actions.php" class="care-actions">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <?php if ($c['active']): ?>
                                    <button name="action" value="reset" class="dbtn dbtn-sm dbtn-outline"
                                        onclick="return confirm('Create a new temporary password for <?= e(addslashes($c['name'])) ?>? The old one stops working.')">Reset password</button>
                                    <button name="action" value="deactivate" class="dbtn dbtn-sm dbtn-danger"
                                        onclick="return confirm('Switch off <?= e(addslashes($c['name'])) ?>? They will not be able to log in.')">Switch Off</button>
                                <?php else: ?>
                                    <button name="action" value="activate" class="dbtn dbtn-sm">Switch on</button>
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
    <span class="dnote-i">i</span>
    <div>
        <strong>How caretakers work</strong>
        <p>You create their login, so only people you trust can reach your issues.</p>
    </div>
</div>

<?php include '../../includes/dash-bottom.php'; ?>