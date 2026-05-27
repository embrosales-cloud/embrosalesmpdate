<?php

declare(strict_types=1);

function cms_update_section_from_request(array $section): array
{
    $type = $section['type'] ?? 'text_banner';
    $section['name'] = trim((string) ($_POST['name'] ?? ($section['name'] ?? 'Section')));
    $data = $section['data'] ?? [];

    switch ($type) {
        case 'hero_split':
            foreach (['left_video','right_video','left_eyebrow','left_title','left_text','right_eyebrow','right_title','right_text','cta_primary_label','cta_primary_page','cta_secondary_label','cta_secondary_page','cta_tertiary_label','cta_tertiary_page'] as $field) {
                $data[$field] = trim((string) ($_POST[$field] ?? ($data[$field] ?? '')));
            }
            break;
        case 'media_cards_3':
            $data['title'] = trim((string) ($_POST['title'] ?? ($data['title'] ?? '')));
            $data['text'] = trim((string) ($_POST['text'] ?? ($data['text'] ?? '')));
            foreach ($data['cards'] as $i => $card) {
                $data['cards'][$i]['title'] = trim((string) ($_POST["card_{$i}_title"] ?? $card['title']));
                $data['cards'][$i]['body'] = trim((string) ($_POST["card_{$i}_body"] ?? $card['body']));
                $data['cards'][$i]['media_mode'] = trim((string) ($_POST["card_{$i}_media_mode"] ?? $card['media_mode']));
                $data['cards'][$i]['video_url'] = trim((string) ($_POST["card_{$i}_video_url"] ?? $card['video_url']));
                foreach ($card['images'] as $j => $image) {
                    $field = "card_{$i}_image_{$j}";
                    $data['cards'][$i]['images'][$j] = save_uploaded_file($field . '_file', trim((string) ($_POST[$field] ?? $image)));
                }
            }
            break;
        case 'duo_cards':
            foreach ($data['cards'] as $i => $card) {
                foreach (['label','title','text','video_url'] as $field) {
                    $data['cards'][$i][$field] = trim((string) ($_POST["duo_{$i}_{$field}"] ?? $card[$field]));
                }
            }
            break;
        case 'industry_grid':
            $data['title'] = trim((string) ($_POST['title'] ?? ($data['title'] ?? '')));
            $data['text'] = trim((string) ($_POST['text'] ?? ($data['text'] ?? '')));
            foreach ($data['items'] as $i => $item) {
                $data['items'][$i]['title'] = trim((string) ($_POST["industry_{$i}_title"] ?? $item['title']));
                $data['items'][$i]['text'] = trim((string) ($_POST["industry_{$i}_text"] ?? $item['text']));
                $data['items'][$i]['image'] = save_uploaded_file("industry_{$i}_image_file", trim((string) ($_POST["industry_{$i}_image"] ?? $item['image'])));
            }
            break;
        case 'about_intro':
            $data['logo'] = save_uploaded_file('logo_file', trim((string) ($_POST['logo'] ?? ($data['logo'] ?? ''))));
            foreach (['title','mission_title','mission_text','offers_title','why_title','cta_one_label','cta_one_page','cta_two_label','cta_two_page','cta_three_label','cta_three_page'] as $field) {
                $data[$field] = trim((string) ($_POST[$field] ?? ($data[$field] ?? '')));
            }
            $data['paragraphs'] = cms_textarea_to_lines((string) ($_POST['paragraphs'] ?? ''));
            $data['offers'] = cms_textarea_to_lines((string) ($_POST['offers'] ?? ''));
            $data['why_items'] = cms_textarea_to_lines((string) ($_POST['why_items'] ?? ''));
            foreach ($data['side_images'] as $i => $image) {
                $data['side_images'][$i] = save_uploaded_file("side_image_{$i}_file", trim((string) ($_POST["side_image_{$i}"] ?? $image)));
            }
            break;
        case 'partner_highlights':
            foreach (['title','paragraph_one','paragraph_two'] as $field) {
                $data[$field] = trim((string) ($_POST[$field] ?? ($data[$field] ?? '')));
            }
            $data['points'] = cms_textarea_to_lines((string) ($_POST['points'] ?? ''));
            foreach ($data['media_cards'] as $i => $card) {
                $data['media_cards'][$i]['image'] = save_uploaded_file("partner_image_{$i}_file", trim((string) ($_POST["partner_image_{$i}"] ?? $card['image'])));
                $data['media_cards'][$i]['text'] = trim((string) ($_POST["partner_text_{$i}"] ?? $card['text']));
            }
            break;
        case 'machines_catalog':
            foreach (['title','text'] as $field) {
                $data[$field] = trim((string) ($_POST[$field] ?? ($data[$field] ?? '')));
            }
            break;
        case 'rfq_form':
            $data['image'] = save_uploaded_file('image_file', trim((string) ($_POST['image'] ?? ($data['image'] ?? ''))));
            foreach (['title','text','button_label','secondary_label','secondary_page'] as $field) {
                $data[$field] = trim((string) ($_POST[$field] ?? ($data[$field] ?? '')));
            }
            $tabs = $data['tabs'] ?? [];
            foreach ($tabs as $tabKey => $tab) {
                $tabs[$tabKey]['label'] = trim((string) ($_POST["tab_{$tabKey}_label"] ?? ($tab['label'] ?? '')));
                $images = $tab['images'] ?? ['', '', '', ''];
                foreach ($images as $i => $image) {
                    $tabs[$tabKey]['images'][$i] = save_uploaded_file("tab_{$tabKey}_image_{$i}_file", trim((string) ($_POST["tab_{$tabKey}_image_{$i}"] ?? $image)));
                }
            }
            $data['tabs'] = $tabs;
            break;
        case 'contact_panel':
            $data['image'] = save_uploaded_file('image_file', trim((string) ($_POST['image'] ?? ($data['image'] ?? ''))));
            foreach (['title','text','support_scope'] as $field) {
                $data[$field] = trim((string) ($_POST[$field] ?? ($data[$field] ?? '')));
            }
            break;
        default:
            foreach (['title','text'] as $field) {
                $data[$field] = trim((string) ($_POST[$field] ?? ($data[$field] ?? '')));
            }
            break;
    }

    $section['data'] = $data;
    return $section;
}

