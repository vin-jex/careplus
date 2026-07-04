<?php
/**
 * Template Name: Contact Page
 */
get_header(); ?>

<section class="section">
	<div class="container">
		<div class="contact-wrap">
			<div class="contact-info">
				<span class="eyebrow">Contact</span>
				<h2>Connecting You to Quality Care</h2>
				<p>Have questions or need assistance? Our dedicated team is here to guide you every step of the way and let us help you.</p>

				<div class="contact-item">
					<span><?php echo careplus_icon( 'mail' ); ?></span>
					<span><?php echo esc_html( get_option( 'careplus_email', 'hello@careplus.com' ) ); ?></span>
				</div>
				<div class="contact-item">
					<span><?php echo careplus_icon( 'phone' ); ?></span>
					<span><?php echo esc_html( get_option( 'careplus_phone', '+234-802-000-0000' ) ); ?></span>
				</div>
				<div class="contact-item">
					<span><?php echo careplus_icon( 'pin' ); ?></span>
					<span>Building 25, Sample Street, Anambra, Nigeria</span>
				</div>
				<div class="contact-item">
					<span><?php echo careplus_icon( 'clock' ); ?></span>
					<span>Open 24/7</span>
				</div>
			</div>

			<div class="contact-form">
				<h3>Get in touch with us</h3>

				<?php if ( isset( $_GET['contact'] ) && $_GET['contact'] === 'sent' ) : ?>
					<p style="color:#16a34a; font-weight:600;">Thanks - your message has been sent!</p>
				<?php endif; ?>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="careplus_contact">
					<?php wp_nonce_field( 'careplus_contact', 'careplus_contact_nonce' ); ?>

					<div class="form-row">
						<label for="name">Full Name</label>
						<input type="text" id="name" name="name" required>
					</div>
					<div class="form-row">
						<label for="email">Email</label>
						<input type="email" id="email" name="email" required>
					</div>
					<div class="form-row">
						<label for="phone">Phone</label>
						<input type="text" id="phone" name="phone">
					</div>
					<div class="form-row">
						<label for="message">Message</label>
						<textarea id="message" name="message" rows="4" required></textarea>
					</div>
					<button type="submit" class="btn btn-primary btn-block">Send Message</button>
				</form>
			</div>
		</div>
	</div>
</section>

<?php get_footer(); ?>

