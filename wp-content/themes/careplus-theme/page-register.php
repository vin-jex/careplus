<?php
/**
 * Template: Register page (matches page-register.php slug -> /register)
 * Self-service sign-up for patients; creates the account and logs them in
 * (see careplus_handle_register() in functions.php).
 */
get_header( 'app' ); ?>

<div class="auth-page">
	<div class="container">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="auth-logo"><?php echo careplus_logo_img( 'site-logo-img--dark' ); ?></a>
		<div class="auth-wrap">
			<div class="auth-card">
				<h2>Create Your Account</h2>

				<?php if ( isset( $_GET['register'] ) && $_GET['register'] === 'failed' ) : ?>
					<p style="color:#dc2626; font-weight:600; text-align:center; margin-bottom:16px;">
						<?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['register_error'] ?? 'Could not create your account. Please try again.' ) ) ); ?>
					</p>
				<?php endif; ?>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="careplus_register">
					<?php wp_nonce_field( 'careplus_register', 'careplus_register_nonce' ); ?>

					<div class="auth-field">
						<label for="name"><?php echo careplus_icon( 'user-circle' ); ?> Full Name</label>
						<input type="text" id="name" name="name" required>
					</div>
					<div class="auth-field">
						<label for="email"><?php echo careplus_icon( 'mail' ); ?> Email</label>
						<input type="email" id="email" name="email" required>
					</div>
					<div class="auth-field">
						<label for="password"><?php echo careplus_icon( 'lock' ); ?> Password</label>
						<input type="password" id="password" name="password" minlength="8" required>
					</div>

					<button type="submit" class="btn btn-primary btn-block">Create Account</button>
				</form>

				<p class="auth-foot">Already have an account? <a href="<?php echo esc_url( home_url( '/login' ) ); ?>">Log In</a></p>
			</div>
		</div>
	</div>
</div>

<?php get_footer( 'app' ); ?>
