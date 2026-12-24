<?php
/**
 * Slides voor de banner. Titel, samenvatting (= tekst), uitgelichte afbeelding (= achtergrond)
 * en volgorde zijn de gewone WordPress-velden; de rest staat in het blok "Slide".
 */
defined( 'ABSPATH' ) || exit;

function velo_slide_types() {
	return array(
		'eigen'     => 'Eigen slide: titel, tekst en knoppen hieronder',
		'wedstrijd' => 'Volgende wedstrijd: wordt automatisch uit de agenda gevuld',
		'nieuws'    => 'Uitgelicht nieuws: wordt automatisch met het uitgelichte bericht gevuld',
	);
}

add_action( 'init', function () {
	register_post_type( 'velo_slide', array(
		'labels'          => array( 'name' => 'Slides', 'singular_name' => 'Slide', 'add_new' => 'Nieuwe slide', 'add_new_item' => 'Nieuwe slide', 'edit_item' => 'Slide bewerken', 'new_item' => 'Nieuwe slide', 'all_items' => 'Alle slides', 'not_found' => 'Nog geen slides', 'featured_image' => 'Achtergrondfoto', 'set_featured_image' => 'Achtergrondfoto kiezen', 'remove_featured_image' => 'Achtergrondfoto weghalen', 'use_featured_image' => 'Gebruik als achtergrondfoto', 'attributes' => 'Volgorde' ),
		'public'          => false,
		'show_ui'         => true,
		'menu_icon'       => 'dashicons-slides',
		'menu_position'   => 21,
		'capability_type' => 'page',
		'map_meta_cap'    => true,
		'supports'        => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
	) );
} );

/** De slides waar het thema mee begint. */
function velo_default_slides() {
	return array(
		array( 'type' => 'wedstrijd', 'title' => 'Volgende wedstrijd', 'text' => '', 'label' => 'Volgende wedstrijd', 'scene' => 'worp', 'b1t' => 'Bekijk het programma', 'b1u' => '/programma/', 'b2t' => '', 'b2u' => '', 'until' => '' ),
		array( 'type' => 'eigen', 'title' => 'Kom korfballen bij Velocitas', 'text' => 'Train een paar keer gratis mee en ontdek of het bij je past. Je bent welkom vanaf 3 jaar.', 'label' => 'Lid worden', 'scene' => 'korf', 'b1t' => 'Lid worden', 'b1u' => '/lid-worden/', 'b2t' => 'Eerst een keer meetrainen', 'b2u' => '/meedoen/', 'until' => '' ),
		array( 'type' => 'eigen', 'title' => 'Proost op 2027 en doe mee met de pubquiz', 'text' => 'Vrijdag 15 januari in de kantine. De nieuwjaarsreceptie begint om 19:00 uur, de pubquiz om 20:00 uur.', 'label' => 'Nieuwjaar', 'scene' => 'avond', 'b1t' => 'Bekijk de kalender', 'b1u' => '/kalender/', 'b2t' => '', 'b2u' => '', 'until' => '2027-01-15' ),
	);
}

/** Bij het activeren: zet de beginslides klaar, één keer. */
add_action( 'after_switch_theme', function () {
	if ( get_option( 'velo_slides_seeded' ) ) {
		return;
	}
	foreach ( velo_default_slides() as $i => $s ) {
		$id = wp_insert_post( array( 'post_type' => 'velo_slide', 'post_status' => 'publish', 'post_title' => $s['title'], 'post_excerpt' => $s['text'], 'menu_order' => $i + 1 ) );
		if ( $id && ! is_wp_error( $id ) ) {
			foreach ( array( 'type', 'label', 'scene', 'b1t', 'b1u', 'b2t', 'b2u', 'until' ) as $k ) {
				update_post_meta( $id, '_velo_' . $k, $s[ $k ] );
			}
		}
	}
	update_option( 'velo_slides_seeded', 1 );
} );

add_action( 'add_meta_boxes_velo_slide', function () {
	add_meta_box( 'velo_slide', 'Slide', 'velo_slide_box', 'velo_slide', 'normal', 'high' );
} );

