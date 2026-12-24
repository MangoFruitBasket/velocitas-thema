<?php
$try    = velo_next_event( 'vriendjestraining' );
$groups = array(
	array( '3 tot 6 jaar', 'Kangoeroe-Klup', 'Spelen en bewegen op zaterdag van 10:00 tot 11:00 uur.', '/kangoeroe-klup/' ),
	array( 'Jeugd', 'Vriendjestraining', $try ? 'De volgende is op ' . velo_date( $try['start'], true ) . ( $try['allday'] ? '' : ' om ' . wp_date( 'H:i', $try['start'] ) . ' uur' ) . '.' : 'Kom alleen of neem een vriend of vriendin mee.', '/lid-worden/' ),
	array( 'Volwassenen', 'Prestatief of recreatief', 'Met of zonder ervaring, op je eigen niveau.', '/meedoen/' ),
	array( 'Alle leeftijden', 'G-korfbal', 'Elke donderdagavond, voor spelers met een beperking.', '/gkorfbal/' ),
);
?>
<section class="join">
	<img class="join-bg" src="<?php echo esc_url( velo_scene( 'veld' ) ); ?>" alt="" loading="lazy" width="1600" height="1000">
	<div class="wrap join-in">
		<div class="join-text">
			<h2>Er is altijd een plek voor jou</h2>
			<p>Je traint een paar keer gratis mee, gewoon om te kijken of het bevalt. Bevalt het? Dan word je lid.</p>
			<p class="btns"><a class="btn btn-big" href="<?php echo esc_url( home_url( '/lid-worden/' ) ); ?>">Lid worden</a>
			<a class="mail" href="mailto:<?php echo esc_attr( velo_opt( 'join_email' ) ); ?>?subject=<?php echo rawurlencode( 'Ik wil een keer meetrainen' ); ?>">Of mail <?php echo esc_html( velo_opt( 'join_email' ) ); ?></a></p>
		</div>
		<ul class="groups">
		<?php foreach ( $groups as $g ) : ?>
			<li><a href="<?php echo esc_url( home_url( $g[3] ) ); ?>"><span><?php echo esc_html( $g[0] ); ?></span><strong><?php echo esc_html( $g[1] ); ?></strong><em><?php echo esc_html( $g[2] ); ?></em></a></li>
		<?php endforeach; ?>
		</ul>
	</div>
</section>
