<?php
/**
 * Zythex Labs theme functions.
 * Research use only storefront. No dosing, no human-use claims anywhere in this theme.
 */
if (!defined('ABSPATH')) exit;

define('ZX_VER', '2.04.' . max((int) @filemtime(__FILE__), (int) @filemtime(__DIR__ . '/assets/js/zythex.js'), (int) @filemtime(__DIR__ . '/style.css'), (int) @filemtime(__DIR__ . '/assets/css/account.css'), (int) @filemtime(__DIR__ . '/assets/js/account.js')));
// Suffix of product photo files (bpc-157-10mg-r1.webp). Bump it (-r2, -r3...) whenever the product images are regenerated, so caches fetch new files.
define('ZX_PIMG', '-r1');
define('ZX_IMG', get_template_directory_uri() . '/assets/img/');

/* To show the "New lot alerts" email box on the home page, paste a form shortcode here,
   for example a WPForms shortcode:  define('ZX_ALERT_FORM_SHORTCODE', '[wpforms id="123"]'); */
// define('ZX_ALERT_FORM_SHORTCODE', '');

require_once get_template_directory() . '/inc/catalog.php';
require_once get_template_directory() . '/inc/leads.php';
require_once get_template_directory() . '/inc/case.php';
require_once get_template_directory() . '/inc/affiliates.php';
require_once get_template_directory() . '/inc/pages2.php';
require_once get_template_directory() . '/inc/explore.php';
require_once get_template_directory() . '/inc/email.php';
require_once get_template_directory() . '/inc/email-preview.php';
require_once get_template_directory() . '/inc/account.php';
require_once get_template_directory() . '/inc/verify.php';
require_once get_template_directory() . '/inc/rewards.php';
require_once get_template_directory() . '/inc/codelogin.php';
require_once get_template_directory() . '/inc/states.php';
require_once get_template_directory() . '/inc/holiday.php';
require_once get_template_directory() . '/inc/gifts.php';
require_once get_template_directory() . '/inc/hero.php';
require_once get_template_directory() . '/inc/launch.php';
require_once get_template_directory() . '/inc/mixmatch.php';
require_once get_template_directory() . '/inc/zelle.php';
require_once get_template_directory() . '/inc/shipping.php';
require_once get_template_directory() . '/inc/tracking.php';
require_once get_template_directory() . '/inc/security.php';
require_once get_template_directory() . '/inc/green-images.php';

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', array('search-form', 'comment-form', 'gallery', 'caption', 'style', 'script'));
    add_theme_support('woocommerce');
});

add_action('wp_enqueue_scripts', function () {
    // fonts are self-hosted (assets/fonts) and declared in style.css
    // Switzer from Fontshare's official web CDN (swap to self-hosted files in assets/fonts once the official zip is added); Geist Mono is self-hosted
    wp_enqueue_style('zx-switzer', 'https://api.fontshare.com/v2/css?f[]=switzer@400,500,600&display=swap', array(), null);
    wp_enqueue_style('zx-style', get_stylesheet_uri(), array('zx-switzer'), ZX_VER);
    wp_enqueue_script('zx-js', get_template_directory_uri() . '/assets/js/zythex.js', array(), ZX_VER, true);
    wp_localize_script('zx-js', 'ZX', array(
        'ajax' => admin_url('admin-ajax.php'),
        'cart' => zx_url('cart'),
        'vial' => get_template_directory_uri() . '/assets/img/menu-vial-2.webp?v=' . ZX_VER,
        'lab'  => zx_url('lab'),
        'reports' => array_map(function ($r) {
            return array('id' => $r['id'], 'p' => $r['product'], 'size' => $r['size'], 'lot' => $r['lot'], 'date' => $r['released'], 'pu' => $r['purity'], 'url' => zx_report_url($r['id']));
        }, zx_reports()),
    ));
    // accounts + partner dashboard
    if ((function_exists('is_account_page') && is_account_page()) || is_page(array('partner-program', 'partner-dashboard'))) {
        wp_enqueue_style('zx-account', get_template_directory_uri() . '/assets/css/account.css', array('zx-style'), ZX_VER);
        wp_enqueue_script('zx-account', get_template_directory_uri() . '/assets/js/account.js', array(), ZX_VER, true);
        wp_dequeue_script('wc-password-strength-meter'); // our own meter; WooCommerce's can block the button
    }
    // we style WooCommerce ourselves
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('classic-theme-styles');
    wp_dequeue_style('global-styles');
}, 20);

