<?php
/** De sporthal bij de volgende wedstrijd, uit het Sportlink-programma (plugin svm-wp). */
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
