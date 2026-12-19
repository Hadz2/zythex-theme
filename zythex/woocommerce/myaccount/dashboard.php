<?php
/**
 * My Account dashboard (Zythex Labs).
 * Overrides woocommerce/templates/myaccount/dashboard.php
 *
 * @version 4.4.0
 */
defined('ABSPATH') || exit;

$u = wp_get_current_user();
$first = $u->first_name ? $u->first_name : $u->display_name;
$orders = wc_get_orders(array('customer' => $u->ID, 'limit' => 3, 'orderby' => 'date', 'order' => 'DESC'));
$n_orders = (int) wc_get_orders(array('customer' => $u->ID, 'limit' => 1, 'paginate' => true, 'return' => 'ids'))->total;
$aff = function_exists('zx_aff_by_user') ? zx_aff_by_user($u->ID) : null;
$rw = function_exists('zx_rw_visible') && zx_rw_visible($u->ID);
?>
<div class="zxm">
 <div class="zxm-hi">
  <span class="zxm-av" aria-hidden="true"><?php echo esc_html(strtoupper(mb_substr($first, 0, 1))); ?></span>
  <div><h2>Welcome Back, <?php echo esc_html($first); ?></h2><p>Your Personal Research Account.</p></div>
 </div>

 <?php if ($rw) zx_rw_card(zx_rw_balance($u->ID), wc_get_account_endpoint_url('rewards')); ?>

 <div class="zxm-tiles">
  <?php foreach (array(
    array(wc_get_account_endpoint_url('orders'), 'box', 'My Orders', $n_orders ? $n_orders . ' ' . ($n_orders === 1 ? 'Order' : 'Orders') . ' Placed' : 'None Yet'),
    $rw ? array(wc_get_account_endpoint_url('wallet'), 'cash', 'My Wallet', 'Points History') : array(zx_url('lab'), 'doc', 'Lab Results', 'Browse Batch COAs'),
    array(wc_get_account_endpoint_url('edit-address'), 'pin', 'Addresses', 'Shipping &amp; Billing'),
    array(wc_get_account_endpoint_url('edit-account'), 'user', 'Account Settings', 'Name, Email &amp; Password'),
  ) as $t) : ?>
  <a class="zxm-t" href="<?php echo esc_url($t[0]); ?>"><span class="zxm-i"><?php echo zx_aico($t[1], 22); ?></span><span class="zxm-tt"><b><?php echo esc_html($t[2]); ?></b><small><?php echo $t[3]; ?></small></span><span class="zxm-cv"><?php echo zx_aico('chev', 18); ?></span></a>
  <?php endforeach; ?>
 </div>

 <section>
  <div class="zxm-ch"><h3>Recent Orders</h3><?php if ($n_orders) : ?><a href="<?php echo esc_url(wc_get_account_endpoint_url('orders')); ?>">View All <?php echo zx_aico('arrow', 16); ?></a><?php endif; ?></div>
  <div class="zxm-card zxm-rc">
  <?php if ($orders) : ?>
   <ul class="zxm-ol">
   <?php foreach ($orders as $o) : $n = (int) $o->get_item_count(); ?>
    <li><a href="<?php echo esc_url($o->get_view_order_url()); ?>">
     <span class="zxm-oi"><?php echo zx_aico('box', 22); ?></span>
     <span class="zxm-on"><b>Order #<?php echo esc_html($o->get_order_number()); ?></b><small><?php echo esc_html(wc_format_datetime($o->get_date_created(), 'M j, Y')); ?> &middot; <?php echo $n . ' ' . ($n === 1 ? 'Item' : 'Items'); ?></small></span>
     <span class="zxm-or"><?php echo zx_order_pill($o->get_status()); ?><b><?php echo wp_kses_post($o->get_formatted_order_total()); ?></b></span>
     <span class="zxm-vo">View Order <?php echo zx_aico('arrow', 16); ?></span>
    </a></li>
   <?php endforeach; ?>
   </ul>
  <?php else : ?>
   <div class="zxm-empty"><p>No orders yet. When you place one, it shows up here with its status and tracking.</p><a class="btn" href="<?php echo esc_url(zx_url('shop')); ?>">Browse Products</a></div>
  <?php endif; ?>
  </div>
 </section>

 <section class="zxm-card zxm-aff">
  <?php if ($aff && $aff->status === 'approved') :
    global $wpdb; $earned = (float) $wpdb->get_var($wpdb->prepare('SELECT COALESCE(SUM(amount),0) FROM ' . zx_aff_t('commissions') . " WHERE aff_id=%d AND status<>'void'", $aff->id)); ?>
   <div class="zxm-ch"><h3><?php echo zx_aico('users', 24); ?>Partner Program</h3><span class="zpill zp-g">Active</span></div>
   <div class="zxm-affrow"><div><small>Total Earnings</small><b><?php echo wp_kses_post(wc_price($earned)); ?></b></div><div><small>Your Referral Code</small><span class="zxm-code"><code id="zxm-code"><?php echo esc_html($aff->code); ?></code><button type="button" data-zcopy="zxm-code" aria-label="Copy code"><?php echo zx_aico('copy', 18); ?></button></span></div></div>
   <a class="btn" href="<?php echo esc_url(zx_url('partner-dash')); ?>">Partner Dashboard <?php echo zx_aico('arrow', 18); ?></a>
  <?php elseif ($aff && $aff->status === 'pending') : ?>
   <div class="zxm-ch"><h3><?php echo zx_aico('users', 24); ?>Partner Program</h3><span class="zpill zp-w">Under Review</span></div>
   <p>Your application is in. We&rsquo;ll email you as soon as it&rsquo;s approved.</p>
  <?php elseif ($aff) : ?>
   <div class="zxm-ch"><h3><?php echo zx_aico('users', 24); ?>Partner Program</h3><span class="zpill zp-m"><?php echo esc_html(ucfirst($aff->status)); ?></span></div>
   <p>Questions about your partner account? <a href="<?php echo esc_url(zx_url('contact')); ?>">Contact us</a>.</p>
  <?php else : ?>
   <div class="zxm-ch"><h3><?php echo zx_aico('users', 24); ?>Earn 20% as a Partner</h3></div>
   <p>Share your own code. Your audience gets 10% off and you earn 20% on every eligible order, paid monthly.</p>
   <a class="btn" href="<?php echo esc_url(zx_url('partner')); ?>#aff-apply">Become a Partner <?php echo zx_aico('arrow', 18); ?></a>
  <?php endif; ?>
 </section>
</div>
<?php
do_action('woocommerce_account_dashboard');