add_filter('woocommerce_enqueue_styles', function ($s) {
    unset($s['woocommerce-general']);
    return $s;
});

/* ---------- URLs ---------- */
function zx_url($key) {
    switch ($key) {
        case 'home': return home_url('/');
        case 'shop': return function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
        case 'cart': return function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/');
        case 'account': return function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/my-account/');
        case 'lab': return home_url('/lab-results/');
        case 'partner': return home_url('/partner-program/');
        case 'track': return home_url('/order-status/');
        case 'partner-dash': return home_url('/partner-dashboard/');
    }
    $map = array('about' => 'about', 'quality' => 'quality-standards', 'faq' => 'faq', 'contact' => 'contact',
        'shipping' => 'shipping-handling', 'returns' => 'returns-refunds', 'research' => 'research-notes',
        'terms' => 'terms-of-service', 'privacy' => 'privacy-policy', 'ruo' => 'research-use-policy');
    return home_url('/' . (isset($map[$key]) ? $map[$key] : $key) . '/');
}

function zx_cart_count() {
    if (!function_exists('WC')) return 0;
    if (null === WC()->cart && function_exists('wc_load_cart')) wc_load_cart();
    return WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
}

/* cart count that page caches cannot freeze */
function zx_ajax_count() {
    nocache_headers();
    wp_send_json(array('ok' => true, 'count' => (int) zx_cart_count()));
}
add_action('wp_ajax_zx_count', 'zx_ajax_count');
add_action('wp_ajax_nopriv_zx_count', 'zx_ajax_count');

/* ---------- Add to cart from the catalog cards ---------- */
function zx_ajax_add() {
    if (!function_exists('WC')) wp_send_json(array('ok' => false));
    if (null === WC()->cart) wc_load_cart();
    $pid = isset($_POST['pid']) ? absint($_POST['pid']) : 0;
    $vid = isset($_POST['vid']) ? absint($_POST['vid']) : 0;
    $attrs = array();
    if ($vid && isset($_POST['attrs'])) {
        $raw = json_decode(wp_unslash($_POST['attrs']), true);
        if (is_array($raw)) foreach ($raw as $k => $v) {
            if (strpos($k, 'attribute_') === 0) $attrs[sanitize_title($k)] = sanitize_text_field($v);
        }
    }
    $qty = isset($_POST['qty']) ? max(1, min(99, absint($_POST['qty']))) : 1;
    $key = $pid ? WC()->cart->add_to_cart($pid, $qty, $vid, $attrs) : false;
    wp_send_json(array('ok' => (bool) $key, 'count' => WC()->cart->get_cart_contents_count(), 'cart' => $key ? zx_side_cart_data() : null)); // drawer fills without a second request
}
add_action('wp_ajax_zx_add', 'zx_ajax_add');
add_action('wp_ajax_nopriv_zx_add', 'zx_ajax_add');

add_filter('woocommerce_add_to_cart_fragments', function ($f) {
    $f['span.zx-count'] = '<span class="bc zx-count">' . (int) zx_cart_count() . '</span>';
    return $f;
});

/* ---------- Multi-vial savings: 5% for 2 of a size, 10% for 3 or more (paused during the launch sale) ---------- */
add_action('woocommerce_cart_calculate_fees', function ($cart) {
    if ((is_admin() && !defined('DOING_AJAX')) || (function_exists('zx_launch_active') && zx_launch_active())) return;
    $off = 0; $mm = function_exists('zx_mm_applies') && zx_mm_applies($cart);
    foreach ($cart->get_cart() as $item) {
        if ($mm && !empty($item['zx_mm'])) continue; // Mix & Match set lines have their own discount
        $q = (int) $item['quantity'];
        $pct = $q >= 3 ? 0.10 : ($q >= 2 ? 0.05 : 0);
        if ($pct) $off += $item['line_subtotal'] * $pct;
    }
    if ($off > 0) $cart->add_fee('Multi-vial savings', -round($off, 2), false);
});

