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
}
