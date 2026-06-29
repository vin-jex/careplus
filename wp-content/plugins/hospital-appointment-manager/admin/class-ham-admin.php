<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin area: dashboard statistics, appointment review (approve/reject), contact messages.
 */
class HAM_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_ham_set_status', array( __CLASS__, 'handle_set_status' ) );
	}

	public static function menu() {
		add_menu_page( 'CarePlus', 'CarePlus', 'ham_manage', 'ham-dashboard', array( __CLASS__, 'render_dashboard' ), 'dashicons-plus-alt', 3 );
		add_submenu_page( 'ham-dashboard', 'Dashboard', 'Dashboard', 'ham_manage', 'ham-dashboard', array( __CLASS__, 'render_dashboard' ) );
		add_submenu_page( 'ham-dashboard', 'Appointments', 'Appointments', 'ham_manage', 'ham-appointments', array( __CLASS__, 'render_appointments' ) );
		add_submenu_page( 'ham-dashboard', 'Contact Messages', 'Contact Messages', 'ham_manage', 'ham-messages', array( __CLASS__, 'render_messages' ) );
	}

	/* ---------- Dashboard ---------- */

	public static function render_dashboard() {
		$stats = HAM_Appointments::stats();
		$cards = array(
			'Total Patients'        => $stats['patients'],
			'Total Doctors'         => $stats['doctors'],
			'Total Departments'     => $stats['departments'],
			'Total Appointments'    => $stats['appointments'],
			'Pending Appointments'  => $stats['pending'],
			'Approved Appointments' => $stats['approved'],
			"Today's Appointments"  => $stats['today'],
			'Total this Month'      => $stats['this_month'],
		);
		?>
		<div class="wrap">
			<h1>CarePlus Dashboard</h1>
			<style>
				.ham-cards { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 16px; }
				.ham-card { background: #fff; border: 1px solid #c3c4c7; border-radius: 4px; padding: 16px 24px; min-width: 180px; }
				.ham-card .num { font-size: 32px; font-weight: 600; color: #2271b1; }
			</style>
			<div class="ham-cards">
				<?php foreach ( $cards as $label => $value ) : ?>
					<div class="ham-card">
						<div class="num"><?php echo esc_html( $value ); ?></div>
						<div><?php echo esc_html( $label ); ?></div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/* ---------- Appointments review ---------- */

	public static function render_appointments() {
		$status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
		$args   = $status ? array( 'status' => $status ) : array();
		$rows   = HAM_Appointments::query( $args );
		?>
		<div class="wrap">
			<h1>Appointments</h1>
			<?php if ( isset( $_GET['ham_updated'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p>Appointment updated and the patient was notified by email.</p></div>
			<?php endif; ?>
			<ul class="subsubsub">
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=ham-appointments' ) ); ?>" <?php echo $status ? '' : 'class="current"'; ?>>All</a> |</li>
				<?php foreach ( HAM_Appointments::STATUSES as $i => $s ) : ?>
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=ham-appointments&status=' . $s ) ); ?>" <?php echo $status === $s ? 'class="current"' : ''; ?>><?php echo esc_html( ucfirst( $s ) ); ?></a>
						<?php echo $i < count( HAM_Appointments::STATUSES ) - 1 ? '|' : ''; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<table class="wp-list-table widefat fixed striped" style="margin-top: 32px;">
				<thead>
					<tr>
						<th>ID</th><th>Patient</th><th>Doctor</th><th>Department</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th><th>Actions</th>
					</tr>
				</thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="9">No appointments found.</td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $row ) :
					$patient    = get_userdata( $row->patient_id );
					$department = $row->department_id ? get_term( $row->department_id, 'ham_department' ) : null;
					?>
					<tr>
						<td><?php echo esc_html( $row->id ); ?></td>
						<td><?php echo esc_html( $patient ? $patient->display_name : '—' ); ?></td>
						<td><?php echo esc_html( get_the_title( $row->doctor_id ) ); ?></td>
						<td><?php echo esc_html( $department && ! is_wp_error( $department ) ? $department->name : '—' ); ?></td>
						<td><?php echo esc_html( $row->appointment_date ); ?></td>
						<td><?php echo esc_html( substr( $row->appointment_time, 0, 5 ) ); ?></td>
						<td><?php echo esc_html( $row->reason ); ?></td>
						<td><strong><?php echo esc_html( ucfirst( $row->status ) ); ?></strong></td>
						<td>
							<?php
							if ( 'pending' === $row->status ) {
								self::action_link( $row->id, 'approved', 'Approve' );
								echo ' | ';
								self::action_link( $row->id, 'rejected', 'Reject' );
							} elseif ( 'approved' === $row->status ) {
								self::action_link( $row->id, 'completed', 'Mark Completed' );
								echo ' | ';
								self::action_link( $row->id, 'cancelled', 'Cancel' );
							} else {
								echo '—';
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	private static function action_link( $id, $status, $label ) {
		$url = wp_nonce_url(
			admin_url( "admin-post.php?action=ham_set_status&id={$id}&status={$status}" ),
			'ham_set_status_' . $id
		);
		echo '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}

	public static function handle_set_status() {
		if ( ! current_user_can( 'ham_manage' ) ) {
			wp_die( 'Not allowed.' );
		}
		$id = absint( $_GET['id'] ?? 0 );
		check_admin_referer( 'ham_set_status_' . $id );

		$result = HAM_Appointments::set_status( $id, sanitize_key( $_GET['status'] ?? '' ) );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=ham-appointments&ham_updated=1' ) );
		exit;
	}

	/* ---------- Contact messages ---------- */

	public static function render_messages() {
		$rows = HAM_Messages::all();
		?>
		<div class="wrap">
			<h1>Contact Messages</h1>
			<table class="wp-list-table widefat fixed striped" style="margin-top: 16px;">
				<thead><tr><th>Date</th><th>Name</th><th>Email</th><th>Phone</th><th>Subject</th><th>Message</th></tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="6">No messages yet.</td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row->created_at ); ?></td>
						<td><?php echo esc_html( $row->name ); ?></td>
						<td><a href="mailto:<?php echo esc_attr( $row->email ); ?>"><?php echo esc_html( $row->email ); ?></a></td>
						<td><?php echo esc_html( $row->phone ); ?></td>
						<td><?php echo esc_html( $row->subject ); ?></td>
						<td><?php echo esc_html( $row->message ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
