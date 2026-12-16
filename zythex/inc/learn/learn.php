<?php
/**
 * Zythex Research Library: educational articles at /learn/.
 *
 * Storage is WordPress itself: articles are the `zx_article` post type, categories the `zx_topic` taxonomy and
 * glossary entries the `zx_term` post type, so drafts, review, scheduling, revisions, autosave, previews and the
 * media library all come from WordPress and are managed under "Content Library" in wp-admin.
 *
 * Content rules (research use only): no human use, dosing, administration, protocols or health claims.
 */
defined('ABSPATH') || exit;

define('ZXL_DIR', __DIR__);
define('ZXL_VER', '1.0.0');
/** Production address used for canonical URLs. Pages served from any other host are kept out of search engines. */
if (!defined('ZXL_PROD')) define('ZXL_PROD', 'https://zythexlabs.com');

require_once ZXL_DIR . '/render.php';
require_once ZXL_DIR . '/art.php';
require_once ZXL_DIR . '/figures.php';
require_once ZXL_DIR . '/seo.php';
require_once ZXL_DIR . '/admin.php';
require_once ZXL_DIR . '/analytics.php';
require_once ZXL_DIR . '/seed.php';

/** The five library categories (slug => name, description). Created on first load; editable in wp-admin. */
function zxl_categories() {
    return array(
        'peptide-fundamentals' => array('Peptide Fundamentals', 'Core definitions: what peptides are, how they are made, stored and classified.'),
        'quality-testing' => array('Quality & Testing', 'Certificates of analysis, purity, identity testing and how to read analytical reports.'),
        'compound-research' => array('Compound Research', 'Neutral overviews of individual compounds: structure, classification and the published research landscape.'),
        'laboratory-education' => array('Laboratory Education', 'Stability, degradation, molecular weight, salt forms and other laboratory concepts.'),
        'industry-transparency' => array('Industry & Transparency', 'How to judge suppliers, documentation and laboratory reports.'),
    );
}

/** Words an article slug may not take, because /learn/{word}/ is used by the library itself. */
function zxl_reserved() { return array('category', 'glossary', 'page', 'feed', 'search'); }

