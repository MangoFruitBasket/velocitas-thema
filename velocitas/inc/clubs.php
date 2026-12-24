<?php
/**
 * Clublogo's en de sporthal bij de wedstrijd in de banner.
 *
 * Logo's staan als gewone afbeeldingen in de mediabibliotheek, gekoppeld aan een club in
 * de lijst "Clublogo's". De sporthal komt uit het Sportlink-programma (plugin svm-wp).
 */
defined( 'ABSPATH' ) || exit;

/** "KZ/Keukensale.com 12" wordt "kz", "Swift (A) 1" wordt "swift", "SV Velocitas 1" wordt "velocitas". */
function velo_club_key( $name ) {
	$n = strtolower( remove_accents( trim( $name ) ) );
	$n = preg_replace( '/\s+(?:u\d+-\d+|[a-z]{0,2}\d+)$/', '', $n );
	$n = preg_replace( '/\([^)]*\)|\/.*$/', '', $n );
	$n = preg_replace( '/^sv\s+(?=velocitas)/', '', trim( $n ) );
	return preg_replace( '/[^a-z0-9]/', '', $n );
}

/** Club plus teamnummer, om wedstrijden uit de agenda en Sportlink naast elkaar te leggen. */
function velo_team_key( $name ) {
	return velo_club_key( $name ) . '#' . ( preg_match( '/\s(\S*\d)$/', trim( $name ), $m ) ? strtolower( $m[1] ) : '' );
}

add_action( 'init', function () {
	register_post_type( 'velo_club', array(
		'labels'          => array( 'name' => 'Clublogo’s', 'singular_name' => 'Club', 'add_new' => 'Club toevoegen', 'add_new_item' => 'Club toevoegen', 'edit_item' => 'Club bewerken', 'new_item' => 'Nieuwe club', 'all_items' => 'Alle clubs', 'not_found' => 'Nog geen clubs', 'search_items' => 'Clubs zoeken', 'featured_image' => 'Logo', 'set_featured_image' => 'Logo kiezen', 'remove_featured_image' => 'Logo weghalen', 'use_featured_image' => 'Gebruik als logo' ),
		'public'          => false,
		'show_ui'         => true,
		'menu_icon'       => 'dashicons-shield',
		'menu_position'   => 22,
		'capability_type' => 'page',
		'map_meta_cap'    => true,
		'supports'        => array( 'title', 'thumbnail' ),
	) );
} );

add_filter( 'enter_title_here', fn( $t, $p ) => 'velo_club' === $p->post_type ? 'Clubnaam zonder teamnummer, bijvoorbeeld BEP' : $t, 10, 2 );

/** Alle clubs met een logo, op sleutel. */
function velo_clubs() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map = array();
	foreach ( get_posts( array( 'post_type' => 'velo_club', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $p ) {
		$img = get_post_thumbnail_id( $p );
		if ( ! $img ) {
			continue;
		}
		$names = array_merge( array( $p->post_title ), explode( ',', (string) get_post_meta( $p->ID, '_velo_alias', true ) ) );
		foreach ( array_filter( array_map( 'velo_club_key', $names ) ) as $key ) {
			$size = wp_get_attachment_metadata( $img );
			$wide = ! empty( $size['height'] ) && $size['width'] / $size['height'] > 1.8;
			$map += array( $key => array( 'image' => $img, 'wide' => $wide, 'plain' => (bool) get_post_meta( $p->ID, '_velo_plain', true ) ) );
		}
	}
	return $map;
}

function velo_club_logo( $team ) {
	return velo_clubs()[ velo_club_key( $team ) ] ?? null;
}

/**
 * Sporthal van een wedstrijd uit het Sportlink-programma: array( name, route ) of null.
 * Een uur in de cache; staat de wedstrijd er niet in, dan vijftien minuten.
 */
function velo_match_venue( $match ) {
	$key = 'velo_hal_' . md5( $match['start'] . $match['title'] );
	$hit = get_transient( $key );
	if ( is_array( $hit ) ) {
		return $hit ? $hit : null;
	}
	$out  = array();
	$data = null;
	try {
		$req = new WP_REST_Request( 'GET', '/svm-wp/v1/program' );
		$req->set_query_params( array( 'sortBy' => 'time', 'date' => wp_date( 'd-m-Y', $match['start'] ), 'levelType' => 'ALL' ) );
		$res  = rest_do_request( $req );
		$data = $res->is_error() ? null : json_decode( wp_json_encode( $res->get_data() ), true );
	} catch ( Throwable $e ) {
		$data = null;
	}
	$day = wp_date( 'Y-m-d', $match['start'] );
	foreach ( is_array( $data ) ? $data : array() as $matches ) {
		foreach ( is_array( $matches ) ? $matches : array() as $m ) {
			$ts = isset( $m['date'] ) ? strtotime( $m['date'] ) : 0;
			if ( ! $ts || wp_date( 'Y-m-d', $ts ) !== $day || empty( $m['accommodation']['name'] ) ) {
				continue;
			}
			if ( velo_team_key( $m['homeTeamName'] ?? '' ) === velo_team_key( $match['home'] ) && velo_team_key( $m['awayTeamName'] ?? '' ) === velo_team_key( $match['away'] ) ) {
				$out = array( 'name' => (string) $m['accommodation']['name'], 'route' => velo_route_url( $m['accommodation']['route'] ?? '' ) );
				break 2;
			}
		}
	}
	set_transient( $key, $out, $out ? HOUR_IN_SECONDS : 15 * MINUTE_IN_SECONDS );
	return $out ? $out : null;
}

/** Sportlink geeft het adres mee als startpunt; supporters willen er juist naartoe. */
function velo_route_url( $url ) {
	if ( ! preg_match( '/[?&]saddr=([^&]+)/', $url, $m ) ) {
		return '';
	}
	$address = trim( preg_replace( '/\s+/', ' ', urldecode( $m[1] ) ) );
	return $address ? 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $address ) : '';
}

