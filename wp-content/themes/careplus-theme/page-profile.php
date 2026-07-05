<?php
/**
 * Template: Profile / Settings (page-profile.php -> /profile)
 * Real data from GET /me; saves via PUT /me (see careplus_handle_update_profile in functions.php).
 */
careplus_require_role();

$me      = careplus_api_get( '/me' );
$doctor  = $me['doctor_profile'] ?? null;
$is_doc  = current_user_can( 'ham_doctor' );
$is_admin = current_user_can( 'ham_manage' );

$portal_label = $is_admin ? 'Admin Portal' : ( $is_doc ? 'Doctor Portal' : 'Patient Portal' );
$back_to      = $is_admin ? '/admin-dashboard' : ( $is_doc ? '/doctor-dashboard' : '/patient-dashboard' );

// Same nav as the role's dashboard, so Profile is just another tab in the
// same persistent shell instead of stripping the sidebar down to two links.
if ( $is_admin ) {
	$nav_items = array(
		array( 'icon' => 'home', 'section' => 'dashboard', 'label' => 'Dashboard' ),
		array( 'icon' => 'calendar', 'section' => 'appointments', 'label' => 'Appointments' ),
		array( 'icon' => 'id-card', 'section' => 'doctors', 'label' => 'Doctors' ),
		array( 'icon' => 'building', 'section' => 'departments', 'label' => 'Departments' ),
		array( 'icon' => 'users', 'section' => 'users', 'label' => 'Users' ),
		array( 'icon' => 'clipboard', 'section' => 'services', 'label' => 'Services' ),
		array( 'icon' => 'megaphone', 'section' => 'news', 'label' => 'News &amp; Announcements' ),
		array( 'icon' => 'chart', 'section' => 'reports', 'label' => 'Reports' ),
	);
} elseif ( $is_doc ) {
	$nav_items = array(
		array( 'icon' => 'home', 'section' => 'dashboard', 'label' => 'Dashboard' ),
		array( 'icon' => 'calendar', 'section' => 'upcoming', 'label' => 'Upcoming Appointment' ),
		array( 'icon' => 'clock', 'section' => 'history', 'label' => 'Appointment History' ),
		array( 'icon' => 'calendar', 'section' => 'availability', 'label' => 'Manage Availability' ),
		array( 'icon' => 'users', 'section' => 'patients', 'label' => 'Patient Info' ),
	);
} else {
	$nav_items = array(
		array( 'icon' => 'home', 'section' => 'dashboard', 'label' => 'Dashboard' ),
		array( 'icon' => 'calendar', 'section' => 'appointments', 'label' => 'My Appointment' ),
		array( 'icon' => 'clock', 'section' => 'history', 'label' => 'Appointment History' ),
		array( 'icon' => 'id-card', 'section' => 'doctors', 'label' => 'Doctors' ),
	);
}

get_header( 'app' ); ?>

