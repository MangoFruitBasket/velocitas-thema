<?php get_header(); while ( have_posts() ) : the_post(); ?>
<?php
$pic  = has_post_thumbnail() ? wp_get_attachment_metadata( get_post_thumbnail_id() ) : array();
$tall = ! empty( $pic['height'] ) && $pic['height'] > $pic['width'];
?>
<article <?php post_class( has_post_thumbnail() ? 'story has-pic' : 'story' ); ?>>
	<div class="title-band"><div class="wrap<?php echo has_post_thumbnail() ? '' : ' narrow'; ?>">
		<?php velo_breadcrumbs(); ?>
		<h1><?php the_title(); ?></h1>
		<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( velo_post_date() ); ?></time>
	</div></div>
	<?php if ( has_post_thumbnail() ) : ?><div class="wrap story-pic<?php echo $tall ? ' tall' : ''; ?>"><?php the_post_thumbnail( 'velo-hero', array( 'loading' => 'eager', 'sizes' => '(min-width:1320px) 1224px, 100vw' ) ); ?></div><?php endif; ?>
	<div class="wrap narrow entry"><?php the_content(); wp_link_pages(); ?></div>
	<div class="wrap narrow"><?php the_post_navigation( array( 'prev_text' => '<small>Vorig bericht</small>%title', 'next_text' => '<small>Volgend bericht</small>%title' ) ); ?>
	<?php if ( comments_open() || get_comments_number() ) { comments_template(); } ?></div>
</article>
<?php endwhile; get_footer();
