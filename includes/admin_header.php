<?php
require_once __DIR__ . '/functions.php';

require_login();
$flash = flash_get();
$pageTitle = $pageTitle ?? 'Admin';

// Menu items: [path, icon, label]
$menu = [
    ['/admin/dashboard.php',              'bi-speedometer2',       'Dashboard'],
    ['/admin/respondents/index.php',      'bi-people',             'Respondents'],
    ['/admin/questionnaire/encode.php',   'bi-pencil-square',      'Encode'],
    ['/admin/analysis/statistics.php',    'bi-bar-chart-line',     'Statistics'],
    ['/admin/analysis/charts.php',        'bi-pie-chart',          'Charts'],
    ['/admin/map/boundary.php',           'bi-geo-alt',            'Boundary'],
    ['/admin/reports/index.php',          'bi-file-earmark-text',  'Reports'],
    ['/admin/analysis/heatmap.php', 'bi-geo-fill', 'Heatmap'],
    ['/admin/residents/index.php', 'bi-person-lines-fill', 'Residents'],
    ['/admin/map/purok-centres.php', 'bi-pin-map', 'Purok centres'],
];

$currentScript = $_SERVER['SCRIPT_NAME'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?> | Matiao Safety Insights</title>
    <script>
        // Applies the saved theme before the page paints, so there is no flash
        (function () {
            var saved = localStorage.getItem('theme');
            var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
    <script src="<?= BASE_URL ?>/assets/js/theme.js" defer></script>
</head>
<body>
<div class="app-shell">

    <aside class="sidebar">
        <a href="<?= BASE_URL ?>/admin/dashboard.php" class="brand">
            <span class="brand-mark"><i class="bi bi-shield-check"></i></span>
            <span>
                <span class="brand-name">Matiao Safety</span>
                <span class="brand-sub">Insights · Admin</span>
            </span>
        </a>

        <div class="nav-label">Menu</div>
        <nav class="sidebar-nav">
            <?php foreach ($menu as [$path, $icon, $label]):
                $isActive = $currentScript === BASE_URL . $path; ?>
                <a class="side-link<?= $isActive ? ' is-active' : '' ?>"
                   href="<?= BASE_URL . $path ?>"
                   <?= $isActive ? 'aria-current="page"' : '' ?>>
                    <i class="bi <?= h($icon) ?>"></i>
                    <span><?= h($label) ?></span>
                </a>
            <?php endforeach; ?>
            <a class="side-link" href="<?= BASE_URL ?>/map.php" target="_blank">
                <i class="bi bi-map"></i>
                <span>Public map</span>
            </a>
        </nav>

        <div class="sidebar-foot">
            <div class="user-card">
                <i class="bi bi-person-circle"></i>
                <div>
                    <strong>Administrator</strong>
                    <span>Signed in</span>
                </div>
            </div>
            <a class="side-link side-logout" href="<?= BASE_URL ?>/admin/logout.php">
                <i class="bi bi-box-arrow-right"></i>
                <span>Log out</span>
            </a>
        </div>
    </aside>

    <div class="app-main">
        <header class="topbar">
            <div class="topbar-title"><?= h($pageTitle) ?></div>
            <button id="theme-toggle" type="button" class="theme-toggle" aria-label="Switch to dark mode"></button>
        </header>

        <main class="app-content">
<?php if ($flash): ?>
            <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['msg']) ?></div>
<?php endif; ?>