/* ---------- Research-use confirmation at checkout (required; the box lives in the checkout template) ---------- */
add_action('woocommerce_checkout_process', function () {
    if (empty($_POST['zx_ruo'])) wc_add_notice('Please confirm you are 21 or older and that this order is for laboratory research use only.', 'error');
});
add_action('woocommerce_checkout_create_order', function ($order) {
    if (!empty($_POST['zx_ruo'])) $order->update_meta_data('_zx_ruo_confirmed', current_time('mysql'));
});

/* ---------- Product page tweaks ---------- */
add_filter('woocommerce_product_tabs', function ($tabs) { unset($tabs['reviews'], $tabs['additional_information']); return $tabs; });
add_filter('woocommerce_product_description_heading', '__return_false');
add_action('woocommerce_single_product_summary', function () {
    echo '<p class="zx-ruo-note"><b>For laboratory research use only.</b> Not for human or veterinary use. Not a drug, food, supplement or cosmetic.</p>';
}, 35);
add_filter('woocommerce_cart_item_name', function ($n) { return $n; });

/* ---------- First-time setup when the theme is activated ---------- */
add_action('after_switch_theme', 'zx_setup');
function zx_setup() {
    if (get_option('zx_setup_done')) return;
    $file = get_template_directory() . '/inc/pages.json';
    $pages = file_exists($file) ? json_decode(file_get_contents($file), true) : array();
    $keys = array('about','quality','faq','contact','shipping','returns','research','terms','privacy','ruo','lab');
    foreach ($pages as $slug => $p) {
        if (get_page_by_path($slug)) continue;
        $c = $p['content'];
        $c = preg_replace_callback('/\{\{url:([a-z]+)\}\}/', function ($m) { return esc_url(zx_url($m[1])); }, $c);
        $id = wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => $p['title'],
            'post_name' => $slug, 'post_content' => $c));
        if ($id && !empty($p['template'])) update_post_meta($id, '_wp_page_template', $p['template']);
    }
    // Home page = front-page.php (static front page not needed). Make sure the posts page isn't used.
    update_option('show_on_front', 'posts');
    update_option('blogdescription', 'Research-grade compounds for laboratory research use only.');
    // WooCommerce: classic cart and checkout (works with every payment plugin), accounts required
    if (function_exists('wc_get_page_id')) {
        foreach (array('cart' => '[woocommerce_cart]', 'checkout' => '[woocommerce_checkout]') as $pg => $sc) {
            $id = wc_get_page_id($pg);
            if ($id > 0) wp_update_post(array('ID' => $id, 'post_content' => $sc));
        }
        update_option('woocommerce_currency', 'USD');
        update_option('woocommerce_enable_guest_checkout', 'no');
        update_option('woocommerce_enable_signup_and_login_from_checkout', 'yes');
        update_option('woocommerce_enable_myaccount_registration', 'yes');
        update_option('woocommerce_enable_reviews', 'no');
    }
    flush_rewrite_rules();
    update_option('zx_setup_done', 1);
}

