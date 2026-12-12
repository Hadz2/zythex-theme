<?php
/** Zythex cart. Keeps WooCommerce's form, nonce, coupon and remove behaviours. */
defined('ABSPATH') || exit;
do_action('woocommerce_before_cart');
$zx_n = 0; $zx_v = 0;
foreach (WC()->cart->get_cart() as $ci) { $zx_n++; $zx_v += (int) $ci['quantity']; }
$zx_save = 0;
foreach (WC()->cart->get_fees() as $fee) { if ($fee->total < 0) $zx_save += -$fee->total; }
?>
<div class="zcart">
<div class="zch"><span class="zico"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h3l2.2 11h10.6L20 7H6"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/></svg></span><div><h1>Your Cart</h1><p><?php echo (int) $zx_n; ?> item<?php echo $zx_n == 1 ? '' : 's'; ?> &bull; <?php echo (int) $zx_v; ?> vial<?php echo $zx_v == 1 ? '' : 's'; ?></p></div></div>
<form class="woocommerce-cart-form" action="<?php echo esc_url(wc_get_cart_url()); ?>" method="post">
<?php do_action('woocommerce_before_cart_table'); ?>
<div class="zlist">
<?php do_action('woocommerce_before_cart_contents'); ?>
<?php foreach (WC()->cart->get_cart() as $key => $item) :
    $p = apply_filters('woocommerce_cart_item_product', $item['data'], $item, $key);
    $pid = apply_filters('woocommerce_cart_item_product_id', $item['product_id'], $item, $key);
    if (!($p instanceof WC_Product) || !$p->exists() || $item['quantity'] <= 0 || !apply_filters('woocommerce_cart_item_visible', true, $item, $key)) continue;
    $link = apply_filters('woocommerce_cart_item_permalink', $p->is_visible() ? $p->get_permalink($item) : '', $item, $key);
    $name = $p->is_type('variation') ? wc_get_product($p->get_parent_id())->get_name() : $p->get_name();
    $size = '';
    if ($p->is_type('variation')) { $size = implode(' / ', array_filter(array_map('strval', array_values($p->get_variation_attributes())))); $size = str_replace('-', ' ', $size); }
    $thumb = apply_filters('woocommerce_cart_item_thumbnail', $p->get_image('woocommerce_thumbnail'), $item, $key);
    $each = wc_price(wc_get_price_to_display($p));
    ?>
    <div class="zci woocommerce-cart-form__cart-item cart_item">
      <div class="zth"><?php echo $link ? '<a href="' . esc_url($link) . '">' . $thumb . '</a>' : $thumb; // phpcs:ignore ?></div>
      <div class="zin">
        <div class="znm"><?php echo $link ? '<a href="' . esc_url($link) . '">' . esc_html($name) . '</a>' : esc_html($name); ?></div>
        <?php if ($size) : ?><span class="zchip"><?php echo esc_html($size); ?></span><?php endif; ?>
        <div class="zea"><?php echo wp_kses_post($each); ?> / vial</div>
        <?php do_action('woocommerce_after_cart_item_name', $item, $key); ?>
      </div>
      <?php echo apply_filters('woocommerce_cart_item_remove_link', sprintf('<a role="button" href="%s" class="remove" aria-label="%s" data-product_id="%s" data-product_sku="%s"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/></svg></a>', esc_url(wc_get_cart_remove_url($key)), esc_attr(sprintf(__('Remove %s from cart', 'woocommerce'), wp_strip_all_tags($name))), esc_attr($pid), esc_attr($p->get_sku())), $key); // phpcs:ignore ?>
      <div class="zbt">
        <div class="zqty">
          <button type="button" data-zq="down" aria-label="Decrease quantity">&minus;</button>
          <?php
          if ($p->is_sold_individually()) { $mn = 1; $mx = 1; } else { $mn = 0; $mx = $p->get_max_purchase_quantity(); }
          echo woocommerce_quantity_input(array('input_name' => "cart[{$key}][qty]", 'input_value' => $item['quantity'], 'max_value' => $mx, 'min_value' => $mn, 'product_name' => $name), $p, false); // phpcs:ignore
          ?>
          <button type="button" data-zq="up" aria-label="Increase quantity">+</button>
        </div>
        <div class="zsub"><?php echo apply_filters('woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal($p, $item['quantity']), $item, $key); // phpcs:ignore ?></div>
      </div>
    </div>
<?php endforeach; ?>
<?php do_action('woocommerce_cart_contents'); ?>
<?php do_action('woocommerce_after_cart_contents'); ?>
</div>
<?php if ($zx_save > 0) : ?>
<div class="zsave"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg><span>Multi-vial savings applied</span><b>&minus;<?php echo wp_kses_post(wc_price($zx_save)); ?></b></div>
<?php endif; ?>
<div class="zact">
<?php if (wc_coupons_enabled()) : ?>
 <div class="coupon"><label for="coupon_code" class="screen-reader-text"><?php esc_html_e('Coupon:', 'woocommerce'); ?></label><input type="text" name="coupon_code" class="input-text" id="coupon_code" value="" placeholder="Promo or partner code"><button type="submit" class="button" name="apply_coupon" value="<?php esc_attr_e('Apply coupon', 'woocommerce'); ?>">Apply</button><?php do_action('woocommerce_cart_coupon'); ?></div>
<?php endif; ?>
 <button type="submit" class="button zupd" name="update_cart" value="<?php esc_attr_e('Update cart', 'woocommerce'); ?>">Update cart</button>
 <?php do_action('woocommerce_cart_actions'); ?>
 <?php wp_nonce_field('woocommerce-cart', 'woocommerce-cart-nonce'); ?>
</div>
<?php do_action('woocommerce_after_cart_table'); ?>
</form>
<?php do_action('woocommerce_before_cart_collaterals'); ?>
<div class="cart-collaterals"><?php do_action('woocommerce_cart_collaterals'); ?></div>
</div>
<?php do_action('woocommerce_after_cart'); ?>
