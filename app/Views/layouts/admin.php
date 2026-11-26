<?php
$useCharts = $useCharts ?? false;
$admin = current_admin();
$adminName = trim((string) ($admin['name'] ?? ''));
$firstName = $adminName !== '' ? explode(' ', $adminName)[0] : 'there';
$hour = (int) gmdate('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$isDashboard = ($title ?? '') === 'Dashboard';
$deskName = \App\Services\BusinessSettings::get('business_name');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <?php require BASE_PATH . '/app/Views/partials/head.php'; ?>
</head>
<body class="page-admin">
<a class="skip-link" href="#main">Skip to content</a>
<div class="admin-shell" id="adminShell">
    <aside class="sidebar" id="sidebar">
        <a class="sidebar-brand" href="<?= e(url('/admin')) ?>">
            <span class="sigil" aria-hidden="true"></span>
            <span>
                <strong><?= e($deskName) ?></strong>
                <small>Support desk</small>
            </span>
        </a>
        <nav class="side-nav" aria-label="Admin">
            <a class="side-link <?= e(nav_active('/admin', true)) ?>" href="<?= e(url('/admin')) ?>"><i class="bi bi-columns-gap"></i> Dashboard</a>
            <a class="side-link <?= e(nav_active('/admin/analytics')) ?>" href="<?= e(url('/admin/analytics')) ?>"><i class="bi bi-graph-up"></i> Analytics</a>
            <a class="side-link <?= e(nav_active('/admin/conversations')) ?>" href="<?= e(url('/admin/conversations')) ?>"><i class="bi bi-chat-square-text"></i> Conversations</a>
            <a class="side-link <?= e(nav_active('/admin/enquiries')) ?>" href="<?= e(url('/admin/enquiries')) ?>"><i class="bi bi-inboxes"></i> Enquiries</a>
            <a class="side-link <?= e(nav_active('/admin/knowledge')) ?>" href="<?= e(url('/admin/knowledge')) ?>"><i class="bi bi-journal-richtext"></i> Knowledge</a>
            <a class="side-link <?= e(nav_active('/admin/categories')) ?>" href="<?= e(url('/admin/categories')) ?>"><i class="bi bi-collection"></i> Categories</a>
            <?php if (can('settings.manage')): ?>
                <a class="side-link <?= e(nav_active('/admin/settings')) ?>" href="<?= e(url('/admin/settings')) ?>"><i class="bi bi-sliders2"></i> Settings</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-foot">
            <a class="side-link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Customer chat</a>
            <form class="logout-form" method="post" action="<?= e(url('/admin/logout')) ?>">
                <?= csrf_field() ?>
                <button class="button button-ghost" type="submit">Sign out</button>
            </form>
        </div>
    </aside>
    <div class="scrim" data-sidebar-close hidden></div>
    <div class="admin-main">
        <?php if ($isDashboard): ?>
            <header class="desk-hero">
                <button class="icon-button" type="button" data-sidebar-open aria-label="Open navigation"><i class="bi bi-list"></i></button>
                <div>
                    <p class="desk-date"><?= e(gmdate('l j F Y')) ?></p>
                    <h1><?= e($greeting) ?>, <?= e($firstName) ?></h1>
                    <p class="lede">Live figures from the support database.</p>
                </div>
                <div class="top-actions">
                    <a class="button button-ghost" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Open chat</a>
                    <button class="icon-button" type="button" data-theme-toggle aria-label="Switch colour theme" aria-pressed="false"><i class="bi bi-circle-half"></i></button>
                    <span class="who"><?= e($adminName) ?></span>
                </div>
            </header>
        <?php else: ?>
            <header class="admin-top">
                <button class="icon-button" type="button" data-sidebar-open aria-label="Open navigation"><i class="bi bi-list"></i></button>
                <div>
                    <p class="desk-date"><?= e($deskName) ?></p>
                    <h1><?= e($title ?? 'Admin') ?></h1>
                </div>
                <div class="top-actions">
                    <button class="icon-button" type="button" data-theme-toggle aria-label="Switch colour theme" aria-pressed="false"><i class="bi bi-circle-half"></i></button>
                    <span class="who"><?= e($adminName) ?></span>
                </div>
            </header>
        <?php endif; ?>
        <main class="admin-content" id="main">
            <?php if (is_local()): ?>
                <p class="local-banner">Local demo. Every count on this desk is read from PostgreSQL.</p>
            <?php endif; ?>
            <?php require BASE_PATH . '/app/Views/partials/flashes.php'; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($useCharts): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="<?= e(asset('js/admin.js')) ?>"></script>
</body>
</html>