/* ---- beheer ---- */

add_action( 'add_meta_boxes_velo_club', function () {
	add_meta_box( 'velo_club', 'Club', function ( $post ) {
		wp_nonce_field( 'velo_club', 'velo_club_nonce' );
		echo '<p><label for="velo_alias"><strong>Andere namen</strong></label><br><input type="text" class="widefat" id="velo_alias" name="velo_alias" value="' . esc_attr( get_post_meta( $post->ID, '_velo_alias', true ) ) . '"></p><p class="description">Alleen nodig als de club in de agenda soms anders heet. Meer namen? Zet er een komma tussen.</p>';
		echo '<p><label><input type="checkbox" name="velo_plain" value="1"' . checked( get_post_meta( $post->ID, '_velo_plain', true ), 1, false ) . '> Logo heeft witte letters</label></p><p class="description">De banner maakt elk logo wit. Bij een logo met witte of heel lichte letters is dit vinkje nodig, anders vallen die letters weg. Gebruik dan een bestand met een doorzichtige achtergrond.</p>';
	}, 'velo_club', 'normal', 'high' );
} );

add_action( 'save_post_velo_club', function ( $id ) {
	if ( ! isset( $_POST['velo_club_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['velo_club_nonce'] ), 'velo_club' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	update_post_meta( $id, '_velo_alias', sanitize_text_field( wp_unslash( $_POST['velo_alias'] ?? '' ) ) );
	update_post_meta( $id, '_velo_plain', empty( $_POST['velo_plain'] ) ? 0 : 1 );
} );

add_filter( 'manage_velo_club_posts_columns', fn( $c ) => array( 'cb' => $c['cb'], 'velo_logo' => 'Logo', 'title' => 'Club', 'velo_alias' => 'Andere namen' ) );
add_action( 'manage_velo_club_posts_custom_column', function ( $col, $id ) {
	if ( 'velo_logo' === $col ) {
		$bg = get_post_meta( $id, '_velo_plain', true ) ? '#0c2f3d' : '#fff';
		echo '<span style="display:inline-block;background:' . esc_attr( $bg ) . ';padding:6px;border-radius:4px">' . ( get_the_post_thumbnail( $id, 'medium', array( 'style' => 'display:block;height:44px;width:80px;object-fit:contain' ) ) ?: 'Geen logo' ) . '</span>'; // phpcs:ignore
	} elseif ( 'velo_alias' === $col ) {
		echo esc_html( get_post_meta( $id, '_velo_alias', true ) );
	}
}, 10, 2 );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'velo_club' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', 'title' );
		$q->set( 'order', 'ASC' );
	}
} );

