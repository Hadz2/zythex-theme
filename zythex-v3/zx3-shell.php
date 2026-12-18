<?php
/**
 * A WordPress page (about, contact, FAQ, policies, cart, checkout, My Account, partner pages, not found) inside the v3 frame. The page's own template runs first
 * with the parent's header and footer switched off (see header.php / footer.php in this theme); its <main>
 * goes into #zx3-doc of the built page-shell page, which React leaves as it is.
 */
if (!defined('ABSPATH')) exit;
$GLOBALS['zx3_shell'] = true;
ob_start();
include $GLOBALS['zx3_shell_tpl'];
$zx3_doc = (string) ob_get_clean();
$GLOBALS['zx3_shell'] = false;
if (preg_match('#<main[^>]*>(.*)</main>#is', $zx3_doc, $m)) $zx3_doc = $m[1];
// the parent's page heroes and panels hard-code its older vial photos: show the current vial artwork instead
$zx3_doc = preg_replace_callback('#(<img\b[^>]*?\bsrc=")([^"]*/themes/zythex/assets/img/[^"]+)"#i', function ($m) {
    $v = zx3_vial_src(html_entity_decode($m[2]));
    return $m[1] . ($v ? esc_url($v) : $m[2]) . '"';
}, $zx3_doc);
// WooCommerce and partner pages: the parent's form styles apply inside this wrapper only (zx3-app.css). WordPress's
// body classes (woocommerce-checkout, logged-in...) go on the wrapper; <body> must stay as built, or React's hydration
// would not match and would redraw the page (dropping the checkout's and account forms' script handlers).
$zx3_bc = implode(' ', array_map('sanitize_html_class', get_body_class()));
if (zx3_shell_kind() === 'app') $zx3_doc = '<div class="zx3-app ' . esc_attr($zx3_bc) . '">' . $zx3_doc . '</div>';

$zx3 = zx3_parts(ZX3_DIR . '/page-shell/index.html');
$zx3['body'] = preg_replace_callback('#(<div id="zx3-doc"[^>]*>)(</div>)#', function ($m) use ($zx3_doc) { return $m[1] . $zx3_doc . $m[2]; }, $zx3['body'], 1);
$ref = '(function(){var r=null;try{r=new URLSearchParams(location.search).get("ref")}catch(e){}if(!r||!window.ZXWP)return;var k="zx_ref_sent_"+r;try{if(sessionStorage.getItem(k))return;sessionStorage.setItem(k,"1")}catch(e){}var f=new FormData();f.append("action","zx_ref");f.append("ref",r);fetch(ZXWP.ajax,{method:"POST",body:f,credentials:"same-origin"}).catch(function(){})})();';

echo '<!doctype html><html' . $zx3['html'] . '><head>';
echo '<meta charset="' . esc_attr(get_bloginfo('charset')) . '">';
echo '<script data-no-optimize="1" data-no-defer="1" data-no-minify="1">window.ZXWP=' . wp_json_encode(zx3_data()) . ';</script>';
echo zx3_tight('wp_head');
echo $zx3['head'];
echo '</head><body' . $zx3['body_attr'] . '>';
echo zx3_tight('wp_body_open');
echo $zx3['body'];
echo '<script data-no-optimize="1" data-no-defer="1" data-no-minify="1">' . $ref . '</script>';
echo zx3_tight('wp_footer');
echo '</body></html>';
