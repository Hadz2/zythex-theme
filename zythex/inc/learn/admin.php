<?php
/**
 * Content Library in wp-admin: menu, article details (answer, takeaways, FAQs, references, related articles,
 * featured slot, reviewed date, SEO and share image, verification status), list columns, duplicate action and
 * SEO settings. Every action checks capabilities and nonces on the server.
 */
defined('ABSPATH') || exit;

add_action('admin_menu', function () {
    add_menu_page('Content Library', 'Content Library', 'edit_posts', 'zxl', '__return_null', 'dashicons-book-alt', 26);
    $s = 'zxl';
    add_submenu_page($s, 'All articles', 'All articles', 'edit_posts', 'edit.php?post_type=zx_article');
    add_submenu_page($s, 'Create article', 'Create article', 'edit_posts', 'post-new.php?post_type=zx_article');
    add_submenu_page($s, 'Drafts', 'Drafts', 'edit_posts', 'edit.php?post_type=zx_article&post_status=draft');
    add_submenu_page($s, 'In review', 'In review', 'edit_posts', 'edit.php?post_type=zx_article&post_status=pending');
    add_submenu_page($s, 'Published', 'Published', 'edit_posts', 'edit.php?post_type=zx_article&post_status=publish');
    add_submenu_page($s, 'Scheduled', 'Scheduled', 'edit_posts', 'edit.php?post_type=zx_article&post_status=future');
    add_submenu_page($s, 'Categories', 'Categories', 'manage_categories', 'edit-tags.php?taxonomy=zx_topic&post_type=zx_article');
    add_submenu_page($s, 'Tags', 'Tags', 'manage_categories', 'edit-tags.php?taxonomy=zx_tag&post_type=zx_article');
    add_submenu_page($s, 'Media Library', 'Media Library', 'upload_files', 'upload.php');
    add_submenu_page($s, 'SEO Settings', 'SEO Settings', 'manage_options', 'zxl-seo', 'zxl_seo_page');
    add_submenu_page($s, 'Analytics', 'Analytics', 'edit_posts', 'zxl-analytics', 'zxl_analytics_page');
    add_submenu_page($s, 'Import library', 'Import library', 'manage_options', 'zxl-import', 'zxl_import_page');
    remove_submenu_page($s, 'zxl');
}, 9);
/* highlight the right menu item for category/tag screens */
add_filter('parent_file', function ($f) { global $current_screen; return ($current_screen && in_array($current_screen->taxonomy, array('zx_topic', 'zx_tag'), true)) ? 'zxl' : $f; });

/* ---------------------------------------------------------------- article details box */

add_action('add_meta_boxes', function () {
    add_meta_box('zxl_details', 'Library article details', 'zxl_box', 'zx_article', 'normal', 'high');
    add_meta_box('zxl_status', 'Review & publishing', 'zxl_status_box', 'zx_article', 'side', 'high');
    add_meta_box('zxl_term_rel', 'Related articles', 'zxl_term_box', 'zx_term', 'side');
});

function zxl_verify_labels() {
    return array('review' => 'Needs source verification', 'sources' => 'Sources verified', 'approved' => 'Approved for publication');
}

function zxl_status_box($post) {
    wp_nonce_field('zxl_save', 'zxl_nonce');
    $v = zxl_meta($post, 'zxl_verify', 'review');
    echo '<p><label for="zxl_verify"><b>Verification status</b></label><select id="zxl_verify" name="zxl_verify" style="width:100%">';
    foreach (zxl_verify_labels() as $k => $l) echo '<option value="' . esc_attr($k) . '"' . selected($v, $k, false) . '>' . esc_html($l) . '</option>';
    echo '</select></p><p class="description">New scientific articles stay “Pending review” until their sources are checked and you approve them. Set this to “Approved” before publishing.</p>';
    echo '<p><label for="zxl_reviewed"><b>Last reviewed</b></label><input type="date" id="zxl_reviewed" name="zxl_reviewed" value="' . esc_attr(zxl_meta($post, 'zxl_reviewed')) . '" style="width:100%"></p>';
    $f = (int) zxl_meta($post, 'zxl_featured', 0);
    echo '<p><label for="zxl_featured"><b>Featured on /learn/</b></label><select id="zxl_featured" name="zxl_featured" style="width:100%"><option value="0">Not featured</option>';
    foreach (array(1 => 'Main feature (large)', 2 => 'Second feature', 3 => 'Third feature') as $k => $l) echo '<option value="' . $k . '"' . selected($f, $k, false) . '>' . esc_html($l) . '</option>';
    echo '</select></p>';
    echo '<p><label for="zxl_byline"><b>Author</b></label><input id="zxl_byline" name="zxl_byline" value="' . esc_attr(zxl_meta($post, 'zxl_byline', ZXL_BYLINE)) . '" style="width:100%"></p>';
}

