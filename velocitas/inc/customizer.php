<?php
defined( 'ABSPATH' ) || exit;

function velo_defaults() {
	return array(
		'accent'        => '#f7c442',
		'slide_seconds' => 10,
		'hero_height'   => 100,
		'team'          => 'Velocitas 1',
		'agenda_url'    => '',
		'featured_tag'  => 'uitgelicht',
		'featured_days' => 21,
		'strip_bold'    => 'Zelf een keer korfballen?',
		'strip_text'    => 'Je traint een paar keer gratis mee.',
		'strip_button'  => 1,
		'strip_label'   => 'Lid worden',
		'strip_link'    => '/lid-worden/',
		'logo_url'      => 'https://www.sv-velocitas.nl/wp-content/uploads/2018/02/VELOCITAS_LOGO_KLEUR_PNG-e1522106678929.png',
		'sponsor_image' => 'https://www.sv-velocitas.nl/wp-content/uploads/2021/10/download-1.png',
		'sponsor_name'  => '',
		'sponsor_link'  => '',
		'address'       => "Sportpark de Bloemerd\nBloemerd 7\n2353 BZ Leiderdorp",
		'phone'         => '071-5890940',
		'email'         => 'bestuur@sv-velocitas.nl',
		'join_email'    => 'meedoen@sv-velocitas.nl',
		'instagram'     => 'https://www.instagram.com/velocitas_korfbal/',
		'facebook'      => 'https://www.facebook.com/velocitas1950/',
		'youtube'       => 'https://www.youtube.com/@velocitasleiderdorp6441',
	);
}

function velo_opt( $key ) {
	return get_theme_mod( 'velo_' . $key, velo_defaults()[ $key ] ?? '' );
}

/** De accentkleur als #rrggbb; leeg of ongeldig = het clubgeel. */
function velo_accent() {
	$hex = strtolower( (string) sanitize_hex_color( velo_opt( 'accent' ) ) );
	if ( 4 === strlen( $hex ) ) {
		$hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
	}
	return $hex ? $hex : velo_defaults()['accent'];
}

/** Tekst op de accentkleur is donkerblauw, of wit als dat beter leesbaar is. Zelfde rekensom als in het voorbeeld onderaan. */
function velo_accent_css( $hex ) {
	$l = 0;
	foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
		$v  = hexdec( substr( $hex, 1 + 2 * $i, 2 ) ) / 255;
		$l += $w * ( $v <= 0.04045 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 ) );
	}
	return ':root{--geel:' . $hex . ';--geel-h:color-mix(in srgb,' . $hex . ' 82%,#fff);--op-geel:' . ( $l < 0.2 ? '#fff' : '#0c2f3d' ) . '}';
}