/* ---------- Product page helpers ---------- */
/** Use a transparent "-cut" version of a product photo for the multi-vial pictures when the theme has one. */
function zx_cut_img($url) {
    $base = basename(parse_url($url, PHP_URL_PATH));
    if (substr($base, -5) !== '.webp') return '';
    $cut = substr($base, 0, -5) . '-cut.webp';   // bpc-157-10mg-r1.webp -> bpc-157-10mg-r1-cut.webp
    return file_exists(get_template_directory() . '/assets/img/' . $cut) ? get_template_directory_uri() . '/assets/img/' . $cut . '?v=' . ZX_VER : '';
}
/* ---------- Real lab reports (assets/reports.json) ---------- */
function zx_reports() {
    static $r = null;
    if ($r === null) { $r = json_decode((string) @file_get_contents(get_template_directory() . '/assets/reports.json'), true); if (!is_array($r)) $r = array();
        foreach ($r as &$x) if (empty($x['purity']) && !empty($x['tests'])) foreach ($x['tests'] as $t) if (stripos($t[0], 'purity') === 0 && preg_match('/(\d{2,3}(?:\.\d+)?)\s*%/', $t[2], $m)) { $x['purity'] = $m[1] . '%'; break; }
        unset($x); }
    return $r;
}
function zx_report_by_sku($sku) {
    if ($sku) foreach (zx_reports() as $r) if (isset($r['sku']) && $r['sku'] === $sku) return $r;
    return null;
}
/** True when a product's posted lot went through the full 8-test panel. Only 8x is called out; other lots speak through their own report. */
function zx_is_8x($r) { return $r && !empty($r['layers']) && preg_match('/^\s*8\s+of\s+8/', $r['layers']); }
function zx_product_8x($p) {
    if (!$p) return false;
    $skus = array($p->get_sku());
    if ($p->is_type('variable')) foreach ($p->get_children() as $c) { $v = wc_get_product($c); if ($v) $skus[] = $v->get_sku(); }
    foreach ($skus as $k) { $r = zx_report_by_sku($k); if ($r) return zx_is_8x($r); }
    return false;
}
function zx_8x_badge() { return '<span class="z8x"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>8x Tested</span>'; }
function zx_report_url($id) { return 'https://axiomanalyticslab.com/coa/' . rawurlencode($id); }
/** One report: summary, test table, links, and the lab's own embedded view (loaded only when opened). */
function zx_report_card($r) {
    $u = zx_report_url($r['id']);
    $pdf = 'https://axiomanalyticslab.com/api/coa/' . rawurlencode($r['id']) . '/pdf';
    $emb = 'https://axiomanalyticslab.com/embed/coa/' . rawurlencode($r['id']);
    ob_start(); ?>
<div class="rep">
 <p class="rh"><b><?php echo esc_html($r['id']); ?></b><span><?php echo esc_html($r['product']); ?> &middot; Lot <?php echo esc_html($r['lot']); ?><?php echo !empty($r['released']) ? ' &middot; Released ' . esc_html($r['released']) : ''; ?></span></p>
 <?php if (!empty($r['note'])) : ?><p class="rn" style="margin:0 0 12px"><b>Note:</b> <?php echo esc_html($r['note']); ?></p><?php endif; ?>
 <?php if (!empty($r['overall'])) : ?><p class="rp"><b>PASS &mdash; <?php echo esc_html($r['overall']); ?></b><span><?php echo esc_html($r['layers']); ?> layers complete</span></p><?php endif; ?>
 <?php if (!empty($r['tests'])) : ?><div class="rt"><table><thead><tr><th>Test</th><th>Result</th><th></th></tr></thead><tbody>
 <?php foreach ($r['tests'] as $t) : $pu = stripos($t[0], 'purity') === 0; ?><tr><td><?php echo esc_html($t[0]); ?><small><?php echo esc_html($t[1]); ?></small></td><td<?php echo $pu ? ' data-zxc' : ''; ?>><?php echo esc_html($t[2]); ?></td><td class="ok<?php echo $pu ? ' zxc-ok' : ''; ?>"><?php echo esc_html($t[3]); ?></td></tr><?php endforeach; ?>
 </tbody></table></div><?php endif; ?>
 <?php if (!empty($r['peaks'])) : ?><h4>Purity peaks &middot; RP-HPLC 214 nm</h4><div class="rt"><table><thead><tr><th>Peak</th><th>Retention time (min)</th><th>Area %</th></tr></thead><tbody>
 <?php foreach ($r['peaks'] as $k) : ?><tr><td><?php echo esc_html($k[0]); ?></td><td><?php echo esc_html($k[1]); ?></td><td><?php echo esc_html($k[2]); ?></td></tr><?php endforeach; ?>
 </tbody></table></div><?php endif; ?>
 <p class="rn">Testing by Axiom Analytics, which does not hold ISO/IEC 17025 accreditation. Results relate only to the item tested. A PASS means the reported result met the specification shown. It does not establish safety, efficacy, or suitability for human or animal use. Axiom confirmed Zythex Labs is a registered account; this does not confirm the product&rsquo;s origin or chain of custody.</p>
 <p class="rl"><a class="btn" target="_blank" rel="noopener" href="<?php echo esc_url($u); ?>">View full report on Axiom Analytics</a> <a class="btn ghost" target="_blank" rel="noopener" href="<?php echo esc_url($pdf); ?>">PDF</a></p>
 <details class="repemb"><summary>Show the report here</summary><iframe title="Certificate of analysis <?php echo esc_attr($r['id']); ?>" data-src="<?php echo esc_url($emb); ?>" loading="lazy"></iframe></details>
</div>
<?php return ob_get_clean(); }

