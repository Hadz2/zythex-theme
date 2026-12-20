<?php
/**
 * Spend tiers with free gifts.
 * - $100+: a free Zythex H2O is added to the cart.
 * - Free shipping at the WooCommerce Free Shipping minimum (shown in the bar only when one is set).
 * - $200+: a free GHK-Cu 50mg is added to the cart.
 * Gifts are added and removed automatically as the paid subtotal changes, priced at $0, quantity 1.
 * Change amounts or products with the zx_gift_tiers filter.
 */
if (!defined('ABSPATH')) exit;

/** Find a product (or the matching variation) by slug, preferring a variation whose attributes contain $size. */
function zx_gift_find($slugs, $search, $size = '') {
    $p = null;
    foreach ((array) $slugs as $s) { $o = get_page_by_path($s, OBJECT, 'product'); if ($o) { $p = wc_get_product($o->ID); break; } }
    if (!$p && $search) {
        $ids = wc_get_products(array('s' => $search, 'limit' => 1, 'return' => 'ids', 'status' => 'publish'));
        if ($ids) $p = wc_get_product($ids[0]);
    }
    if (!$p) return null;
    if ($p->is_type('variable')) {
        $pick = null;
        foreach ($p->get_children() as $vid) {
            $v = wc_get_product($vid);
            if (!$v || !$v->is_in_stock()) continue;
            $att = strtolower(implode(' ', $v->get_attributes()));
            if ($size === '' || strpos(str_replace(' ', '', $att), strtolower($size)) !== false) { $pick = $v; break; }
        }
        return $pick;
    }
    return $p->is_in_stock() ? $p : null;
}

/** The tiers: key => [min, label, product or null]. Cached per request. */
function zx_gift_tiers() {
    static $t = null;
    if ($t !== null) return $t;
    $h2o = function_exists('zx_upsell_product') ? zx_upsell_product() : null;
    $ghk = zx_gift_find(array('ghk-cu', 'ghk-cu-50mg', 'zythex-ghk-cu'), 'GHK', '50');
    $ship = function_exists('zx_free_ship_min') ? (float) apply_filters('zx_ship_bar_min', zx_free_ship_min()) : 0;
    $t = array(
        'h2o'  => array('min' => 100, 'label' => 'Free Zythex H2O', 'product' => $h2o),
        'ship' => array('min' => $ship, 'label' => 'Free Shipping', 'product' => null),
        'ghk'  => array('min' => 200, 'label' => 'Free GHK-Cu 50mg', 'product' => $ghk),
    );
    $t = apply_filters('zx_gift_tiers', $t);
    foreach ($t as $k => $v) if (empty($v['min']) || ($k !== 'ship' && empty($v['product']))) unset($t[$k]);
    uasort($t, function ($a, $b) { return $a['min'] <=> $b['min']; });
    return $t;
}

/** Subtotal of the paid items only (gifts left out), before codes and prizes. */
function zx_paid_subtotal($cart = null) {
    $cart = $cart ?: WC()->cart;
    $s = 0;
    foreach ($cart->get_cart() as $it) {
        if (!empty($it['zx_gift'])) continue;
        $s += (float) $it['data']->get_price() * (int) $it['quantity'];
    }
    if (function_exists('zx_launch_active') && zx_launch_active()) { // tiers count what is actually paid after BOGO
        $u = zx_launch_units($cart); for ($i = 1; $i < count($u); $i += 2) $s -= $u[$i];
    }
    if (function_exists('zx_mm_off')) $s -= zx_mm_off($cart); // and after the Mix & Match discount
    return $s;
}

/** Add or remove gift lines so the cart matches the tiers reached. */
function zx_sync_gifts($cart) {
    static $busy = false;
    if ($busy || (is_admin() && !defined('DOING_AJAX'))) return;
    $busy = true;
    $sub = zx_paid_subtotal($cart);
    $tiers = zx_gift_tiers();
    $have = array();
    foreach ($cart->get_cart() as $key => $it) {
        if (empty($it['zx_gift'])) continue;
        $g = $it['zx_gift'];
        if (!isset($tiers[$g]) || $sub < $tiers[$g]['min'] || isset($have[$g]) || $cart->is_empty()) { $cart->remove_cart_item($key); continue; }
        $have[$g] = $key;
        if ((int) $it['quantity'] !== 1) $cart->set_quantity($key, 1, false);
    }
    if ($sub > 0) foreach ($tiers as $k => $t) {
        if (empty($t['product']) || $sub < $t['min'] || isset($have[$k])) continue;
        $p = $t['product'];
        if ($p->is_type('variation')) $cart->add_to_cart($p->get_parent_id(), 1, $p->get_id(), $p->get_variation_attributes(), array('zx_gift' => $k));
        else $cart->add_to_cart($p->get_id(), 1, 0, array(), array('zx_gift' => $k));
    }
    $busy = false;
}
add_action('woocommerce_before_calculate_totals', 'zx_sync_gifts', 5);

/** Gifts cost nothing. */
add_action('woocommerce_before_calculate_totals', function ($cart) {
    foreach ($cart->get_cart() as $it) if (!empty($it['zx_gift'])) $it['data']->set_price(0);
}, 30);

