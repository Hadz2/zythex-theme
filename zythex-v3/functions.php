<?php
/**
 * Zythex Labs v3: child theme of "zythex".
 *
 * The new design is built ahead of time (Next.js static export, in site/). For the pages listed in zx3_routes()
 * this theme prints that page inside WordPress's own <head> and footer hooks, so plugins, SEO, LiteSpeed,
 * WooCommerce sessions and the parent theme's server-side features (partner ?ref= tracking, BOGO, gifts) still run.
 * Every other customer page (cart, checkout, My Account, partner pages, policies, contact, page not found) is the
 * parent's template inside the same frame (zx3-shell.php), so there is one design across the site.
 *
 * Built and uploaded from GitHub; do not edit files in site/ by hand.
 */
if (!defined('ABSPATH')) exit;

define('ZX3_VER', '3.10.0');
define('ZX3_DIR', get_stylesheet_directory() . '/site');
/* Cart, checkout, My Account and partner pages in the v3 frame: 'on' for everyone, 'preview' only for a browser
   with the zx3app cookie (or ?zx3app=1), so a release can be checked on the live store before customers see it. */
define('ZX3_APP', 'on');
function zx3_app_on() { return ZX3_APP === 'on' || !empty($_COOKIE['zx3app']) || isset($_GET['zx3app']); }

/* ------------------------------------------------------------------ the parent's stylesheet */

/* The parent enqueues get_stylesheet_uri(), which under a child theme points at this (empty) style.css.
   Point the same handle back at the parent's file so cart, checkout and account pages keep their look. */
add_action('wp_enqueue_scripts', function () {
    if (!wp_style_is('zx-style', 'registered')) return;
    $deps = wp_styles()->registered['zx-style']->deps;
    wp_deregister_style('zx-style');
    wp_register_style('zx-style', get_template_directory_uri() . '/style.css', $deps, defined('ZX_VER') ? ZX_VER : ZX3_VER);
    if (!zx3_file() && !zx3_shell_page()) {
        wp_enqueue_style('zx-style');
        // the new pages' falling particles, on the pages the parent theme still draws
        wp_enqueue_script('zx3-particles', get_stylesheet_directory_uri() . '/particles.js', array(), ZX3_VER, array('in_footer' => true, 'strategy' => 'defer'));
    }
}, 30); // after the parent's own wp_enqueue_scripts hook (priority 20)

/* ------------------------------------------------------------------ routing */

/** Request path → file in site/, for the pages this design renders. */
function zx3_routes() {
    return array(
        ''            => 'index.html',
        'shop'        => 'shop/index.html',
        'mix-match'   => 'mix-match/index.html',
        'lab-results' => 'lab-results/index.html',
        'verify'      => 'verify/index.html',
    );
}

/** The request path without the site's own sub-folder, no leading or trailing slash. */
function zx3_path() {
    $path = trim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH), '/');
    $home = trim((string) parse_url(home_url('/'), PHP_URL_PATH), '/');
    if ($home !== '' && strpos($path . '/', $home . '/') === 0) $path = trim(substr($path, strlen($home)), '/');
    return rawurldecode($path);
}

/** Absolute path of the built page for this request, or '' to let the parent theme render it. */
function zx3_file() {
    static $file = null;
    if ($file !== null) return $file;
    $file = '';
    if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || is_feed() || is_preview()) return $file;
    $m = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
    if ($m !== 'GET' && $m !== 'HEAD') return $file;
    if (isset($_GET['wc-ajax']) || isset($_GET['add-to-cart']) || isset($_GET['p']) || isset($_GET['page_id'])) return $file;
    $path = zx3_path();
    $routes = zx3_routes();
    if (isset($routes[$path])) $rel = $routes[$path];
    elseif (preg_match('#^product/([a-z0-9-]+)$#', $path, $mm)) $rel = 'product/' . $mm[1] . '/index.html';
    else return $file;
    $abs = ZX3_DIR . '/' . $rel;
    if (is_file($abs)) $file = $abs;
    return $file;
}

/* ------------------------------------------------------------------ every other customer page in the v3 frame */

/** WordPress pages whose own template is shown inside the v3 frame (nav, cart, footer, case). Their content,
 *  forms and SEO stay WordPress's; zx3-shell.php puts the template's <main> into the built page-shell page.
 *  Kept for the filter's sake: since 3.9.0 every WordPress page uses the frame. */