/* ---------- Product photos: the theme's assets/img copy wins over the imported media-library copy ----------
   Replacing a file in assets/img (same file name) updates the live product photo after a theme upload. */
function zx_theme_photo($url) {
    if (!is_string($url) || $url === '') return $url;
    $b = basename(parse_url($url, PHP_URL_PATH));
    $b = preg_replace('/-\d+x\d+(?=\.webp$)/', '', $b);
    $b = preg_replace('/-\d+(?=\.webp$)/', '', $b);
    if (substr($b, -5) !== '.webp') return $url;
    return file_exists(get_template_directory() . '/assets/img/' . $b) ? get_template_directory_uri() . '/assets/img/' . $b : $url;
}
add_filter('wp_get_attachment_url', 'zx_theme_photo', 20);
add_filter('wp_get_attachment_image_src', function ($img) {
    if (is_array($img) && !empty($img[0])) { $n = zx_theme_photo($img[0]); if ($n !== $img[0]) { $img[0] = $n; $img[1] = 800; $img[2] = 800; } }
    return $img;
}, 20);
add_filter('wp_calculate_image_srcset', '__return_false');


/* Show the currency on every price (Stripe asks for it to be explicit). */
add_filter('woocommerce_price_format', function ($fmt) { return $fmt . '&nbsp;<span class="cur">USD</span>'; });

/* ---------- Side cart (slide-out drawer) ---------- */

