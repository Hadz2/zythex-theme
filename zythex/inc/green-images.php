<?php
/* Green product photos without re-uploading: if a Media Library image has the same base
   name as a recolored image in assets/img (e.g. bpc-157-10mg.webp, bpc-157-10mg-300x300.jpg,
   bpc-157-10mg-1.png), serve the theme's green copy instead. Unmatched images are untouched. */
if (!defined('ABSPATH')) exit;

function zx_green_src($url) {
    // Media Library links, and links WordPress has already pointed at the theme with a size suffix (e.g. assets/img/name-768x768.webp)
    if (!is_string($url) || (strpos($url, '/uploads/') === false && strpos($url, '/themes/zythex/assets/img/') === false)) return false;
    static $have = null, $memo = array();
    if (isset($memo[$url])) return $memo[$url];
    if ($have === null) {
        $have = array();
        // product photos are saved as {name}{ZX_PIMG}.webp (e.g. bpc-157-10mg-r1.webp); bump ZX_PIMG when they are regenerated so CDN caches can't serve old copies
        foreach ((array) glob(get_template_directory() . '/assets/img/*.webp') as $f) {
            $n = basename($f, '.webp');
            if (substr($n, -strlen(ZX_PIMG)) === ZX_PIMG) $have[substr($n, 0, -strlen(ZX_PIMG))] = $n;
            elseif (!isset($have[$n])) $have[$n] = $n;
        }
    }
    $base = strtolower(preg_replace('/\.[a-z0-9]+$/i', '', basename(strtok($url, '?'))));
    $base = preg_replace('/-(\d+x\d+|scaled|e\d{10,})$/', '', $base);   // size / scaled / edited suffixes
    foreach (array($base, preg_replace('/-\d{1,2}$/', '', $base)) as $k) {   // also "name-1" duplicates
        if (isset($have[$k])) return $memo[$url] = get_template_directory_uri() . '/assets/img/' . $have[$k] . '.webp?v=' . ZX_VER;
    }
    return $memo[$url] = false;
}

add_filter('wp_get_attachment_url', function ($url) { $g = zx_green_src($url); return $g ? $g : $url; }, 20);
add_filter('wp_get_attachment_image_src', function ($img) {
    if (is_array($img) && ($g = zx_green_src($img[0]))) $img[0] = $g;
    return $img;
}, 20);
add_filter('wp_calculate_image_srcset', function ($sources) {
    if (!is_array($sources)) return $sources;
    foreach ($sources as $w => $s) if ($g = zx_green_src($s['url'])) $sources[$w]['url'] = $g;
    return $sources;
}, 20);