function zx3_shell_slugs() {
    return (array) apply_filters('zx3_shell_slugs', array('about', 'quality-standards', 'research-notes', 'contact', 'faq',
        'shipping-handling', 'returns-refunds', 'order-status', 'track', 'terms-of-service', 'privacy-policy', 'research-use-policy'));
}
/**
 * How the parent theme's template is framed for this request:
 *  'doc' company, help and policy pages, and "page not found": the frame's own page styles (.zx3-doc)
 *  'app' cart, checkout (incl. order received / pay), My Account (every endpoint, login, sign-up, password reset)
 *        and the partner pages: the frame plus the parent's form styles scoped to .zx3-app (zx3-app.css)
 *  ''    not framed (the built pages in site/, admin, feeds, AJAX)
 */
function zx3_shell_kind() {
    static $k = null;
    if ($k !== null) return $k;
    $k = '';
    if (is_admin() || wp_doing_ajax() || is_feed() || is_embed() || zx3_file()) return $k;
    if (!is_file(ZX3_DIR . '/page-shell/index.html')) return $k;
    if (function_exists('is_account_page') && (is_account_page() || is_cart() || is_checkout())) return $k = zx3_app_on() ? 'app' : '';
    if (is_page()) {
        $id = get_queried_object_id();
        $tpl = (string) get_page_template_slug($id);
        if (in_array($tpl, array('page-partner.php', 'page-partner-dashboard.php'), true)) return $k = zx3_app_on() ? 'app' : '';
        return $k = 'doc';
    }
    // a product WooCommerce has but the build doesn't yet (added after the last release): the parent's product page, framed
    if (is_singular('product')) return $k = zx3_app_on() ? 'app' : '';
    if (is_404()) return $k = 'doc';
    return $k;
}
function zx3_shell_page() { return zx3_shell_kind() !== ''; }
add_filter('template_include', function ($tpl) {
    if (zx3_file() || !zx3_shell_page()) return $tpl;
    $GLOBALS['zx3_shell_tpl'] = $tpl;
    if (!defined('LITESPEED_NO_OPTM')) define('LITESPEED_NO_OPTM', true);
    if (!defined('LITESPEED_NO_LAZY')) define('LITESPEED_NO_LAZY', true);
    return get_stylesheet_directory() . '/zx3-shell.php';
}, 100);
/* the frame brings its own look: drop the parent's and WordPress's CSS. Framed WooCommerce and partner pages get
   the parent's form styles scoped to their wrapper instead. Scripts stay (forms, checkout, payment, password meter). */
add_action('wp_enqueue_scripts', function () {
    $k = zx3_shell_kind();
    if (!$k) return;
    foreach (array('zx-style', 'zx-switzer', 'zx-account', 'woocommerce-general', 'wc-blocks-style', 'wp-block-library', 'global-styles', 'classic-theme-styles') as $h) wp_dequeue_style($h);
    if ($k === 'doc') { wp_dequeue_style('woocommerce-layout'); wp_dequeue_style('woocommerce-smallscreen'); }
    if ($k === 'app' && is_file(get_stylesheet_directory() . '/zx3-app.css')) {
        wp_enqueue_style('zx3-app', get_stylesheet_directory_uri() . '/zx3-app.css', array(), ZX3_VER . '.' . filemtime(get_stylesheet_directory() . '/zx3-app.css'));
    }
}, 100);

/* ------------------------------------------------------------------ product photos outside the built pages */

/** Product photos WooCommerce shows itself (cart, checkout, order pages, account, emails) come from the Media
 *  Library, which the parent theme points at its own older photo set (assets/img/{name}-r1.webp). Show the site's
 *  current vial artwork instead (site/i/<hash>/c5f/vials). Unmatched images are left as they are. */
