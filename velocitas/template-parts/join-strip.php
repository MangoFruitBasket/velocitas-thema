<?php
/** Groene strook onderaan. Teksten en knop: Customizer > Velocitas > Groene strook onderaan. */
$bold = trim( velo_opt( 'strip_bold' ) );
$text = trim( velo_opt( 'strip_text' ) );
$url  = velo_url( velo_opt( 'strip_link' ) );
$btn  = velo_opt( 'strip_button' ) && $url && trim( velo_opt( 'strip_label' ) );
if ( ! $btn && ! $bold && ! $text ) {
	return;
}
if ( $btn && is_page() && untrailingslashit( $url ) === untrailingslashit( get_permalink() ) ) {
	return;
}
?>
<aside class="strip"><div class="wrap">
	<?php if ( $bold || $text ) : ?><p><?php if ( $bold ) : ?><strong><?php echo esc_html( $bold ); ?></strong> <?php endif; echo esc_html( $text ); ?></p><?php endif; ?>
	<?php if ( $btn ) : ?><a class="btn" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( velo_opt( 'strip_label' ) ); ?></a><?php endif; ?>
</div></aside>