function cms_render_section_editor(array $section): void
{
    $type = $section['type'] ?? 'text_banner';
    $data = $section['data'] ?? [];
    echo '<input type="hidden" name="type" value="' . e($type) . '">';
    echo '<label>Section name <input name="name" value="' . e((string) ($section['name'] ?? 'Section')) . '" required></label>';

    switch ($type) {
        case 'hero_split':
            echo '<div class="two-col">';
            foreach ([['left_video','Left video URL'],['right_video','Right video URL'],['left_eyebrow','Left eyebrow'],['right_eyebrow','Right eyebrow'],['left_title','Left title'],['right_title','Right title'],['cta_secondary_label','Secondary CTA label'],['cta_primary_label','Primary CTA label'],['cta_tertiary_label','Third CTA label'],['cta_secondary_page','Secondary CTA page'],['cta_primary_page','Primary CTA page'],['cta_tertiary_page','Third CTA page']] as [$field,$label]) {
                echo '<label>' . e($label) . ' <input name="' . e($field) . '" value="' . e((string) ($data[$field] ?? '')) . '"></label>';
            }
            echo '</div>';
            echo '<label>Left text <textarea name="left_text" rows="3">' . e((string) ($data['left_text'] ?? '')) . '</textarea></label>';
            echo '<label>Right text <textarea name="right_text" rows="3">' . e((string) ($data['right_text'] ?? '')) . '</textarea></label>';
            break;
        case 'media_cards_3':
            echo '<label>Section title <input name="title" value="' . e((string) ($data['title'] ?? '')) . '"></label>';
            echo '<label>Section text <textarea name="text" rows="3">' . e((string) ($data['text'] ?? '')) . '</textarea></label>';
            foreach (($data['cards'] ?? []) as $i => $card) {
                echo '<div class="section-item" style="padding:16px;background:#f8fbff;"><strong>Card ' . ($i + 1) . '</strong><div class="two-col" style="margin-top:12px;"><label>Title <input name="card_' . $i . '_title" value="' . e((string) ($card['title'] ?? '')) . '"></label><label>Media type <select name="card_' . $i . '_media_mode"><option value="video"' . ((($card['media_mode'] ?? '') === 'video') ? ' selected' : '') . '>Video</option><option value="slider"' . ((($card['media_mode'] ?? '') === 'slider') ? ' selected' : '') . '>Image Slider</option></select></label></div><label>Body <textarea name="card_' . $i . '_body" rows="3">' . e((string) ($card['body'] ?? '')) . '</textarea></label><label>Video URL <input name="card_' . $i . '_video_url" value="' . e((string) ($card['video_url'] ?? '')) . '"></label>';
                foreach (($card['images'] ?? []) as $j => $image) {
                    echo '<div class="two-col"><label>Image URL ' . ($j + 1) . ' <input name="card_' . $i . '_image_' . $j . '" value="' . e((string) $image) . '"></label><label>Upload image ' . ($j + 1) . ' <input type="file" name="card_' . $i . '_image_' . $j . '_file" accept="image/*"></label></div>';
                }
                echo '</div>';
            }
            break;
        case 'duo_cards':
            foreach (($data['cards'] ?? []) as $i => $card) {
                echo '<div class="section-item" style="padding:16px;background:#f8fbff;"><strong>Feature card ' . ($i + 1) . '</strong><div class="two-col" style="margin-top:12px;"><label>Label <input name="duo_' . $i . '_label" value="' . e((string) ($card['label'] ?? '')) . '"></label><label>Title <input name="duo_' . $i . '_title" value="' . e((string) ($card['title'] ?? '')) . '"></label></div><label>Text <textarea name="duo_' . $i . '_text" rows="3">' . e((string) ($card['text'] ?? '')) . '</textarea></label><label>Video URL <input name="duo_' . $i . '_video_url" value="' . e((string) ($card['video_url'] ?? '')) . '"></label></div>';
            }
            break;
        case 'industry_grid':
            echo '<label>Section title <input name="title" value="' . e((string) ($data['title'] ?? '')) . '"></label>';
            echo '<label>Section text <textarea name="text" rows="3">' . e((string) ($data['text'] ?? '')) . '</textarea></label>';
            foreach (($data['items'] ?? []) as $i => $item) {
                echo '<div class="section-item" style="padding:16px;background:#f8fbff;"><strong>Industry ' . ($i + 1) . '</strong><div class="two-col" style="margin-top:12px;"><label>Title <input name="industry_' . $i . '_title" value="' . e((string) ($item['title'] ?? '')) . '"></label><label>Image URL <input name="industry_' . $i . '_image" value="' . e((string) ($item['image'] ?? '')) . '"></label></div><label>Upload image <input type="file" name="industry_' . $i . '_image_file" accept="image/*"></label><label>Text <textarea name="industry_' . $i . '_text" rows="3">' . e((string) ($item['text'] ?? '')) . '</textarea></label></div>';
            }
            break;
        case 'about_intro':
            echo '<div class="two-col"><label>Logo URL <input name="logo" value="' . e((string) ($data['logo'] ?? '')) . '"></label><label>Upload logo <input type="file" name="logo_file" accept="image/*"></label></div>';
            echo '<label>Title <input name="title" value="' . e((string) ($data['title'] ?? '')) . '"></label>';
            echo '<label>Paragraphs, one per line <textarea name="paragraphs" rows="6">' . e(cms_lines_to_textarea($data['paragraphs'] ?? [])) . '</textarea></label>';
            echo '<div class="two-col"><label>Mission title <input name="mission_title" value="' . e((string) ($data['mission_title'] ?? '')) . '"></label><label>Offers title <input name="offers_title" value="' . e((string) ($data['offers_title'] ?? '')) . '"></label></div>';
            echo '<label>Mission text <textarea name="mission_text" rows="3">' . e((string) ($data['mission_text'] ?? '')) . '</textarea></label>';
            echo '<label>Offers, one per line <textarea name="offers" rows="4">' . e(cms_lines_to_textarea($data['offers'] ?? [])) . '</textarea></label>';
            echo '<label>Why title <input name="why_title" value="' . e((string) ($data['why_title'] ?? '')) . '"></label>';
            echo '<label>Why points, one per line <textarea name="why_items" rows="4">' . e(cms_lines_to_textarea($data['why_items'] ?? [])) . '</textarea></label>';
            foreach (($data['side_images'] ?? []) as $i => $image) {
                echo '<div class="two-col"><label>Side image URL ' . ($i + 1) . ' <input name="side_image_' . $i . '" value="' . e((string) $image) . '"></label><label>Upload side image ' . ($i + 1) . ' <input type="file" name="side_image_' . $i . '_file" accept="image/*"></label></div>';
            }
            break;
        case 'partner_highlights':
            echo '<label>Title <input name="title" value="' . e((string) ($data['title'] ?? '')) . '"></label>';
            echo '<label>Paragraph one <textarea name="paragraph_one" rows="3">' . e((string) ($data['paragraph_one'] ?? '')) . '</textarea></label>';
            echo '<label>Paragraph two <textarea name="paragraph_two" rows="3">' . e((string) ($data['paragraph_two'] ?? '')) . '</textarea></label>';
            echo '<label>Highlights, one per line <textarea name="points" rows="4">' . e(cms_lines_to_textarea($data['points'] ?? [])) . '</textarea></label>';
            foreach (($data['media_cards'] ?? []) as $i => $card) {
                echo '<div class="section-item" style="padding:16px;background:#f8fbff;"><strong>Media card ' . ($i + 1) . '</strong><div class="two-col" style="margin-top:12px;"><label>Image URL <input name="partner_image_' . $i . '" value="' . e((string) ($card['image'] ?? '')) . '"></label><label>Upload image <input type="file" name="partner_image_' . $i . '_file" accept="image/*"></label></div><label>Text <textarea name="partner_text_' . $i . '" rows="3">' . e((string) ($card['text'] ?? '')) . '</textarea></label></div>';
            }
            break;
        case 'machines_catalog':
            echo '<label>Title <input name="title" value="' . e((string) ($data['title'] ?? '')) . '"></label>';
            echo '<label>Intro text <textarea name="text" rows="3">' . e((string) ($data['text'] ?? '')) . '</textarea></label>';
            break;
        case 'rfq_form':
            echo '<div class="two-col"><label>Legacy image URL <input name="image" value="' . e((string) ($data['image'] ?? '')) . '"></label><label>Upload legacy image <input type="file" name="image_file" accept="image/*"></label></div>';
            echo '<label>Title <input name="title" value="' . e((string) ($data['title'] ?? '')) . '"></label>';
            echo '<label>Support text <textarea name="text" rows="3">' . e((string) ($data['text'] ?? '')) . '</textarea></label>';
            echo '<div class="two-col"><label>Submit button label <input name="button_label" value="' . e((string) ($data['button_label'] ?? '')) . '"></label><label>Secondary button label <input name="secondary_label" value="' . e((string) ($data['secondary_label'] ?? '')) . '"></label></div>';
            echo '<label>Secondary button page slug <input name="secondary_page" value="' . e((string) ($data['secondary_page'] ?? '')) . '"></label>';
            foreach (($data['tabs'] ?? []) as $tabKey => $tab) {
                echo '<div class="section-item" style="padding:16px;background:#f8fbff;"><strong>' . e((string) ($tab['label'] ?? $tabKey)) . ' tab</strong>';
                echo '<label style="margin-top:12px;display:block;">Tab label <input name="tab_' . e((string) $tabKey) . '_label" value="' . e((string) ($tab['label'] ?? '')) . '"></label>';
                foreach (($tab['images'] ?? ['', '', '', '']) as $i => $image) {
                    echo '<div class="two-col"><label>Image URL ' . ($i + 1) . ' <input name="tab_' . e((string) $tabKey) . '_image_' . $i . '" value="' . e((string) $image) . '"></label><label>Upload image ' . ($i + 1) . ' <input type="file" name="tab_' . e((string) $tabKey) . '_image_' . $i . '_file" accept="image/*"></label></div>';
                }
                echo '</div>';
            }
            break;
        case 'contact_panel':
            echo '<div class="two-col"><label>Image URL <input name="image" value="' . e((string) ($data['image'] ?? '')) . '"></label><label>Upload image <input type="file" name="image_file" accept="image/*"></label></div>';
            echo '<label>Title <input name="title" value="' . e((string) ($data['title'] ?? '')) . '"></label>';
            echo '<label>Text <textarea name="text" rows="3">' . e((string) ($data['text'] ?? '')) . '</textarea></label>';
            echo '<label>Support scope <textarea name="support_scope" rows="3">' . e((string) ($data['support_scope'] ?? '')) . '</textarea></label>';
            break;
        default:
            echo '<label>Section title <input name="title" value="' . e((string) ($data['title'] ?? '')) . '"></label>';
            echo '<label>Section text <textarea name="text" rows="4">' . e((string) ($data['text'] ?? '')) . '</textarea></label>';
            break;
    }
}



