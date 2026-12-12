<?php
/* Template Name: Lab Results */
defined('ABSPATH') || exit; get_header();
$by = array();
foreach (zx_reports() as $r) { $k = isset($r['product']) ? $r['product'] : ''; if ($k && !isset($by[$k])) $by[$k] = $r; }
ksort($by, SORT_NATURAL | SORT_FLAG_CASE);
?>
<main><section class="doc zxpg"><div class="wrap">
 <?php zx_hero(array('pill' => 'Certificates of Analysis', 'icon' => 'flask', 'title' => 'Lab Results', 'sub' => 'Search by compound or lot number to open the test report for that lot.', 'vials' => array('glp3-rt-10mg', 'ghk-cu-50mg', 'tesamorelin-10mg', 'igf-1lr3-1mg'))); ?>
 <label class="zx-search"><?php echo zx_ico('search'); ?><input type="search" id="zxls" value="<?php echo isset($_GET['lot']) ? esc_attr(sanitize_text_field(wp_unslash($_GET['lot']))) : ''; ?>" placeholder="Search compound or lot number" aria-label="Search compound or lot number"></label>
 <p class="zx-cnt"><span id="zxlc"><?php echo count($by); ?></span> compounds</p>
 <div class="zx-lib" id="zxlib">
 <?php foreach ($by as $name => $r) :
    $view = zx_report_url($r['id']); $pdf = 'https://axiomanalyticslab.com/api/coa/' . rawurlencode($r['id']) . '/pdf';
    $meta = array(); if (!empty($r['released'])) $meta[] = 'Released ' . $r['released'];
    if (!empty($r['purity'])) $meta[] = 'Purity <b class="zxc" data-zxc>' . esc_html($r['purity']) . '</b>'; ?>
  <div class="zx-row" data-q="<?php echo esc_attr(strtolower($name . ' ' . $r['lot'] . ' ' . $r['id'])); ?>">
   <span class="zi"><?php echo zx_ico('doc'); ?></span>
   <span class="zt"><b><?php echo esc_html($name); ?> &mdash; Lot <span class="mono"><?php echo esc_html($r['lot']); ?></span></b><small><?php echo implode(' · ', array_map(function ($m) { return strpos($m, 'data-zxc') ? $m : esc_html($m); }, $meta)); ?></small></span>
   <span class="zact"><a class="zv" href="<?php echo esc_url($view); ?>" target="_blank" rel="noopener">View Report<?php echo zx_ico('arrow'); ?></a><a class="zd" href="<?php echo esc_url($pdf); ?>" target="_blank" rel="noopener" aria-label="Download PDF for <?php echo esc_attr($name); ?>"><?php echo zx_ico('dl'); ?></a></span>
  </div>
 <?php endforeach; ?>
  <p class="zx-none" hidden>No reports match your search.</p>
 </div>
 <p class="zx-note">Reports are issued by the testing laboratory for the lot named. Each product page also links to its report.</p>
</div></section></main>
<?php get_footer(); ?>
