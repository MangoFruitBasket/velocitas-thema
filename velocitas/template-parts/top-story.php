<?php $top = $args['post']; ?>
<article class="top-story">
	<div class="pic"><?php echo velo_post_image( $top, 'velo-hero', array( 'sizes' => '(min-width:900px) 60vw, 100vw', 'alt' => '' ) ); // phpcs:ignore ?></div>
	<div class="txt">
		<time datetime="<?php echo esc_attr( get_the_date( 'c', $top ) ); ?>"><?php echo esc_html( velo_post_date( $top ) ); ?></time>
		<h2><a href="<?php echo esc_url( get_permalink( $top ) ); ?>"><?php echo esc_html( get_the_title( $top ) ); ?></a></h2>
		<p><?php echo esc_html( wp_trim_words( get_the_excerpt( $top ), 42, '…' ) ); ?></p>
		<span class="more" aria-hidden="true">Lees het hele bericht</span>
	</div>
</article>
