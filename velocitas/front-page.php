<?php
/**
 * Homepage. Pagina 2 en verder van het nieuws vallen terug op het gewone overzicht.
 */
if ( ! velo_is_landing() ) {
	get_template_part( 'index' );
	return;
}
get_header();
get_template_part( 'template-parts/hero' );

$top  = velo_featured_post();
$news = get_posts( array( 'numberposts' => 7, 'exclude' => $top ? array( $top->ID ) : array(), 'suppress_filters' => false ) );
?>
<?php if ( $top ) : ?>
<section class="news">
	<div class="wrap">
		<?php get_template_part( 'template-parts/top-story', null, array( 'post' => $top ) ); ?>
		<?php if ( $news ) : ?>
		<div class="head"><h2>Meer nieuws</h2><a href="<?php echo esc_url( home_url( '/nieuwsberichten/' ) ); ?>">Alle nieuwsberichten</a></div>
		<div class="cards">
			<?php foreach ( array_slice( $news, 0, 3 ) as $post ) { setup_postdata( $post ); get_template_part( 'template-parts/card' ); } ?>
		</div>
		<?php if ( count( $news ) > 3 ) : ?>
		<ul class="lines">
			<?php foreach ( array_slice( $news, 3 ) as $p ) : ?>
			<li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><time datetime="<?php echo esc_attr( get_the_date( 'c', $p ) ); ?>"><?php echo esc_html( velo_post_date( $p ) ); ?></time><strong><?php echo esc_html( get_the_title( $p ) ); ?></strong></a></li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>
		<?php wp_reset_postdata(); endif; ?>
	</div>
</section>
<?php endif; ?>

<?php get_template_part( 'template-parts/join' ); ?>

<section class="club">
	<div class="wrap club-in">
		<div class="agenda">
			<div class="head"><h2>Agenda</h2><a href="<?php echo esc_url( home_url( '/kalender/' ) ); ?>">Hele kalender</a></div>
			<?php $events = velo_agenda( 7 ); $next = velo_next_match(); if ( $events ) : ?>
			<ol>
				<?php foreach ( $events as $e ) : ?>
				<li<?php echo $next && $next['start'] === $e['start'] && $next['title'] === $e['title'] ? ' class="hot"' : ''; ?>>
					<time datetime="<?php echo esc_attr( wp_date( 'c', $e['start'] ) ); ?>"><?php echo esc_html( velo_date( $e['start'] ) ); ?></time>
					<strong><?php echo esc_html( $e['title'] ); ?></strong>
					<span><?php echo $e['allday'] ? '' : esc_html( wp_date( 'H:i', $e['start'] ) ); ?></span>
				</li>
				<?php endforeach; ?>
			</ol>
			<?php else : ?><p>Er staat nu niets in de agenda. Op de kalender vind je het hele seizoen.</p><?php endif; ?>
		</div>
		<div class="quick">
			<div class="head"><h2>Voor leden</h2></div>
			<?php velo_link_list( 'snel', array( 'Programma' => '/programma/', 'Trainingsschema' => '/trainingsschema/', 'Bardiensten' => '/bardiensten/', 'Vervoer' => '/vervoer/', 'Zaalwacht' => '/zaalwacht/', 'Jurytafel' => '/jurytafel/', 'Wedstrijdkleding' => '/club/wedstrijdkleding/', 'Nieuwsbericht plaatsen' => '/nieuwsbericht-plaatsen/' ) ); ?>
		</div>
	</div>
</section>

<?php if ( velo_opt( 'sponsor_image' ) || velo_opt( 'sponsor_name' ) ) : ?>
<section class="sponsor"><div class="wrap">
	<h2>Hoofdsponsor</h2>
	<?php
	$name = velo_opt( 'sponsor_name' );
	$logo = velo_opt( 'sponsor_image' ) ? '<img src="' . esc_url( velo_opt( 'sponsor_image' ) ) . '" alt="' . esc_attr( $name ?: 'Logo van de hoofdsponsor' ) . '" loading="lazy">' : '<strong>' . esc_html( $name ) . '</strong>';
	echo velo_opt( 'sponsor_link' ) ? '<a href="' . esc_url( velo_opt( 'sponsor_link' ) ) . '">' . $logo . '</a>' : $logo; // phpcs:ignore
	?>
	<p><a href="<?php echo esc_url( home_url( '/overzicht/' ) ); ?>">Al onze partners</a><a href="<?php echo esc_url( home_url( '/sponsoring/' ) ); ?>">Ook sponsor worden</a></p>
</div></section>
<?php endif; ?>
<?php get_footer();
