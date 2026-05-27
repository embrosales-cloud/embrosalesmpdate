<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

if (admin_is_logged_in()) {
    redirect(admin_url('dashboard.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (attempt_admin_login(trim($_POST['email'] ?? ''), $_POST['password'] ?? '')) {
        flash_set('success', 'Welcome back.');
        redirect(admin_url('dashboard.php'));
    }

    flash_set('error', 'Invalid email or password.');
    redirect(admin_url('index.php'));
}

render_admin_header('Login');
?>
<main class="card" style="max-width:520px; margin:0 auto;">
    <form method="post" class="form-card">
        <p class="eyebrow">Super admin</p>
        <h1 style="margin:0; color:#0b2b57;">Sign in</h1>
        <label>Email <input type="email" name="email" value="<?= e((string) admin_config('email', '')) ?>" required></label>
        <label>Password <input type="password" name="password" placeholder="Enter password" required></label>
        <button class="btn btn-primary" type="submit">Login</button>
        <p class="helper">Configured admin email: <?= e((string) admin_config('email', '')) ?></p>
    </form>
</main>
<?php render_admin_footer(); ?>
