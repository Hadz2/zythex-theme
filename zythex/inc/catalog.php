<?php
if (!defined('ABSPATH')) exit;

/** Title Case for display labels. */
function zx_tc($s) {
    $s = str_ireplace('GLP series', 'Research Series', $s);
    $small = array('and', 'or', 'of', 'the', 'a', 'to', 'in', 'for');
    return preg_replace_callback('/\b([A-Za-z][A-Za-z]*)\b/', function ($m) use ($small) { $w = $m[1]; return (in_array(strtolower($w), $small, true) ? $w : (ctype_upper($w) ? $w : ucfirst($w))); }, $s);
}

/** Search, category chips, sort bar and the product grid. */
function zx_catalog($active = 'All', $limit = 0, $only_8x = false) {
    if (!function_exists('wc_get_product')) { echo '<p class="empty">Install and activate WooCommerce to show products.</p>'; return; }
    $q = new WP_Query(array('post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => -1,
        'orderby' => 'menu_order ID', 'order' => 'ASC'));
    $cards = array(); $groups = array();
    while ($q->have_posts()) {
        $q->the_post();
        $p = wc_get_product(get_the_ID());
        if (!$p) continue;
        $terms = get_the_terms($p->get_id(), 'product_cat');
        $g = 'Other';
        if ($terms && !is_wp_error($terms)) foreach ($terms as $t) { if ($t->slug !== 'uncategorized') { $g = $t->name; break; } }
        $thumb = get_the_post_thumbnail_url($p->get_id(), 'medium_large');
        if (!$thumb) $thumb = wc_placeholder_img_src();
        $opts = array(); $min = (float) $p->get_price();
        if ($p->is_type('variable')) {
            $min = PHP_FLOAT_MAX;
            foreach ($p->get_available_variations() as $v) {
                $lab = implode(' ', array_map('strval', array_values($v['attributes'])));
                $img = !empty($v['image']['src']) ? $v['image']['src'] : $thumb;
                $opts[] = array('id' => $v['variation_id'], 'label' => $lab, 'price' => (float) $v['display_price'], 'img' => $img,
                    'attrs' => $v['attributes'], 'stock' => !empty($v['is_in_stock']));
                $min = min($min, (float) $v['display_price']);
            }
            if ($min === PHP_FLOAT_MAX) $min = 0;
        }
        $size = $p->get_attribute('size');
        $groups[$g] = isset($groups[$g]) ? $groups[$g] : $thumb;
        $cards[] = compact('p', 'g', 'thumb', 'opts', 'min', 'size');
    }
    wp_reset_postdata();
    if ($only_8x && function_exists('zx_product_8x')) { $cards = array_values(array_filter($cards, function ($c) { return zx_product_8x($c['p']); })); $keep = array(); foreach ($cards as $c) $keep[$c['g']] = 1; $groups = array_intersect_key($groups, $keep); }
    $order = array('GLP series', 'Blends', 'Singles', 'Lab essentials');
    uksort($groups, function ($a, $b) use ($order) {
        $x = array_search($a, $order); $y = array_search($b, $order);
        return ($x === false ? 99 : $x) - ($y === false ? 99 : $y);
    });
    ?>
 <div class="tools" id="tools"<?php echo $limit ? ' hidden style="display:none"' : ''; ?>>
  <label class="sbar"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input id="q" type="search" placeholder="Search compounds" aria-label="Search compounds" autocomplete="off"></label>
  <div class="cats" role="group" aria-label="Categories">
   <?php
   $lab = 'Lab essentials'; $n_lab = 0; $n_all = 0; $lab_img = '';
   foreach ($cards as $c) { if ($c['g'] === $lab) { $n_lab++; if (!$lab_img) $lab_img = $c['thumb']; } else { $n_all++; } }
   $all_img = $cards ? $cards[0]['thumb'] : '';
   foreach ($cards as $c) { if (stripos($c['p']->get_name(), 'ghk') !== false && $c['thumb']) { $all_img = $c['thumb']; break; } } // GHK-Cu as the All Compounds image
   $dc = array(array('All', 'All Compounds', $n_all, $all_img));
   if ($n_lab) $dc[] = array($lab, 'Lab Essentials', $n_lab, $lab_img);
   foreach ($dc as $d) : ?>
   <button class="chip cat dcard" type="button" aria-pressed="<?php echo $active === $d[0] ? 'true' : 'false'; ?>" data-g="<?php echo esc_attr($d[0]); ?>"><span class="dt"><b><?php echo esc_html($d[1]); ?></b><small>Shop <?php echo (int) $d[2]; ?> <?php echo $d[2] === 1 ? 'Product' : 'Products'; ?> &rarr;</small></span><span class="dv"><img src="<?php echo esc_url($d[3]); ?>" alt="" loading="lazy"></span></button>
   <?php endforeach; ?>
  </div>
  <div class="srow"><span class="rcnt" id="rc" aria-live="polite"></span><div class="sorts" id="sorts" role="group" aria-label="Sort"><button type="button" class="sb" data-s="" aria-pressed="true">Featured</button><button type="button" class="sb" data-s="lo" aria-pressed="false">Price &uarr;</button><button type="button" class="sb" data-s="hi" aria-pressed="false">Price &darr;</button><button type="button" class="sb" data-s="az" aria-pressed="false">A&ndash;Z</button></div></div>
 </div>
 <div class="grid" id="grid">
 <?php foreach ($cards as $i => $c) :
    if ($limit && $i >= $limit) break;
    $p = $c['p']; $out = !$p->is_in_stock(); $new = has_term('new', 'product_tag', $p->get_id());
    $first = $c['opts'] ? $c['opts'][0] : null;
    $img = $first ? $first['img'] : $c['thumb'];
    $price = $first ? $first['price'] : (float) $p->get_price(); ?>
  <article class="pc" data-g="<?php echo esc_attr($c['g']); ?>" data-name="<?php echo esc_attr(strtolower($p->get_name())); ?>" data-price="<?php echo esc_attr($c['min']); ?>" data-i="<?php echo (int) $i; ?>" data-pid="<?php echo (int) $p->get_id(); ?>">
   <a class="im" href="<?php echo esc_url(get_permalink($p->get_id())); ?>" aria-label="View <?php echo esc_attr($p->get_name()); ?>"><?php if (zx_product_8x($p)) echo zx_8x_badge(); ?><img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($p->get_name()); ?> vial" loading="lazy"><?php if ($out) echo '<span class="bd so">Sold out</span>'; elseif ($new) echo '<span class="bd">New</span>'; ?></a>
   <div class="pb"><h3><a href="<?php echo esc_url(get_permalink($p->get_id())); ?>"><?php echo esc_html($p->get_name()); ?></a></h3>
   <?php if (count($c['opts']) > 1) : ?>
    <select aria-label="Size for <?php echo esc_attr($p->get_name()); ?>">
     <?php foreach ($c['opts'] as $o) : ?><option value="<?php echo (int) $o['id']; ?>" data-price="<?php echo esc_attr($o['price']); ?>" data-img="<?php echo esc_url($o['img']); ?>" data-attrs="<?php echo esc_attr(wp_json_encode($o['attrs'])); ?>"><?php echo esc_html($o['label']); ?></option><?php endforeach; ?>
    </select>
   <?php elseif ($first) : ?>
    <p class="pm"><?php echo esc_html($first['label']); ?> vial</p>
   <?php elseif ($c['size']) : ?>
    <p class="pm"><?php echo esc_html($c['size']); ?> vial</p>
   <?php endif; ?>
   <div class="pr"><b class="zx-p"><?php echo wp_kses_post(wc_price($price)); ?></b><button class="add" type="button"<?php echo $out ? ' disabled' : ''; ?>><?php echo $out ? 'Sold out' : 'Add'; ?></button></div></div>
  </article>
 <?php endforeach; ?>
 </div>
 <p class="empty" id="none" hidden>No compounds match that search.</p>
 <script>window.ZX_ACTIVE = <?php echo wp_json_encode($active); ?>;</script>
    <?php
}
