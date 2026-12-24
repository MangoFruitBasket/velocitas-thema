<?php
/**
 * Template Name: Volledige breedte
 */
get_header(); while ( have_posts() ) : the_post(); ?>
<div class="title-band<?php echo has_post_thumbnail() ? ' has-bg' : ''; ?>"><?php velo_band_image(); ?><div class="wrap"><?php velo_breadcrumbs(); ?><h1><?php the_title(); ?></h1></div></div>
<div class="wrap page-in"><article class="entry wide"><?php the_content(); ?></article></div>
<?php endwhile; get_footer();