function zx3_vial_src($url) {
    // the parent's photo set, or the vial artwork itself with a size WordPress appended (…/vials/bpc-157-10mg-300x300.webp)
    if (!is_string($url) || (strpos($url, '/themes/zythex/assets/img/') === false && strpos($url, '/c5f/vials/') === false)) return false;
    static $dir = null, $uri = '', $memo = array();
    if (isset($memo[$url])) return $memo[$url];
    if ($dir === null) {
        $d = glob(ZX3_DIR . '/i/*/c5f/vials', GLOB_ONLYDIR);
        $dir = $d ? $d[0] : '';
        if ($dir) $uri = get_stylesheet_directory_uri() . '/site/' . substr($dir, strlen(ZX3_DIR) + 1) . '/';
    }
    if (!$dir) return $memo[$url] = false;
    $base = basename(strtok($url, '?'), '.webp');
    $base = preg_replace('/-r\d+(-cut)?$/', '', $base);   // bpc-157-10mg-r1(-cut) -> bpc-157-10mg
    $base = preg_replace('/-(\d+x\d+|scaled|sm)$/', '', $base);   // sizes WordPress or the build appended
    // the parent's older file names for products that were renamed
    $base = strtr($base, array('glp3-rt-' => 'zl-r3-', 'glp-2-tr-' => 'zl-t2-', 'glp-1-sm-' => 'zl-s1-', 'tesamorelin-' => 'zl-tsm-',
        'cjc-1295-w-dac-' => 'cjc-dac-', 'cjc-1295-no-dac-ipamorelin-' => 'cjc-ipa-', 'igf-1lr3-' => 'igf-1-lr3-'));
    return $memo[$url] = is_file($dir . '/' . $base . '-sm.webp') ? $uri . $base . '-sm.webp' : false;
}
add_filter('wp_get_attachment_url', function ($url) { $v = zx3_vial_src($url); return $v ? $v : $url; }, 30);
add_filter('wp_get_attachment_image_src', function ($img) {
    // keep the size that was asked for (an email asks for 32 x 32): fit the 320 x 570 vial inside that box
    if (is_array($img) && ($v = zx3_vial_src($img[0]))) { $h = max(1, (int) max($img[1], $img[2])); $img[0] = $v; $img[1] = (int) round($h * 320 / 570); $img[2] = $h; }
    return $img;
}, 30);
add_filter('wp_calculate_image_srcset', function ($sources) {
    if (!is_array($sources)) return $sources;
    foreach ($sources as $w => $src) if ($v = zx3_vial_src($src['url'])) $sources[$w]['url'] = $v;
    return $sources;
}, 30);

/* ------------------------------------------------------------------ retired and duplicate URLs */

/* The host's temporary address (….hostarmada.net) serves this same store: send every visitor and crawler to the
   real domain, so there is one public copy. Admin, AJAX, REST and cron requests are left alone. */
add_action('init', function () {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST) || (defined('WP_CLI') && WP_CLI)) return;
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower((string) $_SERVER['HTTP_HOST']) : '';
    $home = strtolower((string) parse_url(home_url('/'), PHP_URL_HOST));
    if ($host === '' || $home === '' || $host === $home || $host === 'www.' . $home || substr($host, -15) !== '.hostarmada.net') return;
    $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
    wp_redirect('https://' . $home . $uri, 301); // the target host differs, so wp_safe_redirect would refuse it
    exit;
}, 1);

/** Old, duplicate and guessable URLs → their page on the current site (301). Runs before WordPress's own
 *  /login → wp-login.php guess, so customers never land on the bare WordPress screens. */
add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax() || is_feed()) return;
    $go = '';
    $path = zx3_path();
    $alias = array(
        'login' => 'my-account', 'signin' => 'my-account', 'sign-in' => 'my-account', 'account' => 'my-account',
        'register' => 'my-account/?tab=register', 'signup' => 'my-account/?tab=register', 'sign-up' => 'my-account/?tab=register',
        'track' => 'order-status', 'tracking' => 'order-status', 'track-order' => 'order-status',
        'products' => 'shop', 'store' => 'shop', 'home' => '', 'blog' => '', 'sample-page' => '', 'hello-world' => '',
        'partner-dashboard-2' => 'partner-dashboard', 'partners' => 'partner-program', 'affiliate' => 'partner-program', 'affiliates' => 'partner-program',
        'privacy' => 'privacy-policy', 'terms' => 'terms-of-service', 'refunds' => 'returns-refunds', 'shipping' => 'shipping-handling',
    );
    if (isset($alias[$path])) $go = home_url('/' . $alias[$path] . ($alias[$path] === '' || strpos($alias[$path], '?') !== false ? '' : '/'));
    elseif (preg_match('#^shop/page/\d+$#', $path)) $go = home_url('/shop/');
    elseif (is_tax(array('product_cat', 'product_tag'))) $go = home_url('/shop/');
    elseif (is_singular('post') || is_category() || is_tag() || is_author() || is_date() || is_attachment()) $go = home_url('/');
    if ($go) { wp_safe_redirect($go, 301); exit; }
}, 0);
/* Sitemap (All in One SEO): leave out archives that only redirect to /shop/ or the home page now. */
add_filter('aioseo_sitemap_indexes', function ($indexes) {
    if (!is_array($indexes)) return $indexes;
    return array_values(array_filter($indexes, function ($i) {
        $loc = is_array($i) && isset($i['loc']) ? (string) $i['loc'] : '';
        return !preg_match('#/(category|post_tag|product_cat|product_tag)-sitemap#', $loc);
    }));
});

