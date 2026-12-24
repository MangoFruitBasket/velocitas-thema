<article <?php post_class( 'card' ); ?>>
	<div class="pic"><?php echo velo_post_image( get_post(), 'large', array( 'sizes' => '(min-width:900px) 400px, 100vw', 'loading' => 'lazy', 'alt' => '' ) ); // phpcs:ignore ?></div>
	<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( velo_post_date() ); ?></time>
	<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
	<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20, '…' ) ); ?></p>
</article>
