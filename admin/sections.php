<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

$pages = cms_pages();
$pageSlug = trim((string) ($_GET['page'] ?? ($pages[0]['slug'] ?? 'home')));
$pageIndex = 0;
foreach ($pages as $index => $page) {
    if (($page['slug'] ?? '') === $pageSlug) { $pageIndex = $index; break; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pageSlug = trim((string) ($_POST['page_slug'] ?? $pageSlug));
    foreach ($pages as $index => $page) {
        if (($page['slug'] ?? '') === $pageSlug) { $pageIndex = $index; break; }
    }
    $action = $_POST['action'] ?? 'save';

    if ($action === 'reorder') {
        $order = array_values(array_filter(array_map('intval', explode(',', (string) ($_POST['section_order'] ?? '')))));
        $lookup = [];
        foreach ($pages[$pageIndex]['sections'] as $section) { $lookup[(int) $section['id']] = $section; }
        $reordered = [];
        foreach ($order as $id) { if (isset($lookup[$id])) { $reordered[] = $lookup[$id]; unset($lookup[$id]); } }
        foreach ($lookup as $section) { $reordered[] = $section; }
        foreach ($reordered as $sort => &$section) { $section['sort_order'] = $sort + 1; }
        unset($section);
        $pages[$pageIndex]['sections'] = $reordered;
        save_cms_pages($pages);
        flash_set('success', 'Section order updated.');
        redirect(admin_url('sections.php?page=' . urlencode($pageSlug)));
    }

    if ($action === 'create') {
        $template = cms_default_section(trim((string) ($_POST['type'] ?? 'text_banner')));
        $pages[$pageIndex]['sections'][] = [
            'id' => cms_next_section_id($pages),
            'name' => $template['name'],
            'type' => $template['type'],
            'sort_order' => count($pages[$pageIndex]['sections']) + 1,
            'data' => $template['data'],
        ];
        save_cms_pages($pages);
        flash_set('success', 'Section added.');
        redirect(admin_url('sections.php?page=' . urlencode($pageSlug)));
    }

    $sectionId = (int) ($_POST['section_id'] ?? 0);
    foreach ($pages[$pageIndex]['sections'] as $sectionIndex => $section) {
        if ((int) $section['id'] !== $sectionId) { continue; }
        if ($action === 'delete') {
            array_splice($pages[$pageIndex]['sections'], $sectionIndex, 1);
            foreach ($pages[$pageIndex]['sections'] as $sort => &$item) { $item['sort_order'] = $sort + 1; }
            unset($item);
        } else {
            $pages[$pageIndex]['sections'][$sectionIndex] = cms_update_section_from_request($section);
        }
        save_cms_pages($pages);
        flash_set('success', 'Sections updated.');
        redirect(admin_url('sections.php?page=' . urlencode($pageSlug)));
    }
}

$pages = cms_pages();
foreach ($pages as $index => $page) {
    if (($page['slug'] ?? '') === $pageSlug) { $pageIndex = $index; break; }
}
$currentPage = $pages[$pageIndex];
render_admin_header('Sections');
?>
<main class="admin-grid" style="grid-template-columns:minmax(0,1.15fr) minmax(360px,.85fr);">
    <section class="card">
        <h2 style="margin-top:0; color:#0b2b57;">Live Page Preview</h2>
        <p class="helper">This shows the actual page layout while you edit it. Save a section, then refresh the preview if needed.</p>
        <div style="margin-top:18px; border:1px solid rgba(11,43,87,.12); border-radius:18px; overflow:hidden; background:#fff;">
            <iframe src="<?= e(cms_page_url((string) $currentPage['slug'])) ?>" title="Live page preview" style="width:100%; height:760px; border:0; background:#fff;"></iframe>
        </div>
        <div class="stack-actions" style="margin-top:14px;">
            <a class="btn btn-secondary" href="<?= e(cms_page_url((string) $currentPage['slug'])) ?>" target="_blank" rel="noreferrer">Open Full Page</a>
        </div>
    </section>
    <section class="card">
        <h2 style="margin-top:0; color:#0b2b57;">Page Builder</h2>
        <div class="page-chip-row" style="margin-bottom:18px;">
            <?php foreach ($pages as $page): ?>
                <a class="page-chip <?= ($page['slug'] === $currentPage['slug']) ? 'active' : '' ?>" href="<?= e(admin_url('sections.php?page=' . urlencode((string) $page['slug']))) ?>"><?= e((string) $page['title']) ?></a>
            <?php endforeach; ?>
        </div>
        <p class="helper">Choose a section type, add it to the page, then edit text, images, videos, and links using forms below.</p>
        <form method="post" class="form-card">
            <input type="hidden" name="page_slug" value="<?= e((string) $currentPage['slug']) ?>">
            <input type="hidden" name="action" value="create">
            <label>New section type
                <select name="type">
                    <?php foreach (cms_section_types() as $value => $label): ?>
                        <option value="<?= e($value) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn btn-primary" type="submit">Add Section</button>
        </form>

        <h3 style="margin:24px 0 0; color:#0b2b57;">Drag to reorder sections</h3>
        <form method="post" id="section-order-form">
            <input type="hidden" name="page_slug" value="<?= e((string) $currentPage['slug']) ?>">
            <input type="hidden" name="action" value="reorder">
            <input type="hidden" name="section_order" id="section-order-input">
            <div class="drag-list" id="section-drag-list">
                <?php foreach ($currentPage['sections'] as $section): ?>
                    <div class="drag-item" draggable="true" data-id="<?= (int) $section['id'] ?>"><strong><?= e((string) $section['name']) ?></strong><span class="meta"><?= e((string) ($section['type'] ?? 'section')) ?></span></div>
                <?php endforeach; ?>
            </div>
            <button class="btn btn-secondary" type="submit" style="margin-top:14px;">Save Section Order</button>
        </form>
    </section>

    <section class="section-list">
        <?php foreach ($currentPage['sections'] as $section): ?>
            <form method="post" enctype="multipart/form-data" class="section-item form-card">
                <input type="hidden" name="page_slug" value="<?= e((string) $currentPage['slug']) ?>">
                <input type="hidden" name="section_id" value="<?= (int) $section['id'] ?>">
                <div class="list-row" style="padding-top:0;"><strong><?= e((string) $section['name']) ?></strong><span class="meta"><?= e((string) ($section['type'] ?? 'section')) ?> | Order <?= (int) $section['sort_order'] ?></span></div>
                <?php cms_render_section_editor($section); ?>
                <div class="stack-actions">
                    <button class="btn btn-primary" name="action" value="save">Save Section</button>
                    <button class="btn btn-danger" name="action" value="delete" onclick="return confirm('Delete this section?')">Delete</button>
                </div>
            </form>
        <?php endforeach; ?>
    </section>
</main>
<script>
(() => {
  const list = document.getElementById('section-drag-list');
  const input = document.getElementById('section-order-input');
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


