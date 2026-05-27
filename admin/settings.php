<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    save_support_settings($_POST);
    flash_set('success', 'Support settings updated.');
    redirect(admin_url('settings.php'));
}

$settings = support_settings();
$mailerInstalled = class_exists('PHPMailer\PHPMailer\PHPMailer');

render_admin_header('Settings');
?>
<main>
    <section class="card" style="max-width:980px;">
        <h2 style="margin-top:0; color:#0b2b57;">Support Settings</h2>
        <p class="helper">Configure SMTP plus the recipient emails for Sales, Service, and Spare Parts.</p>
        <p class="helper" style="margin-top:8px;">Supported setups here: Gmail App Password or Brevo SMTP relay.</p>
        <p class="helper" style="margin-top:8px;">PHPMailer status: <strong><?= $mailerInstalled ? 'Installed' : 'Not installed' ?></strong></p>

        <form method="post" class="form-card" style="margin-top:20px;">
            <div class="two-col">
                <label>SMTP Host
                    <input name="smtp_host" value="<?= e((string) $settings['smtp_host']) ?>">
                    <small class="helper">Brevo: <code>smtp-relay.brevo.com</code> | Gmail: <code>smtp.gmail.com</code></small>
                </label>
                <label>SMTP Port
                    <input name="smtp_port" type="number" value="<?= (int) $settings['smtp_port'] ?>">
                    <small class="helper">Brevo/Gmail TLS: <code>587</code> | Gmail SSL: <code>465</code></small>
                </label>
            </div>

            <div class="two-col">
                <label>SMTP Security
                    <select name="smtp_secure">
                        <option value="tls" <?= ($settings['smtp_secure'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS / STARTTLS</option>
                        <option value="ssl" <?= ($settings['smtp_secure'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                        <option value="none" <?= ($settings['smtp_secure'] ?? '') === 'none' ? 'selected' : '' ?>>None</option>
                    </select>
                    <small class="helper">Brevo: use <code>TLS / STARTTLS</code> with port <code>587</code>. Gmail: try <code>TLS / STARTTLS</code> with <code>587</code> or <code>SSL</code> with <code>465</code>.</small>
                </label>
            </div>

            <div class="two-col">
                <label>SMTP Email
                    <input name="smtp_email" type="email" value="<?= e((string) $settings['smtp_email']) ?>">
                    <small class="helper">For Brevo, use your Brevo login email / SMTP username.</small>
                </label>
                <label>SMTP Password
                    <input name="smtp_password" type="password" value="<?= e((string) $settings['smtp_password']) ?>">
                    <small class="helper">For Brevo, use the SMTP key. For Gmail, use a Google App Password, not your regular Gmail password.</small>
                </label>
            </div>

            <div class="two-col">
                <label style="display:flex; align-items:center; gap:10px;">
                    <input type="checkbox" name="email_enabled" value="1" <?= !empty($settings['email_enabled']) ? 'checked' : '' ?> style="width:auto;">
                    Enable Email Sending
                </label>
            </div>

            <h3 style="margin:24px 0 12px; color:#0b2b57;">Sales Recipients</h3>
            <div class="two-col">
                <label>Sales Email 1
                    <input name="sales_email_1" type="email" value="<?= e((string) $settings['sales_email_1']) ?>">
                </label>
                <label>Sales Email 2
                    <input name="sales_email_2" type="email" value="<?= e((string) $settings['sales_email_2']) ?>">
                </label>
            </div>

            <h3 style="margin:24px 0 12px; color:#0b2b57;">Service Recipients</h3>
            <div class="two-col">
                <label>Service Email 1
                    <input name="service_email_1" type="email" value="<?= e((string) $settings['service_email_1']) ?>">
                </label>
                <label>Service Email 2
                    <input name="service_email_2" type="email" value="<?= e((string) $settings['service_email_2']) ?>">
                </label>
            </div>

            <h3 style="margin:24px 0 12px; color:#0b2b57;">Spare Parts Recipients</h3>
            <div class="two-col">
                <label>Spare Parts Email 1
                    <input name="spare_email_1" type="email" value="<?= e((string) $settings['spare_email_1']) ?>">
                </label>
                <label>Spare Parts Email 2
                    <input name="spare_email_2" type="email" value="<?= e((string) $settings['spare_email_2']) ?>">
                </label>
            </div>

            <div class="stack-actions">
                <button class="btn btn-primary" type="submit">Save Settings</button>
                <a class="btn btn-secondary" href="<?= e(admin_url('requests.php')) ?>">View Requests</a>
            </div>
        </form>
    </section>
</main>
<?php render_admin_footer(); ?>


