<?php get_header(); ?>
<main><section class="doc zxpg"><div class="wrap narrow">
 <?php while (have_posts()) : the_post(); zx_crumbs(get_the_title()); ?>
 <h1><?php the_title(); ?></h1>
 <div class="zx-content"><?php the_content(); ?></div>
 <?php endwhile; ?>
</div></section></main>
<?php get_footer(); ?>
