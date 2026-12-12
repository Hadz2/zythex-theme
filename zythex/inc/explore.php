<?php
if (!defined('ABSPATH')) exit;

/** Products that are ordinary laboratory supplies (no research-eligibility confirmation needed). Everything else is a research compound. */
function zx_is_supply($pid) {
    $is = has_term('lab-essentials', 'product_cat', $pid) || has_term('Lab essentials', 'product_cat', $pid);
    return (bool) apply_filters('zx_is_lab_supply', $is, $pid);
}

/** "Explore the Catalog" cards for product pages. Live WooCommerce data; the current product is excluded. */
function zx_explore_section($current_id) {
    if (!function_exists('wc_get_product')) return;
    $ids = wc_get_related_products($current_id, 8);
    $more = get_posts(array('post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 12, 'fields' => 'ids',
        'post__not_in' => array_merge(array($current_id), $ids), 'orderby' => 'menu_order ID', 'order' => 'ASC'));
    $ids = array_values(array_diff(array_merge($ids, $more), array($current_id)));
    $ids = array_slice($ids, 0, 8);
    if (!$ids) return;
    $cards = array();
    foreach ($ids as $id) {
        $p = wc_get_product($id); if (!$p || !$p->is_visible()) continue;
        $thumb = get_the_post_thumbnail_url($id, 'medium_large'); if (!$thumb) $thumb = wc_placeholder_img_src();
        $terms = get_the_terms($id, 'product_cat'); $g = '';
        if ($terms && !is_wp_error($terms)) foreach ($terms as $t) { if ($t->slug !== 'uncategorized') { $g = $t->name; break; } }
        $opts = array(); $labels = array(); $min = (float) $p->get_price(); $max = $min;
        if ($p->is_type('variable')) {
            $min = PHP_FLOAT_MAX; $max = 0;
            foreach ($p->get_available_variations() as $v) {
                $lab = trim(implode(' ', array_map('strval', array_values($v['attributes']))));
                $opts[] = array('id' => (int) $v['variation_id'], 'label' => $lab, 'price' => (float) $v['display_price'], 'attrs' => $v['attributes'], 'stock' => !empty($v['is_in_stock']));
                if ($lab !== '') $labels[] = $lab;
                $min = min($min, (float) $v['display_price']); $max = max($max, (float) $v['display_price']);
            }
            if ($min === PHP_FLOAT_MAX) $min = 0;
        } else {
            $lab = (string) $p->get_attribute('size');
            $opts[] = array('id' => 0, 'label' => $lab, 'price' => $min, 'attrs' => new stdClass(), 'stock' => $p->is_in_stock());
            if ($lab !== '') $labels[] = $lab;
        }
        $in = false; foreach ($opts as $o) if ($o['stock']) $in = true;
        $cards[] = array('id' => $id, 'name' => $p->get_name(), 'url' => get_permalink($id), 'img' => $thumb, 'g' => $g,
            'opts' => $opts, 'labels' => $labels, 'min' => $min, 'from' => ($max > $min), 'stock' => $in, 'ruo' => !zx_is_supply($id));
    }
    if (!$cards) return;
    $cart = '<svg class="zxi" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.7 12.2a1 1 0 0 0 1 .8h8.8a1 1 0 0 0 1-.8L20 7H6"/></svg>';
    $ext = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>';
    ?>
<section class="zxx" id="zxx" aria-labelledby="zxx-t"><div class="wrap">
 <div class="zxx-h"><div><h2 id="zxx-t">Explore the Catalog</h2><p>Additional research materials with lot-specific lab reports.</p></div>
  <a class="zxx-all" href="<?php echo esc_url(zx_url('shop')); ?>">View All Products <span aria-hidden="true">&rarr;</span></a></div>
 <div class="zxx-rail" id="zxx-rail" tabindex="0" role="region" aria-label="More products">
 <?php foreach ($cards as $c) :
    $data = array('pid' => $c['id'], 'name' => $c['name'], 'url' => $c['url'], 'img' => $c['img'], 'ruo' => $c['ruo'], 'opts' => $c['opts']);
    $multi = count($c['opts']) > 1; ?>
  <article class="zxc" data-card="<?php echo esc_attr(wp_json_encode($data)); ?>">
   <a class="zxc-im" href="<?php echo esc_url($c['url']); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url($c['img']); ?>" alt="" loading="lazy" decoding="async"></a>
   <div class="zxc-b">
    <h3><a href="<?php echo esc_url($c['url']); ?>"><?php echo esc_html($c['name']); ?></a></h3>
    <p class="zxc-m"><span class="zxc-ruo">RUO</span><?php if ($c['g']) echo '<span class="zxc-g">' . esc_html(zx_tc($c['g'])) . '</span>'; ?></p>
    <p class="zxc-s"><?php echo $c['labels'] ? esc_html(implode(' · ', array_unique($c['labels']))) : '&nbsp;'; ?></p>
    <p class="zxc-p"><?php if ($c['from']) echo '<small>From</small> '; echo '$' . number_format($c['min'], 2); ?></p>
    <div class="zxc-a">
     <?php if ($c['stock']) : ?><button type="button" class="zxc-add"><?php echo $cart; ?><span>Add to Cart</span></button>
     <?php else : ?><button type="button" class="zxc-add" disabled><span>Sold Out</span></button><?php endif; ?>
     <a class="zxc-v" href="<?php echo esc_url($c['url']); ?>" aria-label="View <?php echo esc_attr($c['name']); ?> product page and lab documentation" title="Product page and lab documentation"><?php echo $ext; ?></a>
    </div>
   </div>
  </article>
 <?php endforeach; ?>
 </div>
 <div class="zxx-dots" id="zxx-dots" role="tablist" aria-label="Catalog pages"></div>
</div></section>

<dialog id="zxsheet" aria-labelledby="zxs-n">
 <div class="zxs-grab" aria-hidden="true"></div>
 <button type="button" class="zxs-x" id="zxs-x" aria-label="Close">&times;</button>
 <div class="zxs-top"><img id="zxs-i" src="" alt="" width="72" height="72"><div><h3 id="zxs-n"></h3><p class="zxs-ruo">Research Use Only</p></div></div>
 <div id="zxs-vw"><p class="zxs-l">Select Size</p><div class="zxs-v" id="zxs-v" role="group" aria-label="Size"></div></div>
 <div class="zxs-qr"><span class="zxs-l">Quantity</span><span class="zxs-q"><button type="button" id="zxs-m" aria-label="Fewer">&minus;</button><output id="zxs-qn">1</output><button type="button" id="zxs-pl" aria-label="More">+</button></span></div>
 <label class="zxs-ck" id="zxs-ckw"><input type="checkbox" id="zxs-ck"><span>I am 21 or older and confirm this product is for laboratory research use only. Not for human or veterinary use.</span></label>
 <button type="button" class="zxs-go" id="zxs-go"><?php echo $cart; ?><span id="zxs-gt">Add to Cart</span></button>
 <p class="zxs-msg" id="zxs-msg" role="status" aria-live="polite"></p>
 <a class="zxs-more" id="zxs-u" href="#">View product page and lab documentation</a>
</dialog>
<?php
}