function velo_slide_box( $post ) {
	$g = fn( $k ) => (string) get_post_meta( $post->ID, '_velo_' . $k, true );
	wp_nonce_field( 'velo_slide', 'velo_slide_nonce' );
	echo '<style>.velo-f{display:grid;grid-template-columns:170px 1fr;gap:12px 16px;align-items:center;max-width:760px}.velo-f input[type=text],.velo-f select{width:100%}.velo-f small{grid-column:2;margin-top:-8px;color:#646970}</style><div class="velo-f">';
	echo '<label for="velo_type">Soort</label><select id="velo_type" name="velo[type]">';
	foreach ( velo_slide_types() as $k => $t ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $g( 'type' ) ?: 'eigen', $k, false ) . '>' . esc_html( $t ) . '</option>';
	}
	echo '</select>';
	$f = array(
		'label' => array( 'Naam onder in de banner', 'Kort, bijvoorbeeld "Lid worden". Leeg = de titel.' ),
		'b1t'   => array( 'Tekst knop 1', '' ),
		'b1u'   => array( 'Link knop 1', 'Bijvoorbeeld /lid-worden/ of een volledig adres.' ),
		'b2t'   => array( 'Tekst knop 2', '' ),
		'b2u'   => array( 'Link knop 2', '' ),
	);
	foreach ( $f as $k => $l ) {
		echo '<label for="velo_' . esc_attr( $k ) . '">' . esc_html( $l[0] ) . '</label><input type="text" id="velo_' . esc_attr( $k ) . '" name="velo[' . esc_attr( $k ) . ']" value="' . esc_attr( $g( $k ) ) . '">';
		if ( $l[1] ) {
			echo '<small>' . esc_html( $l[1] ) . '</small>';
		}
	}
	echo '<label for="velo_until">Tonen tot en met</label><input type="date" id="velo_until" name="velo[until]" value="' . esc_attr( $g( 'until' ) ) . '" style="width:180px"><small>Leeg = altijd tonen.</small>';
	echo '<label for="velo_scene">Tekening zonder foto</label><select id="velo_scene" name="velo[scene]">';
	foreach ( array( 'worp' => 'Bal boven de korf', 'korf' => 'Korf van dichtbij', 'veld' => 'Veld van boven', 'avond' => 'Avond op de club' ) as $k => $t ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $g( 'scene' ), $k, false ) . '>' . esc_html( $t ) . '</option>';
	}
	echo '</select><small>Kies rechts een achtergrondfoto (liefst 1920 pixels breed of meer). Zonder foto zie je deze tekening.</small></div>';
}

add_action( 'save_post_velo_slide', function ( $id ) {
	if ( ! isset( $_POST['velo_slide_nonce'], $_POST['velo'] ) || ! wp_verify_nonce( sanitize_key( $_POST['velo_slide_nonce'] ), 'velo_slide' ) || ! current_user_can( 'edit_post', $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}
	$in = (array) wp_unslash( $_POST['velo'] ); // phpcs:ignore
	foreach ( array( 'type', 'label', 'scene', 'b1t', 'b1u', 'b2t', 'b2u', 'until' ) as $k ) {
		$v = is_string( $in[ $k ] ?? '' ) ? trim( $in[ $k ] ?? '' ) : '';
		$v = in_array( $k, array( 'b1u', 'b2u' ), true ) ? esc_url_raw( $v ) : sanitize_text_field( $v );
		if ( 'type' === $k && ! isset( velo_slide_types()[ $v ] ) ) {
			$v = 'eigen';
		}
		if ( 'until' === $k && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ) {
			$v = '';
		}
		update_post_meta( $id, '_velo_' . $k, $v );
	}
} );

/** Overzicht in het beheer: soort, volgorde en einddatum, op volgorde. */
add_filter( 'manage_velo_slide_posts_columns', fn( $c ) => array( 'cb' => $c['cb'], 'title' => 'Titel', 'velo_type' => 'Soort', 'velo_order' => 'Volgorde', 'velo_until' => 'Tonen tot en met' ) );
add_action( 'manage_velo_slide_posts_custom_column', function ( $col, $id ) {
	if ( 'velo_type' === $col ) {
		echo esc_html( strtok( velo_slide_types()[ get_post_meta( $id, '_velo_type', true ) ?: 'eigen' ], ':' ) );
	} elseif ( 'velo_order' === $col ) {
		echo (int) get_post( $id )->menu_order;
	} elseif ( 'velo_until' === $col ) {
		$u = get_post_meta( $id, '_velo_until', true );
		echo esc_html( $u ? $u . ( $u < wp_date( 'Y-m-d' ) ? ' (verlopen)' : '' ) : 'Altijd' );
	}
}, 10, 2 );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'velo_slide' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'ASC' ) );
	}
} );

