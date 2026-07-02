<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public-facing features via shortcodes:
 *   [ham_booking_form]    - patients book an appointment
 *   [ham_my_appointments] - patient's appointment history + cancel
 *   [ham_doctor_panel]    - doctor's upcoming appointments + availability editor
 *   [ham_contact_form]    - visitor contact form
 *   [ham_doctors_list]    - doctor directory, rendered client-side from the REST API
 */
class HAM_Public {

	public static function init() {
		add_shortcode( 'ham_booking_form', array( __CLASS__, 'booking_form' ) );
		add_shortcode( 'ham_my_appointments', array( __CLASS__, 'my_appointments' ) );
		add_shortcode( 'ham_doctor_panel', array( __CLASS__, 'doctor_panel' ) );
		add_shortcode( 'ham_contact_form', array( __CLASS__, 'contact_form' ) );
		add_shortcode( 'ham_doctors_list', array( __CLASS__, 'doctors_list' ) );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_ham_get_slots', array( __CLASS__, 'ajax_get_slots' ) );

		add_action( 'admin_post_ham_book', array( __CLASS__, 'handle_book' ) );
		add_action( 'admin_post_ham_cancel', array( __CLASS__, 'handle_cancel' ) );
		add_action( 'admin_post_ham_save_availability', array( __CLASS__, 'handle_save_availability' ) );
		add_action( 'admin_post_ham_contact', array( __CLASS__, 'handle_contact' ) );
		add_action( 'admin_post_nopriv_ham_contact', array( __CLASS__, 'handle_contact' ) );
	}

	public static function assets() {
		wp_enqueue_style( 'ham', HAM_PLUGIN_URL . 'assets/ham.css', array(), HAM_VERSION );
		wp_enqueue_script( 'ham', HAM_PLUGIN_URL . 'assets/ham.js', array(), HAM_VERSION, true );
		wp_localize_script( 'ham', 'hamData', array(
			'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
			'restBase' => rest_url( 'ham/v1/' ),
			'nonce'    => wp_create_nonce( 'ham_slots' ),
		) );
	}

	private static function notice() {
		if ( empty( $_GET['ham_msg'] ) ) {
			return '';
		}
		$messages = array(
			'booked'    => array( 'ok', 'Your appointment request was sent! It is pending review - we will email you once it is approved.' ),
			'cancelled' => array( 'ok', 'Your appointment was cancelled.' ),
			'saved'     => array( 'ok', 'Your availability was saved.' ),
			'sent'      => array( 'ok', 'Thank you! Your message has been received.' ),
			'error'     => array( 'err', sanitize_text_field( wp_unslash( $_GET['ham_error'] ?? 'Something went wrong. Please try again.' ) ) ),
		);
		$key = sanitize_key( $_GET['ham_msg'] );
		if ( ! isset( $messages[ $key ] ) ) {
			return '';
		}
		list( $class, $text ) = $messages[ $key ];
		return '<div class="ham-notice ham-notice-' . $class . '">' . esc_html( $text ) . '</div>';
	}

	private static function redirect_back( $msg, $error = '' ) {
		$url = add_query_arg(
			array_filter( array( 'ham_msg' => $msg, 'ham_error' => $error ? rawurlencode( $error ) : null ) ),
			remove_query_arg( array( 'ham_msg', 'ham_error' ), wp_get_referer() ?: home_url() )
		);
		wp_safe_redirect( $url );
		exit;
	}

	/* ---------- Booking form ---------- */

