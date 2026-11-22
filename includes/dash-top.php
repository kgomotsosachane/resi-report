<?php

require_once __DIR__ . '/dash-helpers.php';
require_once __DIR__ . '/functions.php';

if (empty($skipLandlordCheck)) {
    require_landlord();
}

$root          = $root          ?? '../../';
$title         = $title         ?? '';
$active        = $active        ?? '';
$heading       = $heading       ?? '';
$sub           = $sub           ?? '';
$residenceName = $residenceName ?? 'Your residence';
$menuCounts    = $menuCounts    ?? ['issues' => 0, 'residents' => 0];

$displayName = trim((string) ($userName ?? $landlordName ?? ''));
if ($displayName === '') {
    $displayName = 'Landlord';
}
$initial = mb_strtoupper(mb_substr($displayName, 0, 1));

$nav = $nav ?? [
    'overview'  => ['dashboard.php', 'fa-table-cells-large', 'Overview', 0],
    'issues'    => ['issues.php',    'fa-list-check',        'Issues',    $menuCounts['issues'] ?? 0],
    'residents' => ['residents.php', 'fa-users',             'Residents', $menuCounts['residents'] ?? 0],
    'caretakers' => ['caretakers.php', 'fa-screwdriver-wrench', 'Caretakers', 0],
    'settings'  => ['settings.php',  'fa-gear',              'Settings',  0],
];
$homeLink = array_key_first($nav) ? $nav[array_key_first($nav)][0] : 'dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResiReport</title>
    <link rel="stylesheet" href="<?= e($root) ?>css/variables.css">
    <link rel="stylesheet" href="<?= e($root) ?>css/dashboard.css">
</head>

<body class="dash-body">

    <div class="dash">

        <!-- Phone top bar -->
        <div class="dash-mobilebar">
            <a href="<?= e($homeLink) ?>"><img src="<?= e($root) ?>images/logo.jpg" alt="ResiReport"></a>
            <span class="avatar" aria-hidden="true"><?= e($initial) ?></span>
        </div>

        <!-- Sidebar on desktop, bottom bar on phones -->
        <aside class="dash-side">
            <a href="<?= e($homeLink) ?>" class="dash-brand"><img src="<?= e($root) ?>images/logo-footer.png" alt="ResiReport"></a>

            <nav class="dash-nav" aria-label="Dashboard">
                <?php foreach ($nav as $key => [$href, $icon, $label, $count]): ?>
                    <a href="<?= e($href) ?>" class="<?= $active === $key ? 'active' : '' ?>">
                        <i class="fa-solid <?= e($icon) ?>"></i> <?= e($label) ?>
                        <?php if ($count > 0): ?><span class="nav-count <?= $key === 'residents' ? 'nav-count-key' : '' ?>"><?= (int) $count ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="dash-side-foot">
                <div class="dash-res">
                    <small>Your residence</small>
                    <strong><?= e($residenceName) ?></strong>
                </div>
                <a href="../../backend/logout.php" class="dash-logout">Log out</a>
            </div>
        </aside>

        <main class="dash-main">

            <div class="dash-top">
                <div>
                    <h1><?= $heading ?></h1>
                    <p><?= $sub ?></p>
                </div>
                <span class="dash-user"><span class="avatar" aria-hidden="true"><?= e($initial) ?></span> <?= e($displayName) ?></span>
            </div>
        