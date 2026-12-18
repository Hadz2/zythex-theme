<?php get_header();
$zx_acct = function_exists('is_account_page') && is_account_page();
$zx_verify = $zx_acct && function_exists('zx_needs_verify') && zx_needs_verify();
$zx_auth = $zx_verify || ($zx_acct && !is_user_logged_in() && !is_wc_endpoint_url()); /* sign in / create account screen draws its own heading */ ?>
<main><section class="doc zxpg<?php echo $zx_acct ? ' zxacc' : ''; echo $zx_auth ? ' zxauth' : ''; ?>"><div class="wrap<?php echo $zx_acct ? '' : ' narrow'; ?>">
 <?php while (have_posts()) : the_post();
  $zx_vo = $zx_acct && function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('view-order'); // view order draws its own header
  $zx_wc = function_exists('is_cart') && (is_cart() || is_checkout()); // cart / checkout: a plain heading, not the policy-page hero
  if ($zx_wc) { if (is_checkout() || WC()->cart->is_empty()) { $zx_t = get_the_title(); /* read once: WooCommerce titles an endpoint ("Order received") on the first call only */ zx_crumbs($zx_t); echo '<h1>' . esc_html($zx_t) . '</h1>'; } }
  elseif (!$zx_auth && !$zx_vo) { if ($zx_acct) { zx_crumbs('My Account'); echo '<h1>My Account</h1><p class="zxacc-sub">Manage your orders and account preferences.</p>'; }
   else { $zx_sl = get_post_field('post_name'); $zx_ic = 'doc'; $zx_pl = 'Information';
    foreach (array('privacy' => array('lock', 'Privacy'), 'terms' => array('doc', 'Legal'), 'disclaimer' => array('shield', 'Legal'), 'ruo' => array('flask', 'Research Use Only'), 'research' => array('flask', 'Research Use Only'), 'refund' => array('return', 'Returns'), 'return' => array('return', 'Returns'), 'shipping' => array('truck', 'Shipping'), 'about' => array('info', 'About Us'), 'cookie' => array('lock', 'Privacy')) as $zk => $zv) if (strpos($zx_sl, $zk) !== false) { list($zx_ic, $zx_pl) = $zv; break; }
    zx_hero(array('pill' => $zx_pl, 'icon' => $zx_ic, 'title' => esc_html(get_the_title()), 'sub' => stripos(get_the_content(), 'Last updated') !== false ? '' : 'Last updated ' . esc_html(get_the_modified_date('F j, Y')) . '.', 'vials' => false)); } } ?>
 <div class="zx-content"><?php if ($zx_verify) zx_verify_screen(); else the_content(); ?></div>
 <?php endwhile; ?>
</div></section></main>
<?php get_footer(); ?>
