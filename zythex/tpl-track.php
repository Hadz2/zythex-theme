<?php defined('ABSPATH') || exit;
$zx_found = function_exists('zx_trk_lookup') ? zx_trk_lookup() : null;
get_header(); ?>
<main><section class="doc zxpg"><div class="wrap">
 <?php zx_hero(array('pill' => 'Order Status', 'icon' => 'truck', 'title' => 'Track Your Order', 'sub' => $zx_found instanceof WC_Order ? '' : 'Enter your order number and the email you used at checkout to see live USPS tracking.', 'vials' => array('glp-2-tr-10mg', 'tesamorelin-10mg', 'bpc-157-10mg', 'zythex-h2o-10ml'))); ?>
 <?php if ($zx_found instanceof WC_Order) : ?>
  <?php echo zx_trk_card($zx_found); ?>
  <p class="zx-help"><a href="<?php echo esc_url(zx_url('track')); ?>">Track a different order</a> &middot; Questions? <a href="<?php echo esc_url(zx_url('contact')); ?>">Contact our team</a> with your order number.</p>
 <?php else : ?>
 <div class="zx-track">
  <?php if (is_string($zx_found)) : ?><ul class="woocommerce-error" role="alert"><li><?php echo esc_html($zx_found); ?></li></ul><?php endif; ?>
  <form method="post" class="woocommerce-form-track-order">
   <?php wp_nonce_field('zx_trk', 'zx_trk_nonce'); ?>
   <p><label for="zx_trk_order">Order number</label><input class="input-text" type="text" inputmode="numeric" id="zx_trk_order" name="zx_trk_order" placeholder="e.g. 1042" required value="<?php echo esc_attr(wp_unslash($_POST['zx_trk_order'] ?? '')); ?>"></p>
   <p><label for="zx_trk_email">Email</label><input class="input-text" type="email" id="zx_trk_email" name="zx_trk_email" placeholder="you@example.com" autocomplete="email" required value="<?php echo esc_attr(wp_unslash($_POST['zx_trk_email'] ?? '')); ?>"></p>
   <button type="submit" class="button">Track order</button>
  </form>
  <p class="zx-help">Your order number is in your confirmation email. Signed in? Your orders and tracking are also in <a href="<?php echo esc_url(zx_url('account')); ?>">My Account</a>.</p>
 </div>
 <?php endif; ?>
</div></section></main>
<?php get_footer(); ?>
