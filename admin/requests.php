<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $deleteId = max(0, (int) ($_POST['request_id'] ?? 0));
    if ($deleteId > 0 && support_delete_request($deleteId)) {
        flash_set('success', 'Request deleted successfully.');
    } else {
        flash_set('error', 'We could not delete that request.');
    }

    $query = [];
    $type = support_normalize_type((string) ($_POST['redirect_type'] ?? ''));
    if ($type !== '') {
        $query['type'] = $type;
    }

    redirect(admin_url('requests.php' . ($query === [] ? '' : '?' . http_build_query($query))));
}

$currentFilter = support_normalize_type((string) ($_GET['type'] ?? ''));
$currentRequestId = max(0, (int) ($_GET['view'] ?? 0));
$requests = support_fetch_requests($currentFilter !== '' ? $currentFilter : null);
$selectedRequest = $currentRequestId > 0 ? support_find_request($currentRequestId) : ($requests[0] ?? null);

render_admin_header('Requests');
?>
<main class="admin-grid" style="grid-template-columns:minmax(0,1.05fr) minmax(420px,.95fr);">
    <section class="card">
        <h2 style="margin-top:0; color:#0b2b57;">Support Requests</h2>
        <p class="helper">All requests are shown in table format. Use the filters below and open any row with the <strong>Details</strong> link.</p>

        <div class="page-chip-row" style="margin:16px 0 18px;">
            <a class="page-chip <?= $currentFilter === '' ? 'active' : '' ?>" href="<?= e(admin_url('requests.php')) ?>">All</a>
            <?php foreach (support_request_types() as $type => $label): ?>
                <a class="page-chip <?= $currentFilter === $type ? 'active' : '' ?>" href="<?= e(admin_url('requests.php?type=' . urlencode($type))) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th style="width:80px;">ID</th>
                        <th style="width:120px;">Type</th>
                        <th>Name</th>
                        <th style="width:140px;">Phone</th>
                        <th style="width:180px;">Submitted</th>
                        <th style="width:110px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $request): ?>
                        <?php $isActive = $selectedRequest !== null && (int) $selectedRequest['id'] === (int) $request['id']; ?>
                        <?php $detailsUrl = admin_url('requests.php?' . http_build_query(['type' => $currentFilter, 'view' => $request['id']])); ?>
                        <tr<?= $isActive ? ' style="background:#f4f8ff;"' : '' ?>>
                            <td>#<?= (int) $request['id'] ?></td>
                            <td><?= e(support_type_label((string) $request['type'])) ?></td>
                            <td><?= e((string) $request['name']) ?></td>
                            <td><a href="tel:<?= e((string) $request['phone']) ?>"><?= e((string) $request['phone']) ?></a></td>
                            <td><?= e((string) $request['created_at']) ?></td>
                            <td>
                                <a class="btn btn-secondary" style="min-height:34px; padding:0 12px;" href="<?= e($detailsUrl) ?>">Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($requests === []): ?>
                        <tr>
                            <td colspan="6"><span class="meta">No requests found for this filter.</span></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h2 style="margin-top:0; color:#0b2b57;">Request Details</h2>
        <?php if ($selectedRequest === null): ?>
            <p class="helper">Select a request row to see full details.</p>
        <?php else: ?>
            <form method="post" style="margin:0 0 16px;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="request_id" value="<?= (int) $selectedRequest['id'] ?>">
                <input type="hidden" name="redirect_type" value="<?= e($currentFilter) ?>">
                <button class="btn btn-danger" type="submit" onclick="return confirm('Delete this request permanently?');">Delete Request</button>
            </form>
            <div class="table-wrap">
                <table>
                    <tbody>
                        <tr><th>ID</th><td>#<?= (int) $selectedRequest['id'] ?></td></tr>
                        <tr><th>Type</th><td><?= e(support_type_label((string) $selectedRequest['type'])) ?></td></tr>
                        <tr><th>Name</th><td><?= e((string) $selectedRequest['name']) ?></td></tr>
                        <tr><th>Phone</th><td><a href="tel:<?= e((string) $selectedRequest['phone']) ?>"><?= e((string) $selectedRequest['phone']) ?></a></td></tr>
                        <tr><th>Email</th><td><?= e((string) ($selectedRequest['email'] ?? '')) ?></td></tr>
                        <tr><th>Machine Type</th><td><?= e((string) ($selectedRequest['machine_type'] ?? '')) ?></td></tr>
                        <tr><th>Machine Model</th><td><?= e((string) ($selectedRequest['machine_model'] ?? '')) ?></td></tr>
                        <tr><th>Part Name</th><td><?= e((string) ($selectedRequest['part_name'] ?? '')) ?></td></tr>
                        <tr><th>Description</th><td><?= nl2br(e((string) ($selectedRequest['description'] ?? ''))) ?></td></tr>
                        <tr><th>Location</th><td><?= e((string) ($selectedRequest['location'] ?? '')) ?></td></tr>
                        <tr><th>Preferred Time</th><td><?= e((string) ($selectedRequest['preferred_time'] ?? '')) ?></td></tr>
                        <tr><th>Urgency</th><td><?= e((string) ($selectedRequest['urgency'] ?? '')) ?></td></tr>
                        <tr><th>Submitted</th><td><?= e((string) $selectedRequest['created_at']) ?></td></tr>
                    </tbody>
                </table>
            </div>

            <h3 style="margin:18px 0 10px; color:#0b2b57;">Images</h3>
            <?php if (($selectedRequest['images_list'] ?? []) === []): ?>
                <p class="helper">No images were uploaded for this request.</p>
            <?php else: ?>
                <div class="image-grid">
                    <?php foreach ($selectedRequest['images_list'] as $image): ?>
                        <a class="media-thumb" href="<?= e((string) $image) ?>" target="_blank" rel="noreferrer">
                            <img src="<?= e((string) $image) ?>" alt="Request image">
                            <span>Open</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
<?php render_admin_footer(); ?>
