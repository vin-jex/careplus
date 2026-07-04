<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<footer class="site-footer">
	<div class="container">
		<div class="footer-grid">
			<div class="footer-brand">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo careplus_logo_img(); ?></a>
				<p>Transforming healthcare through intelligent hospital management. Quality care, powered by technology.</p>
			</div>
			<div>
				<h4>Quick Links</h4>
				<ul>
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a></li>
					<li><a href="<?php echo esc_url( home_url( '/about' ) ); ?>">About</a></li>
					<li><a href="<?php echo esc_url( home_url( '/medical-services' ) ); ?>">Medical Services</a></li>
					<li><a href="<?php echo esc_url( home_url( '/our-doctors' ) ); ?>">Our Doctors</a></li>
					<li><a href="<?php echo esc_url( home_url( '/contact' ) ); ?>">Contact</a></li>
				</ul>
			</div>
			<div>
				<h4>Support</h4>
				<ul>
					<li><a href="<?php echo esc_url( home_url( '/faq' ) ); ?>">FAQ</a></li>
					<li><a href="<?php echo esc_url( home_url( '/book-appointment' ) ); ?>">Book Appointment</a></li>
					<li><a href="<?php echo esc_url( home_url( '/privacy-policy' ) ); ?>">Privacy Policy</a></li>
					<li><a href="<?php echo esc_url( home_url( '/terms-and-conditions' ) ); ?>">Terms &amp; Conditions</a></li>
				</ul>
			</div>
			<div>
				<h4>Contact</h4>
				<ul class="footer-contact">
					<li><?php echo careplus_icon( 'mail' ); ?> <?php echo esc_html( get_option( 'careplus_email', 'hello@careplus.com' ) ); ?></li>
					<li><?php echo careplus_icon( 'phone' ); ?> <?php echo esc_html( get_option( 'careplus_phone', '+234-802-000-0000' ) ); ?></li>
					<li><?php echo careplus_icon( 'clock' ); ?> Open 24/7</li>
				</ul>
			</div>
		</div>
		<div class="footer-bottom">
			<span>&copy; <?php echo esc_html( date( 'Y' ) ); ?> CarePlus Hospital. All rights reserved.</span>
			<div class="footer-legal">
				<a href="<?php echo esc_url( home_url( '/privacy-policy' ) ); ?>">Privacy Policy</a>
				<a href="<?php echo esc_url( home_url( '/terms-and-conditions' ) ); ?>">Terms &amp; Conditions</a>
			</div>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
