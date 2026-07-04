<?php
/**
 * Template: Reset Password (page-reset-password.php -> /reset-password)
 * Reached via the link in the email sent by careplus_handle_forgot_password().
 */
$key        = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) );
$login      = sanitize_text_field( wp_unslash( $_GET['login'] ?? '' ) );
$valid_user = ( $key && $login ) ? check_password_reset_key( $key, $login ) : null;

get_header( 'app' ); ?>

<div class="auth-page">
	<div class="container">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="auth-logo"><?php echo careplus_logo_img( 'site-logo-img--dark' ); ?></a>
		<div class="auth-wrap">
			<div class="auth-card">
				<h2>Set a New Password</h2>

				<?php if ( ! $key || ! $login || is_wp_error( $valid_user ) ) : ?>
					<p style="text-align:center;">This password reset link is invalid or has expired.</p>
					<p class="auth-foot"><a href="<?php echo esc_url( home_url( '/forgot-password' ) ); ?>">Request a new one</a></p>
				<?php else : ?>
					<?php echo careplus_notice(); ?>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="careplus_reset_password">
						<input type="hidden" name="key" value="<?php echo esc_attr( $key ); ?>">
						<input type="hidden" name="login" value="<?php echo esc_attr( $login ); ?>">
						<?php wp_nonce_field( 'careplus_reset', 'careplus_reset_nonce' ); ?>

						<div class="auth-field">
							<label for="password"><?php echo careplus_icon( 'lock' ); ?> New Password</label>
							<input type="password" id="password" name="password" minlength="8" required>
						</div>
						<div class="auth-field">
							<label for="password_confirm"><?php echo careplus_icon( 'lock' ); ?> Confirm Password</label>
							<input type="password" id="password_confirm" name="password_confirm" minlength="8" required>
						</div>
						<button type="submit" class="btn btn-primary btn-block">Reset Password</button>
					</form>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>

<?php get_footer( 'app' ); ?>
