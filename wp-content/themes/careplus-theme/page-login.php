<?php
/**
 * Template: Login page (matches page-login.php slug -> /login)
 * Uses the minimal "app" header/footer -- no public nav/footer chrome on
 * an auth page.
 */
get_header( 'app' ); ?>

<div class="auth-page">
	<div class="container">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="auth-logo"><?php echo careplus_logo_img( 'site-logo-img--dark' ); ?></a>
		<div class="auth-wrap">
			<div class="auth-card">
				<h2>Hello! Welcome Back</h2>

				<?php if ( isset( $_GET['login'] ) && $_GET['login'] === 'failed' ) : ?>
					<p style="color:#dc2626; font-weight:600; text-align:center; margin-bottom:16px;">
						Incorrect email or password. Please try again.
					</p>
				<?php endif; ?>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="careplus_login">
					<?php wp_nonce_field( 'careplus_login', 'careplus_login_nonce' ); ?>

					<div class="auth-field">
						<label for="email"><?php echo careplus_icon( 'mail' ); ?> Email</label>
						<input type="email" id="email" name="email" required>
					</div>
					<div class="auth-field">
						<label for="password"><?php echo careplus_icon( 'lock' ); ?> Password</label>
						<input type="password" id="password" name="password" required>
					</div>

					<div class="auth-row">
						<label style="display:flex; align-items:center; gap:6px; font-weight:500;">
							<input type="checkbox" name="remember" style="width:auto;"> Remember Me
						</label>
						<a href="<?php echo esc_url( home_url( '/forgot-password' ) ); ?>">Reset Password!</a>
					</div>

					<button type="submit" class="btn btn-primary btn-block">Login</button>
				</form>

				<p class="auth-foot">Don't have an account? <a href="<?php echo esc_url( home_url( '/register' ) ); ?>">Create Account</a></p>
			</div>
		</div>
	</div>
</div>

<?php get_footer( 'app' ); ?>

