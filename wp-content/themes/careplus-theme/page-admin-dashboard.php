<?php
/**
 * Template: Admin Dashboard (page-admin-dashboard.php -> /admin-dashboard)
 * Real data from the Hospital Appointment Manager REST API (see functions.php
 * for the careplus_api() bridge and the admin-post handlers for actions).
 * Users/Services/News read via WordPress core (get_users/get_posts) and are
 * managed entirely in-app via modals (careplus_user_save / careplus_news_save
 * / careplus_service_save admin-post handlers in functions.php).
 */
careplus_require_role( 'ham_manage' );

$current_user = wp_get_current_user();
$stats_result = careplus_api_get( '/stats' );
$stats        = $stats_result['stats'] ?? array();
$pending      = careplus_api_get( '/appointments', array( 'status' => 'pending' ) );
$all_appts    = careplus_api_get( '/appointments' );
$doctors      = careplus_api_get( '/doctors' );
$departments  = careplus_api_get( '/departments' );
$services     = get_posts( array( 'post_type' => 'ham_service', 'numberposts' => -1, 'post_status' => array( 'publish', 'draft' ) ) );
$users        = get_users( array( 'number' => 50, 'orderby' => 'registered', 'order' => 'DESC' ) );
$news         = get_posts( array( 'post_type' => 'post', 'numberposts' => 20 ) );
$reports      = careplus_api_get( '/reports' );

function careplus_approve_reject_links( $apt ) {
	$approve = wp_nonce_url( admin_url( 'admin-post.php?action=careplus_appointment_status&id=' . $apt['id'] . '&status=approved' ), 'careplus_appointment_status_' . $apt['id'] );
	$reject  = wp_nonce_url( admin_url( 'admin-post.php?action=careplus_appointment_status&id=' . $apt['id'] . '&status=rejected' ), 'careplus_appointment_status_' . $apt['id'] );
	return '<div class="row-actions">'
		. '<a href="' . esc_url( $approve ) . '" class="action-approve" data-confirm="The patient will be notified that their appointment is approved." data-confirm-title="Approve appointment?" data-confirm-label="Approve">Approve</a>'
		. '<a href="' . esc_url( $reject ) . '" class="action-reject" data-confirm="The patient will be notified that their appointment is rejected." data-confirm-title="Reject appointment?" data-confirm-label="Reject">Reject</a>'
		. '</div>';
}

/** "Edit" buttons that open the shared modal pre-filled via data-field-* attributes (see assets/js/main.js). */
function careplus_doctor_edit_button( $doc ) {
	$fields = array(
		'doctor_id'     => $doc['id'],
		'name'          => $doc['name'],
		'email'         => $doc['email'],
		'phone'         => $doc['phone'],
		'specialty'     => $doc['specialty'],
		'qualification' => $doc['qualification'],
		'user_id'       => $doc['user_id'],
		'departments'   => $doc['departments'][0]['id'] ?? '',
		'bio'           => $doc['bio'],
	);
	$attrs = '';
	foreach ( $fields as $key => $value ) {
		$attrs .= ' data-field-' . esc_attr( $key ) . '="' . esc_attr( $value ) . '"';
	}
	return '<button type="button" class="action-link" data-open-modal="doctor-modal" data-modal-title="Edit Doctor"' . $attrs . '>Edit</button>';
}

function careplus_department_edit_button( $dept ) {
	$fields = array(
		'department_id' => $dept['id'],
		'name'          => $dept['name'],
		'head'          => $dept['head'],
		'description'   => $dept['description'],
	);
	$attrs = '';
	foreach ( $fields as $key => $value ) {
		$attrs .= ' data-field-' . esc_attr( $key ) . '="' . esc_attr( $value ) . '"';
	}
	return '<button type="button" class="action-link" data-open-modal="department-modal" data-modal-title="Edit Department"' . $attrs . '>Edit</button>';
}