/** Gift lines never merge with a paid line of the same product. */
add_filter('woocommerce_add_cart_item_data', function ($d) { if (!empty($d['zx_gift'])) $d['unique_key'] = 'gift-' . $d['zx_gift']; return $d; }, 10, 1);

/** Show "Free Gift" on the cart, checkout and order. */
add_filter('woocommerce_get_item_data', function ($data, $it) {
    if (!empty($it['zx_gift'])) $data[] = array('key' => 'Free Gift', 'value' => zx_gift_note($it['zx_gift']));
    return $data;
}, 10, 2);
add_filter('woocommerce_cart_item_price', function ($h, $it) { return !empty($it['zx_gift']) ? '<span class="zxfree">Free</span>' : $h; }, 10, 2);
add_filter('woocommerce_cart_item_subtotal', function ($h, $it) { return !empty($it['zx_gift']) ? '<span class="zxfree">Free</span>' : $h; }, 10, 2);
add_filter('woocommerce_cart_item_quantity', function ($h, $key, $it) { return !empty($it['zx_gift']) ? '1' : $h; }, 10, 3);
add_action('woocommerce_checkout_create_order_line_item', function ($item, $key, $vals) {
    if (!empty($vals['zx_gift'])) $item->add_meta_data('Free Gift', zx_gift_note($vals['zx_gift']), true);
}, 10, 3);

function zx_gift_note($k) {
    $t = zx_gift_tiers();
    return isset($t[$k]) ? 'Orders $' . number_format_i18n($t[$k]['min']) . '+' : 'Spend reward';
}

/** The tier bar for the cart drawer and cart page. */
function zx_gift_bar_html($cart = null) {
    $cart = $cart ?: WC()->cart;
    $tiers = zx_gift_tiers();
    if (!$tiers) return '';
    $sub = zx_paid_subtotal($cart);
    $top = (float) end($tiers)['min'];
    $next = null;
    foreach ($tiers as $t) if ($sub < $t['min']) { $next = $t; break; }
    $pct = max(3, min(100, round($sub / $top * 100, 1)));
    $o = '<div class="zgb' . ($next ? '' : ' done') . '"><p class="zgb-t">';
    $o .= $next ? 'Add <b>' . wp_kses_post(wc_price($next['min'] - $sub)) . '</b> more for <b>' . esc_html($next['label']) . '</b>' : '<b>Every gift unlocked</b>';
    $o .= '</p><div class="zgb-tr"><i style="width:' . $pct . '%"></i>';
    foreach ($tiers as $t) {
        $at = round($t['min'] / $top * 100, 1);
        $o .= '<span class="zgb-m' . ($sub >= $t['min'] ? ' on' : '') . '" style="left:' . $at . '%"><em>$' . number_format_i18n($t['min']) . '</em></span>';
    }
    $o .= '</div><ul class="zgb-l">';
    foreach ($tiers as $t) $o .= '<li class="' . ($sub >= $t['min'] ? 'on' : '') . '"><b>' . esc_html($t['label']) . '</b><small>$' . number_format_i18n($t['min']) . '+</small></li>';
    return $o . '</ul></div>';
}

/** A note for wheel prizes that need more in the cart before they apply. */
function zx_prize_note_html($cart = null) {
    $cart = $cart ?: WC()->cart;
    $units = 0;
    foreach ($cart->get_cart() as $it) if (empty($it['zx_gift'])) $units += (int) $it['quantity'];
    foreach ($cart->get_applied_coupons() as $code) {
        $co = new WC_Coupon($code);
        $ty = $co->get_meta('_zx_prize');
        if (!$ty) continue;
        $map = array('bogo' => array('Buy 1 Get 1 Free', 2), 'b1g2' => array('Buy 1 Get 2 Free', 3), 'gift' => array('Mystery Gift', 1), 'ship' => array('Free Shipping', 0), 'pct' => array('Your Discount', 0), 'amt' => array('Your Discount', 0));
        if (!isset($map[$ty])) continue;
        list($n, $need) = $map[$ty];
        $left = max(0, $need - $units);
        $msg = $left ? 'Add ' . $left . ' more ' . ($left > 1 ? 'vials' : 'vial') . ' to claim it. The cheapest ' . ($ty === 'b1g2' ? 'two are' : 'one is') . ' free.' : 'Applied to this order.';
        return '<div class="zpn' . ($left ? '' : ' on') . '"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12v9H4v-9M2 7h20v5H2zM12 21V7M12 7H7.5a2.5 2.5 0 1 1 0-5C11 2 12 7 12 7zM12 7h4.5a2.5 2.5 0 1 0 0-5C13 2 12 7 12 7z"/></svg><span><b>Your Prize: ' . esc_html($n) . '</b> ' . esc_html($msg) . '</span></div>';
    }
    return '';
}

/** Cart page: the bar above the table. */
add_action('woocommerce_before_cart', function () { if (WC()->cart && !WC()->cart->is_empty()) echo zx_gift_bar_html() . zx_prize_note_html(); }, 5);