/* v1.72 cart drawer upsell: Zythex H2O (filter zx_upsell_product_id to change) */
function zx_upsell_product() {
    $id = (int) apply_filters('zx_upsell_product_id', 0);
    if (!$id) {
        $id = (int) get_transient('zx_upsell_pid');
        if (!$id) {
            foreach (array('zythex-h2o', 'zythex-h2o-10ml', 'bacteriostatic-water', 'bac-water') as $slug) {
                $p = get_page_by_path($slug, OBJECT, 'product');
                if ($p) { $id = $p->ID; break; }
            }
            if (!$id) {
                $q = wc_get_products(array('limit' => 1, 's' => 'H2O', 'status' => 'publish', 'return' => 'ids'));
                if ($q) $id = (int) $q[0];
            }
            set_transient('zx_upsell_pid', $id ? $id : -1, HOUR_IN_SECONDS);
        }
    }
    if ($id < 1) return null;
    $p = wc_get_product($id);
    if (!$p || !$p->is_purchasable() || !$p->is_in_stock()) return null;
    if ($p->is_type('variable')) {
        foreach ($p->get_children() as $vid) { $v = wc_get_product($vid); if ($v && $v->is_purchasable() && $v->is_in_stock()) return $v; }
        return null;
    }
    return $p;
}
function zx_side_cart_data() {
    if (!function_exists('WC')) return array('count' => 0, 'html' => '');
    if (null === WC()->cart) wc_load_cart();
    $cart = WC()->cart;
    $cart->calculate_totals();
    ob_start();
    if ($cart->is_empty()) {
        echo '<div class="scx-empty"><p>Your cart is empty.</p><a class="btn big" href="' . esc_url(zx_url('shop')) . '">Browse Products</a></div>';
    } else {
        if (function_exists('zx_gift_bar_html')) echo zx_gift_bar_html($cart);
        echo '<ul class="scx-list">';
        foreach ($cart->get_cart() as $key => $item) {
            $p = $item['data'];
            if (!$p || !$p->exists()) continue;
            $parent = $item['variation_id'] ? wc_get_product($item['product_id']) : $p;
            $name = $parent ? $parent->get_name() : $p->get_name();
            $meta = wc_get_formatted_cart_item_data($item, true);
            $q = (int) $item['quantity'];
            if (!empty($item['zx_gift'])) {
                echo '<li class="scx-it scx-gift" data-key="' . esc_attr($key) . '"><span class="scx-im">' . $p->get_image('woocommerce_thumbnail') . '</span><div class="scx-tx"><span class="scx-nm">' . esc_html($name) . '</span><small>Free Gift &middot; ' . esc_html(zx_gift_note($item['zx_gift'])) . '</small><div class="scx-row"><span class="scq1">Qty 1</span><span class="scx-pr"><s>' . wp_kses_post(wc_price($p->get_regular_price())) . '</s> <b class="zxfree">Free</b></span></div></div></li>';
                continue;
            }
            echo '<li class="scx-it" data-key="' . esc_attr($key) . '">';
            echo '<a class="scx-im" href="' . esc_url($p->get_permalink($item)) . '">' . $p->get_image('woocommerce_thumbnail') . '</a>';
            echo '<div class="scx-tx"><a class="scx-nm" href="' . esc_url($p->get_permalink($item)) . '">' . esc_html($name) . '</a>';
            if ($meta) echo '<small>' . esc_html(trim(preg_replace('/(^|,\s*)[^:,]+:\s*/', '$1', wp_strip_all_tags($meta)))) . '</small>';
            echo '<div class="scx-row"><span class="scq"><button type="button" class="scx-minus" aria-label="Decrease quantity">&minus;</button><b>' . $q . '</b><button type="button" class="scx-plus" aria-label="Increase quantity">+</button></span>';
            echo '<span class="scx-pr">' . wp_kses_post($cart->get_product_subtotal($p, $q)) . '</span></div></div>';
            echo '<button type="button" class="scx-rm" aria-label="Remove item"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-12M9 7V4h6v3"/></svg></button></li>';
        }
        echo '</ul>';
        if (function_exists('zx_prize_note_html')) echo zx_prize_note_html($cart);
        $up = zx_upsell_product();
        if ($up) {
            $in = false; $uid = $up->get_id();
            foreach ($cart->get_cart() as $it) { if ((int) $it['product_id'] === $uid || (int) $it['variation_id'] === $uid || ($up->get_parent_id() && (int) $it['product_id'] === $up->get_parent_id())) { $in = true; break; } }
            if (!$in) {
                $pname = $up->get_parent_id() ? wc_get_product($up->get_parent_id())->get_name() : $up->get_name();
                echo '<div class="scx-up"><span class="scx-upi">' . $up->get_image('woocommerce_thumbnail') . '</span><span class="scx-upt"><b>' . esc_html($pname) . '</b><small>Add to this order</small></span><button type="button" class="scx-add" data-pid="' . esc_attr($uid) . '">+ ' . wp_kses_post(wc_price($up->get_price())) . '</button></div>';
            }
        }
    }
    $list = ob_get_clean();
    ob_start();
    if (!$cart->is_empty()) {
        echo '<p class="scx-24">Orders placed by 2 PM CT ship the same day, 7 days a week.</p>';
        echo '<div class="scx-tot"><div><span>Subtotal</span><b>' . wp_kses_post($cart->get_cart_subtotal()) . '</b></div>';
        foreach ($cart->get_fees() as $fee) {
            echo '<div class="scx-fee"><span>' . esc_html($fee->name) . '</span><b>' . wp_kses_post(wc_price($fee->total)) . '</b></div>';
        }
        foreach ($cart->get_coupons() as $code => $c) {
            echo '<div class="scx-fee"><span>Code ' . esc_html(strtoupper($code)) . '</span><b>-' . wp_kses_post(wc_price($cart->get_coupon_discount_amount($code, $cart->display_cart_ex_tax))) . '</b></div>';
        }
        echo '<div class="scx-gt"><span>Total</span><b>' . wp_kses_post($cart->get_total()) . '</b></div><p>Shipping is calculated at checkout.</p></div>';
        echo '<a class="scx-co" href="' . esc_url(wc_get_checkout_url()) . '"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span>Proceed to Checkout</span><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>';
        echo '<a class="scx-vc" href="' . esc_url(zx_url('cart')) . '">View Cart</a>';
        if (apply_filters('zx_show_card_logos', false)) echo '<div class="scx-pay" aria-label="Accepted payment methods"><span class="pv">VISA</span><span class="pa">AMEX</span><span class="pg"><svg viewBox="0 0 48 48" width="24" height="24" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.800 1.200 8 3l5.700-5.700C34 6.100 29.300 4 24 4 12.900 4 4 12.900 4 24s8.900 20 20 20 20-8.900 20-20c0-1.300-.1-2.600-.4-3.900z"/><path fill="#FF3D00" d="M6.300 14.700l6.600 4.800C14.700 15.100 19 12 24 12c3.100 0 5.800 1.200 8 3l5.700-5.700C34 6.100 29.300 4 24 4 16.300 4 9.700 8.300 6.300 14.700z"/><path fill="#BA9F7E" d="M24 44c5.200 0 9.900-2 13.400-5.200l-6.200-5.200C29.200 35.100 26.700 36 24 36c-5.200 0-9.600-3.300-11.300-7.900l-6.500 5C9.500 39.600 16.200 44 24 44z"/><path fill="#2B2724" d="M43.600 20.100H42V20H24v8h11.300c-.8 2.200-2.200 4.200-4.100 5.600l6.200 5.200C37 39.200 44 34 44 24c0-1.300-.1-2.600-.4-3.900z"/></svg><b>Pay</b></span></div>';
        echo '<p class="scx-rs"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6M10 3v6L4.5 19a1.5 1.5 0 0 0 1.3 2.2h12.4a1.5 1.5 0 0 0 1.3-2.2L14 9V3M7.5 15h9"/></svg><span>Exclusively for research purposes.</span></p>';
    }
    $foot = ob_get_clean();
    return array('count' => (int) $cart->get_cart_contents_count(), 'html' => $list, 'foot' => $foot);
}
function zx_ajax_cart() {
    nocache_headers();
    if (function_exists('WC') && null === WC()->cart) wc_load_cart();
    $act = isset($_POST['do']) ? sanitize_key($_POST['do']) : '';
    $key = isset($_POST['key']) ? sanitize_text_field(wp_unslash($_POST['key'])) : '';
    if ($act === 'add' && WC()->cart) {
        $pid = isset($_POST['pid']) ? absint($_POST['pid']) : 0;
        $up = zx_upsell_product();
        if ($up && $pid === $up->get_id()) {
            if ($up->get_parent_id()) WC()->cart->add_to_cart($up->get_parent_id(), 1, $up->get_id(), $up->get_variation_attributes());
            else WC()->cart->add_to_cart($up->get_id(), 1);
        }
    }
    if ($key && WC()->cart && isset(WC()->cart->get_cart()[$key])) {
        if ($act === 'remove') WC()->cart->remove_cart_item($key);
        elseif ($act === 'qty') {
            $q = isset($_POST['qty']) ? max(0, min(99, absint($_POST['qty']))) : 1;
            WC()->cart->set_quantity($key, $q, true);
        }
    }
    wp_send_json(zx_side_cart_data());
}
add_action('wp_ajax_zx_cart', 'zx_ajax_cart');
add_action('wp_ajax_nopriv_zx_cart', 'zx_ajax_cart');


