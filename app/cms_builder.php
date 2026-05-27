<?php

declare(strict_types=1);

function cms_section_types(): array
{
    return [
        'hero_split' => 'Hero Split',
        'media_cards_3' => 'Three Media Cards',
        'duo_cards' => 'Two Feature Cards',
        'industry_grid' => 'Industry Grid',
        'about_intro' => 'About Intro',
        'partner_highlights' => 'Partner Highlights',
        'machines_catalog' => 'Machines Catalog',
        'rfq_form' => 'Support Form',
        'contact_panel' => 'Contact Panel',
        'text_banner' => 'Simple Text Banner',
    ];
}

function cms_default_section(string $type): array
{
    return match ($type) {
        'hero_split' => [
            'name' => 'Hero',
            'type' => 'hero_split',
            'data' => [
                'left_video' => '',
                'right_video' => '',
                'left_eyebrow' => 'Advanced embroidery machine solutions',
                'left_title' => 'Advanced Embroidery Machines for India',
                'left_text' => '',
                'right_eyebrow' => 'Industrial sewing machine solutions',
                'right_title' => 'Advanced Sewing Machines for India',
                'right_text' => '',
                'cta_primary_label' => 'Request Support',
                'cta_primary_page' => 'rfq',
                'cta_secondary_label' => 'Explore Machines',
                'cta_secondary_page' => 'machines',
                'cta_tertiary_label' => 'Contact Us',
                'cta_tertiary_page' => 'contact',
            ],
        ],
        'media_cards_3' => [
            'name' => 'Three Media Cards',
            'type' => 'media_cards_3',
            'data' => [
                'title' => '',
                'text' => '',
                'cards' => [
                    ['title' => 'Card 1', 'body' => '', 'media_mode' => 'video', 'video_url' => '', 'images' => ['', '', '', '']],
                    ['title' => 'Card 2', 'body' => '', 'media_mode' => 'video', 'video_url' => '', 'images' => ['', '', '', '']],
                    ['title' => 'Card 3', 'body' => '', 'media_mode' => 'video', 'video_url' => '', 'images' => ['', '', '', '']],
                ],
            ],
        ],
        'duo_cards' => [
            'name' => 'Two Feature Cards',
            'type' => 'duo_cards',
            'data' => [
                'cards' => [
                    ['label' => '', 'title' => '', 'text' => '', 'video_url' => ''],
                    ['label' => '', 'title' => '', 'text' => '', 'video_url' => ''],
                ],
            ],
        ],
        'industry_grid' => [
            'name' => 'Industry Grid',
            'type' => 'industry_grid',
            'data' => [
                'title' => '',
                'text' => '',
                'items' => [
                    ['title' => 'Industry 1', 'text' => '', 'image' => ''],
                    ['title' => 'Industry 2', 'text' => '', 'image' => ''],
                    ['title' => 'Industry 3', 'text' => '', 'image' => ''],
                    ['title' => 'Industry 4', 'text' => '', 'image' => ''],
                ],
            ],
        ],
        'about_intro' => [
            'name' => 'About Intro',
            'type' => 'about_intro',
            'data' => [
                'logo' => '',
                'title' => 'About EMBRO SALES',
                'paragraphs' => [],
                'mission_title' => 'Our Mission',
                'mission_text' => '',
                'offers_title' => 'What We Offer',
                'offers' => [],
                'why_title' => 'Why Choose EMBRO SALES',
                'why_items' => [],
                'cta_one_label' => 'Explore Machines',
                'cta_one_page' => 'home#machines',
                'cta_two_label' => 'Request Support',
                'cta_two_page' => 'rfq',
                'cta_three_label' => 'Contact Us',
                'cta_three_page' => 'contact',
                'side_images' => ['', '', ''],
            ],
        ],
        'partner_highlights' => [
            'name' => 'Partner Highlights',
            'type' => 'partner_highlights',
            'data' => [
                'title' => 'SWF and Sunstar Partnership Strength',
                'paragraph_one' => '',
                'paragraph_two' => '',
                'points' => ['', '', ''],
                'media_cards' => [
                    ['image' => '', 'text' => ''],
                    ['image' => '', 'text' => ''],
                    ['image' => '', 'text' => ''],
                ],
            ],
        ],
        'machines_catalog' => [
            'name' => 'Machines Catalog',
            'type' => 'machines_catalog',
            'data' => [
                'title' => 'Our Machines',
                'text' => '',
            ],
        ],
        'rfq_form' => [
            'name' => 'Support Form',
            'type' => 'rfq_form',
            'data' => [
                'image' => '',
                'title' => 'Request Support',
                'text' => '',
                'button_label' => 'Submit Support Request',
                'secondary_label' => 'Contact Us',
                'secondary_page' => 'contact',
                'support_images' => ['', '', ''],
                'support_captions' => ['Sales', 'Service', 'Spare Parts'],
            ],
        ],
        'contact_panel' => [
            'name' => 'Contact Panel',
            'type' => 'contact_panel',
            'data' => [
                'title' => 'Contact Us',
                'text' => '',
                'support_scope' => '',
                'image' => '',
            ],
        ],
        default => [
            'name' => 'Text Banner',
            'type' => 'text_banner',
            'data' => [
                'title' => 'New Section',
                'text' => 'Replace this text.',
            ],
        ],
    };
}

