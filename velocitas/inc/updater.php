<?php
/**
 * Updates via het gewone updatescherm van WordPress.
 *
 * Elke release in de GitHub-repository uit de regel "Update URI" in style.css bevat de zip
 * en update.json (gemaakt door build.py). WordPress kijkt twee keer per dag; dit bestand
 * geeft dan de inhoud van update.json door. Installeren doet WordPress zelf.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'update_themes_github.com', function ( $update, $theme, $stylesheet ) {
	if ( basename( get_template_directory() ) !== $stylesheet ) {
		return $update;
	}
	$repo = untrailingslashit( $theme['UpdateURI'] );
	$res  = wp_safe_remote_get( $repo . '/releases/latest/download/update.json', array( 'timeout' => 10 ) );
	if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
		return $update;
	}
	$m = json_decode( wp_remote_retrieve_body( $res ), true );
	foreach ( array( 'version', 'package', 'requires', 'requires_php' ) as $key ) {
		if ( ! is_array( $m ) || ! isset( $m[ $key ] ) || ! is_string( $m[ $key ] ) ) {
			return $update;
		}
	}
	// Alleen een zip uit een release van deze repository.
	if ( ! preg_match( '/^\d+(\.\d+)+$/', $m['version'] ) || 0 !== strpos( $m['package'], $repo . '/releases/download/' ) ) {
		return $update;
	}
	return array(
		'theme'        => $stylesheet,
		'version'      => $m['version'],
		'url'          => $repo . '/releases',
		'package'      => $m['package'],
		'requires'     => $m['requires'],
		'requires_php' => $m['requires_php'],
	);
}, 10, 3 );