function careplus_service_edit_button( $service ) {
	$attrs  = ' data-field-service_id="' . esc_attr( $service->ID ) . '"';
	$attrs .= ' data-field-name="' . esc_attr( $service->post_title ) . '"';
	$attrs .= ' data-field-description="' . esc_attr( $service->post_content ) . '"';
	return '<button type="button" class="action-link" data-open-modal="service-modal" data-modal-title="Edit Service"' . $attrs . '>Edit</button>';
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
			<a href="#" data-section="appointments"><?php echo careplus_icon('calendar'); ?> Appointments</a>
			<a href="#" data-section="doctors"><?php echo careplus_icon('id-card'); ?> Doctors</a>
			<a href="#" data-section="departments"><?php echo careplus_icon('building'); ?> Departments</a>
			<a href="#" data-section="users"><?php echo careplus_icon('users'); ?> Users</a>
			<a href="#" data-section="services"><?php echo careplus_icon('clipboard'); ?> Services</a>
			<a href="#" data-section="news"><?php echo careplus_icon('megaphone'); ?> News &amp; Announcements</a>
			<a href="#" data-section="reports"><?php echo careplus_icon('chart'); ?> Reports</a>
			<a href="<?php echo esc_url( home_url( '/profile' ) ); ?>"><?php echo careplus_icon('user-circle'); ?> Profile / Settings</a>
			<a href="<?php echo esc_url( wp_logout_url( home_url( '/login' ) ) ); ?>" class="dashboard-nav-logout" data-confirm="You will be signed out of your account." data-confirm-title="Log out?" data-confirm-label="Log Out"><?php echo careplus_icon('logout'); ?> Logout</a>
		</nav>
	</aside>

	<div class="dashboard-topbar">
		<div class="topbar-left">
			<button type="button" class="dashboard-nav-toggle" aria-label="Menu" aria-expanded="false"><?php echo careplus_icon('menu'); ?></button>
			<span class="topbar-title">Admin Portal</span>
		</div>
		<div class="topbar-user">
			<a href="<?php echo esc_url( home_url( '/profile' ) ); ?>" class="topbar-user-link">
				<div class="avatar"><?php echo esc_html( careplus_initials( $current_user->display_name ) ); ?></div>
				<span>
					<span class="topbar-user-name"><?php echo esc_html( $current_user->display_name ); ?></span>
					<span class="topbar-user-role">Full Access</span>
				</span>
			</a>
			<a href="<?php echo esc_url( wp_logout_url( home_url( '/login' ) ) ); ?>" class="topbar-logout" aria-label="Logout" data-confirm="You will be signed out of your account." data-confirm-title="Log out?" data-confirm-label="Log Out"><?php echo careplus_icon('logout'); ?></a>
		</div>
	</div>

	<main class="dashboard-main">

		<?php echo careplus_notice(); ?>

		<div class="dashboard-section" data-section="dashboard">
			<div class="dashboard-header">
				<h1>Admin Dashboard</h1>
				<span class="muted">Plugin: Hospital Appointment Manager V1.0</span>
			</div>

			<div class="stat-grid">
				<div class="stat-card highlight"><strong><?php echo esc_html( $stats['patients'] ?? 0 ); ?></strong><span>Total Patients</span></div>
				<div class="stat-card"><strong><?php echo esc_html( $stats['doctors'] ?? 0 ); ?></strong><span>Total Doctors</span></div>
				<div class="stat-card"><strong><?php echo esc_html( $stats['departments'] ?? 0 ); ?></strong><span>Total Department</span></div>
				<div class="stat-card"><strong><?php echo esc_html( $stats['appointments'] ?? 0 ); ?></strong><span>Total Appointments</span></div>
				<div class="stat-card"><strong><?php echo esc_html( $stats['pending'] ?? 0 ); ?></strong><span>Pending Approval</span></div>
				<div class="stat-card"><strong><?php echo esc_html( $stats['this_month'] ?? 0 ); ?></strong><span>Total this Month</span></div>
				<div class="stat-card"><strong><?php echo esc_html( $stats['today'] ?? 0 ); ?></strong><span>Today's Appointment</span></div>
			</div>

			<div class="panel">
				<div class="panel-head"><h3>Pending Appointments - Approve / Reject</h3></div>
				<table class="data-table">
					<thead><tr><th>Patient</th><th>Doctor</th><th>Date / Time</th><th>Action</th></tr></thead>
					<tbody>
						<?php if ( ! $pending ) : ?>
							<tr><td colspan="4">No pending appointments.</td></tr>
						<?php endif; ?>
						<?php foreach ( $pending as $apt ) : ?>
							<tr>
								<td><?php echo esc_html( $apt['patient']['name'] ?? '-' ); ?></td>
								<td><?php echo esc_html( $apt['doctor']['name'] ?? '-' ); ?></td>
								<td><?php echo esc_html( careplus_fmt_datetime( $apt['date'], $apt['time'] ) ); ?></td>
								<td><?php echo careplus_approve_reject_links( $apt ); // phpcs:ignore ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="panel">
				<div class="panel-head"><h3>Manage Doctors</h3><button type="button" class="btn btn-primary btn-sm" data-open-modal="doctor-modal" data-modal-reset data-modal-title="Add New Doctor">+ Add New Doctor</button></div>
				<table class="data-table">
					<thead><tr><th>Name</th><th>Specialty</th><th>Department</th><th>Action</th></tr></thead>
					<tbody>
						<?php foreach ( array_slice( $doctors, 0, 5 ) as $doc ) : ?>
							<tr>
								<td><?php echo esc_html( $doc['name'] ); ?></td>
								<td><?php echo esc_html( $doc['specialty'] ?: '-' ); ?></td>
								<td><?php echo esc_html( $doc['departments'][0]['name'] ?? '-' ); ?></td>
								<td><?php echo careplus_doctor_edit_button( $doc ); // phpcs:ignore ?></td>
							</tr>
						<?php endforeach; ?>
						<?php if ( ! $doctors ) : ?>
							<tr><td colspan="4">No doctors yet.</td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div class="panel">
				<div class="panel-head"><h3>Departments</h3><button type="button" class="btn btn-primary btn-sm" data-open-modal="department-modal" data-modal-reset data-modal-title="Add Department">+ Add Department</button></div>
				<table class="data-table">
					<thead><tr><th>Name</th><th>Head of Department</th><th>Action</th></tr></thead>
					<tbody>
						<?php foreach ( array_slice( $departments, 0, 5 ) as $dept ) : ?>
							<tr>
								<td><?php echo esc_html( $dept['name'] ); ?></td>
								<td><?php echo esc_html( $dept['head'] ?: '-' ); ?></td>
								<td><?php echo careplus_department_edit_button( $dept ); // phpcs:ignore ?></td>
							</tr>
						<?php endforeach; ?>
						<?php if ( ! $departments ) : ?>
							<tr><td colspan="3">No departments yet.</td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div class="panel">
				<div class="panel-head"><h3>Services</h3><button type="button" class="btn btn-primary btn-sm" data-open-modal="service-modal" data-modal-reset data-modal-title="Add Service">+ Add Services</button></div>
				<table class="data-table">
					<thead><tr><th>Service Name</th><th>Status</th><th>Action</th></tr></thead>
					<tbody>
						<?php foreach ( array_slice( $services, 0, 5 ) as $service ) : ?>
							<tr>
								<td><?php echo esc_html( $service->post_title ); ?></td>
								<td><?php echo 'publish' === $service->post_status ? '<span class="badge badge-approved">Active</span>' : '<span class="badge badge-pending">Draft</span>'; ?></td>
								<td><?php echo careplus_service_edit_button( $service ); // phpcs:ignore ?></td>
							</tr>
						<?php endforeach; ?>
						<?php if ( ! $services ) : ?>
							<tr><td colspan="3">No services yet.</td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="dashboard-section" data-section="appointments" style="display:none;">
			<div class="dashboard-header"><h1>Appointments</h1></div>
			<div class="panel">
				<table class="data-table">
					<thead><tr><th>Patient</th><th>Doctor</th><th>Date / Time</th><th>Status</th><th>Action</th></tr></thead>
					<tbody>
						<?php if ( ! $all_appts ) : ?>
							<tr><td colspan="5">No appointments yet.</td></tr>
						<?php endif; ?>
						<?php foreach ( $all_appts as $apt ) : ?>
							<tr>
								<td><?php echo esc_html( $apt['patient']['name'] ?? '-' ); ?></td>
								<td><?php echo esc_html( $apt['doctor']['name'] ?? '-' ); ?></td>
								<td><?php echo esc_html( careplus_fmt_datetime( $apt['date'], $apt['time'] ) ); ?></td>
								<td><?php echo careplus_status_badge( $apt['status'] ); // phpcs:ignore ?></td>
								<td><?php echo 'pending' === $apt['status'] ? careplus_approve_reject_links( $apt ) : ''; // phpcs:ignore ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="dashboard-section" data-section="doctors" style="display:none;">
			<div class="dashboard-header">
				<h1>Doctors</h1>
				<button type="button" class="btn btn-primary btn-sm" data-open-modal="doctor-modal" data-modal-reset data-modal-title="Add New Doctor">+ Add New Doctor</button>
			</div>
			<div class="panel">
				<table class="data-table">
					<thead><tr><th>Name</th><th>Specialty</th><th>Department</th><th>Action</th></tr></thead>
					<tbody>
						<?php foreach ( $doctors as $doc ) : ?>
							<tr>
								<td><?php echo esc_html( $doc['name'] ); ?></td>
								<td><?php echo esc_html( $doc['specialty'] ?: '-' ); ?></td>
								<td><?php echo esc_html( $doc['departments'][0]['name'] ?? '-' ); ?></td>
								<td>
									<div class="row-actions">
										<?php echo careplus_doctor_edit_button( $doc ); // phpcs:ignore ?>
										<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=careplus_doctor_delete&id=' . $doc['id'] ), 'careplus_doctor_delete_' . $doc['id'] ) ); ?>" class="action-reject" data-confirm="This will permanently remove the doctor profile. This cannot be undone." data-confirm-title="Delete doctor?" data-confirm-label="Delete">Delete</a>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
						<?php if ( ! $doctors ) : ?>
							<tr><td colspan="4">No doctors yet.</td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="dashboard-section" data-section="departments" style="display:none;">
			<div class="dashboard-header">
				<h1>Departments</h1>
				<button type="button" class="btn btn-primary btn-sm" data-open-modal="department-modal" data-modal-reset data-modal-title="Add Department">+ Add Department</button>
			</div>
			<div class="panel">
				<table class="data-table">
					<thead><tr><th>Name</th><th>Head of Department</th><th>Doctors</th><th>Action</th></tr></thead>
					<tbody>
						<?php foreach ( $departments as $dept ) : ?>
							<tr>
								<td><?php echo esc_html( $dept['name'] ); ?></td>
								<td><?php echo esc_html( $dept['head'] ?: '-' ); ?></td>
								<td><?php echo esc_html( $dept['doctors'] ); ?></td>
								<td>
									<div class="row-actions">
										<?php echo careplus_department_edit_button( $dept ); // phpcs:ignore ?>
										<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=careplus_department_delete&id=' . $dept['id'] ), 'careplus_department_delete_' . $dept['id'] ) ); ?>" class="action-reject" data-confirm="Doctors assigned to this department will be unassigned. This cannot be undone." data-confirm-title="Delete department?" data-confirm-label="Delete">Delete</a>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
						<?php if ( ! $departments ) : ?>
							<tr><td colspan="4">No departments yet.</td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="dashboard-section" data-section="users" style="display:none;">
			<div class="dashboard-header"><h1>Users</h1></div>
			<div class="panel">
				<table class="data-table">
					<thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Registered</th><th>Action</th></tr></thead>
					<tbody>
						<?php foreach ( $users as $u ) : ?>
							<tr>
								<td><?php echo esc_html( $u->display_name ); ?></td>
								<td><?php echo esc_html( $u->user_email ); ?></td>
								<td><?php echo esc_html( implode( ', ', $u->roles ) ); ?></td>
								<td><?php echo esc_html( date_i18n( 'M j, Y', strtotime( $u->user_registered ) ) ); ?></td>
								<td>
									<div class="row-actions">
										<button type="button" class="action-link" data-open-modal="user-modal" data-modal-title="Edit User"
											data-field-user_id="<?php echo esc_attr( $u->ID ); ?>"
											data-field-name="<?php echo esc_attr( $u->display_name ); ?>"
											data-field-email="<?php echo esc_attr( $u->user_email ); ?>"
											data-field-role="<?php echo esc_attr( $u->roles[0] ?? 'patient' ); ?>">Edit</button>
										<?php if ( $u->ID !== get_current_user_id() ) : ?>
											<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=careplus_user_delete&id=' . $u->ID ), 'careplus_user_delete_' . $u->ID ) ); ?>" class="action-reject" data-confirm="This permanently deletes the account. This cannot be undone." data-confirm-title="Delete user?" data-confirm-label="Delete">Delete</a>
										<?php endif; ?>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="dashboard-section" data-section="services" style="display:none;">
			<div class="dashboard-header">
				<h1>Services</h1>
				<button type="button" class="btn btn-primary btn-sm" data-open-modal="service-modal" data-modal-reset data-modal-title="Add Service">+ Add Services</button>
			</div>
			<div class="panel">
				<table class="data-table">
					<thead><tr><th>Service Name</th><th>Status</th><th>Action</th></tr></thead>
					<tbody>
						<?php foreach ( $services as $service ) : ?>
							<tr>
								<td><?php echo esc_html( $service->post_title ); ?></td>
								<td><?php echo 'publish' === $service->post_status ? '<span class="badge badge-approved">Active</span>' : '<span class="badge badge-pending">Draft</span>'; ?></td>
								<td>
									<div class="row-actions">
										<?php echo careplus_service_edit_button( $service ); // phpcs:ignore ?>
										<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=careplus_service_delete&id=' . $service->ID ), 'careplus_service_delete_' . $service->ID ) ); ?>" class="action-reject" data-confirm="This will remove the service from the site. This cannot be undone." data-confirm-title="Delete service?" data-confirm-label="Delete">Delete</a>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
						<?php if ( ! $services ) : ?>
							<tr><td colspan="3">No services yet.</td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="dashboard-section" data-section="news" style="display:none;">
			<div class="dashboard-header">
				<h1>News &amp; Announcements</h1>
				<button type="button" class="btn btn-primary btn-sm" data-open-modal="news-modal" data-modal-reset data-modal-title="Add New Post">+ Add New Post</button>
			</div>
			<div class="panel">
				<table class="data-table">
					<thead><tr><th>Title</th><th>Date</th><th>Action</th></tr></thead>
					<tbody>
						<?php foreach ( $news as $post ) : ?>
							<tr>
								<td><?php echo esc_html( $post->post_title ); ?></td>
								<td><?php echo esc_html( get_the_date( 'M j, Y', $post ) ); ?></td>
								<td>
									<div class="row-actions">
										<button type="button" class="action-link" data-open-modal="news-modal" data-modal-title="Edit Post"
											data-field-news_id="<?php echo esc_attr( $post->ID ); ?>"
											data-field-title="<?php echo esc_attr( $post->post_title ); ?>"
											data-field-content="<?php echo esc_attr( $post->post_content ); ?>">Edit</button>
										<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=careplus_news_delete&id=' . $post->ID ), 'careplus_news_delete_' . $post->ID ) ); ?>" class="action-reject" data-confirm="This will remove the post. This cannot be undone." data-confirm-title="Delete post?" data-confirm-label="Delete">Delete</a>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
						<?php if ( ! $news ) : ?>
							<tr><td colspan="3">No posts yet.</td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="dashboard-section" data-section="reports" style="display:none;">
			<div class="dashboard-header"><h1>Reports</h1></div>

			<div class="panel">
				<div class="panel-head"><h3>Appointments by Status</h3></div>
				<table class="data-table">
					<thead><tr><th>Status</th><th>Count</th></tr></thead>
					<tbody>
						<?php foreach ( (array) ( $reports['by_status'] ?? array() ) as $status => $count ) : ?>
							<tr><td><?php echo careplus_status_badge( $status ); // phpcs:ignore ?></td><td><?php echo esc_html( $count ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="panel">
				<div class="panel-head"><h3>By Month (last 12)</h3></div>
				<table class="data-table">
					<thead><tr><th>Month</th><th>Appointments</th></tr></thead>
					<tbody>
						<?php foreach ( (array) ( $reports['by_month'] ?? array() ) as $row ) : ?>
							<tr><td><?php echo esc_html( $row['month'] ); ?></td><td><?php echo esc_html( $row['appointments'] ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="panel">
				<div class="panel-head"><h3>By Department</h3></div>
				<table class="data-table">
					<thead><tr><th>Department</th><th>Appointments</th></tr></thead>
					<tbody>
						<?php foreach ( (array) ( $reports['by_department'] ?? array() ) as $row ) : ?>
							<tr><td><?php echo esc_html( $row['name'] ); ?></td><td><?php echo esc_html( $row['appointments'] ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="panel">
				<div class="panel-head"><h3>Top Doctors</h3></div>
				<table class="data-table">
					<thead><tr><th>Doctor</th><th>Appointments</th></tr></thead>
					<tbody>
						<?php foreach ( (array) ( $reports['by_doctor'] ?? array() ) as $row ) : ?>
							<tr><td><?php echo esc_html( $row['name'] ); ?></td><td><?php echo esc_html( $row['appointments'] ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

	</main>
</div>

<dialog id="doctor-modal" class="cp-modal">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cp-modal-form">
		<input type="hidden" name="action" value="careplus_doctor_save">
		<?php wp_nonce_field( 'careplus_doctor_save' ); ?>
		<input type="hidden" name="doctor_id" value="">
		<h3 data-modal-title>Add New Doctor</h3>
		<div class="profile-grid">
			<div class="form-row"><label>Name</label><input type="text" name="name" required></div>
			<div class="form-row"><label>Email</label><input type="email" name="email"></div>
			<div class="form-row"><label>Phone</label><input type="text" name="phone"></div>
			<div class="form-row"><label>Specialty</label><input type="text" name="specialty"></div>
			<div class="form-row"><label>Qualification</label><input type="text" name="qualification"></div>
			<div class="form-row"><label>Linked User ID (optional)</label><input type="number" name="user_id"></div>
			<div class="form-row">
				<label>Department</label>
				<select name="departments">
					<option value="">- None -</option>
					<?php foreach ( $departments as $dept ) : ?>
						<option value="<?php echo esc_attr( $dept['id'] ); ?>"><?php echo esc_html( $dept['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
		<div class="form-row"><label>Bio</label><textarea name="bio" rows="3"></textarea></div>
		<div class="cp-modal-actions">
			<button type="button" class="btn btn-outline" data-modal-cancel>Cancel</button>
			<button type="submit" class="btn btn-primary">Save</button>
		</div>
	</form>
</dialog>

<dialog id="department-modal" class="cp-modal">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cp-modal-form">
		<input type="hidden" name="action" value="careplus_department_save">
		<?php wp_nonce_field( 'careplus_department_save' ); ?>
		<input type="hidden" name="department_id" value="">
		<h3 data-modal-title>Add Department</h3>
		<div class="profile-grid">
			<div class="form-row"><label>Name</label><input type="text" name="name" required></div>
			<div class="form-row"><label>Head of Department</label><input type="text" name="head"></div>
		</div>
		<div class="form-row"><label>Description</label><textarea name="description" rows="3"></textarea></div>
		<div class="cp-modal-actions">
			<button type="button" class="btn btn-outline" data-modal-cancel>Cancel</button>
			<button type="submit" class="btn btn-primary">Save</button>
		</div>
	</form>
</dialog>

<dialog id="service-modal" class="cp-modal">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cp-modal-form">
		<input type="hidden" name="action" value="careplus_service_save">
		<?php wp_nonce_field( 'careplus_service_save' ); ?>
		<input type="hidden" name="service_id" value="">
		<h3 data-modal-title>Add Service</h3>
		<div class="form-row"><label>Service Name</label><input type="text" name="name" required></div>
		<div class="form-row"><label>Description</label><textarea name="description" rows="3"></textarea></div>
		<div class="cp-modal-actions">
			<button type="button" class="btn btn-outline" data-modal-cancel>Cancel</button>
			<button type="submit" class="btn btn-primary">Save</button>
		</div>
	</form>
</dialog>

<dialog id="user-modal" class="cp-modal">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cp-modal-form">
		<input type="hidden" name="action" value="careplus_user_save">
		<?php wp_nonce_field( 'careplus_user_save' ); ?>
		<input type="hidden" name="user_id" value="">
		<h3 data-modal-title>Edit User</h3>
		<div class="profile-grid">
			<div class="form-row"><label>Name</label><input type="text" name="name" required></div>
			<div class="form-row"><label>Email</label><input type="email" name="email" required></div>
			<div class="form-row">
				<label>Role</label>
				<select name="role">
					<option value="patient">Patient</option>
					<option value="doctor">Doctor</option>
					<option value="administrator">Administrator</option>
				</select>
			</div>
		</div>
		<div class="cp-modal-actions">
			<button type="button" class="btn btn-outline" data-modal-cancel>Cancel</button>
			<button type="submit" class="btn btn-primary">Save</button>
		</div>
	</form>
</dialog>

<dialog id="news-modal" class="cp-modal">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cp-modal-form">
		<input type="hidden" name="action" value="careplus_news_save">
		<?php wp_nonce_field( 'careplus_news_save' ); ?>
		<input type="hidden" name="news_id" value="">
		<h3 data-modal-title>Add New Post</h3>
		<div class="form-row"><label>Title</label><input type="text" name="title" required></div>
		<div class="form-row"><label>Content</label><textarea name="content" rows="5"></textarea></div>
		<div class="cp-modal-actions">
			<button type="button" class="btn btn-outline" data-modal-cancel>Cancel</button>
			<button type="submit" class="btn btn-primary">Save</button>
		</div>
	</form>
</dialog>

<?php get_footer( 'app' ); ?>
