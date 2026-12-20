<?php
/**
 * Site Opening Sale.
 * - Runs between the dates in zx_launch_window (Central time). Outside them, nothing here does anything.
 * - BOGO: paid vials are paired from most to least expensive; the cheaper vial of each pair is free.
 * - Free Zythex H2O and GHK-Cu come from the spend tiers in inc/gifts.php.
 * - Codes (partner codes and wheel prizes) can't be combined with BOGO once the cart has 2+ vials.
 * - Multi-vial savings pause while the sale runs so discounts don't stack.
 */
if (!defined('ABSPATH')) exit;

function zx_launch_window() {
    return apply_filters('zx_launch_window', array('start' => '2026-12-11 00:00:00', 'end' => '2027-01-18 23:59:59'));
}
function zx_launch_end_ts() {
    $w = zx_launch_window();
    return (new DateTime($w['end'], new DateTimeZone('America/Chicago')))->getTimestamp();
}
function zx_launch_active() {
    if (!apply_filters('zx_launch_on', true)) return false;
    $w = zx_launch_window(); $tz = new DateTimeZone('America/Chicago');
    $now = time();
    return $now >= (new DateTime($w['start'], $tz))->getTimestamp() && $now <= zx_launch_end_ts();
}

/** Prices of every paid unit in the cart (free gifts left out). When a Mix & Match set saves more
 *  (inc/mixmatch.php), the set's vials are left out here, so BOGO only pairs the rest. */
function zx_launch_units($cart) {
    if (function_exists('zx_mm_applies') && zx_mm_applies($cart)) { list(, $rest) = zx_mm_split($cart); return $rest; }
    $u = array();
    foreach ($cart->get_cart() as $it) {
        if (!empty($it['zx_gift'])) continue;
        for ($i = 0; $i < (int) $it['quantity']; $i++) $u[] = (float) $it['data']->get_price();
    }
    rsort($u);
    return $u;
}

add_action('woocommerce_cart_calculate_fees', function ($cart) {
    if ((is_admin() && !defined('DOING_AJAX')) || !zx_launch_active()) return;
    $u = zx_launch_units($cart); $off = 0;
    for ($i = 1; $i < count($u); $i += 2) $off += $u[$i];
    if ($off > 0) $cart->add_fee('Launch BOGO', -round($off, 2), false);
}, 15);

add_filter('woocommerce_coupon_is_valid', function ($ok, $coupon) {
    if (!$ok || !zx_launch_active() || !WC()->cart) return $ok;
    if (count(zx_launch_units(WC()->cart)) >= 2) throw new Exception('Codes can’t be combined with the Launch BOGO. Your second vial is already free.');
    return $ok;
}, 20, 2);

/** Countdown text for the hero. */
function zx_launch_left() {
    $s = max(0, zx_launch_end_ts() - time());
    return array(floor($s / 86400), floor(($s % 86400) / 3600), floor(($s % 3600) / 60));
}

/** The launch hero: the approved artwork with our real vials, the whole image links to the shop. */
function zx_launch_hero() { ?>
<section class="lx2" aria-label="Site Opening Sale: Buy One, Get One Free, plus free GHK-Cu and Zythex H2O, through Jan 18">
 <a class="lx2-a" href="<?php echo esc_url(zx_url('shop')); ?>"><img src="<?php echo esc_url(ZX_IMG . 'launch-hero-2.webp?v=' . ZX_VER); ?>" alt="Site Opening Sale. BOGO: Buy One, Get One Free, plus free GHK-Cu and Zythex H2O for 2 weeks. Shop the Launch." width="1199" height="1194" fetchpriority="high"></a>
 <p class="lx-fine">Second vial free on every pair (cheaper vial free). Free Zythex H2O on orders $100+, free GHK-Cu 50mg on $200+. Codes can’t be combined. Ends Jan 18. For research use only.</p>
</section>
<?php }
