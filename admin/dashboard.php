<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

$pages = cms_pages();
$pageCount = count($pages);
$sectionCount = 0;
$activeCount = 0;
foreach ($pages as $page) {
    $sectionCount += count($page['sections'] ?? []);
    if (!empty($page['is_active'])) {
        $activeCount++;
    }
}
$social = social_settings();
$requests = [];
$requestLoadError = null;
try {
    $requests = support_fetch_requests();
} catch (Throwable $throwable) {
    $requestLoadError = $throwable->getMessage();
}
$counts = ['sales' => 0, 'service' => 0, 'spare' => 0];
foreach ($requests as $request) {
    $type = (string) ($request['type'] ?? '');
    if (isset($counts[$type])) {
        $counts[$type]++;
    }
}

render_admin_header('Dashboard');
?>
<main>
    <?php if ($requestLoadError !== null): ?>
        <div class="notice error">Dashboard loaded, but support request data is unavailable until the database connection is configured.</div>
    <?php endif; ?>
    <div class="stats-grid">
        <article class="feature-card"><h3><?= $pageCount ?></h3><p>Content pages</p></article>
        <article class="feature-card"><h3><?= count($requests) ?></h3><p>Support requests</p></article>
        <article class="feature-card"><h3><?= $activeCount ?></h3><p>Published pages</p></article>
        <article class="feature-card"><h3><?= ($social['youtube'] !== '' || $social['linkedin'] !== '') ? 'Ready' : 'Pending' ?></h3><p>Footer social links</p></article>
    </div>

    <div class="admin-panel-grid">
        <section class="card">
            <h2 style="margin-top:0; color:#0b2b57;">Content management</h2>
            <p>Update text, images, embeds, and HTML section-by-section. You can also reorder sections and create new pages from the Pages and Sections screens.</p>
            <div class="stack-actions">
                <a class="btn btn-primary" href="<?= e(admin_url('pages.php')) ?>">Manage Pages</a>
                <a class="btn btn-secondary" href="<?= e(admin_url('sections.php')) ?>">Manage Sections</a>
                <a class="btn btn-secondary" href="<?= e(admin_url('social-links.php')) ?>">Footer Social Links</a>
            </div>
        </section>
        <section class="card">
            <h2 style="margin-top:0; color:#0b2b57;">Support desk</h2>
            <div class="list-row"><strong>Sales</strong><span class="meta"><?= $counts['sales'] ?> requests</span></div>
            <div class="list-row"><strong>Service</strong><span class="meta"><?= $counts['service'] ?> requests</span></div>
            <div class="list-row"><strong>Spare Parts</strong><span class="meta"><?= $counts['spare'] ?> requests</span></div>
            <div class="stack-actions">
                <a class="btn btn-primary" href="<?= e(admin_url('requests.php')) ?>">Manage Requests</a>
                <a class="btn btn-secondary" href="<?= e(admin_url('settings.php')) ?>">Support Settings</a>
            </div>
        </section>
    </div>
</main>
<?php render_admin_footer(); ?>
