<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

$pages = cms_pages();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';

    if ($action === 'reorder') {
        $order = array_values(array_filter(array_map('intval', explode(',', (string) ($_POST['page_order'] ?? '')))));
        $lookup = [];
        foreach ($pages as $page) {
            $lookup[(int) $page['id']] = $page;
        }
        $reordered = [];
        foreach ($order as $id) {
            if (isset($lookup[$id])) {
                $reordered[] = $lookup[$id];
                unset($lookup[$id]);
            }
        }
        foreach ($lookup as $page) {
            $reordered[] = $page;
        }
        foreach ($reordered as $index => &$page) {
            $page['sort_order'] = $index + 1;
        }
        unset($page);
        save_cms_pages($reordered);
        flash_set('success', 'Page order updated.');
        redirect(admin_url('pages.php'));
    }

    if ($action === 'create') {
        $templateSlug = trim((string) ($_POST['template_slug'] ?? ''));
        $newId = cms_next_page_id($pages);
        $newPage = [
            'id' => $newId,
            'title' => trim((string) ($_POST['title'] ?? 'New Page')),
            'nav_label' => trim((string) ($_POST['nav_label'] ?? 'New Page')),
            'slug' => trim((string) ($_POST['slug'] ?? ('page-' . $newId))),
            'excerpt' => trim((string) ($_POST['excerpt'] ?? '')),
            'is_active' => isset($_POST['is_active']),
            'show_in_nav' => isset($_POST['show_in_nav']),
            'sort_order' => count($pages) + 1,
            'sections' => [],
        ];
        if ($templateSlug !== '') {
            foreach ($pages as $page) {
                if (($page['slug'] ?? '') === $templateSlug) {
                    $newPage = cms_clone_page_with_new_ids($page, $pages);
                    $newPage['title'] = trim((string) ($_POST['title'] ?? ($page['title'] . ' Copy')));
                    $newPage['nav_label'] = trim((string) ($_POST['nav_label'] ?? $newPage['title']));
                    $newPage['slug'] = trim((string) ($_POST['slug'] ?? ('page-' . $newPage['id'])));
                    $newPage['excerpt'] = trim((string) ($_POST['excerpt'] ?? ($page['excerpt'] ?? '')));
                    $newPage['is_active'] = isset($_POST['is_active']);
                    $newPage['show_in_nav'] = isset($_POST['show_in_nav']);
                    $newPage['sort_order'] = count($pages) + 1;
                    break;
                }
            }
        }
        $pages[] = $newPage;
        save_cms_pages($pages);
        flash_set('success', 'Page created.');
        redirect(admin_url('pages.php'));
    }

    $pageId = (int) ($_POST['id'] ?? 0);
    foreach ($pages as $index => $page) {
        if ((int) $page['id'] !== $pageId) {
            continue;
        }
        if ($action === 'delete') {
            array_splice($pages, $index, 1);
            foreach ($pages as $sort => &$item) { $item['sort_order'] = $sort + 1; }
            unset($item);
            save_cms_pages($pages);
            flash_set('success', 'Page deleted.');
            redirect(admin_url('pages.php'));
        }

        $pages[$index]['title'] = trim((string) ($_POST['title'] ?? $page['title']));
        $pages[$index]['nav_label'] = trim((string) ($_POST['nav_label'] ?? $page['nav_label']));
        $pages[$index]['slug'] = trim((string) ($_POST['slug'] ?? $page['slug']));
        $pages[$index]['excerpt'] = trim((string) ($_POST['excerpt'] ?? ($page['excerpt'] ?? '')));
        $pages[$index]['is_active'] = isset($_POST['is_active']);
        $pages[$index]['show_in_nav'] = isset($_POST['show_in_nav']);
        save_cms_pages($pages);
        flash_set('success', 'Page updated.');
        redirect(admin_url('pages.php'));
    }
}