/** De tegenstanders van Velocitas 1 in de zaal 2026-2027: naam, andere namen, bestand, witte letters. */
function velo_logo_sources() {
	$base = 'https://korfbalinc.nl/clublogos/';
	return array(
		array( 'BEP', '', $base . 'bep.png', 0 ),
		array( 'Swift', '', $base . 'swift-amsterdam.png', 0 ),
		array( 'KIOS', '', $base . 'kios-nieuw-vennep.png', 1 ),
		array( 'De Vinken', 'Vinken', $base . 'de-vinken.png', 0 ),
		array( 'KZ Danaïden', 'Danaïden', $base . 'kz-danaiden.png', 0 ),
		array( 'Tweemaal Zes', 'Tweemaal Zes (M)', $base . 'tweemaal-zes.png', 0 ),
		array( 'Haarlem', 'HKC Haarlem', $base . 'haarlem.png', 1 ),
	);
}

function velo_missing_logos() {
	return array_filter( velo_logo_sources(), fn( $s ) => ! velo_club_logo( $s[0] ) );
}

add_action( 'admin_notices', function () {
	$s = get_current_screen();
	if ( ! $s || 'edit-velo_club' !== $s->id ) {
		return;
	}
	$done = get_transient( 'velo_logo_result_' . get_current_user_id() );
	if ( $done ) {
		delete_transient( 'velo_logo_result_' . get_current_user_id() );
		if ( $done['ok'] ) {
			echo '<div class="notice notice-success is-dismissible"><p>Opgehaald: ' . esc_html( implode( ', ', $done['ok'] ) ) . '.</p></div>';
		}
		foreach ( $done['fail'] as $name => $why ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $name ) . ' is niet gelukt: ' . esc_html( $why ) . ' Je kunt het logo ook zelf toevoegen.</p></div>';
		}
	}
	$m   = velo_next_match();
	$opp = $m ? ( $m['at_home'] ? $m['away'] : $m['home'] ) : '';
	if ( $opp && ! velo_club_logo( $opp ) ) {
		echo '<div class="notice notice-warning"><p>De volgende tegenstander, <strong>' . esc_html( $opp ) . '</strong>, heeft nog geen logo in deze lijst. De banner toont dan alleen de naam.</p></div>';
	}
	$missing = velo_missing_logos();
	if ( $missing && current_user_can( 'upload_files' ) ) {
		echo '<div class="notice notice-info"><p>Haal de logo’s van ' . esc_html( implode( ', ', array_column( $missing, 0 ) ) ) . ' op van korfbalinc.nl en zet ze in de mediabibliotheek. De rechten op de logo’s liggen bij de clubs.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-bottom:12px"><input type="hidden" name="action" value="velo_logos">';
		wp_nonce_field( 'velo_logos' );
		echo '<button class="button button-primary">Logo’s ophalen</button></form></div>';
	}
} );

add_action( 'admin_post_velo_logos', function () {
	check_admin_referer( 'velo_logos' );
	if ( ! current_user_can( 'upload_files' ) || ! current_user_can( 'publish_pages' ) ) {
		wp_die( 'Je hebt geen rechten om logo’s toe te voegen.' );
	}
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$result = array( 'ok' => array(), 'fail' => array() );
	foreach ( velo_missing_logos() as $s ) {
		$img = media_sideload_image( $s[2], 0, 'Logo ' . $s[0], 'id' );
		if ( is_wp_error( $img ) ) {
			$result['fail'][ $s[0] ] = $img->get_error_message();
			continue;
		}
		$same = array_filter( get_posts( array( 'post_type' => 'velo_club', 'post_status' => 'any', 'numberposts' => -1 ) ), fn( $p ) => velo_club_key( $p->post_title ) === velo_club_key( $s[0] ) );
		$club = $same ? reset( $same )->ID : wp_insert_post( array( 'post_type' => 'velo_club', 'post_status' => 'publish', 'post_title' => $s[0] ) );
		set_post_thumbnail( $club, $img );
		update_post_meta( $club, '_velo_alias', $s[1] );
		update_post_meta( $club, '_velo_plain', $s[3] );
		$result['ok'][] = $s[0];
	}
	set_transient( 'velo_logo_result_' . get_current_user_id(), $result, 5 * MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'edit.php?post_type=velo_club' ) );
	exit;
} );