add_action('init', function () {
    register_taxonomy('zx_topic', array('zx_article'), array(
        'labels' => array('name' => 'Library categories', 'singular_name' => 'Library category', 'menu_name' => 'Categories', 'add_new_item' => 'Add category', 'edit_item' => 'Edit category'),
        'hierarchical' => true, 'public' => true, 'show_ui' => true, 'show_in_rest' => true, 'show_admin_column' => true,
        'show_in_menu' => false, 'rewrite' => array('slug' => 'learn/category', 'with_front' => false),
    ));
    register_taxonomy('zx_tag', array('zx_article'), array(
        'labels' => array('name' => 'Library tags', 'singular_name' => 'Library tag', 'menu_name' => 'Tags'),
        'hierarchical' => false, 'public' => false, 'show_ui' => true, 'show_in_rest' => true, 'show_admin_column' => true,
        'show_in_menu' => false, 'rewrite' => false, 'publicly_queryable' => false, 'query_var' => false,
    ));
    register_post_type('zx_article', array(
        'labels' => array('name' => 'Articles', 'singular_name' => 'Article', 'add_new' => 'Create article', 'add_new_item' => 'Create article',
            'edit_item' => 'Edit article', 'new_item' => 'New article', 'view_item' => 'View article', 'all_items' => 'All articles',
            'search_items' => 'Search articles', 'not_found' => 'No articles found', 'menu_name' => 'Articles', 'featured_image' => 'Hero image (1600 x 900)',
            'set_featured_image' => 'Set hero image'),
        'public' => true, 'show_ui' => true, 'show_in_menu' => 'zxl', 'show_in_rest' => true, 'has_archive' => 'learn',
        'rewrite' => array('slug' => 'learn', 'with_front' => false, 'feeds' => false), 'menu_icon' => 'dashicons-book-alt',
        'supports' => array('title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author', 'custom-fields'),
        'taxonomies' => array('zx_topic', 'zx_tag'), 'capability_type' => 'post', 'map_meta_cap' => true,
    ));
    register_post_type('zx_term', array(
        'labels' => array('name' => 'Glossary', 'singular_name' => 'Glossary term', 'add_new' => 'Add term', 'add_new_item' => 'Add glossary term',
            'edit_item' => 'Edit glossary term', 'all_items' => 'Glossary', 'menu_name' => 'Glossary'),
        'public' => false, 'publicly_queryable' => false, 'show_ui' => true, 'show_in_menu' => 'zxl', 'show_in_rest' => true,
        'supports' => array('title', 'editor', 'revisions'), 'capability_type' => 'post', 'map_meta_cap' => true,
    ));
    foreach (array('zxl_answer', 'zxl_takeaways', 'zxl_byline', 'zxl_reviewed', 'zxl_seo_title', 'zxl_seo_desc', 'zxl_visual', 'zxl_verify', 'zxl_alt') as $k)
        register_post_meta('zx_article', $k, array('type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => function () { return current_user_can('edit_posts'); }));

    // /learn/glossary/ and the category URLs take priority over article URLs
    add_rewrite_tag('%zxl_view%', '([a-z]+)');
    add_rewrite_rule('^learn/glossary/?$', 'index.php?zxl_view=glossary', 'top');
    add_rewrite_rule('^learn/category/([^/]+)/page/([0-9]+)/?$', 'index.php?zx_topic=$matches[1]&paged=$matches[2]', 'top');
    add_rewrite_rule('^learn/category/([^/]+)/?$', 'index.php?zx_topic=$matches[1]', 'top');

    if (get_option('zxl_rw') !== ZXL_VER) { flush_rewrite_rules(false); update_option('zxl_rw', ZXL_VER); }
    if (!get_option('zxl_cats')) {
        foreach (zxl_categories() as $slug => $c) if (!term_exists($slug, 'zx_topic')) wp_insert_term($c[0], 'zx_topic', array('slug' => $slug, 'description' => $c[1]));
        update_option('zxl_cats', 1);
    }
}, 5);

add_filter('query_vars', function ($v) { $v[] = 'zxl_view'; $v[] = 'zxl_sort'; $v[] = 'q'; return $v; });

/** Keep reserved words free in article URLs. */
add_filter('wp_unique_post_slug', function ($slug, $id, $status, $type) {
    return ($type === 'zx_article' && in_array($slug, zxl_reserved(), true)) ? $slug . '-article' : $slug;
}, 10, 4);

/* ---------------------------------------------------------------- queries */

/** /learn/glossary/ is a page of its own; the archive and categories show 9 per page with an optional sort. */
add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query()) return;
    if ($q->get('zxl_view') === 'glossary') {
        $q->set('post_type', 'zx_term'); $q->set('posts_per_page', -1); $q->set('orderby', 'title'); $q->set('order', 'ASC');
        $q->is_home = false; $q->is_404 = false;
        return;
    }
    if ($q->is_post_type_archive('zx_article') || $q->is_tax('zx_topic')) {
        $q->set('posts_per_page', 9);
        $sort = isset($_GET['sort']) ? sanitize_key($_GET['sort']) : '';
        if ($sort === 'updated') { $q->set('orderby', 'modified'); $q->set('order', 'DESC'); }
        elseif ($sort === 'popular' && zxl_has_popularity()) { $q->set('meta_key', 'zxl_views'); $q->set('orderby', 'meta_value_num'); $q->set('order', 'DESC'); }
        $s = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
        if ($s !== '') $q->set('s', $s);
    }
});

/** Is this request a Research Library page? */
function zxl_is_library() {
    if (is_admin()) return false;
    return is_post_type_archive('zx_article') || is_singular('zx_article') || is_tax('zx_topic') || get_query_var('zxl_view') === 'glossary';
}
function zxl_view() {
    if (get_query_var('zxl_view') === 'glossary') return 'glossary';
    if (is_singular('zx_article')) return 'article';
    if (is_tax('zx_topic')) return 'category';
    if (is_post_type_archive('zx_article')) return 'hub';
    return '';
}

add_filter('template_include', function ($t) {
    $v = zxl_view();
    if (!$v) return $t;
    if ($v === 'glossary') status_header(200);
    return ZXL_DIR . '/tpl-' . ($v === 'category' ? 'hub' : $v) . '.php';
}, 20);

add_action('wp_enqueue_scripts', function () {
    if (!zxl_is_library()) return;
    $base = get_template_directory_uri() . '/assets/';
    $dir = get_template_directory() . '/assets/';
    wp_enqueue_style('zxl', $base . 'css/learn.css', array(), ZXL_VER . '.' . (int) @filemtime($dir . 'css/learn.css'));
    wp_enqueue_script('zxl', $base . 'js/learn.js', array(), ZXL_VER . '.' . (int) @filemtime($dir . 'js/learn.js'), array('in_footer' => true, 'strategy' => 'defer'));
    wp_localize_script('zxl', 'ZXL', array(
        'ajax' => admin_url('admin-ajax.php'),
        'id' => is_singular('zx_article') ? get_queried_object_id() : 0,
        'track' => zxl_tracking_on() ? 1 : 0,
    ));
}, 40);

/** Published articles, newest first. */
function zxl_articles($args = array()) {
    $q = new WP_Query(wp_parse_args($args, array('post_type' => 'zx_article', 'post_status' => 'publish', 'posts_per_page' => -1, 'no_found_rows' => true)));
    return $q->posts;
}

