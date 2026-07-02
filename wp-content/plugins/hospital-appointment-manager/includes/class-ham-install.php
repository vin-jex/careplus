<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates database tables and roles on activation.
 */
class HAM_Install {

	public static function activate() {
		self::create_tables();
		self::create_roles();
		self::ensure_pages();

		// Patients must be able to self-register (PRD: Authentication System).
		update_option( 'users_can_register', 1 );
		update_option( 'default_role', 'patient' );

		HAM_Post_Types::register();
		flush_rewrite_rules();
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$p       = $wpdb->prefix;

		dbDelta( "CREATE TABLE {$p}ham_appointments (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			patient_id BIGINT UNSIGNED NOT NULL,
			doctor_id BIGINT UNSIGNED NOT NULL,
			department_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			appointment_date DATE NOT NULL,
			appointment_time TIME NOT NULL,
			appointment_type VARCHAR(100) NOT NULL DEFAULT '',
			reason TEXT NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY doctor_date (doctor_id,appointment_date),
			KEY patient (patient_id),
			KEY status (status)
		) $charset;" );

		dbDelta( "CREATE TABLE {$p}ham_availability (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			doctor_id BIGINT UNSIGNED NOT NULL,
			weekday TINYINT UNSIGNED NOT NULL,
			start_time TIME NOT NULL,
			end_time TIME NOT NULL,
			PRIMARY KEY  (id),
			KEY doctor (doctor_id)
		) $charset;" );

		dbDelta( "CREATE TABLE {$p}ham_messages (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(190) NOT NULL,
			email VARCHAR(190) NOT NULL,
			phone VARCHAR(50) NOT NULL DEFAULT '',
			subject VARCHAR(190) NOT NULL,
			message TEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id)
		) $charset;" );
	}

	private static function create_roles() {
		add_role( 'patient', 'Patient', array( 'read' => true ) );
		add_role( 'doctor', 'Doctor', array( 'read' => true, 'ham_doctor' => true ) );

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( 'ham_manage' );
		}
	}

	/**
	 * Creates the plugin's standard front-end pages if they don't already exist
	 * (matched by slug). Never edits or deletes an existing page, so it's safe to
	 * run on every deploy, including on a live site with real content already on it.
	 */
	public static function ensure_pages() {
		$pages = array(
			'book-appointment'  => array( 'Book Appointment', '[ham_booking_form]' ),
			'my-appointments'   => array( 'My Appointments', '[ham_my_appointments]' ),
			'doctor-panel'      => array( 'Doctor Panel', '[ham_doctor_panel]' ),
			'contact-us'        => array( 'Contact Us', '[ham_contact_form]' ),
			'our-doctors'       => array( 'Our Doctors', '[ham_doctors_list]' ),
		);

		foreach ( $pages as $slug => $page ) {
			if ( get_page_by_path( $slug ) ) {
				continue;
			}
			list( $title, $content ) = $page;
			wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_content' => $content,
			) );
		}
	}
}
