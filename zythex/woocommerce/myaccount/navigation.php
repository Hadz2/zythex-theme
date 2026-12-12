<?php
/**
 * My Account tabs with icons.
 *
 * @version 9.3.0
 */
defined('ABSPATH') || exit;
$zx_icons = array('dashboard' => 'chart', 'orders' => 'box', 'edit-address' => 'pin', 'edit-account' => 'user', 'zx-partner' => 'cash', 'customer-logout' => 'arrow');
do_action('woocommerce_before_account_navigation'); ?>
<nav class="woocommerce-MyAccount-navigation zxnav zxtabs" aria-label="<?php esc_attr_e('Account pages', 'woocommerce'); ?>">
	<ul>
		<?php foreach (wc_get_account_menu_items() as $endpoint => $label) : if ($endpoint === 'customer-logout') continue; ?>
			<li class="<?php echo esc_attr(wc_get_account_menu_item_classes($endpoint)); ?>">
				<a href="<?php echo esc_url(wc_get_account_endpoint_url($endpoint)); ?>" <?php echo wc_is_current_account_menu_item($endpoint) ? 'aria-current="page"' : ''; ?>><span><?php echo esc_html($label); ?></span></a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
<?php do_action('woocommerce_after_account_navigation');
