<?php defined('ABSPATH') || exit; get_header();
$term = is_product_category() ? get_queried_object() : null; ?>
<main><section id="catalog" class="shoppage"><div class="wrap">
 <div class="sh"><div><h1 style="font-size:clamp(34px,7vw,52px);margin:0 0 6px">The Research <span style="color:#2357B5">Catalog</span></h1><p>Every compound, in the sizes you need. All products are for laboratory research use only.</p></div></div>
 <?php zx_catalog($term ? $term->name : 'All'); ?>
</div></section></main>
<?php get_footer();
