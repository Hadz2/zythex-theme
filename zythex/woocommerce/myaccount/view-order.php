<?php
/**
 * View order: back link, order number, date and status, then tracking and details (via woocommerce_view_order).
 *
 * @version 3.0.0
 */
defined('ABSPATH') || exit;
$notes = $order->get_customer_order_notes();
$st = $order->get_status(); ?>
<div class="zxvo">
<a class="zxvo-back" href="<?php echo esc_url(wc_get_account_endpoint_url('orders')); ?>"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>My Orders</a>
<div class="zxvo-h">
	<div><h1>Order #<?php echo esc_html($order->get_order_number()); ?></h1><p>Placed on <?php echo esc_html(wc_format_datetime($order->get_date_created())); ?></p></div>
	<span class="zxst zxst-<?php echo esc_attr($st); ?>"><?php echo zx_aico('box', 15); ?><?php echo esc_html(wc_get_order_status_name($st)); ?></span>
</div>

<?php do_action('woocommerce_view_order', $order_id); ?>
<?php if ($notes) : ?>
	<div class="zxvo-notes"><h2>Order updates</h2><ol class="woocommerce-OrderUpdates commentlist notes">
		<?php foreach ($notes as $note) : ?><li class="woocommerce-OrderUpdate comment note"><p class="woocommerce-OrderUpdate-meta meta"><?php echo esc_html(date_i18n('M j, Y, g:i a', strtotime($note->comment_date))); ?></p><div class="woocommerce-OrderUpdate-description description"><?php echo wpautop(wptexturize($note->comment_content)); // phpcs:ignore WordPress.Security.EscapeOutput ?></div></li><?php endforeach; ?>
	</ol></div>
<?php endif; ?>
</div>
