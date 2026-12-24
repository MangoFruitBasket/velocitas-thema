<?php
defined( 'ABSPATH' ) || exit;

/** Nederlandse datum, onafhankelijk van de taal van de site. Kort: "za 9 jan". Lang: "zaterdag 9 januari". */
function velo_date( $ts, $long = false, $year = false ) {
	$d = array( 'zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag' )[ (int) wp_date( 'w', $ts ) ];
	$m = array( 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december' )[ (int) wp_date( 'n', $ts ) - 1 ];
	if ( ! $long ) {
		$d = substr( $d, 0, 2 );
		$m = 'maart' === $m ? 'mrt' : substr( $m, 0, 3 );
	}
	return $d . ' ' . wp_date( 'j', $ts ) . ' ' . $m . ( $year ? ' ' . wp_date( 'Y', $ts ) : '' );
}

function velo_post_date( $post = null ) {
	$ts = get_post_timestamp( $post );
	return trim( substr( strstr( velo_date( $ts, true, true ), ' ' ), 1 ) );
}

/** "vandaag", "morgen" of "over 17 dagen". Rekent in kalenderdagen. */
function velo_days_until( $ts ) {
	$a    = new DateTimeImmutable( wp_date( 'Y-m-d' ), new DateTimeZone( 'UTC' ) );
	$b    = new DateTimeImmutable( wp_date( 'Y-m-d', $ts ), new DateTimeZone( 'UTC' ) );
	$days = (int) $a->diff( $b )->format( '%r%a' );
	if ( $days <= 0 ) {
		return 'vandaag';
	}
	return 1 === $days ? 'morgen' : 'over ' . $days . ' dagen';
}

/** Relatieve links ("/lid-worden/") werken op elke omgeving. */
function velo_url( $url ) {
	return $url && '/' === $url[0] && '//' !== substr( $url, 0, 2 ) ? home_url( $url ) : $url;
}

function velo_scene( $name ) {
	$ok = array( 'worp', 'veld', 'korf', 'avond' );
	return get_template_directory_uri() . '/assets/scenes/' . ( in_array( $name, $ok, true ) ? $name : 'worp' ) . '.svg?ver=' . VELO_VERSION;
}

/** Uitgelichte afbeelding, of een tekening uit het thema als er geen foto is. */
function velo_post_image( $post, $size = 'large', $attr = array() ) {
	$post = get_post( $post );
	if ( has_post_thumbnail( $post ) ) {
		return get_the_post_thumbnail( $post, $size, $attr );
	}
	$scenes = array( 'worp', 'veld', 'korf', 'avond' );
	return '<img src="' . esc_url( velo_scene( $scenes[ $post->ID % 4 ] ) ) . '" alt="" width="1600" height="1000" loading="' . esc_attr( $attr['loading'] ?? 'lazy' ) . '">';
}

/** Uitgelichte afbeelding van een pagina als achtergrond van de titelbalk. */
function velo_band_image() {
	the_post_thumbnail( 'velo-hero', array( 'class' => 'band-pic', 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '100vw' ) );
}

/**
 * Het uitgelichte bericht: het nieuwste bericht met de tag "uitgelicht" (of vastgezet
 * met "Bovenaan het blog vastzetten"), zolang dat niet te oud is. Anders het laatste bericht.
 */
function velo_featured_post() {
	static $post = false;
	if ( false !== $post ) {
		return $post;
	}
	$base = array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1, 'suppress_filters' => false );
	$days = absint( velo_opt( 'featured_days' ) );
	$date = $days ? array( 'date_query' => array( array( 'after' => $days . ' days ago' ) ) ) : array();
	$hits = get_posts( $base + $date + array( 'tag' => sanitize_title( velo_opt( 'featured_tag' ) ) ) );
	$pins = array_filter( array_map( 'absint', (array) get_option( 'sticky_posts' ) ) );
	if ( $pins ) {
		$hits = array_merge( $hits, get_posts( $base + $date + array( 'include' => $pins ) ) );
	}
	usort( $hits, fn( $a, $b ) => strcmp( $b->post_date, $a->post_date ) );
	$hits = $hits ?: get_posts( $base );
	$post = $hits[0] ?? null;
	return $post;
}

