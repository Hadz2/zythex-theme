<?php
/**
 * Order details (thank-you page, My Account > View order, emails link here).
 * Zythex layout: item cards with photos, then a totals card. Keeps every WooCommerce hook of the stock template.
 *
 * @version 9.0.0
 */
defined('ABSPATH') || exit;

$order = wc_get_order($order_id); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
if (!$order) return;

$order_items = $order->get_items(apply_filters('woocommerce_purchase_order_item_types', 'line_item'));
$show_purchase_note = $order->has_status(apply_filters('woocommerce_purchase_note_order_statuses', array('completed', 'processing')));
$downloads = $order->get_downloadable_items();
$show_downloads = $order->has_downloadable_item() && $order->is_download_permitted();
$show_customer_details = $order->get_user_id() === get_current_user_id();
$vials = 0;
foreach ($order_items as $it) $vials += (int) $it->get_quantity();

if ($show_downloads) wc_get_template('order/order-downloads.php', array('downloads' => $downloads, 'show_title' => true));
?>
<section class="woocommerce-order-details zxod">
	<?php do_action('woocommerce_order_details_before_order_table', $order); ?>
	<div class="zxod-h">
		<h2 class="woocommerce-order-details__title">Order details</h2>
		<span class="zxod-sub"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/></svg><?php echo (int) $vials; ?> <?php echo $vials === 1 ? 'item' : 'items'; ?></span>
	</div>
	<ul class="zxod-items">
		<?php do_action('woocommerce_order_details_before_order_table_items', $order);
		foreach ($order_items as $item_id => $item) :
			$product = $item->get_product();
			if (!apply_filters('woocommerce_order_item_visible', true, $item)) continue;
			$link = $product && $product->is_visible() ? $product->get_permalink($item) : '';
			$img = $product ? $product->get_image('woocommerce_thumbnail', array('alt' => '', 'loading' => 'lazy')) : wc_placeholder_img('woocommerce_thumbnail');
			$note = $product ? $product->get_purchase_note() : ''; ?>
		<li class="<?php echo esc_attr(apply_filters('woocommerce_order_item_class', 'zxod-it woocommerce-table__line-item order_item', $item, $order)); ?>">
			<span class="zxod-img"><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="zxod-nm">
				<b><?php echo $link ? '<a href="' . esc_url($link) . '">' . esc_html($item->get_name()) . '</a>' : esc_html($item->get_name()); ?></b>
				<?php do_action('woocommerce_order_item_meta_start', $item_id, $item, $order, false);
				wc_display_item_meta($item);
				do_action('woocommerce_order_item_meta_end', $item_id, $item, $order, false); ?>
				<em class="zxod-q">Qty <?php echo (int) $item->get_quantity(); ?></em>
			</span>
			<span class="zxod-pr"><?php echo wp_kses_post($order->get_formatted_line_subtotal($item)); ?></span>
			<?php if ($show_purchase_note && $note) : ?><span class="zxod-note"><?php echo wp_kses_post(wpautop(do_shortcode($note))); ?></span><?php endif; ?>
		</li>
		<?php endforeach;
		do_action('woocommerce_order_details_after_order_table_items', $order); ?>
	</ul>
	<dl class="zxod-tot">
		<?php $rows = $order->get_order_item_totals(); if (isset($rows['payment_method'])) { $pm = $rows['payment_method']; unset($rows['payment_method']); $rows['payment_method'] = $pm; }
		foreach ($rows as $key => $total) : ?>
		<?php $val = $total['value'];
		if ($key === 'payment_method' && $order->get_payment_method() === 'zx_zelle') { $zo = function_exists('zx_zelle_opts') ? zx_zelle_opts() : array(); $val = !empty($zo['logo']) ? '<img class="zxod-pl" src="' . esc_url($zo['logo']) . '" alt="Zelle">' : '<span class="zxz-word">Zelle</span>'; }
		$neg = strpos(wp_strip_all_tags($val), '-') !== false || strpos(wp_strip_all_tags($val), '−') !== false; ?>
		<div class="zxod-r<?php echo $key === 'order_total' ? ' zxod-total' : ''; echo $key === 'payment_method' ? ' zxod-pm' : ''; echo $neg ? ' zxod-neg' : ''; ?>"><dt><?php echo esc_html(rtrim($total['label'], ':')); ?></dt><dd><?php echo wp_kses_post($val); ?></dd></div>
		<?php endforeach; ?>
		<?php if ($order->get_customer_note()) : ?><div class="zxod-r"><dt>Note</dt><dd><?php echo wp_kses(nl2br(wptexturize($order->get_customer_note())), array('br' => array())); ?></dd></div><?php endif; ?>
	</dl>
	<?php do_action('woocommerce_order_details_after_order_table', $order); ?>
</section>
<?php
do_action('woocommerce_after_order_details', $order);
if ($show_customer_details) wc_get_template('order/order-details-customer.php', array('order' => $order));
