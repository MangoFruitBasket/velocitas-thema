<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#006492">
<?php wp_head(); ?>
</head>
<body <?php body_class( velo_is_landing() ? 'landing' : '' ); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#content">Ga naar de inhoud</a>
<header class="top">
	<div class="wrap top-in">
		<?php velo_logo(); ?>
		<nav class="nav" id="nav" aria-label="Hoofdmenu"><?php velo_primary_nav(); ?></nav>
		<a class="btn btn-join" href="<?php echo esc_url( home_url( '/lid-worden/' ) ); ?>">Lid worden</a>
		<button class="burger" type="button" aria-expanded="false" aria-controls="nav"><span class="sr">Menu</span><i></i><i></i><i></i></button>
	</div>
</header>
<main id="content">