/** Article in a category slug (first category). */
function zxl_cat($post) {
    $t = get_the_terms($post, 'zx_topic');
    return ($t && !is_wp_error($t)) ? $t[0] : null;
}

/** Reading time in minutes. */
function zxl_minutes($post) {
    $w = str_word_count(wp_strip_all_tags(strip_shortcodes(get_post_field('post_content', $post))));
    return max(1, (int) round($w / 225));
}

/** Purge LiteSpeed's cache of the library listings whenever an article changes state. */
add_action('transition_post_status', function ($new, $old, $post) {
    if (!in_array($post->post_type, array('zx_article', 'zx_term'), true)) return;
    if ($new !== 'publish' && $old !== 'publish') return;
    $urls = array(home_url('/learn/'), home_url('/learn/glossary/'));
    foreach ((array) get_the_terms($post, 'zx_topic') as $t) if ($t && !is_wp_error($t)) $urls[] = get_term_link($t);
    foreach ($urls as $u) if (is_string($u)) do_action('litespeed_purge_url', $u);
    do_action('litespeed_purge_posttype', 'zx_article');
}, 10, 3);

/* ------------------------------------------------------------------ Research Resources on product pages */

/** Published library articles for a product: its compound guide (if any), then the COA and purity guides. */
function zxl_product_articles($product_slug) {
    $map = (array) apply_filters('zxl_product_map', array(
        'bpc-157' => 'what-is-bpc-157', 'ghk-cu' => 'what-is-ghk-cu', 'semax' => 'what-is-semax',
        'selank' => 'what-is-selank', 'tb-500' => 'what-is-tb-500-thymosin-beta-4',
    ));
    $slugs = array();
    if (isset($map[$product_slug])) $slugs[] = $map[$product_slug];
    $slugs = array_merge($slugs, array('how-to-read-a-peptide-coa', 'what-does-99-percent-peptide-purity-mean', 'what-are-research-peptides'));
    $out = array();
    foreach (array_unique($slugs) as $s) {
        $p = get_page_by_path($s, OBJECT, 'zx_article');
        // published only: drafts and articles still in review never show
        if ($p && $p->post_status === 'publish') $out[] = $p;
        if (count($out) === 3) break;
    }
    return $out;
}

add_action('wp_footer', function () {
    if (!is_singular('product')) return;
    $posts = zxl_product_articles(get_post_field('post_name', get_queried_object_id()));
    if (!$posts) return;
    $h = '<section data-zxl-res aria-labelledby="zxl-res-h" style="max-width:1240px;margin:0 auto;padding:56px 20px 64px;font-family:Switzer,system-ui,-apple-system,sans-serif">'
        . '<p style="margin:0 0 8px;font-size:12px;font-weight:600;letter-spacing:.14em;text-transform:uppercase;color:#0E7F7A">Zythex Research Library</p>'
        . '<h2 id="zxl-res-h" style="margin:0 0 24px;font-size:clamp(26px,4vw,36px);font-weight:600;letter-spacing:-.02em;color:#0B2A2C">Research Resources</h2>'
        . '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px">';
    foreach ($posts as $p) {
        $ex = get_the_excerpt($p);
        $h .= '<a href="' . esc_url(get_permalink($p)) . '" style="display:block;padding:22px;border-radius:20px;background:#fff;box-shadow:0 10px 30px -18px rgba(11,42,44,.35);text-decoration:none;color:#0B2A2C">'
            . '<span style="display:block;font-size:18px;font-weight:600;line-height:1.3">' . esc_html(get_the_title($p)) . '</span>'
            . ($ex ? '<span style="display:block;margin-top:8px;font-size:15px;line-height:1.5;color:rgba(11,42,44,.7)">' . esc_html(wp_trim_words($ex, 22)) . '</span>' : '')
            . '<span style="display:inline-block;margin-top:14px;font-size:14px;font-weight:600;color:#0E7F7A">Read the article &rarr;</span></a>';
    }
    $h .= '</div><p style="margin:20px 0 0;font-size:13px;color:rgba(11,42,44,.6)">For research use only. Not for human or veterinary use. This content is provided for scientific and educational purposes only.</p></section>';
    echo '<template id="zxl-res">' . $h . '</template>';
    // placed just above the footer once the page has drawn (the built product pages render client-side)
    echo "<script>(function(){function p(){var t=document.getElementById('zxl-res'),f=document.querySelector('footer');if(!t||!f||document.querySelector('[data-zxl-res]'))return!!document.querySelector('[data-zxl-res]');f.parentNode.insertBefore(t.content.cloneNode(true),f);return true}function s(){if(p())return;var n=0,i=setInterval(function(){if(p()||++n>40)clearInterval(i)},250)}document.readyState==='complete'?setTimeout(s,400):addEventListener('load',function(){setTimeout(s,400)})})();</script>";
}, 40);