function zxl_box($post) {
    $answer = zxl_meta($post, 'zxl_answer');
    $take = zxl_meta($post, 'zxl_takeaways');
    $faqs = zxl_list_meta($post, 'zxl_faqs');
    $refs = zxl_list_meta($post, 'zxl_refs');
    $rel = zxl_list_meta($post, 'zxl_related');
    echo '<div class="zxl-admin">';
    echo '<p><label for="zxl_answer"><b>Short answer</b> <span class="description">(40–70 words, shown first; also used by search engines)</span></label><textarea id="zxl_answer" name="zxl_answer" rows="3" class="widefat" data-count>' . esc_textarea($answer) . '</textarea></p>';
    echo '<p><label for="zxl_takeaways"><b>Key takeaways</b> <span class="description">(one per line)</span></label><textarea id="zxl_takeaways" name="zxl_takeaways" rows="4" class="widefat">' . esc_textarea($take) . '</textarea></p>';

    echo '<h4>Frequently asked questions</h4><div class="zxl-rep" data-name="zxl_faqs" data-fields="q,a">';
    foreach ($faqs ?: array(array('', '')) as $i => $f) echo zxl_rep_row('zxl_faqs', $i, array(array('q', 'Question', isset($f[0]) ? $f[0] : '', 'input'), array('a', 'Answer', isset($f[1]) ? $f[1] : '', 'textarea')));
    echo '</div><p><button type="button" class="button zxl-add" data-for="zxl_faqs">Add question</button></p>';

    echo '<h4>Scientific references</h4><p class="description">Cite in the article body with a numbered link, for example <code>&lt;sup class="zxl-cite"&gt;&lt;a href="#ref-1"&gt;1&lt;/a&gt;&lt;/sup&gt;</code>. Tick “Verified” only after reading the source.</p><div class="zxl-rep" data-name="zxl_refs">';
    foreach ($refs ?: array(array('t' => '', 'u' => '', 'v' => 0)) as $i => $r) echo zxl_rep_row('zxl_refs', $i, array(array('t', 'Citation (authors, title, journal, year)', isset($r['t']) ? $r['t'] : '', 'textarea'), array('u', 'DOI or URL', isset($r['u']) ? $r['u'] : '', 'input'), array('v', 'Verified', !empty($r['v']), 'check')));
    echo '</div><p><button type="button" class="button zxl-add" data-for="zxl_refs">Add reference</button></p>';

    echo '<h4>Related articles</h4><p class="description">Shown under “Continue reading” (published articles only). Unchosen slots fill from the same category.</p><select name="zxl_related[]" multiple size="8" class="widefat">';
    foreach (get_posts(array('post_type' => 'zx_article', 'post_status' => array('publish', 'pending', 'draft', 'future'), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'exclude' => array($post->ID))) as $a)
        echo '<option value="' . esc_attr($a->post_name) . '"' . (in_array($a->post_name, $rel, true) ? ' selected' : '') . '>' . esc_html($a->post_title) . ' (' . esc_html($a->post_status) . ')</option>';
    echo '</select>';

    echo '<h4>Search & sharing</h4>';
    echo '<p><label for="zxl_seo_title"><b>SEO title</b> <span class="description">(about 50–60 characters; blank uses the article title)</span></label><input id="zxl_seo_title" name="zxl_seo_title" class="widefat" value="' . esc_attr(zxl_meta($post, 'zxl_seo_title')) . '" data-count></p>';
    echo '<p><label for="zxl_seo_desc"><b>Meta description</b> <span class="description">(about 140–160 characters; blank uses the excerpt)</span></label><textarea id="zxl_seo_desc" name="zxl_seo_desc" rows="2" class="widefat" data-count>' . esc_textarea(zxl_meta($post, 'zxl_seo_desc')) . '</textarea></p>';
    echo '<p><label for="zxl_alt"><b>Hero image alt text</b></label><input id="zxl_alt" name="zxl_alt" class="widefat" value="' . esc_attr(zxl_meta($post, 'zxl_alt')) . '"></p>';
    $share = (int) zxl_meta($post, 'zxl_share', 0);
    echo '<p><b>Social sharing image</b> <span class="description">(1200 × 630; blank uses the hero image)</span><br><input type="hidden" name="zxl_share" id="zxl_share" value="' . $share . '"><span class="zxl-share-prev">' . ($share ? wp_get_attachment_image($share, 'medium') : '') . '</span><br><button type="button" class="button zxl-pick">Choose image</button> <button type="button" class="button-link zxl-unpick">Remove</button></p>';
    echo '<p><label for="zxl_visual"><b>Built-in illustration</b> <span class="description">(used when no hero image is set)</span></label><input id="zxl_visual" name="zxl_visual" class="widefat" value="' . esc_attr(zxl_meta($post, 'zxl_visual', 'chain')) . '"></p>';
    echo '</div>';
}

