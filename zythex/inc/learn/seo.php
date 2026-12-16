<?php
/**
 * Research Library SEO: titles, descriptions, canonical URLs on the production domain, Open Graph, robots rules,
 * JSON-LD (Article, BreadcrumbList, FAQPage, CollectionPage, DefinedTermSet) and sitemap entries.
 * Works alone (WordPress core sitemaps) or alongside All in One SEO, feeding it the same values.
 */
defined('ABSPATH') || exit;

function zxl_aioseo() { return defined('AIOSEO_VERSION') || function_exists('aioseo'); }

/** A URL on this site rewritten to the production domain. */
function zxl_prod($url) {
    $home = untrailingslashit(home_url());
    return strpos($url, $home) === 0 ? untrailingslashit(ZXL_PROD) . substr($url, strlen($home)) : $url;
}
/** Is this request served from the production domain? */
function zxl_is_prod() {
    $h = strtolower((string) parse_url(home_url(), PHP_URL_HOST));
    $p = strtolower((string) parse_url(ZXL_PROD, PHP_URL_HOST));
    return $h === $p || $h === 'www.' . $p;
}
function zxl_filtered() { return !empty($_GET['q']) || !empty($_GET['sort']); }

function zxl_seo_title() {
    switch (zxl_view()) {
        case 'article': $p = get_queried_object(); $t = zxl_meta($p, 'zxl_seo_title'); return $t ?: get_the_title($p) . ' | Zythex Labs';
        case 'category': $t = get_queried_object(); return $t->name . ' Articles | Zythex Research Library';
        case 'glossary': return 'Scientific Glossary: Peptide & Analytical Terms | Zythex Labs';
        case 'hub': return 'Research Library: Peptide Science & Analytical Testing | Zythex Labs';
    }
    return '';
}
function zxl_seo_desc() {
    switch (zxl_view()) {
        case 'article': $p = get_queried_object(); return zxl_meta($p, 'zxl_seo_desc', wp_strip_all_tags(get_the_excerpt($p)));
        case 'category': $t = get_queried_object(); return $t->description;
        case 'glossary': return 'Definitions of the scientific and analytical terms used in peptide research, from amino acid and HPLC to lot number and traceability.';
        case 'hub': return 'Independent educational resources covering peptide science, analytical testing, certificates of analysis and laboratory research terminology.';
    }
    return '';
}
function zxl_canonical() {
    $paged = max(1, (int) get_query_var('paged'));
    switch (zxl_view()) {
        case 'article': $u = get_permalink(get_queried_object()); break;
        case 'category': $u = get_term_link(get_queried_object()); break;
        case 'glossary': $u = home_url('/learn/glossary/'); break;
        case 'hub': $u = home_url('/learn/'); break;
        default: return '';
    }
    if ($paged > 1 && !zxl_filtered()) $u = trailingslashit($u) . 'page/' . $paged . '/';
    return zxl_prod($u);
}
function zxl_og_image() {
    if (zxl_view() === 'article') {
        $p = get_queried_object();
        $id = (int) zxl_meta($p, 'zxl_share', 0) ?: (int) get_post_thumbnail_id($p);
        if ($id && ($src = wp_get_attachment_image_src($id, 'full'))) return array(zxl_prod($src[0]), $src[1], $src[2]);
        $f = 'learn-' . $p->post_name . '-og.webp';
        if (file_exists(get_template_directory() . '/assets/img/' . $f)) return array(zxl_prod(ZX_IMG . $f), 1200, 630);
    }
    return array(zxl_prod(ZX_IMG . 'learn-library-og.webp'), 1200, 630);
}

/* titles and descriptions */
add_filter('pre_get_document_title', function ($t) { $x = zxl_is_library() ? zxl_seo_title() : ''; return $x ?: $t; }, 120);
add_filter('aioseo_title', function ($t) { $x = zxl_is_library() ? zxl_seo_title() : ''; return $x ?: $t; }, 120);
add_filter('aioseo_description', function ($d) { $x = zxl_is_library() ? zxl_seo_desc() : ''; return $x ?: $d; }, 120);
add_filter('aioseo_canonical_url', function ($u) { $x = zxl_is_library() ? zxl_canonical() : ''; return $x ?: $u; }, 120);
add_filter('aioseo_schema_disable', function ($off) { return zxl_is_library() ? true : $off; }, 120);
add_filter('aioseo_facebook_tags', function ($tags) {
    if (!zxl_is_library() || !is_array($tags)) return $tags;
    $img = zxl_og_image();
    $tags['og:title'] = zxl_seo_title(); $tags['og:description'] = zxl_seo_desc(); $tags['og:url'] = zxl_canonical();
    $tags['og:image'] = $img[0]; $tags['og:image:secure_url'] = $img[0]; $tags['og:image:width'] = $img[1]; $tags['og:image:height'] = $img[2];
    return $tags;
}, 120);
add_filter('aioseo_twitter_tags', function ($tags) {
    if (!zxl_is_library() || !is_array($tags)) return $tags;
    $tags['twitter:card'] = 'summary_large_image'; $tags['twitter:title'] = zxl_seo_title(); $tags['twitter:description'] = zxl_seo_desc(); $tags['twitter:image'] = zxl_og_image()[0];
    return $tags;
}, 120);

