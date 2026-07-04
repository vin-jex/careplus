<?php
/**
 * Template: Forgot Password (page-forgot-password.php -> /forgot-password)
 * Sends WordPress's own reset email, but pointed at /reset-password
 * (see the retrieve_password_message filter in functions.php).
 */
get_header( 'app' ); ?>

<div class="auth-page">
	<div class="container">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="auth-logo"><?php echo careplus_logo_img( 'site-logo-img--dark' ); ?></a>
		<div class="auth-wrap">
			<div class="auth-card">
				<h2>Reset Your Password</h2>

				<?php if ( isset( $_GET['sent'] ) ) : ?>
					<p style="text-align:center;">If an account exists for that email, we've sent a link to reset your password. Check your inbox.</p>
					<p class="auth-foot"><a href="<?php echo esc_url( home_url( '/login' ) ); ?>">Back to Login</a></p>
				<?php else : ?>
					<?php echo careplus_notice(); ?>
					<p class="muted" style="text-align:center; margin-bottom:20px;">Enter the email address on your account and we'll send you a link to reset your password.</p>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="careplus_forgot_password">
						<?php wp_nonce_field( 'careplus_forgot', 'careplus_forgot_nonce' ); ?>
						<div class="auth-field">
							<label for="user_login"><?php echo careplus_icon( 'mail' ); ?> Email</label>
							<input type="email" id="user_login" name="user_login" required>
						</div>
						<button type="submit" class="btn btn-primary btn-block">Send Reset Link</button>
					</form>

					<p class="auth-foot">Remembered your password? <a href="<?php echo esc_url( home_url( '/login' ) ); ?>">Log In</a></p>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>

<?php get_footer( 'app' ); ?>