function velo_nav_fallback_menu() {
	$menus = wp_get_nav_menus();
	usort( $menus, fn( $a, $b ) => $b->count - $a->count );
	return $menus[0] ?? null;
}

/** Hoofdmenu. Is er nog geen menu gekoppeld, dan pakt het thema het grootste bestaande menu. */
function velo_primary_nav() {
	$args = array( 'container' => false, 'menu_class' => 'menu', 'menu_id' => 'hoofdmenu', 'depth' => 3, 'fallback_cb' => false );
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu( $args + array( 'theme_location' => 'primary' ) );
	} elseif ( $menu = velo_nav_fallback_menu() ) {
		wp_nav_menu( $args + array( 'menu' => $menu->term_id ) );
	} else {
		echo '<ul class="menu" id="hoofdmenu">';
		foreach ( array( 'Home' => '/', 'Nieuws' => '/nieuwsberichten/', 'Programma' => '/programma/', 'Vereniging' => '/club/', 'Contact' => '/bestuur-commissies/' ) as $t => $u ) {
			echo '<li class="menu-item"><a href="' . esc_url( home_url( $u ) ) . '">' . esc_html( $t ) . '</a></li>';
		}
		echo '</ul>';
	}
}

function velo_link_list( $location, $links ) {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu( array( 'theme_location' => $location, 'container' => false, 'depth' => 1, 'menu_class' => 'links' ) );
		return;
	}
	echo '<ul class="links">';
	foreach ( $links as $t => $u ) {
		echo '<li><a href="' . esc_url( velo_url( $u ) ) . '">' . esc_html( $t ) . '</a></li>';
	}
	echo '</ul>';
}

function velo_logo() {
	$id  = get_theme_mod( 'custom_logo' );
	$url = velo_opt( 'logo_url' );
	$img = '';
	if ( $url ) {
		$img = '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '">';
	} elseif ( $id ) {
		$img = wp_get_attachment_image( $id, 'medium', false, array( 'alt' => get_bloginfo( 'name' ), 'loading' => 'eager' ) );
	}
	if ( ! $img ) {
		$img = '<span class="wordmark">Velocitas<i></i><small>Leiderdorp</small></span>';
	}
	echo '<a class="logo" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . $img . '</a>'; // phpcs:ignore
}

function velo_breadcrumbs() {
	$out = array( '<a href="' . esc_url( home_url( '/' ) ) . '">Home</a>' );
	if ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $id ) {
			$out[] = '<a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>';
		}
	} elseif ( is_singular( 'post' ) ) {
		$out[] = '<a href="' . esc_url( home_url( '/nieuwsberichten/' ) ) . '">Nieuws</a>';
	}
	echo '<nav class="crumbs" aria-label="Kruimelpad">' . implode( ' <span aria-hidden="true">/</span> ', $out ) . '</nav>'; // phpcs:ignore
}

function velo_socials() {
	$icons = array(
		'instagram' => array( 'Instagram', '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r=".6"/>' ),
		'facebook'  => array( 'Facebook', '<path d="M14 21v-8h3l.5-3.500H14V7.500c0-1 .5-2 2-2h1.600V2.600S16.200 2.300 14.900 2.300c-2.700 0-4.400 1.600-4.400 4.600v2.600H7.500V13h3v8"/>' ),
		'youtube'   => array( 'YouTube', '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="M10 9l5 3-5 3z"/>' ),
	);
	echo '<ul class="socials">';
	foreach ( $icons as $key => $i ) {
		if ( $url = velo_opt( $key ) ) {
			echo '<li><a href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $i[0] ) . '"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">' . $i[1] . '</svg></a></li>'; // phpcs:ignore
		}
	}
	echo '</ul>';
}

/** Alleen de eerste pagina van de homepage krijgt de grote banner. */
function velo_is_landing() {
	return is_front_page() && ! is_paged();
}