/* robots: keep filtered views, previews and non-production copies out of search results */
add_filter('wp_robots', function ($r) {
    if (!zxl_is_library()) return $r;
    if (!zxl_is_prod() || zxl_filtered() || is_preview() || (is_singular() && get_post_status() !== 'publish')) {
        unset($r['index'], $r['max-image-preview']);
        $r['noindex'] = true; $r['follow'] = true;
    } else {
        $r['max-image-preview'] = 'large';
    }
    return $r;
}, 120);
add_filter('aioseo_robots_meta', function ($r) {
    if (zxl_is_library() && (!zxl_is_prod() || zxl_filtered())) { $r['noindex'] = 'noindex'; unset($r['index']); }
    return $r;
}, 120);

/* head tags when no SEO plugin prints them */
add_action('wp', function () {
    if (zxl_is_library()) remove_action('wp_head', 'rel_canonical');
});
add_action('wp_head', function () {
    if (!zxl_is_library()) return;
    if (!zxl_aioseo()) {
        $img = zxl_og_image();
        $tags = array(
            '<meta name="description" content="' . esc_attr(zxl_seo_desc()) . '">',
            '<link rel="canonical" href="' . esc_url(zxl_canonical()) . '">',
            '<meta property="og:type" content="' . (zxl_view() === 'article' ? 'article' : 'website') . '">',
            '<meta property="og:site_name" content="Zythex Labs">',
            '<meta property="og:title" content="' . esc_attr(zxl_seo_title()) . '">',
            '<meta property="og:description" content="' . esc_attr(zxl_seo_desc()) . '">',
            '<meta property="og:url" content="' . esc_url(zxl_canonical()) . '">',
            '<meta property="og:image" content="' . esc_url($img[0]) . '">',
            '<meta property="og:image:width" content="' . (int) $img[1] . '">',
            '<meta property="og:image:height" content="' . (int) $img[2] . '">',
            '<meta name="twitter:card" content="summary_large_image">',
        );
        if (zxl_view() === 'article') {
            $p = get_queried_object();
            $tags[] = '<meta property="article:published_time" content="' . esc_attr(get_post_time('c', true, $p)) . '">';
            $tags[] = '<meta property="article:modified_time" content="' . esc_attr(get_post_modified_time('c', true, $p)) . '">';
            $c = zxl_cat($p); if ($c) $tags[] = '<meta property="article:section" content="' . esc_attr($c->name) . '">';
        }
        echo implode("\n", $tags) . "\n";
    }
    echo '<script type="application/ld+json">' . wp_json_encode(zxl_schema(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
}, 5);

/* Search Console verification tag (Content Library > SEO Settings) */
add_action('wp_head', function () {
    $v = trim((string) get_option('zxl_gsc_verify', ''));
    if ($v !== '' && (is_front_page() || zxl_is_library())) echo '<meta name="google-site-verification" content="' . esc_attr($v) . '">' . "\n";
}, 1);

function zxl_org() {
    return array('@type' => 'Organization', '@id' => untrailingslashit(ZXL_PROD) . '/#organization', 'name' => 'Zythex Labs', 'url' => trailingslashit(ZXL_PROD),
        'logo' => array('@type' => 'ImageObject', 'url' => zxl_prod(ZX_IMG . 'zx-logo.png')));
}

function zxl_schema() {
    $graph = array(zxl_org());
    $crumbs = array(array('Home', trailingslashit(ZXL_PROD)), array('Research Library', zxl_prod(home_url('/learn/'))));
    $v = zxl_view();
    if ($v === 'article') {
        $p = get_queried_object();
        $c = zxl_cat($p);
        if ($c) $crumbs[] = array(html_entity_decode($c->name, ENT_QUOTES, 'UTF-8'), zxl_prod(get_term_link($c)));
        $crumbs[] = array(get_the_title($p), zxl_canonical());
        $img = zxl_og_image();
        $hero = has_post_thumbnail($p) ? zxl_prod(get_the_post_thumbnail_url($p, 'full')) : (file_exists(get_template_directory() . '/assets/img/learn-' . $p->post_name . '.webp') ? zxl_prod(ZX_IMG . 'learn-' . $p->post_name . '.webp') : $img[0]);
        $art = array('@type' => 'Article', '@id' => zxl_canonical() . '#article', 'headline' => get_the_title($p), 'description' => zxl_seo_desc(),
            'image' => array_values(array_unique(array($hero, $img[0]))), 'datePublished' => get_post_time('c', true, $p), 'dateModified' => get_post_modified_time('c', true, $p),
            'author' => array('@type' => 'Organization', 'name' => zxl_meta($p, 'zxl_byline', ZXL_BYLINE), 'url' => zxl_prod(home_url('/about/'))),
            'publisher' => array('@id' => untrailingslashit(ZXL_PROD) . '/#organization'), 'mainEntityOfPage' => zxl_canonical(),
            'inLanguage' => 'en-US', 'isAccessibleForFree' => true, 'wordCount' => str_word_count(wp_strip_all_tags($p->post_content)));
        if ($c) $art['articleSection'] = html_entity_decode($c->name, ENT_QUOTES, 'UTF-8');
        $refs = zxl_list_meta($p, 'zxl_refs');
        if ($refs) $art['citation'] = array_values(array_filter(array_map(function ($r) { return trim(wp_strip_all_tags(isset($r['t']) ? $r['t'] : '') . (empty($r['u']) ? '' : ' ' . $r['u'])); }, $refs)));
        $rv = zxl_meta($p, 'zxl_reviewed'); if ($rv) $art['lastReviewed'] = $rv;
        $graph[] = $art;
        $faqs = array_filter(zxl_list_meta($p, 'zxl_faqs'), function ($f) { return !empty($f[0]) && !empty($f[1]); });
        if ($faqs) $graph[] = array('@type' => 'FAQPage', '@id' => zxl_canonical() . '#faq', 'mainEntity' => array_values(array_map(function ($f) {
            return array('@type' => 'Question', 'name' => wp_strip_all_tags($f[0]), 'acceptedAnswer' => array('@type' => 'Answer', 'text' => wp_strip_all_tags($f[1])));
        }, $faqs)));
    } elseif ($v === 'hub' || $v === 'category') {
        global $wp_query;
        if ($v === 'category') { $t = get_queried_object(); $crumbs[] = array(html_entity_decode($t->name, ENT_QUOTES, 'UTF-8'), zxl_canonical()); }
        $items = array();
        foreach ($wp_query->posts as $i => $p) $items[] = array('@type' => 'ListItem', 'position' => $i + 1, 'url' => zxl_prod(get_permalink($p)), 'name' => get_the_title($p));
        $graph[] = array('@type' => 'CollectionPage', '@id' => zxl_canonical() . '#page', 'name' => zxl_seo_title(), 'description' => zxl_seo_desc(), 'url' => zxl_canonical(),
            'isPartOf' => array('@type' => 'WebSite', 'name' => 'Zythex Labs', 'url' => trailingslashit(ZXL_PROD)), 'publisher' => array('@id' => untrailingslashit(ZXL_PROD) . '/#organization'),
            'mainEntity' => array('@type' => 'ItemList', 'itemListElement' => $items));
    } elseif ($v === 'glossary') {
        $crumbs[] = array('Scientific Glossary', zxl_canonical());
        $set = untrailingslashit(zxl_canonical()) . '/#termset';
        $terms = array();
        foreach (zxl_glossary_terms() as $t) $terms[] = array('@type' => 'DefinedTerm', '@id' => zxl_canonical() . '#' . $t->post_name, 'name' => $t->post_title,
            'description' => wp_strip_all_tags($t->post_content), 'url' => zxl_canonical() . '#' . $t->post_name, 'inDefinedTermSet' => $set);
        $graph[] = array('@type' => 'DefinedTermSet', '@id' => $set, 'name' => 'Zythex Labs Scientific Glossary', 'url' => zxl_canonical(), 'hasDefinedTerm' => $terms);
    }
    if (count($crumbs) > 1 && $v !== 'hub') {
        $graph[] = array('@type' => 'BreadcrumbList', 'itemListElement' => array_map(function ($c, $i) {
            return array('@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1]);
        }, $crumbs, array_keys($crumbs)));
    }
    return array('@context' => 'https://schema.org', '@graph' => $graph);
}

/* sitemaps: the glossary page joins the published articles and categories */
add_action('init', function () {
    if (!function_exists('wp_register_sitemap_provider') || !class_exists('WP_Sitemaps_Provider')) return;
    if (!class_exists('ZXL_Sitemap')) {
        class ZXL_Sitemap extends WP_Sitemaps_Provider {
            public function __construct() { $this->name = 'zxlibrary'; $this->object_type = 'zxlibrary'; }
            public function get_url_list($page_num, $object_subtype = '') {
                if ($page_num > 1) return array();
                $out = array();
                if (zxl_articles(array('posts_per_page' => 1, 'fields' => 'ids'))) $out[] = array('loc' => home_url('/learn/'));
                if (zxl_glossary_terms()) $out[] = array('loc' => home_url('/learn/glossary/'));
                return $out;
            }
            public function get_max_num_pages($object_subtype = '') { return 1; }
        }
    }
    wp_register_sitemap_provider('zxlibrary', new ZXL_Sitemap());
}, 20);
/* the private tag taxonomy and glossary entries have no pages of their own */
add_filter('wp_sitemaps_taxonomies', function ($t) { unset($t['zx_tag']); return $t; });
add_filter('wp_sitemaps_post_types', function ($t) { unset($t['zx_term']); return $t; });
add_filter('aioseo_sitemap_additional_pages', function ($pages) {
    if (zxl_glossary_terms()) $pages[] = array('loc' => home_url('/learn/glossary/'), 'lastmod' => gmdate('c'), 'changefreq' => 'monthly', 'priority' => 0.6);
    return $pages;
});
add_filter('aioseo_sitemap_exclude_post_types', function ($t) { $t[] = 'zx_term'; return $t; });