$pages = cms_pages();
render_admin_header('Pages');
?>
<main class="admin-grid">
    <section class="card">
        <h2 style="margin-top:0; color:#0b2b57;">Add or Duplicate Page</h2>
        <form method="post" class="form-card">
            <input type="hidden" name="action" value="create">
            <label>Start from template
                <select name="template_slug">
                    <option value="">Blank page</option>
                    <?php foreach ($pages as $page): ?>
                        <option value="<?= e((string) $page['slug']) ?>"><?= e((string) $page['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Title <input name="title" required></label>
            <label>Navigation label <input name="nav_label" required></label>
            <label>Slug <input name="slug" required></label>
            <label>Excerpt <textarea name="excerpt" rows="4"></textarea></label>
            <div class="two-col">
                <label><input type="checkbox" name="is_active" checked> Published</label>
                <label><input type="checkbox" name="show_in_nav" checked> Show in navigation</label>
            </div>
            <button class="btn btn-primary" type="submit">Create Page</button>
        </form>

        <h2 style="margin:26px 0 0; color:#0b2b57;">Drag to reorder pages</h2>
        <form method="post" id="page-order-form">
            <input type="hidden" name="action" value="reorder">
            <input type="hidden" name="page_order" id="page-order-input">
            <div class="drag-list" id="page-drag-list">
                <?php foreach ($pages as $page): ?>
                    <div class="drag-item" draggable="true" data-id="<?= (int) $page['id'] ?>"><strong><?= e((string) $page['title']) ?></strong><span class="meta"><?= e((string) $page['slug']) ?></span></div>
                <?php endforeach; ?>
            </div>
            <button class="btn btn-secondary" type="submit" style="margin-top:14px;">Save Page Order</button>
        </form>
    </section>

    <section class="section-list">
        <?php foreach ($pages as $page): ?>
            <form method="post" class="section-item form-card">
                <input type="hidden" name="id" value="<?= (int) $page['id'] ?>">
                <div class="list-row" style="padding-top:0;"><strong><?= e((string) $page['title']) ?></strong><span class="meta"><?= e((string) $page['slug']) ?></span></div>
                <label>Title <input name="title" value="<?= e((string) $page['title']) ?>" required></label>
                <label>Navigation label <input name="nav_label" value="<?= e((string) $page['nav_label']) ?>" required></label>
                <label>Slug <input name="slug" value="<?= e((string) $page['slug']) ?>" required></label>
                <label>Excerpt <textarea name="excerpt" rows="3"><?= e((string) ($page['excerpt'] ?? '')) ?></textarea></label>
                <div class="two-col">
                    <label><input type="checkbox" name="is_active" <?= !empty($page['is_active']) ? 'checked' : '' ?>> Published</label>
                    <label><input type="checkbox" name="show_in_nav" <?= !empty($page['show_in_nav']) ? 'checked' : '' ?>> Show in navigation</label>
                </div>
                <div class="stack-actions">
                    <button class="btn btn-primary" name="action" value="save">Save</button>
                    <a class="btn btn-secondary" href="<?= e(admin_url('sections.php?page=' . urlencode((string) $page['slug']))) ?>">Edit Sections</a>
                    <button class="btn btn-danger" name="action" value="delete" onclick="return confirm('Delete this page and its sections?')">Delete</button>
                </div>
            </form>
        <?php endforeach; ?>
    </section>
</main>
<script>
(() => {
  const list = document.getElementById('page-drag-list');
  const input = document.getElementById('page-order-input');
  if (!list || !input) return;
  let dragging = null;
  const update = () => { input.value = [...list.querySelectorAll('[data-id]')].map((item) => item.dataset.id).join(','); };
  update();
  list.querySelectorAll('.drag-item').forEach((item) => {
    item.addEventListener('dragstart', () => { dragging = item; item.classList.add('dragging'); });
    item.addEventListener('dragend', () => { item.classList.remove('dragging'); dragging = null; update(); });
    item.addEventListener('dragover', (event) => {
      event.preventDefault();
      if (!dragging || dragging === item) return;
      const rect = item.getBoundingClientRect();
      const next = (event.clientY - rect.top) > rect.height / 2;
      list.insertBefore(dragging, next ? item.nextSibling : item);
    });
  });
})();
</script>
<?php render_admin_footer(); ?>

