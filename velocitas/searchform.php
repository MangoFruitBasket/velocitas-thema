<form role="search" class="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="sr" for="s">Zoeken</label><input type="search" id="s" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Zoek op de site"><button class="btn">Zoeken</button>
</form>
