<?php
/**
 * Prints a page of the v3 design (built into site/) between WordPress's own head and footer hooks.
 * Chosen by functions.php for the routes in zx3_routes(); never used for any other page.
 *
 * React takes over the whole document in the browser, so nothing here may add text (even line breaks)
 * directly inside <html>, <head> or <body>: zx3_tight() removes the whitespace between tags that
 * WordPress and plugins print.
 */
if (!defined('ABSPATH')) exit;
$zx3 = zx3_parts(zx3_file());
$ref = '(function(){var r=null;try{r=new URLSearchParams(location.search).get("ref")}catch(e){}if(!r||!window.ZXWP)return;var k="zx_ref_sent_"+r;try{if(sessionStorage.getItem(k))return;sessionStorage.setItem(k,"1")}catch(e){}var f=new FormData();f.append("action","zx_ref");f.append("ref",r);fetch(ZXWP.ajax,{method:"POST",body:f,credentials:"same-origin"}).catch(function(){})})();';

echo '<!doctype html><html' . $zx3['html'] . '><head>';
echo '<meta charset="' . esc_attr(get_bloginfo('charset')) . '">';
echo '<script data-no-optimize="1" data-no-defer="1" data-no-minify="1">window.ZXWP=' . wp_json_encode(zx3_data()) . ';</script>';
echo zx3_tight('wp_head');
echo $zx3['head'];
echo '</head><body' . $zx3['body_attr'] . '>';
echo zx3_tight('wp_body_open');
echo $zx3['body'];
// partner links: the parent theme records ?ref= on the server; this is its backup for cached pages
echo '<script data-no-optimize="1" data-no-defer="1" data-no-minify="1">' . $ref . '</script>';
echo zx3_tight('wp_footer');
echo '</body></html>';