<div class="dashboard-wrap">
	<div class="dashboard-sidebar-backdrop"></div>
	<aside class="dashboard-sidebar">
		<div class="brand-row">
			<div class="brand"><?php echo careplus_logo_svg(); ?></div>
			<button type="button" class="dashboard-sidebar-close" aria-label="Close menu"><?php echo careplus_icon('close'); ?></button>
		</div>

		<nav class="dashboard-nav">
			<?php foreach ( $nav_items as $item ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'section', $item['section'], home_url( $back_to ) ) ); ?>"><?php echo careplus_icon( $item['icon'] ); ?> <?php echo $item['label']; // phpcs:ignore ?></a>
			<?php endforeach; ?>
			<a href="#" class="active"><?php echo careplus_icon('user-circle'); ?> Profile / Settings</a>
			<a href="<?php echo esc_url( wp_logout_url( home_url( '/login' ) ) ); ?>" class="dashboard-nav-logout" data-confirm="You will be signed out of your account." data-confirm-title="Log out?" data-confirm-label="Log Out"><?php echo careplus_icon('logout'); ?> Logout</a>
		</nav>
	</aside>

	<div class="dashboard-topbar">
		<div class="topbar-left">
			<button type="button" class="dashboard-nav-toggle" aria-label="Menu" aria-expanded="false"><?php echo careplus_icon('menu'); ?></button>
			<span class="topbar-title"><?php echo esc_html( $portal_label ); ?></span>
		</div>
		<div class="topbar-user">
			<a href="<?php echo esc_url( home_url( '/profile' ) ); ?>" class="topbar-user-link">
				<div class="avatar"><?php echo esc_html( careplus_initials( $doctor['name'] ?? $me['name'] ?? '' ) ); ?></div>
				<span>
					<span class="topbar-user-name"><?php echo esc_html( $doctor['name'] ?? $me['name'] ?? '' ); ?></span>
					<span class="topbar-user-role"><?php echo esc_html( $doctor['specialty'] ?? ucfirst( $me['role'] ?? '' ) ); ?></span>
				</span>
			</a>
			<a href="<?php echo esc_url( wp_logout_url( home_url( '/login' ) ) ); ?>" class="topbar-logout" aria-label="Logout" data-confirm="You will be signed out of your account." data-confirm-title="Log out?" data-confirm-label="Log Out"><?php echo careplus_icon('logout'); ?></a>
		</div>
	</div>

	<main class="dashboard-main">
		<div class="dashboard-header"><h1>Profile</h1></div>

		<?php echo careplus_notice(); ?>

		<div class="profile-card">
			<div class="profile-head">
				<div class="avatar doctor-avatar" style="width:56px;height:56px;border-radius:50%;background:var(--blue);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;"><?php echo esc_html( careplus_initials( $doctor['name'] ?? $me['name'] ?? '' ) ); ?></div>
				<div>
					<strong style="display:block;"><?php echo esc_html( $doctor['name'] ?? $me['name'] ?? '' ); ?></strong>
					<span style="color:var(--text-muted); font-size:13px;"><?php echo esc_html( $doctor['specialty'] ?? ucfirst( $me['role'] ?? '' ) ); ?></span>
				</div>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="careplus_profile">
				<?php wp_nonce_field( 'careplus_profile' ); ?>
				<div class="profile-grid">
					<div class="form-row">
						<label>Name</label>
						<input type="text" name="name" value="<?php echo esc_attr( $me['name'] ?? '' ); ?>">
					</div>
					<?php if ( $is_doc ) : ?>
						<div class="form-row">
							<label>Phone No</label>
							<input type="text" name="phone" value="<?php echo esc_attr( $doctor['phone'] ?? '' ); ?>">
						</div>
					<?php endif; ?>
					<div class="form-row">
						<label>Email</label>
						<input type="email" name="email" value="<?php echo esc_attr( $me['email'] ?? '' ); ?>">
					</div>
					<div class="form-row">
						<label>New Password (leave blank to keep current)</label>
						<input type="password" name="password" placeholder="••••••••">
					</div>
					<?php if ( $is_doc ) : ?>
						<div class="form-row">
							<label>Department</label>
							<input type="text" value="<?php echo esc_attr( $doctor['departments'][0]['name'] ?? '' ); ?>" disabled>
						</div>
						<div class="form-row">
							<label>Specialty</label>
							<input type="text" name="specialty" value="<?php echo esc_attr( $doctor['specialty'] ?? '' ); ?>">
						</div>
						<div class="form-row">
							<label>Qualification</label>
							<input type="text" name="qualification" value="<?php echo esc_attr( $doctor['qualification'] ?? '' ); ?>">
						</div>
					<?php endif; ?>
				</div>
				<?php if ( $is_doc ) : ?>
					<div class="form-row">
						<label>Bio</label>
						<textarea disabled><?php echo esc_textarea( $doctor['bio'] ?? '' ); ?></textarea>
						<p class="muted" style="margin-top:6px;">Bio is set by the administrator from the Doctors panel.</p>
					</div>
				<?php endif; ?>
				<button type="submit" class="btn btn-primary btn-block">Save Changes</button>
			</form>
		</div>
	</main>
</div>

<?php get_footer( 'app' ); ?>
