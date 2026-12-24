<?php get_header(); ?>
<div class="title-band"><div class="wrap">
	<h1><?php
	if ( is_search() ) {
		echo 'Gezocht op ‘' . esc_html( get_search_query() ) . '’';
	} elseif ( is_archive() ) {
		echo wp_kses_post( get_the_archive_title() );
	} else {
		echo 'Nieuws';
	}
	?></h1>
	<?php if ( is_search() ) { get_search_form(); } else { the_archive_description( '<div>', '</div>' ); } ?>
</div></div>
<div class="wrap list">
<?php if ( have_posts() ) : ?>
	<div class="cards"><?php while ( have_posts() ) { the_post(); get_template_part( 'template-parts/card' ); } ?></div>
	<?php the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => 'Vorige', 'next_text' => 'Volgende' ) ); ?>
<?php else : ?>
	<p>Niets gevonden. Probeer een ander zoekwoord of ga naar <a href="<?php echo esc_url( home_url( '/' ) ); ?>">de homepage</a>.</p>
	<?php is_search() || get_search_form(); ?>
<?php endif; ?>
</div>
<?php get_footer();
