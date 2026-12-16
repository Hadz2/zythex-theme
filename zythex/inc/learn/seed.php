<?php
/**
 * Library import: loads the articles in content/articles/*.html and the glossary in content/glossary.json into
 * WordPress. Articles are created "Pending review" (never published); glossary terms are created as drafts.
 * Existing items (same slug) are left untouched, so running it again only adds what is missing.
 * Content Library › Import library, or `wp zxl import`.
 */
defined('ABSPATH') || exit;

/** Article files: an HTML comment holding JSON details, then the body. */
function zxl_seed_files() {
    $out = array();
    foreach ((array) glob(ZXL_DIR . '/content/articles/*.html') as $f) {
        $raw = (string) file_get_contents($f);
        if (!preg_match('#^\s*<!--meta\s*(\{.*?\})\s*-->\s*(.*)$#s', $raw, $m)) continue;
        $meta = json_decode($m[1], true);
        if (!is_array($meta) || empty($meta['slug'])) continue;
        $meta['body'] = trim($m[2]);
        $out[] = $meta;
    }
    usort($out, function ($a, $b) { return (int) ($a['n'] ?? 0) - (int) ($b['n'] ?? 0); });
    return $out;
}

/** Plain HTML → block editor markup, one block per top-level element (figures and diagrams become Custom HTML blocks). */
function zxl_to_blocks($html) {
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="zxlroot">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementById('zxlroot');
    if (!$root) return $html;
    $out = array();
    foreach ($root->childNodes as $n) {
        if ($n->nodeType === XML_TEXT_NODE) { if (trim($n->textContent) !== '') $out[] = "<!-- wp:paragraph -->\n<p>" . esc_html(trim($n->textContent)) . "</p>\n<!-- /wp:paragraph -->"; continue; }
        if ($n->nodeType !== XML_ELEMENT_NODE) continue;
        $h = $doc->saveHTML($n);
        $tag = strtolower($n->nodeName);
        if ($tag === 'p') $out[] = "<!-- wp:paragraph -->\n" . $h . "\n<!-- /wp:paragraph -->";
        elseif ($tag === 'h2' || $tag === 'h3' || $tag === 'h4') {
            $lvl = (int) substr($tag, 1);
            $h = preg_replace('#^<h' . $lvl . '([^>]*)>#', '<h' . $lvl . '$1 class="wp-block-heading">', $h, 1);
            $h = preg_replace('#class="wp-block-heading" class="([^"]*)"#', 'class="wp-block-heading $1"', $h);
            $out[] = '<!-- wp:heading' . ($lvl !== 2 ? ' {"level":' . $lvl . '}' : '') . " -->\n" . $h . "\n<!-- /wp:heading -->";
        } elseif ($tag === 'ul' || $tag === 'ol') {
            $items = array();
            foreach ($n->childNodes as $li) if ($li->nodeType === XML_ELEMENT_NODE && strtolower($li->nodeName) === 'li') $items[] = "<!-- wp:list-item -->\n" . $doc->saveHTML($li) . "\n<!-- /wp:list-item -->";
            $out[] = '<!-- wp:list' . ($tag === 'ol' ? ' {"ordered":true}' : '') . " -->\n<" . $tag . ' class="wp-block-list">' . implode("\n", $items) . '</' . $tag . ">\n<!-- /wp:list -->";
        } elseif ($tag === 'table') {
            $out[] = "<!-- wp:table -->\n<figure class=\"wp-block-table\">" . $h . "</figure>\n<!-- /wp:table -->";
        } else {
            $out[] = "<!-- wp:html -->\n" . $h . "\n<!-- /wp:html -->";
        }
    }
    return implode("\n\n", $out);
}

/** Copies a theme image into the media library once (by file name) and returns the attachment id. */
function zxl_seed_image($file, $alt, $parent = 0) {
    $path = get_template_directory() . '/assets/img/' . $file;
    if (!file_exists($path)) return 0;
    $found = get_posts(array('post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'meta_key' => '_zxl_src', 'meta_value' => $file, 'fields' => 'ids'));
    if ($found) return (int) $found[0];
    $up = wp_upload_bits($file, null, (string) file_get_contents($path));
    if (!empty($up['error'])) return 0;
    $type = wp_check_filetype($up['file']);
    $id = wp_insert_attachment(array('post_mime_type' => $type['type'] ?: 'image/webp', 'post_title' => $alt, 'post_status' => 'inherit'), $up['file'], $parent);
    if (is_wp_error($id) || !$id) return 0;
    require_once ABSPATH . 'wp-admin/includes/image.php';
    wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $up['file']));
    update_post_meta($id, '_wp_attachment_image_alt', $alt);
    update_post_meta($id, '_zxl_src', $file);
    return (int) $id;
}