/* ---------- Checkout: three-step layout (Information, Shipping, Payment) ---------- */
add_filter('woocommerce_enable_order_notes_field', '__return_false');
add_filter('woocommerce_order_button_text', function () { return 'Place Order'; });
add_filter('woocommerce_checkout_coupon_message', function () {
    return 'Have a coupon? <a href="#" class="showcoupon">Enter code</a>';
});
add_filter('woocommerce_checkout_fields', function ($f) {
    $b = &$f['billing'];
    unset($b['billing_company']);
    $pr = array('billing_email' => 5, 'billing_first_name' => 10, 'billing_last_name' => 20, 'billing_country' => 30,
        'billing_address_1' => 40, 'billing_address_2' => 50, 'billing_city' => 60, 'billing_state' => 70,
        'billing_postcode' => 80, 'billing_phone' => 90);
    foreach ($pr as $k => $v) if (isset($b[$k])) $b[$k]['priority'] = $v;
    $ph = array('billing_email' => 'Email address *', 'billing_first_name' => 'First name *', 'billing_last_name' => 'Last name *',
        'billing_city' => 'Town / City *', 'billing_postcode' => 'ZIP Code *', 'billing_phone' => 'Phone (optional)',
        'billing_address_2' => 'Apartment, suite, unit, etc. (optional)');
    foreach ($ph as $k => $v) if (isset($b[$k])) $b[$k]['placeholder'] = $v;
    if (isset($b['billing_phone'])) $b['billing_phone']['required'] = false;
    // LukeW mobile input: right keyboard, no auto-capitalised emails, numeric ZIP pad
    if (isset($b['billing_email'])) { $b['billing_email']['autocomplete'] = 'email'; $b['billing_email']['custom_attributes'] = array('autocapitalize' => 'off', 'autocorrect' => 'off', 'spellcheck' => 'false', 'inputmode' => 'email'); }
    foreach (array('billing_postcode', 'shipping_postcode') as $k) {
        $g = strpos($k, 'billing') === 0 ? 'billing' : 'shipping';
        if (isset($f[$g][$k])) $f[$g][$k]['custom_attributes'] = array('inputmode' => 'numeric', 'pattern' => '[0-9]*', 'maxlength' => '10');
    }
    unset($f['order']['order_comments']);
    return $f;
});
add_filter('woocommerce_form_field', function ($field, $key) {
    if (!is_checkout()) return $field;
    if ($key === 'billing_email') {
        return '<div class="zx-sec"><span class="zx-si"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 6.5l8.5 6.500 8.500-6.500"/></svg></span><div><h3>Contact Information</h3><p>We&rsquo;ll use this to send order updates.</p></div></div>' . $field;
    }
    if ($key === 'billing_first_name') {
        return '<div class="zx-sec zx-sec2"><span class="zx-si"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.500 20c1-4 4-5.500 7.500-5.500s6.500 1.500 7.500 5.500"/></svg></span><div><h3>Billing Details</h3></div></div>' . $field;
    }
    return $field;
}, 10, 2);
add_action('woocommerce_before_checkout_form', function () {
    echo '<ol class="zxs" id="zxs" aria-label="Checkout steps"><li class="on" data-s="1"><b>1</b><span>Information</span></li><i class="zxl"></i><li data-s="2"><b>2</b><span>Shipping</span></li><i class="zxl"></i><li data-s="3"><b>3</b><span>Payment</span></li></ol>';
}, 5);