/** Validated add-to-cart for the Explore cards. Needs the research confirmation for compounds, ignores double submits. */
function zx_ajax_xadd() {
    nocache_headers();
    if (!function_exists('WC')) wp_send_json(array('ok' => false, 'msg' => 'Store unavailable.'));
    if (null === WC()->cart) wc_load_cart();
    $pid = isset($_POST['pid']) ? absint($_POST['pid']) : 0;
    $vid = isset($_POST['vid']) ? absint($_POST['vid']) : 0;
    $qty = isset($_POST['qty']) ? max(1, min(99, absint($_POST['qty']))) : 1;
    $tok = isset($_POST['tok']) ? preg_replace('/[^a-z0-9]/i', '', (string) $_POST['tok']) : '';
    $p = $pid ? wc_get_product($pid) : false;
    if (!$p || 'publish' !== get_post_status($pid)) wp_send_json(array('ok' => false, 'msg' => 'That product is not available.'));
    if (!zx_is_supply($pid) && empty($_POST['ruo'])) wp_send_json(array('ok' => false, 'need' => 'ruo', 'msg' => 'Please confirm the research-use statement to continue.'));
    $attrs = array();
    if ($p->is_type('variable')) {
        $v = $vid ? wc_get_product($vid) : false;
        if (!$v || (int) $v->get_parent_id() !== $pid) wp_send_json(array('ok' => false, 'msg' => 'Please choose a size.'));
        $attrs = $v->get_variation_attributes();
        if (!$v->is_in_stock()) wp_send_json(array('ok' => false, 'msg' => 'That size is sold out.'));
    } else {
        $vid = 0;
        if (!$p->is_in_stock()) wp_send_json(array('ok' => false, 'msg' => 'Sold out.'));
    }
    if ($tok) {
        $k = 'zx_xt_' . md5($tok . '|' . (WC()->session ? WC()->session->get_customer_id() : ''));
        if (get_transient($k)) wp_send_json(array('ok' => true, 'dup' => true, 'count' => (int) WC()->cart->get_cart_contents_count()));
        set_transient($k, 1, 20);
    }
    $key = WC()->cart->add_to_cart($pid, $qty, $vid, $attrs);
    if (!$key) {
        $m = wc_get_notices('error'); wc_clear_notices();
        wp_send_json(array('ok' => false, 'msg' => $m ? wp_strip_all_tags($m[0]['notice']) : 'Could not add that to your cart.'));
    }
    wc_clear_notices();
    wp_send_json(array('ok' => true, 'count' => (int) WC()->cart->get_cart_contents_count(), 'cart' => function_exists('zx_side_cart_data') ? zx_side_cart_data() : null));
}
add_action('wp_ajax_zx_xadd', 'zx_ajax_xadd');
add_action('wp_ajax_nopriv_zx_xadd', 'zx_ajax_xadd');
