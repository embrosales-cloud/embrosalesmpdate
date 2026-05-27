<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

$inquiries = db()->query('SELECT * FROM inquiries ORDER BY created_at DESC')->fetchAll();
render_admin_header('Inquiries');
?>
<main class="section">
    <div class="container">
        <section class="card">
            <h2>RFQ and contact inquiries</h2>
            <?php foreach ($inquiries as $inquiry): ?>
                <article class="inquiry-card">
                    <div class="inquiry-head">
                        <strong><?= e($inquiry['name']) ?></strong>
                        <span><?= e($inquiry['inquiry_type']) ?></span>
                        <small><?= e($inquiry['created_at']) ?></small>
                    </div>
                    <p><strong>Company:</strong> <?= e($inquiry['company']) ?> | <strong>Email:</strong> <?= e($inquiry['email']) ?> | <strong>Phone:</strong> <?= e($inquiry['phone']) ?></p>
                    <p><strong>Subject:</strong> <?= e($inquiry['subject']) ?></p>
                    <p><strong>Product interest:</strong> <?= e($inquiry['product_interest']) ?> | <strong>Quantity:</strong> <?= e($inquiry['quantity_needed']) ?></p>
                    <p><?= nl2br(e($inquiry['message'])) ?></p>
                </article>
            <?php endforeach; ?>
        </section>
    </div>
</main>
<?php render_admin_footer(); ?>
