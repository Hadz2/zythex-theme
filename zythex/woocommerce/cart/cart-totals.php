<?php
/** Zythex order summary. */
defined('ABSPATH') || exit;
?>
<div class="cart_totals <?php echo (WC()->customer->has_calculated_shipping()) ? 'calculated_shipping' : ''; ?>">
 <?php do_action('woocommerce_before_cart_totals'); ?>
 <h2>Order Summary</h2>
 <table cellspacing="0" class="shop_table shop_table_responsive zsum">
  <tr class="cart-subtotal"><th>Subtotal</th><td><?php wc_cart_totals_subtotal_html(); ?></td></tr>
  <?php foreach (WC()->cart->get_coupons() as $code => $coupon) : ?>
   <tr class="cart-discount coupon-<?php echo esc_attr(sanitize_title($code)); ?>"><th><?php wc_cart_totals_coupon_label($coupon); ?></th><td><?php wc_cart_totals_coupon_html($coupon); ?></td></tr>
  <?php endforeach; ?>
  <?php foreach (WC()->cart->get_fees() as $fee) : ?>
   <tr class="fee<?php echo $fee->total < 0 ? ' save' : ''; ?>"><th><?php echo esc_html($fee->name); ?></th><td><?php wc_cart_totals_fee_html($fee); ?></td></tr>
  <?php endforeach; ?>
  <?php if (WC()->cart->needs_shipping() && WC()->cart->show_shipping()) : ?>
   <?php do_action('woocommerce_cart_totals_before_shipping'); wc_cart_totals_shipping_html(); do_action('woocommerce_cart_totals_after_shipping'); ?>
  <?php elseif (WC()->cart->needs_shipping() && 'yes' === get_option('woocommerce_enable_shipping_calc')) : ?>
   <tr class="shipping"><th>Shipping</th><td><?php woocommerce_shipping_calculator(); ?></td></tr>
  <?php endif; ?>
  <?php if (wc_tax_enabled() && !WC()->cart->display_prices_including_tax()) :
    if ('itemized' === get_option('woocommerce_tax_total_display')) { foreach (WC()->cart->get_tax_totals() as $code => $tax) : ?>
   <tr class="tax-rate tax-rate-<?php echo esc_attr(sanitize_title($code)); ?>"><th><?php echo esc_html($tax->label); ?></th><td><?php echo wp_kses_post($tax->formatted_amount); ?></td></tr>
  <?php endforeach; } else { ?>
   <tr class="tax-total"><th><?php echo esc_html(WC()->countries->tax_or_vat()); ?></th><td><?php wc_cart_totals_taxes_total_html(); ?></td></tr>
  <?php } endif; ?>
  <?php do_action('woocommerce_cart_totals_before_order_total'); ?>
  <tr class="order-total"><th>Total</th><td><?php wc_cart_totals_order_total_html(); ?></td></tr>
  <?php do_action('woocommerce_cart_totals_after_order_total'); ?>
 </table>
 <div class="wc-proceed-to-checkout"><?php do_action('woocommerce_proceed_to_checkout'); ?></div>
<?php if (apply_filters('zx_show_card_logos', false)) : /* card logos stay hidden until a card processor approves the store */ ?>
<?php $zx_pay = apply_filters('zx_payment_methods', array('visa', 'mastercard', 'amex', 'discover', 'applepay')); ?>
 <div class="zpay"><span class="zpl">Accepted payment methods</span><div class="zpm">
 <?php foreach ($zx_pay as $m) { $names = array('visa' => 'Visa', 'mastercard' => 'Mastercard', 'amex' => 'American Express', 'discover' => 'Discover', 'applepay' => 'Apple Pay');
  if (isset($names[$m])) echo '<img src="' . esc_url(get_template_directory_uri() . '/assets/img/pay/' . $m . '.svg') . '" alt="' . esc_attr($names[$m]) . '" width="54" height="34" loading="lazy">'; } ?>
 </div></div>
<?php endif; ?>
 <ul class="ztrust"><li><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6M10 3v6L4.5 18.5A2 2 0 0 0 6.2 21.5h11.6a2 2 0 0 0 1.7-3L14 9V3"/></svg><span>Lab reports</span></li><li><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.6 2.2c-.8.4-1.1 1-1.1 1.8M12 17h.01"/></svg><span>Support</span></li></ul>
 <p class="zruo">For laboratory research use only. Not for human or veterinary use.</p>
 <?php do_action('woocommerce_after_cart_totals'); ?>
</div>
