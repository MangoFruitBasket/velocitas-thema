<?php
/**
 * Velocitas thema.
 *
 * inc/agenda.php      leest de clubagenda en zoekt de eerstvolgende wedstrijd
 * inc/venue.php       zoekt de sporthal bij die wedstrijd
 * inc/slides.php      de slides in de grote banner op de homepage
 * inc/customizer.php  instellingen onder Weergave > Customizer > Velocitas
 * inc/helpers.php     kleine hulpfuncties voor de templates
 * inc/updater.php     nieuwe versies via GitHub
 */
defined( 'ABSPATH' ) || exit;

define( 'VELO_VERSION', '1.5.0' );

require get_template_directory() . '/inc/helpers.php';
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/agenda.php';
require get_template_directory() . '/inc/venue.php';
require get_template_directory() . '/inc/slides.php';
require get_template_directory() . '/inc/updater.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'custom-logo', array( 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'editor-color-palette', array(
		array( 'name' => 'Velocitas blauw', 'slug' => 'blauw', 'color' => '#006492' ),
		array( 'name' => 'Velocitas groen', 'slug' => 'groen', 'color' => '#089469' ),
		array( 'name' => 'Diepblauw', 'slug' => 'diep', 'color' => '#0c2f3d' ),
		array( 'name' => 'Accentkleur', 'slug' => 'geel', 'color' => velo_accent() ),
		array( 'name' => 'Lichtgroen', 'slug' => 'licht', 'color' => '#e9f6f1' ),
		array( 'name' => 'Wit', 'slug' => 'wit', 'color' => '#ffffff' ),
	) );
	add_image_size( 'velo-hero', 1920, 1200, false );
	register_nav_menus( array(
		'primary' => 'Hoofdmenu',
		'snel'    => 'Snel naar (homepage)',
		'footer'  => 'Voettekst',
	) );
} );

add_action( 'wp_enqueue_scripts', function () {
	$v = function ( $file ) {
		return VELO_VERSION . '.' . filemtime( get_template_directory() . $file );
	};
	wp_enqueue_style( 'velocitas', get_stylesheet_uri(), array(), $v( '/style.css' ) );
	if ( velo_accent() !== velo_defaults()['accent'] ) {
		wp_add_inline_style( 'velocitas', velo_accent_css( velo_accent() ) );
	}
	wp_enqueue_script( 'velocitas', get_template_directory_uri() . '/assets/theme.js', array(), $v( '/assets/theme.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_add_inline_script( 'velocitas', 'window.veloTeam=' . wp_json_encode( velo_opt( 'team' ) ) . ';', 'before' );
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
} );

add_filter( 'excerpt_length', fn() => 28 );
add_filter( 'excerpt_more', fn() => '…' );