/* particle intensity per page type (home / soft / faint) */
add_filter('body_class', function ($c) {
    $m = 'soft';
    if (is_front_page() || is_home()) $m = 'home';
    elseif ((function_exists('is_checkout') && is_checkout()) || (function_exists('is_account_page') && is_account_page())
        || is_page(array('contact', 'terms-of-service', 'privacy-policy', 'research-use-policy', 'track', 'order-status', 'returns-refunds', 'shipping-handling', 'partner-program', 'faq'))) $m = 'faint';
    $c[] = 'zx-fx-' . $m;
    return $c;
});

/* v1.71 favicon from the Zythex Z icon (only when no Site Icon is set in WordPress) */
add_action('wp_head', function () {
    if (function_exists('has_site_icon') && has_site_icon()) return;
    echo '<link rel="icon" type="image/png" href="' . esc_url(ZX_IMG . 'zx3-favicon.png') . '">' . "\n";
    echo '<link rel="apple-touch-icon" href="' . esc_url(ZX_IMG . 'zx3-icon.png') . '">' . "\n";
}, 2);

/* Preconnect to Fontshare so Switzer loads quickly */
add_action('wp_head', function () { echo '<link rel="preconnect" href="https://api.fontshare.com" crossorigin><link rel="preconnect" href="https://cdn.fontshare.com" crossorigin>' . "\n"; }, 0);