/** Runs the import. Returns [created articles, skipped, created terms]. */
function zxl_import() {
    $made = 0; $skip = 0; $terms = 0;
    foreach (zxl_seed_files() as $a) {
        if (get_page_by_path($a['slug'], OBJECT, 'zx_article')) { $skip++; continue; }
        $id = wp_insert_post(array(
            'post_type' => 'zx_article', 'post_status' => 'pending', 'post_name' => $a['slug'], 'post_title' => $a['title'],
            'post_excerpt' => $a['excerpt'] ?? '', 'post_content' => wp_slash(zxl_to_blocks($a['body'])), 'post_author' => get_current_user_id() ?: 1,
            'post_date_gmt' => '0000-00-00 00:00:00',
        ), true);
        if (is_wp_error($id)) continue;
        // WordPress drops the slug of a pending post when no editor is logged in (e.g. WP-CLI); put it back
        if (get_post_field('post_name', $id) !== $a['slug']) { global $wpdb; $wpdb->update($wpdb->posts, array('post_name' => $a['slug']), array('ID' => $id)); clean_post_cache($id); }
        $made++;
        $t = get_term_by('slug', $a['category'], 'zx_topic');
        if ($t) wp_set_object_terms($id, array((int) $t->term_id), 'zx_topic');
        if (!empty($a['tags'])) wp_set_object_terms($id, (array) $a['tags'], 'zx_tag');
        $meta = array(
            'zxl_answer' => $a['answer'] ?? '', 'zxl_takeaways' => implode("\n", (array) ($a['takeaways'] ?? array())),
            'zxl_faqs' => array_values(array_map(function ($f) { return array($f[0], $f[1]); }, (array) ($a['faqs'] ?? array()))),
            'zxl_refs' => array_values(array_map(function ($r) { return array('t' => $r['t'], 'u' => $r['u'] ?? '', 'v' => empty($r['v']) ? 0 : 1); }, (array) ($a['refs'] ?? array()))),
            'zxl_related' => (array) ($a['related'] ?? array()), 'zxl_seo_title' => $a['seo_title'] ?? '', 'zxl_seo_desc' => $a['description'] ?? '',
            'zxl_visual' => $a['visual'] ?? 'chain', 'zxl_alt' => $a['alt'] ?? '', 'zxl_featured' => (int) ($a['featured'] ?? 0),
            'zxl_verify' => 'review', 'zxl_byline' => ZXL_BYLINE, 'zxl_seeded' => '1',
        );
        foreach ($meta as $k => $v) update_post_meta($id, $k, $v);
        $hero = zxl_seed_image('learn-' . $a['slug'] . '.webp', $a['alt'] ?? $a['title'], $id);
        if ($hero) set_post_thumbnail($id, $hero);
        $og = zxl_seed_image('learn-' . $a['slug'] . '-og.webp', ($a['alt'] ?? $a['title']) . ' (social image)', $id);
        if ($og) update_post_meta($id, 'zxl_share', $og);
    }
    $g = json_decode((string) @file_get_contents(ZXL_DIR . '/content/glossary.json'), true);
    foreach ((array) $g as $row) {
        $slug = sanitize_title($row['slug'] ?? $row['term']);
        if (get_page_by_path($slug, OBJECT, 'zx_term')) continue;
        $id = wp_insert_post(array('post_type' => 'zx_term', 'post_status' => 'draft', 'post_name' => $slug, 'post_title' => $row['term'], 'post_content' => wp_slash(wp_kses_post($row['def']))), true);
        if (is_wp_error($id)) continue;
        update_post_meta($id, 'zxl_related', (array) ($row['related'] ?? array()));
        update_post_meta($id, 'zxl_seeded', '1');
        $terms++;
    }
    return array($made, $skip, $terms);
}

function zxl_import_page() {
    if (!current_user_can('manage_options')) wp_die('Not allowed.', 403);
    echo '<div class="wrap"><h1>Import the Research Library</h1>';
    if (isset($_POST['zxl_import'])) {
        check_admin_referer('zxl_import');
        list($m, $s, $t) = zxl_import();
        echo '<div class="notice notice-success"><p>Added ' . (int) $m . ' articles (Pending review) and ' . (int) $t . ' glossary terms (Draft). ' . ($s ? (int) $s . ' articles already existed and were left as they are.' : '') . '</p></div>';
    }
    if (isset($_POST['zxl_pub_terms'])) {
        check_admin_referer('zxl_import');
        $n = 0; foreach (get_posts(array('post_type' => 'zx_term', 'post_status' => 'draft', 'numberposts' => -1, 'fields' => 'ids')) as $id) { wp_update_post(array('ID' => $id, 'post_status' => 'publish')); $n++; }
        echo '<div class="notice notice-success"><p>Published ' . (int) $n . ' glossary terms.</p></div>';
    }
    $files = zxl_seed_files();
    echo '<p>The theme includes ' . count($files) . ' library articles and a glossary. Importing adds any that are not in WordPress yet. Articles arrive as <b>Pending review</b> and glossary terms as <b>Drafts</b>; nothing is published.</p>';
    echo '<form method="post">'; wp_nonce_field('zxl_import');
    echo '<p><button class="button button-primary" name="zxl_import" value="1">Import articles and glossary</button></p>';
    echo '<p>After reading the definitions: <button class="button" name="zxl_pub_terms" value="1" onclick="return confirm(\'Publish all draft glossary terms?\')">Publish all draft glossary terms</button></p></form>';
    echo '<h2>Included articles</h2><table class="widefat striped"><thead><tr><th>#</th><th>Title</th><th>URL</th><th>In WordPress</th></tr></thead><tbody>';
    foreach ($files as $a) { $p = get_page_by_path($a['slug'], OBJECT, 'zx_article'); echo '<tr><td>' . (int) ($a['n'] ?? 0) . '</td><td>' . esc_html($a['title']) . '</td><td><code>/learn/' . esc_html($a['slug']) . '/</code></td><td>' . ($p ? '<a href="' . esc_url(get_edit_post_link($p)) . '">' . esc_html(get_post_status_object($p->post_status)->label) . '</a>' : '—') . '</td></tr>'; }
    echo '</tbody></table></div>';
}

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('zxl import', function () { list($m, $s, $t) = zxl_import(); WP_CLI::success("Articles added: $m, skipped: $s, glossary terms added: $t"); });
}
