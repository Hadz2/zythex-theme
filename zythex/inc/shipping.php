<?php
/**
 * Shipping helpers.
 * - When an order qualifies for free shipping, hide the paid flat rate so customers don't see both.
 * - zx_free_ship_min(): the free-shipping minimum set in WooCommerce, for text on the site.
 */
if (!defined('ABSPATH')) exit;

add_filter('woocommerce_package_rates', function ($rates) {
    $free = false;
    foreach ($rates as $r) if ($r->get_method_id() === 'free_shipping') { $free = true; break; }
    if (!$free) return $rates;
    foreach ($rates as $id => $r) if ($r->get_method_id() === 'flat_rate') unset($rates[$id]);
    return $rates;
}, 100);

/** Smallest "minimum order amount" on an enabled Free shipping method, or 0 if none. */
function zx_free_ship_min() {
    $min = get_transient('zx_free_ship_min');
    if ($min !== false) return (float) $min;
    $min = 0;
    if (class_exists('WC_Shipping_Zones')) {
        $zones = WC_Shipping_Zones::get_zones();
        $zones[] = array('shipping_methods' => (new WC_Shipping_Zone(0))->get_shipping_methods());
        foreach ($zones as $z) foreach ($z['shipping_methods'] as $m) {
            if ($m->id !== 'free_shipping' || $m->enabled !== 'yes') continue;
            $a = (float) $m->get_option('min_amount');
            if ($a > 0 && ($min === 0 || $a < $min)) $min = $a;
        }
    }
    set_transient('zx_free_ship_min', $min, HOUR_IN_SECONDS);
    return (float) $min;
}
add_action('woocommerce_update_options_shipping', function () { delete_transient('zx_free_ship_min'); });
add_action('woocommerce_shipping_zone_method_status_toggled', function () { delete_transient('zx_free_ship_min'); });
add_action('woocommerce_shipping_zone_method_added', function () { delete_transient('zx_free_ship_min'); });
add_action('update_option', function ($o) { if (strpos($o, 'woocommerce_free_shipping_') === 0) delete_transient('zx_free_ship_min'); });

/** "Free shipping on orders $120+" (falls back to $120 if WooCommerce has no minimum set). */
function zx_free_ship_text() {
    $m = zx_free_ship_min();
    if ($m <= 0) $m = 120;
    return 'Free shipping on orders $' . (floor($m) == $m ? number_format($m, 0) : number_format($m, 2)) . '+';
}

/* Checkout refresh: WooCommerce swaps only the order table, but our review template wraps it in a box with its
   own heading, so the box ended up nested inside itself ("Your Order" twice). Swap the whole box instead. */
add_filter('woocommerce_update_order_review_fragments', function ($f) {
    if (isset($f['.woocommerce-checkout-review-order-table']) && strpos($f['.woocommerce-checkout-review-order-table'], 'class="zxo"') !== false) {
        $f['#order_review .zxo'] = $f['.woocommerce-checkout-review-order-table'];
        unset($f['.woocommerce-checkout-review-order-table']);
    }
    return $f;
});

/* LukeW: "remove optional fields". Apartment/suite is hidden behind a link until someone needs it. */
add_action('wp_footer', function () {
    if (!function_exists('is_checkout') || !is_checkout() || is_wc_endpoint_url()) return; ?>
<script>(function(){function tuck(id){var r=document.getElementById(id);if(!r||r.dataset.open)return;var i=r.querySelector('input');if(!i)return;if(i.value){r.dataset.open=1;return}var b=document.getElementById(id+'_zxa');if(!b){b=document.createElement('button');b.type='button';b.id=id+'_zxa';b.className='zx-a2';b.textContent='+ Add apartment, suite or unit';b.onclick=function(){r.dataset.open=1;r.style.removeProperty('display');b.remove();i.focus()}}r.style.setProperty('display','none','important');if(b.nextSibling!==r)r.parentNode.insertBefore(b,r);}
function run(){tuck('billing_address_2_field');tuck('shipping_address_2_field')}
function later(){setTimeout(run,0);setTimeout(run,300)}run();later();window.addEventListener('load',later);if(window.jQuery)jQuery(document.body).on('updated_checkout country_to_state_changed init_checkout',later);})();</script>
<?php }, 40);
