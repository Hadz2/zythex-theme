<?php
/**
 * Shipping restrictions by US state (compliance: block shipping to states where a product may not be sold).
 * The list lives in the option zx_blocked_states (two-letter codes), edited at WooCommerce > Shipping States.
 * Blocked states are removed from the checkout state lists, refused by checkout validation as a backstop,
 * and listed on the Shipping & Handling page. Empty list = nothing blocked (the page then says so).
 */
if (!defined('ABSPATH')) exit;

function zx_blocked_states() {
    $v = get_option('zx_blocked_states', array());
    return is_array($v) ? array_values(array_intersect($v, array_keys(zx_us_states()))) : array();
}
function zx_us_states() {
    static $s = null;
    if ($s === null) { remove_filter('woocommerce_states', 'zx_states_filter', 20); $s = function_exists('WC') ? (WC()->countries->get_states('US') ?: array()) : array(); add_filter('woocommerce_states', 'zx_states_filter', 20); }
    return $s;
}

// remove blocked states from the shopper-facing lists (admin keeps the full list so old orders still read correctly)
function zx_states_filter($states) {
    if (is_admin() && !wp_doing_ajax()) return $states;
    $b = zx_blocked_states();
    if ($b && isset($states['US']) && is_array($states['US'])) foreach ($b as $code) unset($states['US'][$code]);
    return $states;
}
add_filter('woocommerce_states', 'zx_states_filter', 20);

// backstop: refuse an order addressed to a blocked state, however it was submitted
add_action('woocommerce_after_checkout_validation', function ($data, $errors) {
    $b = zx_blocked_states();
    if (!$b) return;
    $ship = !empty($data['ship_to_different_address']) ? 'shipping' : 'billing';
    $country = $data[$ship . '_country'] ?? '';
    $state = strtoupper((string) ($data[$ship . '_state'] ?? ''));
    if ($country === 'US' && in_array($state, $b, true)) {
        $errors->add('zx_state', __('We’re sorry, we can’t ship to this state. Please see our Shipping & Handling page for the states we don’t ship to.', 'zythex'));
    }
}, 10, 2);
// Store API (block checkout) backstop
add_action('woocommerce_store_api_checkout_update_order_from_request', function ($order) {
    $b = zx_blocked_states();
    if (!$b) return;
    $state = strtoupper((string) ($order->get_shipping_state() ?: $order->get_billing_state()));
    $country = $order->get_shipping_country() ?: $order->get_billing_country();
    if ($country === 'US' && in_array($state, $b, true)) {
        throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException('zx_state', 'We’re sorry, we can’t ship to this state.', 400);
    }
});

// checkout accepts United States addresses only (billing and shipping), whatever the WooCommerce settings say
add_filter('woocommerce_countries_allowed_countries', 'zx_us_only');
add_filter('woocommerce_countries_shipping_countries', 'zx_us_only');
function zx_us_only($c) { return isset($c['US']) ? array('US' => $c['US']) : array('US' => 'United States (US)'); }
add_action('woocommerce_after_checkout_validation', function ($data, $errors) {
    $ship = !empty($data['ship_to_different_address']) ? 'shipping' : 'billing';
    if (($data[$ship . '_country'] ?? 'US') !== 'US') $errors->add('zx_country', __('We ship to addresses in the United States only.', 'zythex'));
}, 10, 2);

// the Shipping & Handling page states the restriction
add_filter('the_content', function ($c) {
    if (!is_page('shipping-handling')) return $c;
    $b = zx_blocked_states(); $all = zx_us_states();
    $names = array_map(function ($k) use ($all) { return $all[$k] ?? $k; }, $b);
    $body = $b
        ? 'We do not ship to the following states: <b>' . esc_html(implode(', ', $names)) . '</b>. Orders addressed to these states cannot be placed at checkout.'
        : 'We ship to addresses in the United States only. If a state restricts the sale of any product we list, that state is listed here and removed from checkout.';
    $countries = 'Australia, Brazil, Canada, Denmark, Germany, Hong Kong, India, Japan, Mexico, New Zealand, Norway, Pakistan, the Philippines, Singapore, South Korea, Switzerland, the United Arab Emirates, the United Kingdom and Uruguay';
    return $c . '<h2 id="state-restrictions">Shipping Restrictions by State</h2><p>' . $body . '</p>'
        . '<h2 id="country-restrictions">International Shipping</h2><p>We do not ship internationally. Orders can only be placed for delivery to an address in the United States. This includes countries that restrict or prohibit the import of research peptides, such as ' . esc_html($countries) . '. Do not order for re-export to any country where these products are restricted.</p>';
}, 30);

// admin: WooCommerce > Shipping States
add_action('admin_menu', function () {
    add_submenu_page('woocommerce', 'Shipping States', 'Shipping States', 'manage_woocommerce', 'zx-states', 'zx_states_page');
}, 60);
function zx_states_page() {
    if (!current_user_can('manage_woocommerce')) return;
    if (isset($_POST['zx_states_nonce']) && wp_verify_nonce($_POST['zx_states_nonce'], 'zx_states')) {
        $in = array_map('sanitize_text_field', (array) ($_POST['zx_states'] ?? array()));
        update_option('zx_blocked_states', array_values(array_intersect($in, array_keys(zx_us_states()))), false);
        if (function_exists('litespeed_purge_all')) litespeed_purge_all(); else do_action('litespeed_purge_all');
        echo '<div class="notice notice-success"><p>Saved.</p></div>';
    }
    $b = zx_blocked_states();
    echo '<div class="wrap"><h1>Shipping States</h1><p>Tick the states you do not ship to. They are removed from checkout and listed on the Shipping &amp; Handling page.</p><form method="post">';
    wp_nonce_field('zx_states', 'zx_states_nonce');
    echo '<div style="columns:4;max-width:900px">';
    foreach (zx_us_states() as $k => $n) printf('<label style="display:block;margin:3px 0"><input type="checkbox" name="zx_states[]" value="%s" %s> %s</label>', esc_attr($k), checked(in_array($k, $b, true), true, false), esc_html($n));
    echo '</div>'; submit_button('Save'); echo '</form></div>';
}
