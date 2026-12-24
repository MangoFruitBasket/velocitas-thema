</main>
<?php if ( ! velo_is_landing() && ! is_page( 'lid-worden' ) ) { get_template_part( 'template-parts/join', 'strip' ); } ?>
<footer class="foot">
	<div class="wrap foot-in">
		<div class="foot-club">
			<?php velo_logo(); ?>
			<p>Korfbal bij Velocitas is ‘topsport’ voor iedereen. Prestatief en recreatief, zowel binnen als buiten het veld.</p>
			<?php velo_socials(); ?>
		</div>
		<div>
			<h2>Direct naar</h2>
			<?php velo_link_list( 'footer', array( 'Lid worden' => '/lid-worden/', 'Bestuur en commissies' => '/bestuur-commissies/', 'Route en adres' => '/contact-route/', 'Kantine huren' => '/kantine-huren/', 'Sponsor worden' => '/sponsoring/', 'Shop' => 'https://shop.sv-velocitas.nl/' ) ); ?>
		</div>
		<address>
			<h2>Kom langs</h2>
			<p><?php echo nl2br( esc_html( velo_opt( 'address' ) ) ); ?></p>
			<p><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', velo_opt( 'phone' ) ) ); ?>"><?php echo esc_html( velo_opt( 'phone' ) ); ?></a><br>
			<a href="mailto:<?php echo esc_attr( velo_opt( 'email' ) ); ?>"><?php echo esc_html( velo_opt( 'email' ) ); ?></a></p>
		</address>
	</div>
	<p class="wrap foot-c">© <?php echo esc_html( wp_date( 'Y' ) ); ?> SV Velocitas</p>
</footer>
<?php wp_footer(); ?>
</body>
</html>
