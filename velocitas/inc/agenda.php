<?php
/**
 * De clubagenda. Leest standaard de RSS-feed die de site al voor de nieuwsbrief maakt
 * (/?feed=rss2mailchimp): pubDate is het begin van de afspraak, description de titel.
 * Een iCal-adres werkt ook.
 */
defined( 'ABSPATH' ) || exit;

function velo_agenda_url() {
	$url = velo_opt( 'agenda_url' ) ?: home_url( '/?feed=rss2mailchimp' );
	return preg_replace( '#^webcal://#i', 'https://', $url );
}

function velo_parse_rss( $body ) {
	$prev = libxml_use_internal_errors( true );
	$xml  = simplexml_load_string( trim( $body ), 'SimpleXMLElement', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	if ( ! $xml || ! isset( $xml->channel ) ) {
		return null;
	}
	$out = array();
	foreach ( $xml->channel->item as $item ) {
		$ts    = strtotime( (string) $item->pubDate );
		$title = trim( html_entity_decode( wp_strip_all_tags( (string) $item->description ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		if ( $ts && '' !== $title ) {
			$out[] = array( 'start' => $ts, 'title' => $title, 'location' => '', 'allday' => '00:00' === wp_date( 'H:i', $ts ) );
		}
	}
	return $out;
}

function velo_parse_ics( $body ) {
	$body = preg_replace( "/\r?\n[ \t]/", '', $body );
	$out  = array();
	preg_match_all( '/BEGIN:VEVENT(.*?)END:VEVENT/s', $body, $events );
	foreach ( $events[1] as $e ) {
		$get = function ( $key ) use ( $e ) {
			return preg_match( '/^' . $key . '((?:;[^:\r\n]*)?):(.*)$/mi', $e, $m ) ? array( $m[1], trim( $m[2] ) ) : array( '', '' );
		};
		$text              = fn( $s ) => trim( str_replace( array( '\\n', '\\N', '\\,', '\\;', '\\\\' ), array( ' ', ' ', ',', ';', '\\' ), $s ) );
		list( $par, $raw ) = $get( 'DTSTART' );
		if ( ! $raw || 'CANCELLED' === strtoupper( $get( 'STATUS' )[1] ) ) {
			continue;
		}
		$tz = wp_timezone();
		if ( 'Z' === substr( $raw, -1 ) ) {
			$tz = new DateTimeZone( 'UTC' );
		} elseif ( preg_match( '/TZID="?([^;":]+)/i', $par, $m ) ) {
			try {
				$tz = new DateTimeZone( $m[1] );
			} catch ( Exception $x ) {
				$tz = wp_timezone();
			}
		}
		$allday = 8 === strlen( $raw );
		$dt     = DateTimeImmutable::createFromFormat( $allday ? '!Ymd' : '!Ymd\THis', rtrim( $raw, 'Z' ), $tz );
		$title  = $text( $get( 'SUMMARY' )[1] );
		if ( $dt && '' !== $title ) {
			$out[] = array( 'start' => $dt->getTimestamp(), 'title' => $title, 'location' => $text( $get( 'LOCATION' )[1] ), 'allday' => $allday );
		}
	}
	return $out;
}

/**
 * Alle afspraken uit de agenda. Een half uur in de cache; lukt het ophalen niet,
 * dan blijft de laatst bekende agenda staan en probeert het thema het na 5 minuten opnieuw.
 */
function velo_agenda_all() {
	$url = velo_agenda_url();
	$key = 'velo_agenda_' . md5( $url );
	$hit = get_transient( $key );
	if ( is_array( $hit ) ) {
		return $hit;
	}
	$last = get_option( 'velo_agenda_last' );
	$last = is_array( $last ) && ( $last['url'] ?? '' ) === $url ? $last['events'] : array();
	// Eerst zetten: zo wacht niet elke bezoeker op een trage feed.
	set_transient( $key, $last, 5 * MINUTE_IN_SECONDS );

	$res    = wp_remote_get( $url, array( 'timeout' => 6 ) );
	$events = null;
	$error  = '';
	if ( is_wp_error( $res ) ) {
		$error = $res->get_error_message();
	} elseif ( 200 !== wp_remote_retrieve_response_code( $res ) ) {
		$error = 'De agenda gaf foutcode ' . wp_remote_retrieve_response_code( $res );
	} else {
		$body   = wp_remote_retrieve_body( $res );
		$events = false !== strpos( $body, 'BEGIN:VCALENDAR' ) ? velo_parse_ics( $body ) : velo_parse_rss( $body );
		$error  = null === $events ? 'Dit adres geeft geen leesbare agenda' : '';
	}
	update_option( 'velo_agenda_error', $error, false );
	if ( null === $events ) {
		return $last;
	}
	$events = array_values( array_filter( $events, fn( $e ) => $e['start'] > time() - DAY_IN_SECONDS ) );
	usort( $events, fn( $a, $b ) => $a['start'] <=> $b['start'] );
	set_transient( $key, $events, 30 * MINUTE_IN_SECONDS );
	update_option( 'velo_agenda_last', array( 'url' => $url, 'events' => $events ), false );
	return $events;
}

/** Komende afspraken. Een afspraak blijft tot twee uur na het begin staan. */
function velo_agenda( $limit = 0 ) {
	$today = strtotime( wp_date( 'Y-m-d 00:00:00P' ) );
	$list  = array_values( array_filter( velo_agenda_all(), fn( $e ) => $e['allday'] ? $e['start'] >= $today : $e['start'] > time() - 2 * HOUR_IN_SECONDS ) );
	return $limit ? array_slice( $list, 0, $limit ) : $list;
}

/** Splitst "Velocitas 1 - BEP 1" in twee teams, of geeft null als het geen wedstrijd is. */
function velo_split_match( $title ) {
	$p = preg_split( '/\s+[-–—]\s+|\s+(?:vs\.?|tegen)\s+/iu', $title );
	if ( 2 !== count( $p ) || '' === trim( $p[0] ) || '' === trim( $p[1] ) ) {
		return null;
	}
	return array( preg_replace( '/\s+/u', ' ', trim( $p[0] ) ), preg_replace( '/\s+/u', ' ', trim( $p[1] ) ) );
}

/** De eerstvolgende wedstrijd van het gekozen team. "Velocitas 10" telt niet als "Velocitas 1". */
function velo_next_match() {
	$team = trim( preg_replace( '/\s+/u', ' ', velo_opt( 'team' ) ) );
	if ( '' === $team ) {
		return null;
	}
	$is = fn( $name ) => (bool) preg_match( '/^(?:sv\s+)?' . preg_quote( $team, '/' ) . '(?![\p{L}\p{N}])/iu', $name );
	foreach ( velo_agenda() as $e ) {
		$sides = velo_split_match( $e['title'] );
		if ( $sides && ( $is( $sides[0] ) || $is( $sides[1] ) ) ) {
			return $e + array( 'home' => $sides[0], 'away' => $sides[1], 'at_home' => $is( $sides[0] ) );
		}
	}
	return null;
}

/** Eerstvolgende afspraak met een woord in de titel, zoals "vriendjestraining". */
function velo_next_event( $needle ) {
	foreach ( velo_agenda() as $e ) {
		if ( false !== mb_stripos( $e['title'], $needle ) ) {
			return $e;
		}
	}
	return null;
}

/** Knop "Zet in je agenda": /?velo_ics=1 geeft de wedstrijd als agendabestand. */
add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['velo_ics'] ) ) { // phpcs:ignore
		return;
	}
	$m = velo_next_match();
	if ( ! $m ) {
		wp_safe_redirect( home_url( '/kalender/' ) );
		exit;
	}
	$esc = fn( $s ) => addcslashes( $s, '\\,;' );
	nocache_headers();
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="wedstrijd-velocitas.ics"' );
	$lines = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//SV Velocitas//Website//NL', 'BEGIN:VEVENT', 'UID:' . md5( $m['title'] . $m['start'] ) . '@' . wp_parse_url( home_url(), PHP_URL_HOST ), 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ), 'DTSTART:' . gmdate( 'Ymd\THis\Z', $m['start'] ), 'DTEND:' . gmdate( 'Ymd\THis\Z', $m['start'] + 90 * MINUTE_IN_SECONDS ), 'SUMMARY:' . $esc( $m['home'] . ' - ' . $m['away'] ) );
	$hal = velo_match_venue( $m );
	$loc = $hal ? $hal['name'] : $m['location'];
	if ( $loc ) {
		$lines[] = 'LOCATION:' . $esc( $loc );
	}
	echo implode( "\r\n", array_merge( $lines, array( 'END:VEVENT', 'END:VCALENDAR', '' ) ) ); // phpcs:ignore
	exit;
} );
