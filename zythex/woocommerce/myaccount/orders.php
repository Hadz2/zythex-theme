<?php
/**
 * Order history as cards.
 *
 * @version 9.5.0
 */
defined('ABSPATH') || exit;
do_action('woocommerce_before_account_orders', $has_orders); ?>
<div class="zxoh-h"><?php echo zx_aico('box', 26); ?><div><h2>Order History</h2><p>View and track your recent orders.</p></div></div>
<?php if ($has_orders) : ?>
	<ul class="zxoh">
		<?php foreach ($customer_orders->orders as $customer_order) :
			$order = wc_get_order($customer_order); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			if (!$order) continue;
			$n = $order->get_item_count() - $order->get_item_count_refunded();
			$st = $order->get_status(); ?>
		<li class="zxoh-c woocommerce-orders-table__row--status-<?php echo esc_attr($st); ?>">
			<div class="zxoh-top">
				<div><b>Order #<?php echo esc_html($order->get_order_number()); ?></b><time datetime="<?php echo esc_attr($order->get_date_created()->date('c')); ?>"><?php echo esc_html(wc_format_datetime($order->get_date_created())); ?></time></div>
				<span class="zxst zxst-<?php echo esc_attr($st); ?>"><?php echo zx_aico('box', 15); ?><?php echo esc_html(wc_get_order_status_name($st)); ?></span>
			</div>
			<div class="zxoh-bot">
				<span class="zxoh-n"><?php echo zx_aico('box', 17); ?><?php echo (int) $n; ?> <?php echo $n === 1 ? 'item' : 'items'; ?></span>
				<span class="zxoh-t"><?php echo wp_kses_post($order->get_formatted_order_total()); ?></span>
				<span class="zxoh-a"><?php foreach (wc_get_account_orders_actions($order) as $key => $action) :
					$view = $key === 'view'; ?><a class="<?php echo $view ? 'zxoh-v' : 'zxoh-x'; ?> <?php echo sanitize_html_class($key); ?>" href="<?php echo esc_url($action['url']); ?>" aria-label="<?php echo esc_attr($action['name'] . ' order ' . $order->get_order_number()); ?>"><?php echo esc_html($view ? 'View Order' : $action['name']); ?><?php if ($view) : ?><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg><?php endif; ?></a><?php endforeach; ?></span>
			</div>
		</li>
		<?php endforeach; ?>
	</ul>
	<?php do_action('woocommerce_before_account_orders_pagination'); ?>
	<?php if (1 < $customer_orders->max_num_pages) : ?>
		<div class="woocommerce-pagination zxoh-pg">
			<?php if (1 !== $current_page) : ?><a class="zxoh-x" href="<?php echo esc_url(wc_get_endpoint_url('orders', $current_page - 1)); ?>">&larr; Newer</a><?php endif; ?>
			<?php if (intval($customer_orders->max_num_pages) !== $current_page) : ?><a class="zxoh-x" href="<?php echo esc_url(wc_get_endpoint_url('orders', $current_page + 1)); ?>">Older &rarr;</a><?php endif; ?>
		</div>
	<?php endif; ?>
<?php else : ?>
	<div class="zxoh-empty"><p>No orders yet.</p><a class="btn" href="<?php echo esc_url(apply_filters('woocommerce_return_to_shop_redirect', wc_get_page_permalink('shop'))); ?>">Browse products</a></div>
<?php endif; ?>
<?php do_action('woocommerce_after_account_orders', $has_orders);
