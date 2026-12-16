<?php
/** Research Library: shared front-end pieces (cards, thumbnails, table of contents, references, FAQ, sharing). */
defined('ABSPATH') || exit;

const ZXL_DISCLAIMER = 'For research use only. Not for human or veterinary use. This content is provided for scientific and educational purposes only.';
const ZXL_BYLINE = 'Zythex Labs Editorial Team';

function zxl_meta($post, $key, $default = '') {
    $v = get_post_meta(is_object($post) ? $post->ID : (int) $post, $key, true);
    return ($v === '' || $v === null || $v === false) ? $default : $v;
}
function zxl_list_meta($post, $key) { $v = zxl_meta($post, $key, array()); return is_array($v) ? $v : array(); }

/** Line icons used across the library. */
function zxl_icon($n, $s = 18) {
    $p = array(
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'ne' => '<path d="M7 17L17 7M8 7h9v9"/>',
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'x' => '<path d="M4 4l16 16M20 4L4 20"/>',
        'in' => '<rect x="3.5" y="3.5" width="17" height="17" rx="3"/><path d="M8 10.5V16M8 7.8v.1M12 16v-3.2a2.2 2.2 0 0 1 4.4 0V16M12 10.5V16"/>',
        'fb' => '<path d="M14 8.5h2.5V5H14a3.5 3.5 0 0 0-3.5 3.5V11H8v3.5h2.5V21H14v-6.5h2.5L17 11h-3V9a.5.5 0 0 1 .5-.5z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'list' => '<path d="M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01"/>',
        'chev' => '<path d="M6 9l6 6 6-6"/>',
        'check' => '<path d="M5 12.5l4.2 4.2L19 7"/>',
        'book' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5"/>',
        'flask' => '<path d="M9 3h6M10 3v6l-5.5 9.5A1.6 1.6 0 0 0 5.9 21h12.2a1.6 1.6 0 0 0 1.4-2.5L14 9V3"/><path d="M7.5 15h9"/>',
        'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'shield' => '<path d="M12 3l8 3v6c0 4.5-3.4 8.2-8 9-4.6-.8-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    );
    return '<svg class="zxl-i" viewBox="0 0 24 24" width="' . (int) $s . '" height="' . (int) $s . '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . (isset($p[$n]) ? $p[$n] : '') . '</svg>';
}

function zxl_date($post, $modified = false) {
    $ts = $modified ? get_post_modified_time('U', true, $post) : get_post_time('U', true, $post);
    return '<time datetime="' . esc_attr(gmdate('c', $ts)) . '">' . esc_html(wp_date('M j, Y', $ts)) . '</time>';
}

/** Thumbnail: the article's own image when one is set, otherwise its built-in Zythex illustration. */
function zxl_thumb($post, $size = 'card', $eager = false) {
    $alt = zxl_meta($post, 'zxl_alt', get_the_title($post));
    if (has_post_thumbnail($post)) {
        return get_the_post_thumbnail($post, $size === 'hero' ? 'full' : 'large', array('alt' => $alt, 'loading' => $eager ? 'eager' : 'lazy', 'fetchpriority' => $eager ? 'high' : 'auto', 'class' => 'zxl-img', 'sizes' => $size === 'hero' ? '(min-width: 900px) 860px, 100vw' : '(min-width: 1100px) 360px, (min-width: 700px) 45vw, 100vw'));
    }
    return '<span class="zxl-art" role="img" aria-label="' . esc_attr($alt) . '">' . zxl_art(zxl_meta($post, 'zxl_visual', 'chain'), get_post_field('post_name', $post)) . '</span>';
}

/** Article card for grids. */
function zxl_card($post, $variant = '') {
    $cat = zxl_cat($post);
    $url = get_permalink($post);
    $o = '<article class="zxl-card' . ($variant ? ' zxl-card--' . esc_attr($variant) : '') . '" data-cat="' . esc_attr($cat ? $cat->slug : '') . '">';
    $o .= '<a class="zxl-card-media" href="' . esc_url($url) . '" tabindex="-1" aria-hidden="true">' . zxl_thumb($post, 'card', $variant === 'lead') . '</a>';
    $o .= '<div class="zxl-card-body">';
    if ($cat) $o .= '<span class="zxl-kicker">' . esc_html($cat->name) . '</span>';
    $o .= '<h3 class="zxl-card-t"><a href="' . esc_url($url) . '">' . esc_html(get_the_title($post)) . '</a></h3>';
    $o .= '<p class="zxl-card-d">' . esc_html(get_the_excerpt($post)) . '</p>';
    $o .= '<p class="zxl-card-m"><span>' . zxl_icon('clock', 14) . zxl_minutes($post) . ' min read</span><span>' . zxl_date($post) . '</span><span class="zxl-card-go">' . zxl_icon('arrow', 16) . '</span></p>';
    return $o . '</div></article>';
}

function zxl_crumbs($items) {
    $o = '<nav class="zxl-crumbs" aria-label="Breadcrumb"><ol>';
    $n = count($items);
    foreach ($items as $i => $it) {
        $o .= '<li>' . ($i < $n - 1 ? '<a href="' . esc_url($it[1]) . '">' . esc_html($it[0]) . '</a>' : '<span aria-current="page">' . esc_html($it[0]) . '</span>') . '</li>';
    }
    return $o . '</ol></nav>';
}

/** Adds ids to H2/H3 in the body and returns [html, toc]. */
function zxl_toc($html) {
    $toc = array(); $used = array();
    $html = preg_replace_callback('#<h([23])([^>]*)>(.*?)</h\1>#is', function ($m) use (&$toc, &$used) {
        if (strpos($m[2], 'zxc-') !== false) return $m[0]; // headings inside the interactive figures are not sections
        $text = trim(wp_strip_all_tags($m[3]));
        if (preg_match('/\sid="([^"]+)"/', $m[2], $idm)) $id = $idm[1];
        else {
            $id = sanitize_title($text) ?: 'section';
            $base = $id; $i = 2; while (isset($used[$id])) $id = $base . '-' . $i++;
            $m[2] .= ' id="' . esc_attr($id) . '"';
        }
        $used[$id] = 1;
        $toc[] = array((int) $m[1], $id, $text);
        return '<h' . $m[1] . $m[2] . '>' . $m[3] . '</h' . $m[1] . '>';
    }, $html);
    return array($html, $toc);
}

function zxl_toc_html($toc, $extra = array()) {
    if (!$toc) return '';
    $o = '<ol class="zxl-toc-l">';
    foreach ($toc as $t) $o .= '<li class="lv' . $t[0] . '"><a href="#' . esc_attr($t[1]) . '">' . esc_html($t[2]) . '</a></li>';
    foreach ($extra as $e) $o .= '<li class="lv2"><a href="#' . esc_attr($e[0]) . '">' . esc_html($e[1]) . '</a></li>';
    return $o . '</ol>';
}

function zxl_refs_html($refs) {
    if (!$refs) return '';
    $o = '<section class="zxl-refs" id="references" aria-labelledby="refs-h"><h2 id="refs-h">References</h2><ol>';
    foreach ($refs as $i => $r) {
        $t = isset($r['t']) ? $r['t'] : '';
        $u = isset($r['u']) ? $r['u'] : '';
        $o .= '<li id="ref-' . ($i + 1) . '">' . wp_kses($t, array('i' => array(), 'em' => array(), 'b' => array()));
        if ($u) $o .= ' <a href="' . esc_url($u) . '" rel="noopener" target="_blank">' . esc_html(zxl_ref_label($u)) . '</a>';
        $o .= '</li>';
    }
    return $o . '</ol></section>';
}

function zxl_ref_label($u) {
    if (preg_match('#doi\.org/(.+)$#', $u, $m)) return 'doi:' . rawurldecode($m[1]);
    if (preg_match('#pubmed\.ncbi\.nlm\.nih\.gov/(\d+)#', $u, $m)) return 'PMID ' . $m[1];
    if (preg_match('#ncbi\.nlm\.nih\.gov/pmc/articles/(PMC\d+)#', $u, $m)) return $m[1];
    return (string) parse_url($u, PHP_URL_HOST);
}

function zxl_faq_html($faqs) {
    if (!$faqs) return '';
    $o = '<section class="zxl-faq" id="faq" aria-labelledby="faq-h"><h2 id="faq-h">Frequently asked questions</h2>';
    foreach ($faqs as $f) {
        if (empty($f[0])) continue;
        $o .= '<details class="zxl-faq-i"><summary><h3>' . esc_html($f[0]) . '</h3><span class="zxl-faq-pm" aria-hidden="true"></span></summary><div class="zxl-faq-a">' . wpautop(wp_kses_post($f[1])) . '</div></details>';
    }
    return $o . '</section>';
}

/** Up to $n related published articles: the editor's picks first, then the same category. */
function zxl_related($post, $n = 3) {
    $out = array(); $seen = array($post->ID => 1);
    foreach (zxl_list_meta($post, 'zxl_related') as $slug) {
        $p = get_page_by_path($slug, OBJECT, 'zx_article');
        if ($p && $p->post_status === 'publish' && !isset($seen[$p->ID])) { $out[] = $p; $seen[$p->ID] = 1; }
        if (count($out) >= $n) return $out;
    }
    $cat = zxl_cat($post);
    if ($cat) foreach (zxl_articles(array('tax_query' => array(array('taxonomy' => 'zx_topic', 'terms' => $cat->term_id)), 'posts_per_page' => 8)) as $p) {
        if (!isset($seen[$p->ID])) { $out[] = $p; $seen[$p->ID] = 1; }
        if (count($out) >= $n) return $out;
    }
    foreach (zxl_articles(array('posts_per_page' => 8)) as $p) {
        if (!isset($seen[$p->ID])) { $out[] = $p; $seen[$p->ID] = 1; }
        if (count($out) >= $n) break;
    }
    return $out;
}

function zxl_share_html($post) {
    $u = rawurlencode(get_permalink($post)); $t = rawurlencode(get_the_title($post));
    return '<div class="zxl-share" aria-label="Share this article"><span>Share</span>'
        . '<button type="button" class="zxl-sh zxl-copy" data-url="' . esc_attr(get_permalink($post)) . '">' . zxl_icon('link', 16) . '<em>Copy link</em></button>'
        . '<a class="zxl-sh" href="https://x.com/intent/post?url=' . $u . '&amp;text=' . $t . '" target="_blank" rel="noopener" aria-label="Share on X">' . zxl_icon('x', 15) . '</a>'
        . '<a class="zxl-sh" href="https://www.linkedin.com/sharing/share-offsite/?url=' . $u . '" target="_blank" rel="noopener" aria-label="Share on LinkedIn">' . zxl_icon('in', 16) . '</a>'
        . '<a class="zxl-sh" href="https://www.facebook.com/sharer/sharer.php?u=' . $u . '" target="_blank" rel="noopener" aria-label="Share on Facebook">' . zxl_icon('fb', 16) . '</a>'
        . '<a class="zxl-sh" href="mailto:?subject=' . $t . '&amp;body=' . $u . '" aria-label="Share by email">' . zxl_icon('mail', 16) . '</a></div>';
}

function zxl_disclaimer() {
    return '<aside class="zxl-ruo">' . zxl_icon('shield', 20) . '<p><b>Research use only.</b> ' . esc_html(substr(ZXL_DISCLAIMER, strlen('For research use only. '))) . '</p></aside>';
}

/** The library's sub-navigation: category chips that link to their pages (crawlable) and filter in place. */
function zxl_chips($current = '') {
    $o = '<nav class="zxl-chips" aria-label="Library categories"><a href="' . esc_url(home_url('/learn/')) . '"' . ($current === '' ? ' aria-current="page"' : '') . ' data-cat="">All articles</a>';
    foreach (zxl_categories() as $slug => $c) {
        $t = get_term_by('slug', $slug, 'zx_topic');
        if (!$t) continue;
        $o .= '<a href="' . esc_url(get_term_link($t)) . '"' . ($current === $slug ? ' aria-current="page"' : '') . ' data-cat="' . esc_attr($slug) . '">' . esc_html($t->name) . '</a>';
    }
    return $o . '</nav>';
}

function zxl_searchbar($value = '') {
    return '<form class="zxl-search" role="search" action="' . esc_url(home_url('/learn/')) . '" method="get"><label class="zxl-sr" for="zxl-q">Search the Research Library</label>'
        . zxl_icon('search', 20) . '<input id="zxl-q" name="q" type="search" value="' . esc_attr($value) . '" placeholder="Search articles, compounds and research topics" autocomplete="off" enterkeyhint="search">'
        . '<button type="submit">Search</button><div class="zxl-sug" role="listbox" hidden></div></form>';
}

/** Search index printed into the hub for instant results (published articles and glossary terms only). */
function zxl_index_json() {
    $rows = array();
    foreach (zxl_articles() as $p) {
        $c = zxl_cat($p);
        $tags = wp_get_post_terms($p->ID, 'zx_tag', array('fields' => 'names'));
        $rows[] = array('t' => get_the_title($p), 'u' => get_permalink($p), 'c' => $c ? $c->name : '', 'cs' => $c ? $c->slug : '', 'd' => get_the_excerpt($p), 'k' => is_array($tags) ? implode(' ', $tags) : '', 'm' => zxl_minutes($p));
    }
    foreach (get_posts(array('post_type' => 'zx_term', 'post_status' => 'publish', 'numberposts' => -1)) as $g) {
        $rows[] = array('t' => get_the_title($g), 'u' => home_url('/learn/glossary/#' . $g->post_name), 'c' => 'Glossary', 'cs' => 'glossary', 'd' => wp_trim_words(wp_strip_all_tags($g->post_content), 22), 'k' => '', 'm' => 0);
    }
    return wp_json_encode($rows);
}

/** Featured slots 1-3 (falls back to the newest articles). */
function zxl_featured() {
    $all = zxl_articles();
    $slots = array();
    foreach ($all as $p) { $f = (int) zxl_meta($p, 'zxl_featured', 0); if ($f >= 1 && $f <= 3 && !isset($slots[$f])) $slots[$f] = $p; }
    ksort($slots); $slots = array_values($slots);
    foreach ($all as $p) { if (count($slots) >= 3) break; if (!in_array($p, $slots, true)) $slots[] = $p; }
    return $slots;
}

/** Article body with the library's figures expanded and headings given anchors. */
function zxl_body($post) {
    $html = apply_filters('the_content', get_post_field('post_content', $post));
    $html = zxl_expand_figures($html);
    return zxl_toc($html);
}

/** Published glossary terms A-Z. */
function zxl_glossary_terms() {
    return get_posts(array('post_type' => 'zx_term', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC'));
}
function zxl_glossary_letters() {
    $l = array();
    foreach (zxl_glossary_terms() as $t) { $c = strtoupper(substr(remove_accents($t->post_title), 0, 1)); if (ctype_alpha($c)) $l[$c] = 1; }
    ksort($l);
    return array_keys($l);
}