/* WordPress's own sign-up and password screens → the site's (wp-login.php itself stays for the team's admin sign-in) */
add_action('login_init', function () {
    $a = isset($_REQUEST['action']) ? (string) $_REQUEST['action'] : '';
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !function_exists('wc_get_page_permalink')) return;
    if ($a === 'register' || isset($_GET['registration'])) { wp_safe_redirect(add_query_arg('tab', 'register', wc_get_page_permalink('myaccount')), 301); exit; }
    if ($a === 'lostpassword' || $a === 'retrievepassword') { wp_safe_redirect(wc_lostpassword_url(), 301); exit; }
});

/* The site's own Privacy Policy (parent inc/pages.json) was never published: WordPress's draft privacy page held the
   slug. Publish it once, so the links in the footer, sign-up form and checkout work. */
add_action('init', function () {
    if (get_option('zx3_privacy_published')) return;
    update_option('zx3_privacy_published', 1, false);
    $p = get_page_by_path('privacy-policy', OBJECT, 'page');
    if ($p && $p->post_status === 'publish') return;
    $pages = json_decode((string) @file_get_contents(get_template_directory() . '/inc/pages.json'), true);
    if (empty($pages['privacy-policy']['content'])) return;
    $c = preg_replace_callback('/\{\{url:([a-z]+)\}\}/', function ($m) { return esc_url(zx_url($m[1])); }, $pages['privacy-policy']['content']);
    $post = array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => $pages['privacy-policy']['title'], 'post_name' => 'privacy-policy', 'post_content' => $c);
    $id = $p ? wp_update_post(array('ID' => $p->ID) + $post) : wp_insert_post($post);
    if ($id && !is_wp_error($id)) update_option('wp_page_for_privacy_policy', (int) $id);
}, 20);

/* Our extra pages (mix-match, verify) are not WordPress pages: keep WordPress from guessing a redirect for them. */
add_filter('redirect_canonical', function ($to) { return zx3_file() ? false : $to; }, 99);
add_filter('do_redirect_guess_404_permalink', function ($go) { return zx3_file() ? false : $go; }, 99);

/* Render: runs after template_redirect, so the parent's redirects and ?ref= tracking have already happened. */
add_filter('template_include', function ($tpl) {
    if (!zx3_file()) return $tpl;
    global $wp_query;
    if ($wp_query && $wp_query->is_404()) { $wp_query->is_404 = false; status_header(200); }
    // LiteSpeed Cache must not minify, combine, defer or lazy-load these pages: the built scripts and markup
    // are already optimised, and React needs them exactly as built (rewriting them breaks the page).
    // Page caching still applies.
    if (!defined('LITESPEED_NO_OPTM')) define('LITESPEED_NO_OPTM', true);
    if (!defined('LITESPEED_NO_LAZY')) define('LITESPEED_NO_LAZY', true);
    return get_stylesheet_directory() . '/zx3-page.php';
}, 99);

/* Titles for the pages WordPress doesn't know about. */
function zx3_title() {
    $t = array('mix-match' => 'Mix & Match', 'verify' => 'Researcher verification');
    $p = zx3_path();
    return isset($t[$p]) ? $t[$p] . ' · ' . get_bloginfo('name') : '';
}
add_filter('pre_get_document_title', function ($t) { $x = zx3_file() ? zx3_title() : ''; return $x ?: $t; }, 99);
add_filter('aioseo_title', function ($t) { $x = zx3_file() ? zx3_title() : ''; return $x ?: $t; }, 99);
add_filter('wp_robots', function ($r) { if (zx3_file() && zx3_path() === 'verify') $r['noindex'] = true; return $r; }, 99);

/* On our pages, drop the parent's and WooCommerce's front-end CSS and the parent's site script (its header,
   gate, menu and cart drawer markup isn't on these pages). Plugin scripts stay. */