add_action( 'customize_register', function ( $c ) {
	/** Schuif met het percentage ernaast. */
	class Velo_Range_Control extends WP_Customize_Control {
		public $type = 'velo_range';
		public function render_content() {
			$id = '_customize-input-' . $this->id;
			echo '<label class="customize-control-title" for="' . esc_attr( $id ) . '">' . esc_html( $this->label ) . '</label><span class="description customize-control-description">' . esc_html( $this->description ) . '</span>';
			echo '<span style="display:flex;gap:12px;align-items:center"><input id="' . esc_attr( $id ) . '" type="range" min="60" max="100" step="1" style="flex:1" value="' . esc_attr( $this->value() ) . '" oninput="this.nextElementSibling.textContent=this.value+\'%\'" ';
			$this->link();
			echo '><output for="' . esc_attr( $id ) . '" style="min-width:44px;font-weight:600">' . esc_html( $this->value() ) . '%</output></span>';
		}
	}
	$c->add_panel( 'velo', array( 'title' => 'Velocitas', 'priority' => 20 ) );
	$sections = array(
		'kleuren' => array( 'Kleuren', array(
			'accent' => array( 'Accentkleur', 'color', 'Voor de knoppen en accenten, standaard het geel van de club. Een lichte kleur werkt het best, want in de banner staat ook tekst in deze kleur. De getekende korfbalplaatjes houden hun eigen geel.' ),
		) ),
		'banner'  => array( 'Banner en wedstrijd', array(
			'slide_seconds' => array( 'Seconden per slide', 'number', 'De slides zelf beheer je onder Slides in het beheermenu. 0 = niet automatisch doorschuiven.' ),
			'hero_height'   => array( 'Hoogte van de banner', 'range', '100% = het hele scherm. Je ziet het verschil meteen in het voorbeeld. De tekst krijgt altijd genoeg ruimte.' ),
			'team'          => array( 'Team in de wedstrijdslide', 'text', 'Precies zoals het team in de agenda staat.' ),
			'agenda_url'    => array( 'Adres van de agenda', 'url', 'Leeg = de agendafeed van deze site (/?feed=rss2mailchimp). Een iCal-adres (.ics) werkt ook en levert ook de locatie. Herhalende afspraken worden uit een iCal-adres niet gelezen.' ),
		) ),
		'nieuws'  => array( 'Uitgelicht nieuws', array(
			'featured_tag'  => array( 'Tag voor uitgelicht nieuws', 'text', 'Het nieuwste bericht met deze tag staat groot op de homepage. Is er geen, dan het laatste bericht.' ),
			'featured_days' => array( 'Maximaal aantal dagen uitgelicht', 'number', '0 = geen limiet.' ),
		) ),
		'strook'  => array( 'Groene strook onderaan', array(
			'strip_bold'   => array( 'Vetgedrukte tekst', 'text', 'De strook staat onderaan alle pagina’s en berichten, behalve op de homepage en op de pagina waar de knop naartoe gaat. Is alles leeg en de knop uit, dan verdwijnt de strook.' ),
			'strip_text'   => array( 'Tekst erachter', 'text', '' ),
			'strip_button' => array( 'Knop tonen', 'checkbox', '' ),
			'strip_label'  => array( 'Tekst op de knop', 'text', '' ),
			'strip_link'   => array( 'Adres van de knop', 'link', 'Een pagina van deze site, zoals /lid-worden/, of een volledig adres dat begint met https://.' ),
		) ),
		'sponsor' => array( 'Logo en hoofdsponsor', array(
			'logo_url'      => array( 'Adres van het clublogo', 'url', 'Maak dit leeg om het logo van Site-identiteit te gebruiken.' ),
			'sponsor_image' => array( 'Logo hoofdsponsor', 'image', '' ),
			'sponsor_name'  => array( 'Naam hoofdsponsor', 'text', '' ),
			'sponsor_link'  => array( 'Website hoofdsponsor', 'url', '' ),
		) ),
		'contact' => array( 'Contact en social media', array(
			'address'    => array( 'Adres', 'textarea', '' ),
			'phone'      => array( 'Telefoon', 'text', '' ),
			'email'      => array( 'E-mail', 'text', '' ),
			'join_email' => array( 'E-mail voor meetrainen', 'text', '' ),
			'instagram'  => array( 'Instagram', 'url', '' ),
			'facebook'   => array( 'Facebook', 'url', '' ),
			'youtube'    => array( 'YouTube', 'url', '' ),
		) ),
	);
	$clean = array( 'color' => 'sanitize_hex_color', 'checkbox' => fn( $v ) => $v ? 1 : 0, 'link' => 'velo_clean_link', 'number' => 'absint', 'range' => fn( $v ) => min( 100, max( 60, absint( $v ) ) ), 'url' => 'esc_url_raw', 'image' => 'esc_url_raw', 'textarea' => 'sanitize_textarea_field', 'text' => 'sanitize_text_field' );
	foreach ( $sections as $id => $s ) {
		$c->add_section( 'velo_' . $id, array( 'title' => $s[0], 'panel' => 'velo' ) );
		foreach ( $s[1] as $key => $f ) {
			$c->add_setting( 'velo_' . $key, array( 'default' => velo_defaults()[ $key ], 'sanitize_callback' => $clean[ $f[1] ], 'transport' => in_array( $f[1], array( 'range', 'color' ), true ) ? 'postMessage' : 'refresh' ) );
			$args = array( 'label' => $f[0], 'description' => $f[2], 'section' => 'velo_' . $id );
			if ( 'image' === $f[1] ) {
				$c->add_control( new WP_Customize_Image_Control( $c, 'velo_' . $key, $args ) );
			} elseif ( 'color' === $f[1] ) {
				$c->add_control( new WP_Customize_Color_Control( $c, 'velo_' . $key, $args ) );
			} elseif ( 'range' === $f[1] ) {
				$c->add_control( new Velo_Range_Control( $c, 'velo_' . $key, $args ) );
			} else {
				$c->add_control( 'velo_' . $key, $args + array( 'type' => 'link' === $f[1] ? 'text' : $f[1] ) );
			}
		}
	}
} );

/** "lid-worden" wordt "/lid-worden", "www.site.nl" wordt "https://www.site.nl". */
function velo_clean_link( $v ) {
	$v = trim( $v );
	if ( '' !== $v && ! preg_match( '~^(?:[/#?]|[a-z][a-z0-9+.-]*:)~i', $v ) ) {
		$v = ( preg_match( '~^[^/]+\.[a-z]{2,}(?:/|$)~i', $v ) ? 'https://' : '/' ) . $v;
	}
	return esc_url_raw( $v );
}

/** De strook staat niet op de homepage: toon in het voorbeeld een pagina waar hij wel staat. */
add_action( 'customize_controls_print_footer_scripts', function () {
	$page = get_page_by_path( 'nieuwsberichten' );
	$post = $page ? array( $page ) : get_posts( array( 'numberposts' => 1 ) );
	if ( $post ) {
		echo '<script>wp.customize.section("velo_strook",function(s){s.expanded.bind(function(open){if(open){wp.customize.previewer.previewUrl.set(' . wp_json_encode( get_permalink( $post[0] ) ) . ');}});});</script>';
	}
} );

/** Laat de bannerhoogte en de accentkleur direct meebewegen in het voorbeeld. */
add_action( 'customize_preview_init', function () {
	wp_enqueue_script( 'customize-preview' );
	wp_add_inline_script( 'customize-preview', "wp.customize('velo_hero_height',function(s){s.bind(function(v){var h=document.querySelector('.hero');if(h){h.style.setProperty('--hoogte',v);}});});" );
	wp_add_inline_script( 'customize-preview', "wp.customize('velo_accent',function(s){s.bind(function(v){v=/^#[0-9a-f]{6}$/i.test(v)?v:'" . velo_defaults()['accent'] . "';var l=0,r=document.documentElement.style;[.2126,.7152,.0722].forEach(function(w,i){var c=parseInt(v.substr(1+2*i,2),16)/255;l+=w*(c<=.04045?c/12.92:Math.pow((c+.055)/1.055,2.4));});r.setProperty('--geel',v);r.setProperty('--geel-h','color-mix(in srgb,'+v+' 82%,#fff)');r.setProperty('--op-geel',l<.2?'#fff':'#0c2f3d');});});" );
} );