	public static function booking_form() {
		if ( ! is_user_logged_in() ) {
			return '<div class="ham-notice">Please <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">log in</a> or <a href="' . esc_url( wp_registration_url() ) . '">register</a> to book an appointment.</div>';
		}

		$departments = get_terms( array( 'taxonomy' => 'ham_department', 'hide_empty' => false ) );
		$doctors     = get_posts( array( 'post_type' => 'ham_doctor', 'numberposts' => -1, 'post_status' => 'publish' ) );

		ob_start();
		echo self::notice(); // phpcs:ignore WordPress.Security.EscapeOutput
		?>
		<form class="ham-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ham_book">
			<?php wp_nonce_field( 'ham_book' ); ?>

			<p>
				<label for="ham-department">Department</label>
				<select id="ham-department">
					<option value="">All departments</option>
					<?php foreach ( $departments as $department ) : ?>
						<option value="<?php echo esc_attr( $department->term_id ); ?>"><?php echo esc_html( $department->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="ham-doctor">Doctor</label>
				<select id="ham-doctor" name="doctor_id" required>
					<option value="">Choose a doctor…</option>
					<?php foreach ( $doctors as $doctor ) :
						$terms     = wp_get_post_terms( $doctor->ID, 'ham_department', array( 'fields' => 'ids' ) );
						$dept_ids  = is_wp_error( $terms ) ? '' : implode( ',', $terms );
						$specialty = get_post_meta( $doctor->ID, '_ham_specialty', true );
						?>
						<option value="<?php echo esc_attr( $doctor->ID ); ?>" data-departments="<?php echo esc_attr( $dept_ids ); ?>">
							<?php echo esc_html( $doctor->post_title . ( $specialty ? " - {$specialty}" : '' ) ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="ham-date">Date</label>
				<input type="date" id="ham-date" name="date" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required>
			</p>
			<p>
				<label for="ham-time">Time slot</label>
				<select id="ham-time" name="time" required>
					<option value="">Choose a doctor and date first…</option>
				</select>
			</p>
			<?php $services = get_posts( array( 'post_type' => 'ham_service', 'numberposts' => -1, 'post_status' => 'publish' ) ); ?>
			<?php if ( $services ) : ?>
				<p>
					<label for="ham-type">Appointment type</label>
					<select id="ham-type" name="appointment_type">
						<option value="">- Select a service -</option>
						<?php foreach ( $services as $service ) : ?>
							<option value="<?php echo esc_attr( $service->post_title ); ?>"><?php echo esc_html( $service->post_title ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			<?php endif; ?>
			<p>
				<label for="ham-reason">Reason for visit</label>
				<textarea id="ham-reason" name="reason" rows="4" required></textarea>
			</p>
			<p><button type="submit" class="ham-button">Request Appointment</button></p>
		</form>
		<?php
		return ob_get_clean();
	}

	public static function ajax_get_slots() {
		check_ajax_referer( 'ham_slots', 'nonce' );
		$doctor_id = absint( $_GET['doctor_id'] ?? 0 );
		$date      = sanitize_text_field( wp_unslash( $_GET['date'] ?? '' ) );
		if ( ! $doctor_id || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			wp_send_json_error( 'Invalid request.' );
		}
		wp_send_json_success( HAM_Availability::get_slots( $doctor_id, $date ) );
	}

	public static function handle_book() {
		if ( ! is_user_logged_in() ) {
			wp_die( 'Please log in first.' );
		}
		check_admin_referer( 'ham_book' );

		$result = HAM_Appointments::book(
			get_current_user_id(),
			absint( $_POST['doctor_id'] ?? 0 ),
			sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ),
			sanitize_text_field( wp_unslash( $_POST['time'] ?? '' ) ),
			wp_unslash( $_POST['reason'] ?? '' ),
			wp_unslash( $_POST['appointment_type'] ?? '' )
		);

		if ( is_wp_error( $result ) ) {
			self::redirect_back( 'error', $result->get_error_message() );
		}
		self::redirect_back( 'booked' );
	}

	/* ---------- Patient appointment history ---------- */

	public static function my_appointments() {
		if ( ! is_user_logged_in() ) {
			return '<div class="ham-notice">Please <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">log in</a> to see your appointments.</div>';
		}

		$rows = HAM_Appointments::query( array( 'patient_id' => get_current_user_id() ) );

		ob_start();
		echo self::notice(); // phpcs:ignore WordPress.Security.EscapeOutput
		?>
		<table class="ham-table">
			<thead><tr><th>Doctor</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th><th></th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="6">You have no appointments yet.</td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( get_the_title( $row->doctor_id ) ); ?></td>
					<td><?php echo esc_html( $row->appointment_date ); ?></td>
					<td><?php echo esc_html( substr( $row->appointment_time, 0, 5 ) ); ?></td>
					<td><?php echo esc_html( $row->reason ); ?></td>
					<td><span class="ham-status ham-status-<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( ucfirst( $row->status ) ); ?></span></td>
					<td>
						<?php if ( in_array( $row->status, array( 'pending', 'approved' ), true ) ) :
							$url = wp_nonce_url(
								admin_url( 'admin-post.php?action=ham_cancel&id=' . $row->id ),
								'ham_cancel_' . $row->id
							);
							?>
							<a href="<?php echo esc_url( $url ); ?>" onclick="return confirm('Cancel this appointment?');">Cancel</a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		return ob_get_clean();
	}

	public static function handle_cancel() {
		if ( ! is_user_logged_in() ) {
			wp_die( 'Please log in first.' );
		}
		$id = absint( $_GET['id'] ?? 0 );
		check_admin_referer( 'ham_cancel_' . $id );

		$result = HAM_Appointments::set_status( $id, 'cancelled', get_current_user_id() );
		if ( is_wp_error( $result ) ) {
			self::redirect_back( 'error', $result->get_error_message() );
		}
		self::redirect_back( 'cancelled' );
	}

	/* ---------- Doctor panel ---------- */

	public static function doctor_panel() {
		if ( ! is_user_logged_in() || ! current_user_can( 'ham_doctor' ) ) {
			return '<div class="ham-notice">This page is for doctors. Please <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">log in</a> with your doctor account.</div>';
		}

		$doctor = HAM_Post_Types::get_doctor_for_user( get_current_user_id() );
		if ( ! $doctor ) {
			return '<div class="ham-notice">Your account is not linked to a doctor profile yet. Please contact the administrator.</div>';
		}

		$appointments = HAM_Appointments::query( array( 'doctor_id' => $doctor->ID, 'upcoming' => true ) );
		$availability = HAM_Availability::get_for_doctor( $doctor->ID );

		ob_start();
		echo self::notice(); // phpcs:ignore WordPress.Security.EscapeOutput
		?>
		<h3>Upcoming appointments</h3>
		<table class="ham-table">
			<thead><tr><th>Patient</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th></tr></thead>
			<tbody>
			<?php if ( ! $appointments ) : ?>
				<tr><td colspan="5">No upcoming appointments.</td></tr>
			<?php endif; ?>
			<?php foreach ( $appointments as $row ) :
				$patient = get_userdata( $row->patient_id );
				?>
				<tr>
					<td><?php echo esc_html( $patient ? $patient->display_name : '-' ); ?></td>
					<td><?php echo esc_html( $row->appointment_date ); ?></td>
					<td><?php echo esc_html( substr( $row->appointment_time, 0, 5 ) ); ?></td>
					<td><?php echo esc_html( $row->reason ); ?></td>
					<td><span class="ham-status ham-status-<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( ucfirst( $row->status ) ); ?></span></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<h3>My weekly availability</h3>
		<form class="ham-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ham_save_availability">
			<?php wp_nonce_field( 'ham_save_availability' ); ?>
			<table class="ham-table">
				<thead><tr><th>Day</th><th>Start</th><th>End</th></tr></thead>
				<tbody>
				<?php foreach ( HAM_Availability::DAYS as $number => $day ) :
					$row = $availability[ $number ] ?? null;
					?>
					<tr>
						<td><?php echo esc_html( $day ); ?></td>
						<td><input type="time" name="availability[<?php echo esc_attr( $number ); ?>][start]" value="<?php echo esc_attr( $row ? substr( $row->start_time, 0, 5 ) : '' ); ?>"></td>
						<td><input type="time" name="availability[<?php echo esc_attr( $number ); ?>][end]" value="<?php echo esc_attr( $row ? substr( $row->end_time, 0, 5 ) : '' ); ?>"></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="ham-hint">Leave a day blank to mark it unavailable. Patients see <?php echo esc_html( HAM_SLOT_MINUTES ); ?>-minute slots inside these hours.</p>
			<p><button type="submit" class="ham-button">Save Availability</button></p>
		</form>
		<?php
		return ob_get_clean();
	}

	public static function handle_save_availability() {
		if ( ! is_user_logged_in() || ! current_user_can( 'ham_doctor' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'ham_save_availability' );

		$doctor = HAM_Post_Types::get_doctor_for_user( get_current_user_id() );
		if ( ! $doctor ) {
			self::redirect_back( 'error', 'Your account is not linked to a doctor profile.' );
		}

		$raw     = isset( $_POST['availability'] ) && is_array( $_POST['availability'] ) ? wp_unslash( $_POST['availability'] ) : array();
		$windows = array();
		foreach ( $raw as $weekday => $window ) {
			$windows[ absint( $weekday ) ] = array(
				'start' => sanitize_text_field( $window['start'] ?? '' ),
				'end'   => sanitize_text_field( $window['end'] ?? '' ),
			);
		}

		HAM_Availability::save_for_doctor( $doctor->ID, $windows );
		self::redirect_back( 'saved' );
	}

	/* ---------- Contact form ---------- */

	public static function contact_form() {
		ob_start();
		echo self::notice(); // phpcs:ignore WordPress.Security.EscapeOutput
		?>
		<form class="ham-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ham_contact">
			<?php wp_nonce_field( 'ham_contact' ); ?>
			<p><label for="ham-name">Name</label><input type="text" id="ham-name" name="name" required></p>
			<p><label for="ham-cphone">Phone No</label><input type="text" id="ham-cphone" name="phone"></p>
			<p><label for="ham-cemail">Email</label><input type="email" id="ham-cemail" name="email" required></p>
			<p><label for="ham-subject">Subject</label><input type="text" id="ham-subject" name="subject" required></p>
			<p><label for="ham-message">Message</label><textarea id="ham-message" name="message" rows="5" required></textarea></p>
			<p><button type="submit" class="ham-button">Send Message</button></p>
		</form>
		<?php
		return ob_get_clean();
	}

	public static function handle_contact() {
		check_admin_referer( 'ham_contact' );

		$result = HAM_Messages::add(
			wp_unslash( $_POST['name'] ?? '' ),
			wp_unslash( $_POST['email'] ?? '' ),
			wp_unslash( $_POST['subject'] ?? '' ),
			wp_unslash( $_POST['message'] ?? '' ),
			wp_unslash( $_POST['phone'] ?? '' )
		);

		if ( is_wp_error( $result ) ) {
			self::redirect_back( 'error', $result->get_error_message() );
		}
		self::redirect_back( 'sent' );
	}

	/* ---------- Doctors directory (client-side, same-origin fetch of the REST API) ---------- */

	public static function doctors_list() {
		return '<p class="ham-doctors-status" id="ham-doctors-status">Loading…</p>'
			. '<div class="ham-doctors-grid" id="ham-doctors-grid"></div>';
	}
}
