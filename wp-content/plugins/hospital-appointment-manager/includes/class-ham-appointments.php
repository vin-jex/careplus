<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Appointment data layer and status workflow.
 * Statuses: pending → approved | rejected; approved → completed; patient may cancel.
 */
class HAM_Appointments {

	const STATUSES = array( 'pending', 'approved', 'rejected', 'cancelled', 'completed' );

	private static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ham_appointments';
	}

	/**
	 * Book an appointment. Returns the new ID or a WP_Error.
	 */
	public static function book( $patient_id, $doctor_id, $date, $time, $reason, $type = '' ) {
		global $wpdb;

		if ( ! get_post( $doctor_id ) || get_post_type( $doctor_id ) !== 'ham_doctor' ) {
			return new WP_Error( 'ham_bad_doctor', 'Please choose a valid doctor.' );
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || strtotime( $date ) < strtotime( 'today' ) ) {
			return new WP_Error( 'ham_bad_date', 'Please choose a valid future date.' );
		}
		if ( ! preg_match( '/^\d{2}:\d{2}(:\d{2})?$/', $time ) ) {
			return new WP_Error( 'ham_bad_time', 'Please choose a valid time.' );
		}
		$time = substr( $time, 0, 5 ) . ':00';

		// The slot must still be offered and free (PRD: booked slots become unavailable).
		if ( ! in_array( substr( $time, 0, 5 ), HAM_Availability::get_slots( $doctor_id, $date ), true ) ) {
			return new WP_Error( 'ham_slot_taken', 'That time slot is no longer available. Please pick another.' );
		}

		$departments   = wp_get_post_terms( $doctor_id, 'ham_department', array( 'fields' => 'ids' ) );
		$department_id = ( ! is_wp_error( $departments ) && $departments ) ? $departments[0] : 0;

		$ok = $wpdb->insert( self::table(), array(
			'patient_id'       => (int) $patient_id,
			'doctor_id'        => (int) $doctor_id,
			'department_id'    => (int) $department_id,
			'appointment_date' => $date,
			'appointment_time' => $time,
			'appointment_type' => sanitize_text_field( $type ),
			'reason'           => sanitize_textarea_field( $reason ),
			'status'           => 'pending',
			'created_at'       => current_time( 'mysql' ),
		) );

		if ( ! $ok ) {
			return new WP_Error( 'ham_db', 'Could not save the appointment. Please try again.' );
		}

		$id = (int) $wpdb->insert_id;
		do_action( 'ham_appointment_booked', $id );
		return $id;
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) );
	}

	/** Human-friendly reference like APT-26-014 (year of booking + id). */
	public static function reference( $appointment ) {
		return sprintf( 'APT-%s-%03d', date( 'y', strtotime( $appointment->created_at ) ), $appointment->id );
	}

	/**
	 * Change status. $acting_user_id guards patient cancellations.
	 */
	public static function set_status( $id, $status, $acting_user_id = 0 ) {
		global $wpdb;

		if ( ! in_array( $status, self::STATUSES, true ) ) {
			return new WP_Error( 'ham_bad_status', 'Invalid status.' );
		}
		$appointment = self::get( $id );
		if ( ! $appointment ) {
			return new WP_Error( 'ham_not_found', 'Appointment not found.' );
		}

		// Patients may only cancel their own pending/approved appointments.
		if ( $acting_user_id && ! user_can( $acting_user_id, 'ham_manage' ) ) {
			$allowed = 'cancelled' === $status
				&& (int) $appointment->patient_id === (int) $acting_user_id
				&& in_array( $appointment->status, array( 'pending', 'approved' ), true );
			if ( ! $allowed ) {
				return new WP_Error( 'ham_forbidden', 'You cannot change this appointment.' );
			}
		}

		$wpdb->update( self::table(), array( 'status' => $status ), array( 'id' => (int) $id ) );
		do_action( 'ham_appointment_status_changed', (int) $id, $status );
		return true;
	}

	/**
	 * Query appointments. $args: patient_id, doctor_id, status, date, upcoming(bool).
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		$where  = array( '1=1' );
		$values = array();

		if ( ! empty( $args['patient_id'] ) ) {
			$where[]  = 'patient_id = %d';
			$values[] = (int) $args['patient_id'];
		}
		if ( ! empty( $args['doctor_id'] ) ) {
			$where[]  = 'doctor_id = %d';
			$values[] = (int) $args['doctor_id'];
		}
		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$values[] = $args['status'];
		}
		if ( ! empty( $args['date'] ) ) {
			$where[]  = 'appointment_date = %s';
			$values[] = $args['date'];
		}
		if ( ! empty( $args['upcoming'] ) ) {
			$where[]  = 'appointment_date >= %s';
			$values[] = current_time( 'Y-m-d' );
		}
		if ( ! empty( $args['past'] ) ) {
			$where[]  = 'appointment_date < %s';
			$values[] = current_time( 'Y-m-d' );
		}

		$sql = 'SELECT * FROM ' . self::table() . ' WHERE ' . implode( ' AND ', $where )
			. ' ORDER BY appointment_date DESC, appointment_time ASC LIMIT 500';

		return $wpdb->get_results( $values ? $wpdb->prepare( $sql, $values ) : $sql );
	}

	/** Dashboard statistics (PRD: Admin Dashboard). */
	public static function stats() {
		global $wpdb;
		$t     = self::table();
		$today = current_time( 'Y-m-d' );

		return array(
			'patients'     => count( get_users( array( 'role' => 'patient', 'fields' => 'ID' ) ) ),
			'doctors'      => (int) wp_count_posts( 'ham_doctor' )->publish,
			'departments'  => (int) wp_count_terms( array( 'taxonomy' => 'ham_department', 'hide_empty' => false ) ),
			'appointments' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" ),
			'pending'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status = 'pending'" ),
			'approved'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status = 'approved'" ),
			'today'        => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE appointment_date = %s AND status IN ('pending','approved')", $today ) ),
			'this_month'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE appointment_date BETWEEN %s AND %s", current_time( 'Y-m-01' ), current_time( 'Y-m-t' ) ) ),
		);
	}

	/** Doctor dashboard statistics for one doctor profile. */
	public static function stats_for_doctor( $doctor_id ) {
		global $wpdb;
		$t     = self::table();
		$today = current_time( 'Y-m-d' );

		return array(
			'today'      => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE doctor_id = %d AND appointment_date = %s AND status IN ('pending','approved')", $doctor_id, $today ) ),
			'pending'    => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE doctor_id = %d AND status = 'pending'", $doctor_id ) ),
			'this_month' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE doctor_id = %d AND appointment_date BETWEEN %s AND %s", $doctor_id, current_time( 'Y-m-01' ), current_time( 'Y-m-t' ) ) ),
			'upcoming'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE doctor_id = %d AND appointment_date >= %s AND status IN ('pending','approved')", $doctor_id, $today ) ),
		);
	}
}
