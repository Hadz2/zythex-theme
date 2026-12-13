<?php
/**
 * Mix & Match: 15% off a set of three different compounds added together from the Mix & Match tray.
 * - The tray adds each vial with the same set id (Store API param `zx_mm`, stored as cart item data `zx_mm`).
 * - A set counts when it has 3 lines of 3 different products, none from Lab Essentials. One unit per line.
 * - Not combined with other offers: while the launch BOGO runs, the cart takes whichever saves more
 *   (15% on the set + BOGO on the rest, or BOGO on everything). Codes can't be added on top of a set.
 * - Outside the sale, multi-vial savings skip set lines.
 * Change the rate with the zx_mm_rate filter, excluded categories with zx_mm_excluded_cats.
 */
if (!defined('ABSPATH')) exit;

function zx_mm_rate() { return (float) apply_filters('zx_mm_rate', 0.15); }

/** Only the Mix & Match tray may tag items, and only with a short id. */
function zx_mm_clean_id($v) { $v = is_string($v) ? strtolower($v) : ''; return preg_match('/^[a-z0-9]{6,24}$/', $v) ? $v : ''; }

add_filter('woocommerce_store_api_add_to_cart_data', function ($data, $request) {
    $id = zx_mm_clean_id($request->get_param('zx_mm'));
    if ($id) { $data['cart_item_data']['zx_mm'] = $id; $data['quantity'] = 1; }
    return $data;
}, 10, 2);

function zx_mm_eligible($product) {
    $pid = $product->is_type('variation') ? $product->get_parent_id() : $product->get_id();
    $ex = apply_filters('zx_mm_excluded_cats', array('lab-essentials', 'lab-supplies'));
    $slugs = apply_filters('zx_mm_excluded_slugs', array('zythex-h2o'));
    return !has_term($ex, 'product_cat', $pid) && !in_array(get_post_field('post_name', $pid), $slugs, true);
}

/** Valid sets in the cart: set id => array of cart item keys (exactly 3, different products, eligible). */
function zx_mm_sets($cart) {
    $g = array();
    foreach ($cart->get_cart() as $k => $it) {
        if (empty($it['zx_mm']) || !empty($it['zx_gift'])) continue;
        $g[$it['zx_mm']][$k] = $it;
    }
    $ok = array();
    foreach ($g as $sid => $items) {
        if (count($items) !== 3) continue;
        $pids = array(); $good = true;
        foreach ($items as $it) { $pids[] = (int) $it['product_id']; if (!zx_mm_eligible($it['data'])) $good = false; }
        if ($good && count(array_unique($pids)) === 3) $ok[$sid] = array_keys($items);
    }
    return $ok;
}

/** Prices of the set units (one per set line) and of every other paid unit, highest first. */
function zx_mm_split($cart) {
    $in = array(); $keys = array();
    foreach (zx_mm_sets($cart) as $ks) foreach ($ks as $k) $keys[$k] = true;
    $set = array(); $rest = array();
    foreach ($cart->get_cart() as $k => $it) {
        if (!empty($it['zx_gift'])) continue;
        $p = (float) $it['data']->get_price(); $q = (int) $it['quantity'];
        if (isset($keys[$k])) { $set[] = $p; $q--; }
        for ($i = 0; $i < $q; $i++) $rest[] = $p;
    }
    rsort($set); rsort($rest);
    return array($set, $rest);
}
function zx_mm_bogo_off($u) { rsort($u); $o = 0; for ($i = 1; $i < count($u); $i += 2) $o += $u[$i]; return $o; }

/** Does the Mix & Match discount apply to this cart (i.e. does it save more than the alternative)? */
function zx_mm_applies($cart = null) {
    $cart = $cart ?: (function_exists('WC') ? WC()->cart : null);
    if (!$cart) return false;
    list($set, $rest) = zx_mm_split($cart);
    if (!$set) return false;
    if (!function_exists('zx_launch_active') || !zx_launch_active()) return true;
    $mm = array_sum($set) * zx_mm_rate() + zx_mm_bogo_off($rest);
    return $mm > zx_mm_bogo_off(array_merge($set, $rest)) + 0.004;
}
/** The Mix & Match saving in dollars (0 when it doesn't apply). */
function zx_mm_off($cart = null) {
    $cart = $cart ?: WC()->cart;
    if (!zx_mm_applies($cart)) return 0;
    list($set) = zx_mm_split($cart);
    return round(array_sum($set) * zx_mm_rate(), 2);
}

add_action('woocommerce_cart_calculate_fees', function ($cart) {
    if (is_admin() && !defined('DOING_AJAX')) return;
    $off = zx_mm_off($cart);
    if ($off > 0) $cart->add_fee('Mix & Match (' . round(zx_mm_rate() * 100) . '% off set)', -$off, false);
}, 14);

/* codes don't stack on a set */
add_filter('woocommerce_coupon_is_valid', function ($ok, $coupon) {
    if ($ok && WC()->cart && zx_mm_applies(WC()->cart)) throw new Exception('Codes can’t be combined with the Mix & Match discount.');
    return $ok;
}, 19, 2);

/* show the set on cart lines and orders */
add_filter('woocommerce_get_item_data', function ($data, $it) {
    if (!empty($it['zx_mm'])) $data[] = array('key' => 'Mix & Match', 'value' => 'Set of 3');
    return $data;
}, 10, 2);
add_action('woocommerce_checkout_create_order_line_item', function ($item, $key, $vals) {
    if (!empty($vals['zx_mm'])) $item->add_meta_data('Mix & Match set', $vals['zx_mm'], true);
}, 10, 3);
/* a set line stays one unit */
add_filter('woocommerce_store_api_product_quantity_maximum', function ($limit, $product, $item = null) {
    return (is_array($item) && !empty($item['zx_mm'])) ? 1 : $limit;
}, 10, 3);
