<?php if ( post_password_required() ) { return; } ?>
<section class="comments" id="comments">
	<?php if ( have_comments() ) : ?><h2>Reacties</h2><ol><?php wp_list_comments( array( 'style' => 'ol', 'avatar_size' => 0 ) ); ?></ol><?php the_comments_pagination(); endif; ?>
	<?php comment_form(); ?>
</section>
