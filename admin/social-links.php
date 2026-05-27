<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    save_social_settings([
        'youtube' => $_POST['youtube'] ?? '',
        'facebook' => $_POST['facebook'] ?? '',
        'instagram' => $_POST['instagram'] ?? '',
    ]);
    flash_set('success', 'Social links updated.');
    redirect(admin_url('social-links.php'));
}

$social = social_settings();
render_admin_header('Social Links');
?>
<main class="card" style="max-width:760px; margin:0 auto;">
    <h1 style="margin-top:0; color:#0b2b57;">Footer Social Links</h1>
    <p class="helper">These links control the social icons shown in the website footer.</p>
    <form method="post" class="form-card" style="margin-top:18px;">
        <label>YouTube URL
            <input type="url" name="youtube" value="<?= e($social['youtube']) ?>" placeholder="https://www.youtube.com/@yourchannel">
        </label>
        <label>Facebook URL
            <input type="url" name="facebook" value="<?= e($social['facebook']) ?>" placeholder="https://www.facebook.com/yourpage">
        </label>
        <label>Instagram URL
            <input type="url" name="instagram" value="<?= e($social['instagram']) ?>" placeholder="https://www.instagram.com/yourprofile">
        </label>
        <div class="stack-actions">
            <button class="btn btn-primary" type="submit">Save Links</button>
            <a class="btn btn-secondary" href="<?= e(admin_url('dashboard.php')) ?>">Back to Dashboard</a>
        </div>
    </form>
</main>
<?php render_admin_footer(); ?>