add_action('wp_enqueue_scripts', function () {
    if (!zx3_file()) return;
    foreach (array('zx-style', 'zx-switzer', 'zx-account', 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'wc-blocks-style', 'wp-block-library', 'global-styles', 'classic-theme-styles') as $h) wp_dequeue_style($h);
    wp_dequeue_script('zx-js');
}, 100);

/* ------------------------------------------------------------------ data for the page */

/** Products and variations with their WooCommerce ids, so the design's cart adds the right items. */
function zx3_products() {
    $out = get_transient('zx3_products');
    if (is_array($out)) return $out;
    $out = array();
    if (!function_exists('wc_get_products')) return $out;
    foreach (wc_get_products(array('status' => 'publish', 'limit' => -1)) as $p) {
        $slug = $p->get_slug();
        if ($p->is_type('variable')) {
            foreach ($p->get_children() as $vid) {
                $v = wc_get_product($vid);
                if (!$v || $v->get_status() !== 'publish') continue;
                $size = '';
                foreach ($v->get_variation_attributes() as $val) { if ($val !== '') { $size = $val; break; } }
                $out[] = array('slug' => $slug, 'size' => (string) $size, 'id' => (int) $vid, 'price' => (float) $v->get_price(), 'stock' => $v->is_in_stock());
            }
        } else {
            $out[] = array('slug' => $slug, 'size' => (string) $p->get_attribute('Size'), 'id' => (int) $p->get_id(), 'price' => (float) $p->get_price(), 'stock' => $p->is_in_stock());
        }
    }
    set_transient('zx3_products', $out, 10 * MINUTE_IN_SECONDS);
    return $out;
}
foreach (array('woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_update_product_variation', 'woocommerce_product_set_stock_status', 'woocommerce_variation_set_stock_status') as $h) {
    add_action($h, function () { delete_transient('zx3_products'); });
}

function zx3_data() {
    return array(
        'products'    => zx3_products(),
        'cartUrl'     => function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/'),
        'checkoutUrl' => function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : home_url('/checkout/'),
        'storeApi'    => rest_url('wc/store/v1'),
        'nonce'       => '', // fetched fresh from the Store API (pages may be cached)
        'ajax'        => admin_url('admin-ajax.php'),
        'freeShipMin' => function_exists('zx_free_ship_min') ? (float) zx_free_ship_min() : 0,
        // Launch Case: the reward table the server draws from (parent inc/case.php, assets/case-rewards.json).
        // Shown as the odds; the server draws, saves and (when redemption is on) issues the reward.
        'caseRewards' => function_exists('zx_case_rewards') ? array_map(function ($r) {
            return array('id' => $r['id'], 'rarity' => $r['rarity'], 'reward' => $r['reward'], 'weight' => (int) $r['weight'], 'webp' => $r['webp']);
        }, zx_case_rewards()) : array(),
    );
}

/* ------------------------------------------------------------------ the built page, split for wp_head/wp_footer */

/** Parts of a built page: <html> attributes, head contents, <body> attributes, body contents. */
function zx3_parts($file) {
    $html = (string) file_get_contents($file);
    $p = array('html' => '', 'head' => '', 'body_attr' => '', 'body' => '');
    if (preg_match('#<html([^>]*)>#i', $html, $m)) $p['html'] = $m[1];
    if (preg_match('#<head[^>]*>(.*?)</head>#is', $html, $m)) $p['head'] = $m[1];
    if (preg_match('#<body([^>]*)>(.*)</body>#is', $html, $m)) { $p['body_attr'] = $m[1]; $p['body'] = $m[2]; }
    // WordPress (and the SEO plugin) print the title, description and robots tags
    $p['head'] = preg_replace(array('#<title>.*?</title>#is', '#<meta[^>]+name="(description|robots)"[^>]*>#i', '#<meta charset="[^"]*"\s*/?>#i'), '', $p['head']);
    // second line of defence if the LITESPEED_NO_OPTM constant is ignored: mark every built script as off-limits
    foreach (array('head', 'body') as $k) $p[$k] = preg_replace('#<script(?![^>]*data-no-optimize)#i', '<script data-no-optimize="1" data-no-defer="1" data-no-minify="1"', $p[$k]);
    return $p;
}

/** Output of a WordPress hook with the whitespace between tags removed (see zx3-page.php). */
function zx3_tight($hook) {
    ob_start();
    call_user_func($hook);
    return trim(preg_replace('#>\s+<#', '><', (string) ob_get_clean()));
}
