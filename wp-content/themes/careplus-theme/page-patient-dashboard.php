<?php
/**
 * Template: Patient Dashboard (page-patient-dashboard.php -> /patient-dashboard)
 * Real data from the Hospital Appointment Manager REST API (see functions.php).
 */
careplus_require_role();

$me          = careplus_api_get( '/me' );
$appointments = careplus_api_get( '/appointments' );
$history     = careplus_api_get( '/appointments', array( 'past' => 1 ) );
$doctors     = careplus_api_get( '/doctors' );

function careplus_cancel_link( $apt ) {
	if ( ! in_array( $apt['status'], array( 'pending', 'approved' ), true ) ) {
		return '';
	}
	$url = wp_nonce_url(
		admin_url( 'admin-post.php?action=careplus_appointment_status&id=' . $apt['id'] . '&status=cancelled' ),
		'careplus_appointment_status_' . $apt['id']
	);
	return '<a href="' . esc_url( $url ) . '" class="action-link" data-confirm="Your appointment request will be cancelled." data-confirm-title="Cancel appointment?" data-confirm-label="Yes, Cancel">Cancel</a>';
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
			<a href="#" data-section="dashboard" class="active"><?php echo careplus_icon('home'); ?> Dashboard</a>
			<a href="#" data-section="appointments"><?php echo careplus_icon('calendar'); ?> My Appointment</a>
			<a href="#" data-section="history"><?php echo careplus_icon('clock'); ?> Appointment History</a>
			<a href="#" data-section="doctors"><?php echo careplus_icon('id-card'); ?> Doctors</a>
			<a href="<?php echo esc_url( home_url( '/profile' ) ); ?>"><?php echo careplus_icon('user-circle'); ?> Profile / Settings</a>
			<a href="<?php echo esc_url( wp_logout_url( home_url( '/login' ) ) ); ?>" class="dashboard-nav-logout" data-confirm="You will be signed out of your account." data-confirm-title="Log out?" data-confirm-label="Log Out"><?php echo careplus_icon('logout'); ?> Logout</a>
		</nav>
	</aside>

	<div class="dashboard-topbar">
		<div class="topbar-left">
			<button type="button" class="dashboard-nav-toggle" aria-label="Menu" aria-expanded="false"><?php echo careplus_icon('menu'); ?></button>
			<span class="topbar-title">Patient Portal</span>
		</div>
		<div class="topbar-user">
			<a href="<?php echo esc_url( home_url( '/profile' ) ); ?>" class="topbar-user-link">
				<div class="avatar"><?php echo esc_html( careplus_initials( $me['name'] ?? '' ) ); ?></div>
				<span>
					<span class="topbar-user-name"><?php echo esc_html( $me['name'] ?? '' ); ?></span>
					<span class="topbar-user-role">Patient</span>
				</span>
			</a>
			<a href="<?php echo esc_url( wp_logout_url( home_url( '/login' ) ) ); ?>" class="topbar-logout" aria-label="Logout" data-confirm="You will be signed out of your account." data-confirm-title="Log out?" data-confirm-label="Log Out"><?php echo careplus_icon('logout'); ?></a>
		</div>
	</div>

	<main class="dashboard-main">

		<?php echo careplus_notice(); ?>

		<div class="dashboard-section" data-section="dashboard">
			<div class="dashboard-header">
				<h1>My Dashboard</h1>
				<a href="<?php echo esc_url( home_url( '/book-appointment' ) ); ?>" class="btn btn-primary btn-sm">+ Book Appointment</a>
			</div>

			<div class="panel">
				<div class="panel-head"><h3>My Appointments</h3></div>
				<table class="data-table">
					<thead><tr><th>Doctor</th><th>Date / Time</th><th>Status</th><th>Action</th></tr></thead>
					<tbody>
						<?php if ( ! $appointments ) : ?>
							<tr><td colspan="4">You have no appointments yet.</td></tr>
						<?php endif; ?>
						<?php foreach ( array_slice( $appointments, 0, 5 ) as $apt ) : ?>
							<tr>
								<td><?php echo esc_html( $apt['doctor']['name'] ?? '-' ); ?></td>
								<td><?php echo esc_html( careplus_fmt_datetime( $apt['date'], $apt['time'] ) ); ?></td>
								<td><?php echo careplus_status_badge( $apt['status'] ); // phpcs:ignore ?></td>
								<td><?php echo careplus_cancel_link( $apt ); // phpcs:ignore ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="panel">
				<div class="panel-head"><h3>Appointment History</h3></div>
				<table class="data-table">
					<thead><tr><th>ID</th><th>Date / Time</th><th>Doctor Name</th><th>Appointment Type</th></tr></thead>
					<tbody>
						<?php if ( ! $history ) : ?>
							<tr><td colspan="4">No past appointments yet.</td></tr>
						<?php endif; ?>
						<?php foreach ( array_slice( $history, 0, 5 ) as $apt ) : ?>
							<tr>
								<td><?php echo esc_html( $apt['reference'] ); ?></td>
								<td><?php echo esc_html( careplus_fmt_datetime( $apt['date'], $apt['time'] ) ); ?></td>
								<td><?php echo esc_html( $apt['doctor']['name'] ?? '-' ); ?><?php echo $apt['department']['name'] ? ', ' . esc_html( $apt['department']['name'] ) : ''; ?></td>
								<td><?php echo esc_html( $apt['type'] ?: 'General Consultation' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="panel">
				<div class="panel-head"><h3>Doctors List</h3></div>
				<table class="data-table">
					<thead><tr><th>Doctor</th><th>Department</th><th>Action</th></tr></thead>
					<tbody>
						<?php if ( ! $doctors ) : ?>
							<tr><td colspan="3">No doctors yet.</td></tr>
						<?php endif; ?>
						<?php foreach ( array_slice( $doctors, 0, 5 ) as $doc ) : ?>
							<tr>
								<td><?php echo esc_html( $doc['name'] ); ?></td>
								<td><?php echo esc_html( $doc['departments'][0]['name'] ?? '-' ); ?></td>
								<td><a href="<?php echo esc_url( home_url( '/book-appointment' ) ); ?>" class="btn btn-primary btn-sm">+ Book Appointment</a></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="dashboard-section" data-section="appointments" style="display:none;">
			<div class="dashboard-header"><h1>My Appointments</h1></div>
			<div class="panel">
				<table class="data-table">
					<thead><tr><th>Doctor</th><th>Date / Time</th><th>Status</th><th>Action</th></tr></thead>
					<tbody>
						<?php if ( ! $appointments ) : ?>
							<tr><td colspan="4">You have no appointments yet.</td></tr>
						<?php endif; ?>
						<?php foreach ( $appointments as $apt ) : ?>
							<tr>
								<td><?php echo esc_html( $apt['doctor']['name'] ?? '-' ); ?></td>
								<td><?php echo esc_html( careplus_fmt_datetime( $apt['date'], $apt['time'] ) ); ?></td>
								<td><?php echo careplus_status_badge( $apt['status'] ); // phpcs:ignore ?></td>
								<td><?php echo careplus_cancel_link( $apt ); // phpcs:ignore ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="dashboard-section" data-section="history" style="display:none;">
			<div class="dashboard-header"><h1>Appointment History</h1></div>
			<div class="panel">
				<table class="data-table">
					<thead><tr><th>ID</th><th>Date / Time</th><th>Doctor Name</th><th>Appointment Type</th></tr></thead>
					<tbody>
						<?php if ( ! $history ) : ?>
							<tr><td colspan="4">No past appointments yet.</td></tr>
						<?php endif; ?>
						<?php foreach ( $history as $apt ) : ?>
							<tr>
								<td><?php echo esc_html( $apt['reference'] ); ?></td>
								<td><?php echo esc_html( careplus_fmt_datetime( $apt['date'], $apt['time'] ) ); ?></td>
								<td><?php echo esc_html( $apt['doctor']['name'] ?? '-' ); ?><?php echo $apt['department']['name'] ? ', ' . esc_html( $apt['department']['name'] ) : ''; ?></td>
								<td><?php echo esc_html( $apt['type'] ?: 'General Consultation' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="dashboard-section" data-section="doctors" style="display:none;">
			<div class="dashboard-header"><h1>Doctors</h1></div>
			<div class="panel">
				<table class="data-table">
					<thead><tr><th>Doctor</th><th>Department</th><th>Action</th></tr></thead>
					<tbody>
						<?php if ( ! $doctors ) : ?>
							<tr><td colspan="3">No doctors yet.</td></tr>
						<?php endif; ?>
						<?php foreach ( $doctors as $doc ) : ?>
							<tr>
								<td><?php echo esc_html( $doc['name'] ); ?></td>
								<td><?php echo esc_html( $doc['departments'][0]['name'] ?? '-' ); ?></td>
								<td><a href="<?php echo esc_url( home_url( '/book-appointment' ) ); ?>" class="btn btn-primary btn-sm">+ Book Appointment</a></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

	</main>
</div>

<?php get_footer( 'app' ); ?>
