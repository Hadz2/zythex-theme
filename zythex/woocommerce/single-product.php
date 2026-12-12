<?php defined('ABSPATH') || exit; get_header();
?>
<main><section class="doc"><div class="wrap">
 <p><a class="lnk" href="<?php echo esc_url(zx_url('shop')); ?>" style="color:#5E6661">&larr; All Products</a></p>
 <?php wc_print_notices(); ?>
 <?php while (have_posts()) : the_post();
    $p = wc_get_product(get_the_ID()); if (!$p) continue;
    $terms = get_the_terms($p->get_id(), 'product_cat'); $g = 'Research Compound';
    if ($terms && !is_wp_error($terms)) foreach ($terms as $t) { if ($t->slug !== 'uncategorized') { $g = $t->name; break; } }
    $thumb = get_the_post_thumbnail_url($p->get_id(), 'large'); if (!$thumb) $thumb = wc_placeholder_img_src();
    $opts = array();
    if ($p->is_type('variable')) {
        foreach ($p->get_available_variations() as $v) {
            $lab = trim(implode(' ', array_map('strval', array_values($v['attributes']))));
            $img = !empty($v['image']['src']) ? $v['image']['src'] : $thumb;
            $opts[] = array('id' => (int) $v['variation_id'], 'label' => $lab, 'price' => (float) $v['display_price'], 'img' => $img,
                'attrs' => $v['attributes'], 'stock' => !empty($v['is_in_stock']), 'sku' => isset($v['sku']) ? $v['sku'] : '');
        }
    } else {
        $opts[] = array('id' => 0, 'label' => (string) $p->get_attribute('size'), 'price' => (float) $p->get_price(), 'img' => $thumb,
            'attrs' => new stdClass(), 'stock' => $p->is_in_stock(), 'sku' => $p->get_sku());
    }
    if (!$opts) $opts[] = array('id' => 0, 'label' => '', 'price' => (float) $p->get_price(), 'img' => $thumb, 'attrs' => new stdClass(), 'stock' => $p->is_in_stock());
    $reps = array();
    foreach ($opts as &$o) {
        $o['cut'] = zx_cut_img($o['img']);
        $r = zx_report_by_sku($o['sku']); $reps[] = $r;
        $o['lot'] = $r ? $r['lot'] : ''; $o['rep'] = $r ? zx_report_url($r['id']) : '';
    }
    unset($o);
    /* one certificate per product: use the first strength that has a posted report for every strength */
    $one = null; foreach ($reps as $rr) { if ($rr) { $one = $rr; break; } }
    foreach ($opts as &$o2) { $o2['lot'] = $one ? $one['lot'] : ''; $o2['rep'] = $one ? zx_report_url($one['id']) : ''; }
    unset($o2);
    $reps = array($one);
    $o = $opts[0]; $multi = count($opts) > 1; $out = !$o['stock'];
    $money = function ($n) { return '$' . number_format((float) $n, 2) . '&nbsp;<span class="cur">USD</span>'; };
    $vials = function ($n, $o) { $h = ''; $u = $o['cut'] ? $o['cut'] : $o['img']; for ($i = 0; $i < $n; $i++) $h .= '<i' . ($o['cut'] ? ' class="c"' : '') . ' style="background-image:url(\'' . esc_url($u) . '\')"></i>'; return $h; };
 ?>
 <div class="sheetlike zxp" data-zxp="1" data-pid="<?php echo (int) $p->get_id(); ?>" data-opts="<?php echo esc_attr(wp_json_encode($opts)); ?>"><div class="sg">
  <div class="gal"><?php if ($multi) : ?><button type="button" class="gnav gprev" data-gn="-1" aria-label="Previous Strength"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button><button type="button" class="gnav gnext" data-gn="1" aria-label="Next Strength"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button><?php endif; ?><img id="zxg" src="<?php echo esc_url($o['img']); ?>" alt="<?php echo esc_attr($p->get_name()); ?> vial"><?php if ($multi) : ?><span class="gdots" aria-hidden="true"><?php foreach ($opts as $j => $x) : ?><i data-d="<?php echo (int) $j; ?>"<?php echo $j === 0 ? ' class="on"' : ''; ?>></i><?php endforeach; ?></span><?php endif; ?></div>
  <div class="inf">
   <div class="ttl"><h1><?php echo esc_html($p->get_name()); ?></h1><?php if (zx_is_8x($one)) echo zx_8x_badge(); ?><span class="ruop"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6M10 3v6L4.5 18.5A2 2 0 0 0 6.2 21.5h11.6a2 2 0 0 0 1.7-3L14 9V3"/><path d="M7.5 15h9"/></svg>Research Use Only</span></div>
   <p class="pm"><?php echo esc_html(zx_tc($g)); ?> &middot; Research Use Only (RUO)</p>
   <div class="big zx-big"><?php echo $money($o['price']); ?></div>
   <?php if ($multi) : ?>
   <p class="lbl zsl">Select Strength</p><div class="sz" role="group" aria-label="Size"><?php foreach ($opts as $j => $x) : ?><button type="button" data-z="<?php echo (int) $j; ?>" aria-pressed="<?php echo $j === 0 ? 'true' : 'false'; ?>"><?php echo esc_html($x['label']); ?></button><?php endforeach; ?></div>
   <?php elseif ($o['label']) : ?><p class="pm zx-size"><?php echo esc_html($o['label']); ?> vial</p><?php endif; ?>
   <?php $zx_lx = function_exists('zx_launch_active') && zx_launch_active(); ?><div class="zbuy"><p class="lbl"><?php echo $zx_lx ? 'Launch BOGO' : 'Buy More, Save More'; ?></p><p class="zbs"><?php echo $zx_lx ? 'Second vial free, applied automatically.' : 'Automatic discount at checkout.'; ?></p>
   <div class="tiers">
    <?php foreach (array(array(1, 0), array(2, 5), array(3, 10)) as $t) : ?>
    <button type="button" class="tier" data-t="<?php echo (int) $t[0]; ?>" aria-pressed="<?php echo $t[0] === 1 ? 'true' : 'false'; ?>"><span class="vs pv"><?php echo $vials($t[0], $o); ?></span><b><?php echo $t[0] === 3 ? '3+' : (int) $t[0]; ?><?php echo $t[0] === 1 ? ' Vial' : ' Vials'; ?></b><em><?php echo $zx_lx ? ($t[0] === 1 ? 'Standard' : ($t[0] === 2 ? '1 Free' : '1 Free +')) : ($t[1] ? (int) $t[1] . '% off' : 'Standard'); ?></em></button>
    <?php endforeach; ?>
   </div></div>
   <div class="qr"><span class="qs"><button type="button" data-q="-1" aria-label="Less">&minus;</button><span id="zxq">1</span><button type="button" data-q="1" aria-label="More">+</button></span>
    <button class="btn" id="sadd" type="button" style="flex:1"<?php echo $out ? ' disabled' : ''; ?>><?php echo $out ? 'Sold out' : '<svg class="zbi" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.7 12.2a1 1 0 0 0 1 .8h8.8a1 1 0 0 0 1-.8L20 7H6"/></svg>Add to Cart &mdash; ' . $money($o['price']); ?></button></div>
   <p class="msg" id="zxm" role="status" aria-live="polite"></p>
   <ul class="ztr"><li><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg><span>Lot-Specific Lab Reports</span></li><li><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg><span>Third-Party Tested</span></li><li><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3.3 7.5L12 12l8.7-4.5M12 12v9"/></svg><span>Discreet Shipping</span></li></ul>
   <?php echo zx_cutoff_html(true); ?>
   <a class="dl ghostdl" id="zxcoa" href="<?php echo esc_url($o['rep'] ? $o['rep'] : zx_url('lab')); ?>"<?php echo $o['rep'] ? ' target="_blank" rel="noopener"' : ''; ?>>Certificate of Analysis</a>
   <div class="chips"><span>Research Compound</span><span>Lyophilized</span><span id="zxlot"<?php echo $o['lot'] ? '' : ' hidden'; ?>>Lot <?php echo esc_html($o['lot']); ?></span></div>
   <div class="acc">
    <details><summary><i><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6M10 3v6L4.5 18.5A2 2 0 0 0 6.2 21.5h11.6a2 2 0 0 0 1.7-3L14 9V3"/><path d="M7.5 15h9"/></svg></i>Lab Results</summary>
     <div class="zxlab" data-i="0"><?php echo $reps[0] ? zx_report_card($reps[0]) : '<p>No certificate of analysis is posted for this item yet.</p>'; ?></div>
    </details>
    <details><summary><i><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg></i>Compound Information</summary><dl><dt>Form</dt><dd>Lyophilized powder</dd></dl></details>
    <details><summary><i><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5M3 17.500l9 5 9-5"/></svg></i>Storage &amp; Handling</summary><p>Store sealed vials in a cool, dry place away from light. For longer storage, keep them refrigerated or frozen unless the label or certificate says otherwise. Keep the cap closed and note the date you receive each vial.</p></details>
    <details><summary><i><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg></i>Research Use Only (RUO)</summary><p>For laboratory research use only. Not for human or veterinary use. Not a drug, food, supplement or cosmetic.</p></details>
   </div>
  </div></div></div>
 <div class="zst" id="zst" aria-hidden="true"><img id="zst-i" src="<?php echo esc_url($o['img']); ?>" alt=""><div class="zsi"><b><?php echo esc_html($p->get_name()); ?></b><span id="zst-o"></span></div><strong id="zst-p"></strong><button type="button" class="btn" id="zst-b" tabindex="-1"><?php echo $out ? 'Sold Out' : 'Add to Cart'; ?></button></div>
 <?php endwhile; ?>
</div></section>
<?php zx_explore_section($p->get_id()); ?>
</main>
<?php get_footer();
