<?php
$slides = velo_get_slides();
if ( ! $slides ) {
	return;
}
$many = count( $slides ) > 1;
?>
<section class="hero" data-seconds="<?php echo absint( velo_opt( 'slide_seconds' ) ); ?>" aria-roledescription="carrousel" aria-label="Uitgelicht bij Velocitas" style="--s:<?php echo absint( velo_opt( 'slide_seconds' ) ); ?>s;--hoogte:<?php echo absint( velo_opt( 'hero_height' ) ); ?>">
	<h1 class="sr"><?php bloginfo( 'name' ); ?>, korfbal in Leiderdorp</h1>
	<svg width="0" height="0" style="position:absolute" aria-hidden="true"><filter id="logo-wit" color-interpolation-filters="sRGB"><feColorMatrix values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  -.3 -.59 -.11 1 0"/><feComponentTransfer><feFuncA type="linear" slope="2.1" intercept="-.06"/></feComponentTransfer></filter></svg>
	<div class="slides">
	<?php foreach ( $slides as $i => $s ) : $m = $s['match']; ?>
		<article class="slide<?php echo $i ? '' : ' on'; ?><?php echo $s['image'] ? ' photo' : ''; ?><?php echo $m ? ' is-match' : ''; ?>" id="slide-<?php echo (int) $i; ?>" aria-roledescription="slide" aria-label="<?php echo esc_attr( ( $i + 1 ) . ' van ' . count( $slides ) ); ?>"<?php echo $i ? ' inert' : ''; ?>>
			<?php
			if ( $s['image'] ) {
				echo wp_get_attachment_image( $s['image'], 'velo-hero', false, array( 'class' => 'bg', 'alt' => '', 'sizes' => '100vw', 'loading' => $i ? 'lazy' : 'eager', 'fetchpriority' => $i ? 'low' : 'high' ) );
			} else {
				echo '<img class="bg" src="' . esc_url( velo_scene( $s['scene'] ) ) . '" alt="" width="1600" height="1000" loading="' . ( $i ? 'lazy' : 'eager' ) . '">';
			}
			?>
			<div class="wrap slide-in">
			<?php if ( $m ) : ?>
				<?php
				$hal  = velo_match_venue( $m ) ?: ( $m['location'] ? array( 'name' => $m['location'], 'route' => '' ) : null );
				$logo = velo_club_logo( $m['at_home'] ? $m['away'] : $m['home'] );
				$own  = $m['at_home'] ? 'home' : 'away';
				$wide = 0;
				foreach ( array( 'home', 'away' ) as $side ) {
					$wide = max( $wide, mb_strlen( $m[ $side ] ) * .54 + ( $logo && $side !== $own ? ( $logo['wide'] ? 2.6 : 1.6 ) : 0 ) );
				}
				?>
				<p class="lead"><?php echo esc_html( $s['title'] ); ?> <b class="count" data-day="<?php echo esc_attr( wp_date( 'Y-m-d', $m['start'] ) ); ?>"><?php echo esc_html( velo_days_until( $m['start'] ) ); ?></b></p>
				<h2 class="teams" style="--w:<?php echo esc_attr( number_format( $wide, 2, '.', '' ) ); ?>">
				<?php foreach ( array( 'home', 'away' ) as $side ) : ?>
					<span class="side"><?php echo esc_html( $m[ $side ] ); ?><?php if ( $logo && $side !== $own ) : ?><i class="crest<?php echo ( $logo['plain'] ? ' plain' : '' ) . ( $logo['wide'] ? ' wide' : '' ); ?>"><?php echo wp_get_attachment_image( $logo['image'], 'medium', false, array( 'alt' => '', 'loading' => 'eager', 'sizes' => '180px' ) ); ?></i><?php endif; ?></span>
					<?php if ( 'home' === $side ) : ?><small>tegen</small><?php endif; ?>
				<?php endforeach; ?>
				</h2>
				<dl class="facts">
					<div><dt>Datum</dt><dd><time datetime="<?php echo esc_attr( wp_date( 'c', $m['start'] ) ); ?>"><?php echo esc_html( velo_date( $m['start'], true ) ); ?></time></dd></div>
					<?php if ( ! $m['allday'] ) : ?><div><dt>Aanvang</dt><dd><?php echo esc_html( wp_date( 'H:i', $m['start'] ) ); ?> uur</dd></div><?php endif; ?>
					<?php if ( $hal ) : ?>
					<div><dt><?php echo $m['at_home'] ? 'Thuiswedstrijd' : 'Uitwedstrijd'; ?></dt><dd><?php if ( $hal['route'] ) : ?><a href="<?php echo esc_url( $hal['route'] ); ?>" target="_blank" rel="noopener" title="Route naar <?php echo esc_attr( $hal['name'] ); ?>"><?php echo esc_html( $hal['name'] ); ?></a><?php else : echo esc_html( $hal['name'] ); endif; ?></dd></div>
					<?php else : ?>
					<div><dt>Waar</dt><dd><?php echo $m['at_home'] ? 'Thuis' : 'Uit'; ?></dd></div>
					<?php endif; ?>
				</dl>
			<?php else : ?>
				<h2><?php echo esc_html( $s['title'] ); ?></h2>
				<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
			<?php endif; ?>
				<p class="btns">
				<?php if ( $s['b1t'] && $s['b1u'] ) : ?><a class="btn<?php echo $m ? ' btn-white' : ''; ?>" href="<?php echo esc_url( velo_url( $s['b1u'] ) ); ?>"><?php echo esc_html( $s['b1t'] ); ?></a><?php endif; ?>
				<?php if ( $s['b2t'] && $s['b2u'] ) : ?><a class="btn btn-line" href="<?php echo esc_url( velo_url( $s['b2u'] ) ); ?>"><?php echo esc_html( $s['b2t'] ); ?></a><?php endif; ?>
				<?php if ( $m ) : ?><a class="btn btn-line" href="<?php echo esc_url( home_url( '/?velo_ics=1' ) ); ?>" rel="nofollow">Zet in je agenda</a><?php endif; ?>
				</p>
			</div>
		</article>
	<?php endforeach; ?>
	</div>
	<?php if ( $many ) : ?>
	<div class="wrap tabs">
		<?php foreach ( $slides as $i => $s ) : ?>
		<button type="button" class="tab<?php echo $i ? '' : ' on'; ?>" aria-controls="slide-<?php echo (int) $i; ?>"<?php echo $i ? '' : ' aria-current="true"'; ?>><i></i><span><?php echo esc_html( $s['label'] ); ?></span></button>
		<?php endforeach; ?>
		<button type="button" class="pause" aria-label="Automatisch doorschuiven stoppen"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path class="p1" d="M7 5h4v14H7zM14 5h4v14h-4z"/><path class="p2" d="M8 4.500v15l12-7.500z"/></svg></button>
	</div>
	<?php endif; ?>
</section>