function zxl_rep_row($name, $i, $fields) {
    $o = '<div class="zxl-rep-row">';
    foreach ($fields as $f) {
        $n = $name . '[' . $i . '][' . $f[0] . ']';
        if ($f[3] === 'textarea') $o .= '<label>' . esc_html($f[1]) . '<textarea name="' . esc_attr($n) . '" rows="2" class="widefat">' . esc_textarea($f[2]) . '</textarea></label>';
        elseif ($f[3] === 'check') $o .= '<label class="zxl-ck"><input type="checkbox" name="' . esc_attr($n) . '" value="1"' . checked($f[2], true, false) . '> ' . esc_html($f[1]) . '</label>';
        else $o .= '<label>' . esc_html($f[1]) . '<input name="' . esc_attr($n) . '" class="widefat" value="' . esc_attr($f[2]) . '"></label>';
    }
    return $o . '<button type="button" class="button-link-delete zxl-del">Remove</button></div>';
}

function zxl_term_box($post) {
    wp_nonce_field('zxl_save', 'zxl_nonce');
    $rel = zxl_list_meta($post, 'zxl_related');
    echo '<select name="zxl_related[]" multiple size="8" style="width:100%">';
    foreach (get_posts(array('post_type' => 'zx_article', 'post_status' => array('publish', 'pending', 'draft', 'future'), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC')) as $a)
        echo '<option value="' . esc_attr($a->post_name) . '"' . (in_array($a->post_name, $rel, true) ? ' selected' : '') . '>' . esc_html($a->post_title) . '</option>';
    echo '</select><p class="description">Only published articles are linked on the glossary page.</p>';
}

add_action('save_post', function ($id, $post) {
    if (!in_array($post->post_type, array('zx_article', 'zx_term'), true)) return;
    if (!isset($_POST['zxl_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['zxl_nonce'])), 'zxl_save')) return;
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($id) || !current_user_can('edit_post', $id)) return;
    $rel = isset($_POST['zxl_related']) ? array_values(array_filter(array_map('sanitize_title', (array) wp_unslash($_POST['zxl_related'])))) : array();
    update_post_meta($id, 'zxl_related', $rel);
    if ($post->post_type !== 'zx_article') return;
    foreach (array('zxl_answer' => 'kses', 'zxl_takeaways' => 'kses', 'zxl_seo_desc' => 'text', 'zxl_seo_title' => 'text', 'zxl_alt' => 'text', 'zxl_visual' => 'key', 'zxl_byline' => 'text', 'zxl_reviewed' => 'date', 'zxl_verify' => 'key') as $k => $type) {
        if (!isset($_POST[$k])) continue;
        $v = wp_unslash($_POST[$k]);
        if ($type === 'kses') $v = wp_kses_post($v);
        elseif ($type === 'key') $v = sanitize_key($v);
        elseif ($type === 'date') $v = preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        else $v = sanitize_text_field($v);
        update_post_meta($id, $k, $v);
    }
    update_post_meta($id, 'zxl_featured', isset($_POST['zxl_featured']) ? max(0, min(3, (int) $_POST['zxl_featured'])) : 0);
    update_post_meta($id, 'zxl_share', isset($_POST['zxl_share']) ? absint($_POST['zxl_share']) : 0);
    $faqs = array();
    foreach ((array) (isset($_POST['zxl_faqs']) ? wp_unslash($_POST['zxl_faqs']) : array()) as $f) {
        $q = sanitize_text_field(isset($f['q']) ? $f['q'] : ''); $a = wp_kses_post(isset($f['a']) ? $f['a'] : '');
        if ($q !== '' && $a !== '') $faqs[] = array($q, $a);
    }
    update_post_meta($id, 'zxl_faqs', $faqs);
    $refs = array();
    foreach ((array) (isset($_POST['zxl_refs']) ? wp_unslash($_POST['zxl_refs']) : array()) as $r) {
        $t = wp_kses(isset($r['t']) ? $r['t'] : '', array('i' => array(), 'em' => array(), 'b' => array()));
        $u = esc_url_raw(isset($r['u']) ? trim($r['u']) : '');
        if (trim($t) !== '') $refs[] = array('t' => trim($t), 'u' => $u, 'v' => empty($r['v']) ? 0 : 1);
    }
    update_post_meta($id, 'zxl_refs', $refs);
}, 10, 2);

/* A published article that has not been approved goes back to review, so nothing unverified goes live by accident.
   (Classic save flow; the block editor saves the details box just after the post, so the check runs there too.) */
add_action('save_post_zx_article', function ($id, $post) {
    if (wp_is_post_revision($id) || !in_array($post->post_status, array('publish', 'future'), true)) return;
    if (zxl_meta($id, 'zxl_verify', 'review') === 'approved') return;
    if (isset($_POST['zxl_verify']) && sanitize_key(wp_unslash($_POST['zxl_verify'])) === 'approved') return;
    if (get_post_meta($id, 'zxl_seeded', true) !== '1') return; // only the imported library articles are held back
    remove_all_actions('save_post_zx_article');
    wp_update_post(array('ID' => $id, 'post_status' => 'pending'));
    set_transient('zxl_held_' . get_current_user_id(), $id, 60);
}, 99, 2);
/* In the block editor the check happens before saving, so the editor shows the reason instead of silently keeping it in review. */
add_filter('rest_pre_insert_zx_article', function ($prepared, $request) {
    $status = isset($prepared->post_status) ? $prepared->post_status : '';
    $id = isset($prepared->ID) ? (int) $prepared->ID : 0;
    if (!$id || !in_array($status, array('publish', 'future'), true) || get_post_meta($id, 'zxl_seeded', true) !== '1') return $prepared;
    if (zxl_meta($id, 'zxl_verify', 'review') === 'approved') return $prepared;
    return new WP_Error('zxl_not_approved', 'This library article has not been approved yet. In the “Review & publishing” box set Verification status to “Approved for publication”, click Save, then Publish.', array('status' => 400));
}, 10, 2);
add_action('admin_notices', function () {
    $id = get_transient('zxl_held_' . get_current_user_id());
    if (!$id) return;
    delete_transient('zxl_held_' . get_current_user_id());
    echo '<div class="notice notice-warning"><p><b>' . esc_html(get_the_title($id)) . '</b> was kept in review: set “Verification status” to “Approved for publication” in the Review &amp; publishing box, save, then publish.</p></div>';
});

/* ---------------------------------------------------------------- lists, duplicate, assets */

add_filter('manage_zx_article_posts_columns', function ($c) {
    $n = array();
    foreach ($c as $k => $v) { $n[$k] = $v; if ($k === 'title') { $n['zxl_verify'] = 'Verification'; $n['zxl_views'] = 'Views'; } }
    return $n;
});
add_action('manage_zx_article_posts_custom_column', function ($col, $id) {
    if ($col === 'zxl_verify') { $l = zxl_verify_labels(); $v = zxl_meta($id, 'zxl_verify', 'review'); echo '<span class="zxl-pill zxl-pill--' . esc_attr($v) . '">' . esc_html($l[$v] ?? $v) . '</span>'; }
    if ($col === 'zxl_views') { $n = (int) get_post_meta($id, 'zxl_views', true); echo $n ? number_format_i18n($n) : '—'; }
}, 10, 2);

add_filter('post_row_actions', function ($a, $post) {
    if (in_array($post->post_type, array('zx_article', 'zx_term'), true) && current_user_can('edit_posts'))
        $a['zxl_dup'] = '<a href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=zxl_dup&id=' . $post->ID), 'zxl_dup_' . $post->ID)) . '">Duplicate</a>';
    return $a;
}, 10, 2);
add_action('admin_post_zxl_dup', function () {
    $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
    if (!$id || !current_user_can('edit_post', $id)) wp_die('Not allowed.', 403);
    check_admin_referer('zxl_dup_' . $id);
    $p = get_post($id);
    if (!$p || !in_array($p->post_type, array('zx_article', 'zx_term'), true)) wp_die('Not found.', 404);
    $new = wp_insert_post(array('post_type' => $p->post_type, 'post_status' => 'draft', 'post_title' => $p->post_title . ' (copy)', 'post_content' => $p->post_content, 'post_excerpt' => $p->post_excerpt, 'post_author' => get_current_user_id()), true);
    if (is_wp_error($new)) wp_die(esc_html($new->get_error_message()));
    foreach (get_post_meta($id) as $k => $vals) if (strpos($k, 'zxl_') === 0 && !in_array($k, array('zxl_views', 'zxl_time', 'zxl_reads', 'zxl_seeded'), true)) update_post_meta($new, $k, maybe_unserialize($vals[0]));
    update_post_meta($new, 'zxl_verify', 'review');
    foreach (array('zx_topic', 'zx_tag') as $tx) wp_set_object_terms($new, wp_get_object_terms($id, $tx, array('fields' => 'ids')), $tx);
    if ($t = get_post_thumbnail_id($id)) set_post_thumbnail($new, $t);
    wp_safe_redirect(admin_url('post.php?action=edit&post=' . $new));
    exit;
});

add_action('admin_enqueue_scripts', function ($hook) {
    $s = get_current_screen();
    if (!$s || !in_array($s->post_type, array('zx_article', 'zx_term'), true) && strpos((string) $hook, 'zxl') === false) return;
    $dir = get_template_directory() . '/assets/';
    wp_enqueue_media();
    wp_enqueue_script('zxl-admin', get_template_directory_uri() . '/assets/js/learn-admin.js', array('jquery'), ZXL_VER . '.' . (int) @filemtime($dir . 'js/learn-admin.js'), true);
    wp_add_inline_style('wp-admin', '.zxl-admin h4{margin:22px 0 8px;font-size:14px}.zxl-rep-row{display:grid;gap:8px;padding:12px;margin:0 0 10px;border:1px solid #dcdcde;border-radius:8px;background:#fafafa}.zxl-rep-row label{display:block;font-weight:600}.zxl-ck{font-weight:400!important}.zxl-count{font-size:12px;color:#646970}.zxl-pill{display:inline-block;padding:2px 8px;border-radius:10px;font-size:12px;background:#fcf0e3;color:#8a4b0f}.zxl-pill--sources{background:#e6f2fa;color:#0a4b78}.zxl-pill--approved{background:#e5f5ed;color:#0b5a37}.zxl-share-prev img{max-width:240px;height:auto;margin-top:6px}.zxl-stat{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:16px 0}.zxl-stat div{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:14px}.zxl-stat b{display:block;font-size:22px}.zxl-empty-box{background:#fff;border:1px dashed #c3c4c7;border-radius:8px;padding:18px;color:#50575e}');
});

/* block editor: a "Callout" style for Group and Paragraph blocks */
add_action('init', function () {
    if (!function_exists('register_block_style')) return;
    register_block_style('core/group', array('name' => 'zxl-callout', 'label' => 'Callout'));
    register_block_style('core/paragraph', array('name' => 'zxl-note', 'label' => 'Note'));
});

/* ---------------------------------------------------------------- SEO settings */

function zxl_seo_page() {
    if (!current_user_can('manage_options')) wp_die('Not allowed.', 403);
    if (isset($_POST['zxl_seo_save'])) {
        check_admin_referer('zxl_seo');
        update_option('zxl_gsc_verify', sanitize_text_field(wp_unslash($_POST['zxl_gsc_verify'] ?? '')));
        update_option('zxl_gsc_site', esc_url_raw(wp_unslash($_POST['zxl_gsc_site'] ?? '')));
        $key = trim((string) wp_unslash($_POST['zxl_gsc_key'] ?? ''));
        if ($key !== '') {
            $j = json_decode($key, true);
            if (is_array($j) && !empty($j['client_email']) && !empty($j['private_key'])) update_option('zxl_gsc_key', array('client_email' => sanitize_email($j['client_email']), 'private_key' => $j['private_key']), false);
            else echo '<div class="notice notice-error"><p>That is not a service-account JSON key.</p></div>';
        }
        if (!empty($_POST['zxl_gsc_forget'])) delete_option('zxl_gsc_key');
        update_option('zxl_track', empty($_POST['zxl_track']) ? 0 : 1);
        delete_transient('zxl_gsc');
        echo '<div class="notice notice-success"><p>Saved.</p></div>';
    }
    $key = get_option('zxl_gsc_key');
    echo '<div class="wrap"><h1>Research Library: SEO settings</h1><form method="post">';
    wp_nonce_field('zxl_seo');
    echo '<table class="form-table"><tr><th>Canonical domain</th><td><code>' . esc_html(ZXL_PROD) . '</code><p class="description">All library pages point search engines to this domain. Copies of the site on any other address (staging, local) are marked noindex. Change with <code>define(\'ZXL_PROD\', \'https://…\')</code> in wp-config.php.</p></td></tr>';
    echo '<tr><th>Sitemap</th><td>' . (zxl_aioseo() ? 'All in One SEO builds the sitemap. Published articles, library categories and the glossary page are included; drafts and pending articles are not.' : '<a href="' . esc_url(home_url('/wp-sitemap.xml')) . '" target="_blank">' . esc_html(home_url('/wp-sitemap.xml')) . '</a> includes published articles, library categories and the glossary page.') . '</td></tr>';
    echo '<tr><th><label for="zxl_gsc_verify">Search Console verification code</label></th><td><input id="zxl_gsc_verify" name="zxl_gsc_verify" class="regular-text" value="' . esc_attr(get_option('zxl_gsc_verify', '')) . '"><p class="description">Only the content value of Google\'s HTML tag. Leave blank if the site is verified another way (DNS, All in One SEO).</p></td></tr>';
    echo '<tr><th><label for="zxl_gsc_site">Search Console property</label></th><td><input id="zxl_gsc_site" name="zxl_gsc_site" class="regular-text" placeholder="sc-domain:zythexlabs.com or https://zythexlabs.com/" value="' . esc_attr(get_option('zxl_gsc_site', '')) . '"></td></tr>';
    echo '<tr><th><label for="zxl_gsc_key">Service-account key</label></th><td>' . ($key ? '<p>Connected as <code>' . esc_html($key['client_email']) . '</code>. <label><input type="checkbox" name="zxl_gsc_forget" value="1"> Remove key</label></p>' : '') . '<textarea id="zxl_gsc_key" name="zxl_gsc_key" rows="4" class="large-text code" placeholder="Paste the JSON key file contents"></textarea><p class="description">Stored on the server only and never shown again. Add the service account\'s email as a user (Restricted is enough) on the Search Console property.</p></td></tr>';
    echo '<tr><th>Reader analytics</th><td><label><input type="checkbox" name="zxl_track" value="1"' . checked(zxl_tracking_on(), true, false) . '> Count article views, reading time, referrers and library searches</label><p class="description">First-party and anonymous: no cookies, no IP addresses stored. Mention it in the privacy policy before turning it on.</p></td></tr>';
    echo '</table><p><button class="button button-primary" name="zxl_seo_save" value="1">Save</button></p></form></div>';
}
