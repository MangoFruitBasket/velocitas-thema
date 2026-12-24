<?php
/**
 * Template Name: Nieuwsoverzicht
 *
 * WordPress gebruikt dit bestand vanzelf voor de pagina /nieuwsberichten/. Voor een andere
 * pagina kies je het sjabloon "Nieuwsoverzicht". Pagina 1: het nieuwste bericht groot en
 * twaalf kaarten. Daarna steeds twaalf kaarten.
 */
get_header();
the_post();
$velo_page  = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$velo_per   = 12;
$velo_query = new WP_Query( array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'ignore_sticky_posts' => true,
	'posts_per_page'      => 1 === $velo_page ? $velo_per + 1 : $velo_per,
	'offset'              => 1 === $velo_page ? 0 : ( $velo_page - 1 ) * $velo_per + 1,
) );
$velo_total = max( 1, (int) ceil( ( $velo_query->found_posts - 1 ) / $velo_per ) );
$velo_list  = $velo_query->posts;
?>
<div class="title-band<?php echo has_post_thumbnail() ? ' has-bg' : ''; ?>"><?php velo_band_image(); ?><div class="wrap news-band">
	<div><?php velo_breadcrumbs(); ?><h1><?php the_title(); ?></h1></div>
	<form role="search" class="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<input type="hidden" name="post_type" value="post">
		<label class="sr" for="zoek-nieuws">Zoek in het nieuws</label><input type="search" id="zoek-nieuws" name="s" placeholder="Zoek in het nieuws"><button class="btn">Zoeken</button>
	</form>
</div></div>
<div class="wrap list">
	<?php if ( 1 === $velo_page && trim( get_the_content() ) ) : ?><div class="entry news-intro"><?php the_content(); ?></div><?php endif; ?>
	<?php
	if ( 1 === $velo_page && $velo_list ) {
		get_template_part( 'template-parts/top-story', null, array( 'post' => array_shift( $velo_list ) ) );
	}
	if ( $velo_list ) {
		echo '<h2 class="sr">Berichten</h2><div class="cards">';
		foreach ( $velo_list as $post ) {
			setup_postdata( $post );
			get_template_part( 'template-parts/card' );
		}
		echo '</div>';
	} elseif ( $velo_page > 1 || ! $velo_query->found_posts ) {
		echo '<p>Hier staan geen berichten.</p>';
	}
	wp_reset_postdata();
	$velo_links = paginate_links( array(
		'base'      => trailingslashit( get_permalink() ) . 'page/%#%/',
		'format'    => '',
		'current'   => $velo_page,
		'total'     => $velo_total,
		'mid_size'  => 1,
		'prev_text' => 'Vorige',
		'next_text' => 'Volgende',
	) );
	if ( $velo_links ) {
		echo '<nav class="pagination" aria-label="Berichten bladeren"><div class="nav-links">' . $velo_links . '</div></nav>'; // phpcs:ignore
	}
	?>
</div>
<?php get_footer();