/** Laat boven het overzicht zien welke wedstrijd het thema in de agenda vindt. */
add_action( 'admin_notices', function () {
	$s = get_current_screen();
	if ( ! $s || 'edit-velo_slide' !== $s->id ) {
		return;
	}
	$m   = velo_next_match();
	$err = get_option( 'velo_agenda_error' );
	if ( $m ) {
		echo '<div class="notice notice-success"><p>Volgende wedstrijd in de agenda: <strong>' . esc_html( $m['home'] . ' - ' . $m['away'] ) . '</strong>, ' . esc_html( velo_date( $m['start'], true ) . ( $m['allday'] ? '' : ' om ' . wp_date( 'H:i', $m['start'] ) ) ) . '.</p></div>';
	} else {
		echo '<div class="notice notice-warning"><p>Er staat geen komende wedstrijd van ' . esc_html( velo_opt( 'team' ) ) . ' in de agenda, dus de wedstrijdslide blijft verborgen.' . ( $err ? ' Laatste foutmelding: ' . esc_html( $err ) . '.' : '' ) . '</p></div>';
	}
} );

/** Geeft de slides die nu getoond moeten worden, helemaal ingevuld. */
function velo_get_slides() {
	$posts = get_posts( array( 'post_type' => 'velo_slide', 'post_status' => 'publish', 'numberposts' => 12, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'ASC' ) ) );
	$raw   = array();
	foreach ( $posts as $p ) {
		$s = array( 'id' => $p->ID, 'title' => get_the_title( $p ), 'text' => $p->post_excerpt );
		foreach ( array( 'type', 'label', 'scene', 'b1t', 'b1u', 'b2t', 'b2u', 'until' ) as $k ) {
			$s[ $k ] = (string) get_post_meta( $p->ID, '_velo_' . $k, true );
		}
		$raw[] = $s;
	}
	$raw = $raw ?: velo_default_slides();

	// De volgende wedstrijd hoort er altijd bij, ook als de slide is weggegooid.
	if ( ! in_array( 'wedstrijd', array_column( $raw, 'type' ), true ) ) {
		array_unshift( $raw, velo_default_slides()[0] );
	}
	$today = wp_date( 'Y-m-d' );
	$out   = array();
	foreach ( $raw as $s ) {
		if ( $s['until'] && $s['until'] < $today ) {
			continue;
		}
		$s['id']    = $s['id'] ?? 0;
		$s['match'] = null;
		$s['image'] = $s['id'] ? get_post_thumbnail_id( $s['id'] ) : 0;
		if ( 'wedstrijd' === $s['type'] ) {
			$s['match'] = velo_next_match();
			if ( ! $s['match'] ) {
				continue;
			}
		} elseif ( 'nieuws' === $s['type'] ) {
			$p = velo_featured_post();
			if ( ! $p ) {
				continue;
			}
			$s['title'] = get_the_title( $p );
			$s['text']  = wp_trim_words( get_the_excerpt( $p ), 24, '…' );
			$s['image'] = $s['image'] ?: get_post_thumbnail_id( $p );
			$s['b1t']   = $s['b1t'] ?: 'Lees het bericht';
			$s['b1u']   = $s['b1u'] ?: get_permalink( $p );
			$s['label'] = $s['label'] ?: 'Uitgelicht';
		}
		$s['label'] = $s['label'] ?: $s['title'];
		$out[]      = $s;
	}
	return $out;
}
