<?php
/**
 * Template: Doctor Dashboard (page-doctor-dashboard.php -> /doctor-dashboard)
 * Real data from the Hospital Appointment Manager REST API (see functions.php
 * for the careplus_api() bridge and the admin-post handlers for actions).
 * Sections toggle via data-section + .dashboard-nav [data-section] (see assets/js/main.js).
 */
careplus_require_role( 'ham_doctor' );

$me           = careplus_api_get( '/me' );
$doctor       = $me['doctor_profile'] ?? null;
$stats_result = careplus_api_get( '/stats' );
$stats        = $stats_result['stats'] ?? array();
$upcoming     = careplus_api_get( '/appointments', array( 'upcoming' => 1 ) );
$history      = careplus_api_get( '/appointments', array( 'past' => 1 ) );
$availability = careplus_api_get( '/availability' );
$patients     = careplus_api_get( '/patients' );

$weekdays = array( 0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday' );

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
			<a href="#" data-section="upcoming"><?php echo careplus_icon('calendar'); ?> Upcoming Appointment</a>
			<a href="#" data-section="history"><?php echo careplus_icon('clock'); ?> Appointment History</a>
			<a href="#" data-section="availability"><?php echo careplus_icon('calendar'); ?> Manage Availability</a>
			<a href="#" data-section="patients"><?php echo careplus_icon('users'); ?> Patient Info</a>
			<a href="<?php echo esc_url( home_url( '/profile' ) ); ?>"><?php echo careplus_icon('user-circle'); ?> Profile / Settings</a>
			<a href="<?php echo esc_url( wp_logout_url( home_url( '/login' ) ) ); ?>" class="dashboard-nav-logout" data-confirm="You will be signed out of your account." data-confirm-title="Log out?" data-confirm-label="Log Out"><?php echo careplus_icon('logout'); ?> Logout</a>
		</nav>
	</aside>

	<div class="dashboard-topbar">
		<div class="topbar-left">
			<button type="button" class="dashboard-nav-toggle" aria-label="Menu" aria-expanded="false"><?php echo careplus_icon('menu'); ?></button>
			<span class="topbar-title">Doctor Portal</span>
		</div>
		<div class="topbar-user">
			<a href="<?php echo esc_url( home_url( '/profile' ) ); ?>" class="topbar-user-link">
				<div class="avatar"><?php echo esc_html( careplus_initials( $doctor['name'] ?? $me['name'] ?? '' ) ); ?></div>
				<span>
					<span class="topbar-user-name"><?php echo esc_html( $doctor['name'] ?? $me['name'] ?? '' ); ?></span>
					<span class="topbar-user-role"><?php echo esc_html( $doctor['specialty'] ?? ( $doctor['departments'][0]['name'] ?? '' ) ); ?></span>
				</span>
			</a>
			<a href="<?php echo esc_url( wp_logout_url( home_url( '/login' ) ) ); ?>" class="topbar-logout" aria-label="Logout" data-confirm="You will be signed out of your account." data-confirm-title="Log out?" data-confirm-label="Log Out"><?php echo careplus_icon('logout'); ?></a>
		</div>
	</div>

	<main class="dashboard-main">

		<?php echo careplus_notice(); ?>

		<!-- Dashboard overview -->
		<div class="dashboard-section" data-section="dashboard">
			<div class="dashboard-header">
				<h1>Doctor Dashboard</h1>
				<span class="muted">Today: <?php echo esc_html( date_i18n( 'M j, Y' ) ); ?></span>
			</div>

			<div class="stat-grid">
				<div class="stat-card highlight"><strong><?php echo esc_html( $stats['today'] ?? 0 ); ?></strong><span>Today's Appointment</span></div>
				<div class="stat-card"><strong><?php echo esc_html( $stats['pending'] ?? 0 ); ?></strong><span>Pending Approval</span></div>
				<div class="stat-card"><strong><?php echo esc_html( $stats['this_month'] ?? 0 ); ?></strong><span>Total this Month</span></div>
			</div>

			<div class="panel">
				<div class="panel-head"><h3>Upcoming Appointment</h3></div>
				<table class="data-table">
					<thead><tr><th>Patient</th><th>Date / Time</th><th>Reason</th><th>Status</th></tr></thead>
					<tbody>
						<?php if ( ! $upcoming ) : ?>
							<tr><td colspan="4">No upcoming appointments.</td></tr>
						<?php endif; ?>
						<?php foreach ( $upcoming as $apt ) : ?>
							<tr>
								<td><?php echo esc_html( $apt['patient']['name'] ?? '-' ); ?></td>
								<td><?php echo esc_html( careplus_fmt_datetime( $apt['date'], $apt['time'] ) ); ?></td>
								<td><?php echo esc_html( $apt['reason'] ); ?></td>
								<td><?php echo careplus_status_badge( $apt['status'] ); // phpcs:ignore ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Appointment History -->
		<div class="dashboard-section" data-section="history" style="display:none;">
			<div class="dashboard-header"><h1>Appointment History</h1></div>
			<div class="panel">
				<table class="data-table">
					<thead><tr><th>ID</th><th>Date / Time</th><th>Patient</th><th>Type</th><th>Status</th></tr></thead>
					<tbody>
						<?php if ( ! $history ) : ?>
							<tr><td colspan="5">No past appointments yet.</td></tr>
						<?php endif; ?>
						<?php foreach ( $history as $apt ) : ?>
							<tr>
								<td><?php echo esc_html( $apt['reference'] ); ?></td>
								<td><?php echo esc_html( careplus_fmt_datetime( $apt['date'], $apt['time'] ) ); ?></td>
								<td><?php echo esc_html( $apt['patient']['name'] ?? '-' ); ?></td>
								<td><?php echo esc_html( $apt['type'] ?: 'General Consultation' ); ?></td>
								<td><?php echo careplus_status_badge( $apt['status'] ); // phpcs:ignore ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Manage Availability -->
		<div class="dashboard-section" data-section="availability" style="display:none;">
			<div class="dashboard-header"><h1>Manage Availability</h1></div>
			<div class="panel">
				<div class="panel-head"><h3>Weekly Schedule</h3></div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="careplus_availability">
					<?php wp_nonce_field( 'careplus_availability' ); ?>
					<table class="data-table">
						<thead><tr><th>Day</th><th>Start Time</th><th>End Time</th></tr></thead>
						<tbody>
							<?php foreach ( $weekdays as $number => $label ) :
								$row = $availability['schedule'][ $number ] ?? null;
								?>
								<tr>
									<td><?php echo esc_html( $label ); ?></td>
									<td><input type="time" name="availability[<?php echo esc_attr( $number ); ?>][start]" value="<?php echo esc_attr( $row['start'] ?? '' ); ?>"></td>
									<td><input type="time" name="availability[<?php echo esc_attr( $number ); ?>][end]" value="<?php echo esc_attr( $row['end'] ?? '' ); ?>"></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<p class="muted" style="margin:12px 0;">Leave a day blank to mark it unavailable.</p>
					<button type="submit" class="btn btn-primary">Save Availability</button>
				</form>
			</div>
		</div>

		<!-- Patient Info -->
		<div class="dashboard-section" data-section="patients" style="display:none;">
			<div class="dashboard-header"><h1>Patient Info</h1></div>
			<div class="panel">
				<table class="data-table">
					<thead><tr><th>Patient</th><th>Email</th><th>Appointments</th><th>Last Visit</th></tr></thead>
					<tbody>
						<?php if ( ! $patients ) : ?>
							<tr><td colspan="4">No patients yet.</td></tr>
						<?php endif; ?>
						<?php foreach ( $patients as $p ) : ?>
							<tr>
								<td><?php echo esc_html( $p['name'] ); ?></td>
								<td><?php echo esc_html( $p['email'] ); ?></td>
								<td><?php echo esc_html( $p['appointments'] ); ?></td>
								<td><?php echo esc_html( $p['last_visit'] ?: '-' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Upcoming Appointment (sidebar link target, mirrors dashboard table) -->
		<div class="dashboard-section" data-section="upcoming" style="display:none;">
			<div class="dashboard-header"><h1>Upcoming Appointment</h1></div>
			<div class="panel">
				<table class="data-table">
					<thead><tr><th>Patient</th><th>Date / Time</th><th>Reason</th><th>Status</th></tr></thead>
					<tbody>
						<?php if ( ! $upcoming ) : ?>
							<tr><td colspan="4">No upcoming appointments.</td></tr>
						<?php endif; ?>
						<?php foreach ( $upcoming as $apt ) : ?>
							<tr>
								<td><?php echo esc_html( $apt['patient']['name'] ?? '-' ); ?></td>
								<td><?php echo esc_html( careplus_fmt_datetime( $apt['date'], $apt['time'] ) ); ?></td>
								<td><?php echo esc_html( $apt['reason'] ); ?></td>
								<td><?php echo careplus_status_badge( $apt['status'] ); // phpcs:ignore ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

	</main>
</div>

<?php get_footer( 'app' ); ?>