function cms_clone_page_with_new_ids(array $sourcePage, array $allPages): array
{
    $newPage = $sourcePage;
    $newPage['id'] = cms_next_page_id($allPages);
    $nextSectionId = cms_next_section_id($allPages);
    foreach ($newPage['sections'] as $index => $section) {
        $newPage['sections'][$index]['id'] = $nextSectionId++;
    }
    return $newPage;
}

function cms_resolve_page_target(string $value): string
{
    if (str_contains($value, '#')) {
        [$slug, $anchor] = explode('#', $value, 2);
        return cms_page_url($slug) . '#' . $anchor;
    }
    return cms_page_url($value);
}



function cms_render_section(array $section, array $context = []): string
{
    $type = $section['type'] ?? 'text_banner';
    $data = $section['data'] ?? [];
    ob_start();

    if ($type === 'hero_split') {
        ?>
        <section class="hero">
            <div class="hero-media">
                <div class="hero-video"><iframe src="<?= e((string) ($data['left_video'] ?? '')) ?>" title="Left hero video" allow="autoplay; encrypted-media" allowfullscreen></iframe></div>
                <div class="hero-video"><iframe src="<?= e((string) ($data['right_video'] ?? '')) ?>" title="Right hero video" allow="autoplay; encrypted-media" allowfullscreen></iframe></div>
            </div>
            <div class="hero-overlay"></div>
            <div class="wrap hero-content"><div class="hero-grid"><div class="hero-panel"><div class="eyebrow"><?= e((string) ($data['left_eyebrow'] ?? '')) ?></div><h1><?= e((string) ($data['left_title'] ?? '')) ?></h1><p><?= e((string) ($data['left_text'] ?? '')) ?></p></div><div class="hero-panel right"><div class="eyebrow"><?= e((string) ($data['right_eyebrow'] ?? '')) ?></div><h1><?= e((string) ($data['right_title'] ?? '')) ?></h1><p><?= e((string) ($data['right_text'] ?? '')) ?></p></div></div></div>
            <div class="hero-cta"><div class="wrap"><a class="btn btn-secondary" href="<?= e(cms_resolve_page_target((string) ($data['cta_secondary_page'] ?? 'machines'))) ?>"><?= e((string) ($data['cta_secondary_label'] ?? 'Explore')) ?></a><a class="btn btn-primary" href="<?= e(cms_resolve_page_target((string) ($data['cta_primary_page'] ?? 'rfq'))) ?>"><?= e((string) ($data['cta_primary_label'] ?? 'Request Support')) ?></a><a class="btn btn-secondary" href="<?= e(cms_resolve_page_target((string) ($data['cta_tertiary_page'] ?? 'contact'))) ?>"><?= e((string) ($data['cta_tertiary_label'] ?? 'Contact')) ?></a></div></div>
        </section>
        <?php
    } elseif ($type === 'media_cards_3') {
        ?>
        <section class="section" id="machines">
            <div class="wrap">
                <div class="section-heading"><h2><?= e((string) ($data['title'] ?? '')) ?></h2><p><?= e((string) ($data['text'] ?? '')) ?></p></div>
                <div class="cards">
                    <?php foreach (($data['cards'] ?? []) as $cardIndex => $card): ?>
                        <article class="card">
                            <div class="media">
                                <?php if (($card['media_mode'] ?? 'video') === 'slider'): ?>
                                    <div class="slider"><?php foreach (($card['images'] ?? []) as $image): ?><?php if ($image !== ''): ?><img class="slide four" src="<?= e((string) $image) ?>" alt="Card image <?= $cardIndex + 1 ?>"><?php endif; ?><?php endforeach; ?></div>
                                <?php else: ?>
                                    <iframe src="<?= e((string) ($card['video_url'] ?? '')) ?>" title="Media card video <?= $cardIndex + 1 ?>" allow="autoplay; encrypted-media" allowfullscreen></iframe>
                                <?php endif; ?>
                            </div>
                            <div class="card-body"><h3><?= e((string) ($card['title'] ?? '')) ?></h3><p><?= e((string) ($card['body'] ?? '')) ?></p></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php
    } elseif ($type === 'duo_cards') {
        ?>
        <section class="duo-section"><div class="wrap"><div class="duo-grid"><?php foreach (($data['cards'] ?? []) as $card): ?><article class="duo-card"><div class="duo-media"><iframe src="<?= e((string) ($card['video_url'] ?? '')) ?>" title="Feature video" allow="autoplay; encrypted-media" allowfullscreen></iframe></div><div class="duo-body"><span class="duo-label"><?= e((string) ($card['label'] ?? '')) ?></span><h3><?= e((string) ($card['title'] ?? '')) ?></h3><p><?= e((string) ($card['text'] ?? '')) ?></p></div></article><?php endforeach; ?></div></div></section>
        <?php
    } elseif ($type === 'industry_grid') {
        ?>
        <section class="industry-section"><div class="wrap"><div class="section-heading"><h2><?= e((string) ($data['title'] ?? '')) ?></h2><p><?= e((string) ($data['text'] ?? '')) ?></p></div><div class="industry-grid"><?php foreach (($data['items'] ?? []) as $item): ?><article class="industry-card"><img src="<?= e((string) ($item['image'] ?? '')) ?>" alt="<?= e((string) ($item['title'] ?? '')) ?>"><div class="industry-body"><h3><?= e((string) ($item['title'] ?? '')) ?></h3><p><?= e((string) ($item['text'] ?? '')) ?></p></div></article><?php endforeach; ?></div></div></section>
        <?php
    } elseif ($type === 'about_intro') {
        ?>
        <section class="page-hero"><div class="wrap page-shell about-shell"><article class="content-card"><div class="brand-logo-box" style="width:170px;height:170px;margin-bottom:10px;overflow:visible;"><img class="brand-logo" style="width:170px;margin-top:0;" src="<?= e((string) ($data['logo'] ?? '')) ?>" alt="Embro Sales &amp; Service"></div><h1><?= e((string) ($data['title'] ?? '')) ?></h1><?php foreach (($data['paragraphs'] ?? []) as $paragraph): ?><p><?= e((string) $paragraph) ?></p><?php endforeach; ?><h2><?= e((string) ($data['mission_title'] ?? '')) ?></h2><p><?= e((string) ($data['mission_text'] ?? '')) ?></p><h2><?= e((string) ($data['offers_title'] ?? '')) ?></h2><ul><?php foreach (($data['offers'] ?? []) as $item): ?><li><?= e((string) $item) ?></li><?php endforeach; ?></ul><h2><?= e((string) ($data['why_title'] ?? '')) ?></h2><ul><?php foreach (($data['why_items'] ?? []) as $item): ?><li><?= e((string) $item) ?></li><?php endforeach; ?></ul><div class="cta-row"><a class="btn btn-secondary" href="<?= e(cms_resolve_page_target((string) ($data['cta_one_page'] ?? 'home'))) ?>"><?= e((string) ($data['cta_one_label'] ?? 'Explore Machines')) ?></a><a class="btn btn-primary" href="<?= e(cms_resolve_page_target((string) ($data['cta_two_page'] ?? 'rfq'))) ?>"><?= e((string) ($data['cta_two_label'] ?? 'Request Support')) ?></a><a class="btn btn-secondary" href="<?= e(cms_resolve_page_target((string) ($data['cta_three_page'] ?? 'contact'))) ?>"><?= e((string) ($data['cta_three_label'] ?? 'Contact Us')) ?></a></div></article><aside class="about-side-card"><?php foreach (($data['side_images'] ?? []) as $image): ?><?php if ($image !== ''): ?><img src="<?= e((string) $image) ?>" alt="About image"><?php endif; ?><?php endforeach; ?></aside></div></section>
        <?php
    } elseif ($type === 'partner_highlights') {
        ?>
        <section class="page-hero" style="padding-top:0;"><div class="wrap"><div class="partner-section"><div class="partner-copy"><div class="partner-head"><img src="<?= e(public_url('assets/Images/LogoSWF.png')) ?>" alt="SWF"><img src="<?= e(public_url('assets/Images/sunstar-removebg.png')) ?>" alt="Sunstar"></div><h3><?= e((string) ($data['title'] ?? '')) ?></h3><p><?= e((string) ($data['paragraph_one'] ?? '')) ?></p><p><?= e((string) ($data['paragraph_two'] ?? '')) ?></p><div class="partner-points"><?php foreach (($data['points'] ?? []) as $point): ?><span><?= e((string) $point) ?></span><?php endforeach; ?></div><div class="partner-media" style="grid-template-columns:repeat(3,minmax(0,1fr));margin-top:22px;"><?php foreach (($data['media_cards'] ?? []) as $card): ?><article class="partner-media-card"><img src="<?= e((string) ($card['image'] ?? '')) ?>" alt="Partner media"><div><?= e((string) ($card['text'] ?? '')) ?></div></article><?php endforeach; ?></div></div></div></div></section>
        <?php
    } elseif ($type === 'machines_catalog') {
        ?>
        <section class="machines-page"><div class="wrap"><div class="machines-intro"><h1><?= e((string) ($data['title'] ?? 'Our Machines')) ?></h1><p><?= e((string) ($data['text'] ?? '')) ?></p></div><div class="machines-layout"><?= $context['machines_grid'] ?? '' ?></div></div></section>
        <?php
    } elseif ($type === 'rfq_form') {
        $sectionId = (int) ($section['id'] ?? 0);
        $tabs = $data['tabs'] ?? [];
        ?>
        <section class="page-hero"><div class="wrap"><div class="form-card support-card"><div class="form-body support-form-body"><h1><?= e((string) ($data['title'] ?? '')) ?></h1><p><?= e((string) ($data['text'] ?? '')) ?></p><div class="support-tabs" role="tablist" aria-label="Support request types"><?php foreach ($tabs as $tabKey => $tab): ?><button class="support-tab<?= $tabKey === 'sales' ? ' is-active' : '' ?>" type="button" data-support-target="<?= e((string) $tabKey) ?>"><?= e((string) ($tab['label'] ?? $tabKey)) ?></button><?php endforeach; ?></div><form method="post" action="<?= e(public_url('submit.php')) ?>" enctype="multipart/form-data" class="support-form" data-support-form="<?= $sectionId ?>"><input type="hidden" name="support_kind" value="sales" class="support-kind-input"><div class="support-pane is-active" data-support-pane="sales"><div class="grid"><div class="field"><label for="sales-name-<?= $sectionId ?>">Name</label><input id="sales-name-<?= $sectionId ?>" name="name" type="text" required></div><div class="field"><label for="sales-phone-<?= $sectionId ?>">Phone</label><input id="sales-phone-<?= $sectionId ?>" name="phone" type="text" required></div><div class="field"><label for="sales-email-<?= $sectionId ?>">Email</label><input id="sales-email-<?= $sectionId ?>" name="email" type="email" required></div><div class="field"><label for="sales-machine-type-<?= $sectionId ?>">Machine Type</label><select id="sales-machine-type-<?= $sectionId ?>" name="machine_type" required><option value="">Select machine type</option><option value="SWF">SWF</option><option value="Sunstar">Sunstar</option></select></div><div class="field"><label for="sales-machine-model-<?= $sectionId ?>">Machine Model</label><input id="sales-machine-model-<?= $sectionId ?>" name="machine_model" type="text"></div><div class="field full"><label for="sales-requirement-<?= $sectionId ?>">Requirement</label><textarea id="sales-requirement-<?= $sectionId ?>" name="requirement"></textarea></div></div></div><div class="support-pane" data-support-pane="service"><div class="grid"><div class="field"><label for="service-name-<?= $sectionId ?>">Name</label><input id="service-name-<?= $sectionId ?>" name="name" type="text"></div><div class="field"><label for="service-phone-<?= $sectionId ?>">Phone</label><input id="service-phone-<?= $sectionId ?>" name="phone" type="text"></div><div class="field"><label for="service-email-<?= $sectionId ?>">Email</label><input id="service-email-<?= $sectionId ?>" name="email" type="email" required></div><div class="field"><label for="service-machine-model-<?= $sectionId ?>">Machine Model</label><input id="service-machine-model-<?= $sectionId ?>" name="machine_model" type="text"></div><div class="field"><label for="service-location-<?= $sectionId ?>">Location</label><input id="service-location-<?= $sectionId ?>" name="location" type="text"></div><div class="field"><label for="service-preferred-time-<?= $sectionId ?>">Preferred Time</label><input id="service-preferred-time-<?= $sectionId ?>" name="preferred_time" type="text"></div><div class="field"><label for="service-urgency-<?= $sectionId ?>">Urgency</label><select id="service-urgency-<?= $sectionId ?>" name="urgency"><option value="">Select urgency</option><option value="Low">Low</option><option value="Medium">Medium</option><option value="Urgent">Urgent</option></select></div><div class="field full"><label for="service-issue-<?= $sectionId ?>">Issue Description</label><textarea id="service-issue-<?= $sectionId ?>" name="issue_description"></textarea></div><div class="field full"><label for="service-images-<?= $sectionId ?>">Upload Images</label><input id="service-images-<?= $sectionId ?>" name="images[]" type="file" accept=".jpg,.jpeg,.png,.webp" multiple><small>Accepted: jpg, jpeg, png, webp. Max 5MB each.</small></div></div></div><div class="support-pane" data-support-pane="spare_parts"><div class="grid"><div class="field"><label for="parts-name-<?= $sectionId ?>">Name</label><input id="parts-name-<?= $sectionId ?>" name="name" type="text"></div><div class="field"><label for="parts-phone-<?= $sectionId ?>">Phone</label><input id="parts-phone-<?= $sectionId ?>" name="phone" type="text"></div><div class="field"><label for="parts-email-<?= $sectionId ?>">Email</label><input id="parts-email-<?= $sectionId ?>" name="email" type="email" required></div><div class="field"><label for="parts-machine-model-<?= $sectionId ?>">Machine Model</label><input id="parts-machine-model-<?= $sectionId ?>" name="machine_model" type="text"></div><div class="field"><label for="parts-name-field-<?= $sectionId ?>">Part Name</label><input id="parts-name-field-<?= $sectionId ?>" name="part_name" type="text"></div><div class="field full"><label for="parts-description-<?= $sectionId ?>">Description</label><textarea id="parts-description-<?= $sectionId ?>" name="description"></textarea></div><div class="field full"><label for="parts-images-<?= $sectionId ?>">Upload Images</label><input id="parts-images-<?= $sectionId ?>" name="images[]" type="file" accept=".jpg,.jpeg,.png,.webp" multiple><small>Accepted: jpg, jpeg, png, webp. Max 5MB each.</small></div></div></div><div class="cta-row"><button class="btn btn-primary" type="submit"><?= e((string) ($data['button_label'] ?? 'Submit Support Request')) ?></button><a class="btn btn-secondary" href="<?= e(cms_resolve_page_target((string) ($data['secondary_page'] ?? 'contact'))) ?>"><?= e((string) ($data['secondary_label'] ?? 'Contact Us')) ?></a></div><div class="support-response" id="support-response-<?= $sectionId ?>"></div></form></div><aside class="support-side-shell"><?php foreach ($tabs as $tabKey => $tab): $images = array_values(array_filter($tab['images'] ?? [], static fn($image): bool => (string) $image !== '')); ?><div class="support-image-stack<?= $tabKey === 'sales' ? ' is-active' : '' ?>" data-support-images="<?= e((string) $tabKey) ?>" style="grid-template-rows:repeat(<?= max(1, count($images)) ?>, minmax(0, 1fr));"><?php foreach ($images as $image): ?><div class="support-side-tile"><img src="<?= e((string) $image) ?>" alt="<?= e((string) ($tab['label'] ?? 'Support')) ?>"></div><?php endforeach; ?></div><?php endforeach; ?></aside></div></div></section>
        <script>
        (() => {
          const root = document.currentScript.previousElementSibling;
          if (!root) return;
          const responseBox = root.querySelector('.support-response');
          const form = root.querySelector('.support-form');
          const buttons = root.querySelectorAll('[data-support-target]');
          const panes = root.querySelectorAll('[data-support-pane]');
          const stacks = root.querySelectorAll('[data-support-images]');
          const hidden = root.querySelector('.support-kind-input');
          const fieldLabels = {
            sales: ['Name', 'Phone', 'Email', 'Machine Type'],
            service: ['Name', 'Phone', 'Email', 'Machine Model', 'Location', 'Preferred Time', 'Issue Description'],
            spare_parts: ['Name', 'Phone', 'Email', 'Machine Model', 'Part Name'],
          };
          const setActive = (tab) => {
            if (hidden) hidden.value = tab;
            buttons.forEach((button) => button.classList.toggle('is-active', button.dataset.supportTarget === tab));
            panes.forEach((pane) => {
              const isActive = pane.dataset.supportPane === tab;
              pane.classList.toggle('is-active', isActive);
              pane.querySelectorAll('input, select, textarea').forEach((field) => {
                field.disabled = !isActive;
              });
            });
            stacks.forEach((stack) => stack.classList.toggle('is-active', stack.dataset.supportImages === tab));
          };
          buttons.forEach((button) => button.addEventListener('click', () => setActive(button.dataset.supportTarget || 'sales')));
          form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            responseBox.innerHTML = '';
            const activeTab = hidden?.value || 'sales';
            const invalidFields = Array.from(form.querySelectorAll(':invalid')).filter((field) => !field.disabled);
            if (invalidFields.length > 0) {
              const names = fieldLabels[activeTab] ?? ['required fields'];
              responseBox.innerHTML = `<div class="notice error"><ul class="notice-list"><li>Please complete the required fields: ${names.join(', ')}.</li></ul></div>`;
              invalidFields[0].focus();
              return;
            }
            const submitButton = form.querySelector('button[type="submit"]');
            const originalButtonText = submitButton ? submitButton.textContent : '';
            if (submitButton) {
              submitButton.disabled = true;
              submitButton.textContent = 'Submitting...';
            }
            try {
              const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });
              const payload = await response.json();
              if (!response.ok || !payload.success) {
                const errors = Array.isArray(payload.errors) ? payload.errors.map((error) => `<li>${String(error)}</li>`).join('') : '<li>We could not submit your request.</li>';

                responseBox.innerHTML = `<div class="notice error"><ul class="notice-list">${errors}</ul></div>`;
                return;
              }
              responseBox.innerHTML = `<div class="notice success">${String(payload.message || 'Your support request has been submitted successfully.')}</div>`;
              form.reset();
              setActive('sales');
              window.setTimeout(() => {
                if (responseBox.querySelector('.notice.success')) {
                  responseBox.innerHTML = '';
                }
              }, 10000);
            } catch (error) {
              responseBox.innerHTML = '<div class="notice error"><ul class="notice-list"><li>We could not submit your request right now.</li></ul></div>';
            } finally {
              if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = originalButtonText || 'Submit Support Request';
              }
            }
          });
          setActive('sales');
        })();
        </script>
        <?php
    } elseif ($type === 'contact_panel') {
        ?>
        <section class="page-hero"><div class="wrap page-shell"><article class="content-card"><h1><?= e((string) ($data['title'] ?? 'Contact Us')) ?></h1><p><?= e((string) ($data['text'] ?? '')) ?></p><div class="contact-list"><div class="contact-item"><h3>Email</h3><a href="mailto:<?= e((string) ($context['email'] ?? '')) ?>"><?= e((string) ($context['email'] ?? '')) ?></a></div><div class="contact-item"><h3>Phone</h3><a href="tel:<?= e((string) ($context['phone'] ?? '')) ?>"><?= e((string) ($context['phone'] ?? '')) ?></a></div><div class="contact-item"><h3>WhatsApp</h3><a href="https://wa.me/<?= e((string) ($context['whatsapp'] ?? '')) ?>" target="_blank" rel="noreferrer">Chat with our machine specialist</a></div><div class="contact-item"><h3>Support Scope</h3><span><?= e((string) ($data['support_scope'] ?? '')) ?></span></div></div><div class="cta-row"><a class="btn btn-secondary" href="<?= e(cms_page_url('home')) ?>">Back to Home</a><a class="btn btn-primary" href="<?= e(cms_page_url('rfq')) ?>">Request Support</a></div></article><aside class="side-card"><img src="<?= e(cms_asset_url((string) ($data['image'] ?? ''))) ?>" alt="Contact image"></aside></div></section>
        <?php
    } else {
        ?>
        <section class="section"><div class="wrap"><div class="section-heading"><h2><?= e((string) ($data['title'] ?? '')) ?></h2><p><?= e((string) ($data['text'] ?? '')) ?></p></div></div></section>
        <?php
    }

    return (string) ob_get_clean();
}







