<?php
get_header();
while ( have_posts() ) :
	the_post();
	// Subpagina's van deze pagina, of anders de pagina's ernaast.
	$parent = wp_get_post_parent_id();
	$kids   = get_pages( array( 'parent' => get_the_ID(), 'sort_column' => 'menu_order,post_title' ) );
	$kids   = $kids ?: ( $parent ? get_pages( array( 'parent' => $parent, 'sort_column' => 'menu_order,post_title' ) ) : array() );
	?>
<div class="title-band<?php echo has_post_thumbnail() ? ' has-bg' : ''; ?>"><?php velo_band_image(); ?><div class="wrap">
	<?php velo_breadcrumbs(); ?>
	<h1><?php the_title(); ?></h1>
</div></div>
<div class="wrap page-in<?php echo $kids ? ' has-side' : ''; ?>">
	<article class="entry"><?php the_content(); wp_link_pages(); ?></article>
	<?php if ( $kids ) : ?>
	<nav class="side" aria-label="In dit onderdeel"><h2>In dit onderdeel</h2><ul class="links">
		<?php foreach ( $kids as $k ) : ?><li><a href="<?php echo esc_url( get_permalink( $k ) ); ?>"<?php echo get_the_ID() === $k->ID ? ' aria-current="page"' : ''; ?>><?php echo esc_html( get_the_title( $k ) ); ?></a></li><?php endforeach; ?>
	</ul></nav>
	<?php endif; ?>
</div>
<?php endwhile; get_footer();
