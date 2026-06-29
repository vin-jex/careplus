<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Email notifications for the booking workflow (PRD: Patient Receives Update).
 */
class HAM_Emails {

	public static function init() {
		add_action( 'ham_appointment_booked', array( __CLASS__, 'on_booked' ) );
		add_action( 'ham_appointment_status_changed', array( __CLASS__, 'on_status_changed' ), 10, 2 );
	}

	private static function describe( $appointment ) {
		$doctor = get_the_title( $appointment->doctor_id );
		$date   = date_i18n( get_option( 'date_format' ), strtotime( $appointment->appointment_date ) );
		$time   = date_i18n( get_option( 'time_format' ), strtotime( $appointment->appointment_time ) );
		return "Doctor: {$doctor}\nDate: {$date}\nTime: {$time}\nReason: {$appointment->reason}";
	}

	public static function on_booked( $id ) {
		$appointment = HAM_Appointments::get( $id );
		if ( ! $appointment ) {
			return;
		}
		$patient = get_userdata( $appointment->patient_id );
		$details = self::describe( $appointment );

		if ( $patient ) {
			wp_mail(
				$patient->user_email,
				'[CarePlus] Appointment request received',
				"Hello {$patient->display_name},\n\nWe received your appointment request. It is pending review — you will get another email once it is approved or rejected.\n\n{$details}\n\nCarePlus Hospital"
			);
		}

		wp_mail(
			get_option( 'admin_email' ),
			'[CarePlus] New appointment to review',
			"A new appointment request is waiting for review.\n\nPatient: " . ( $patient ? $patient->display_name : 'Unknown' ) . "\n{$details}\n\nReview it here: " . admin_url( 'admin.php?page=ham-appointments' )
		);
	}

	public static function on_status_changed( $id, $status ) {
		$appointment = HAM_Appointments::get( $id );
		if ( ! $appointment ) {
			return;
		}
		$patient = get_userdata( $appointment->patient_id );
		if ( ! $patient ) {
			return;
		}

		$subjects = array(
			'approved'  => 'Your appointment is confirmed',
			'rejected'  => 'Your appointment request was declined',
			'cancelled' => 'Your appointment was cancelled',
			'completed' => 'Thank you for visiting CarePlus',
		);
		if ( ! isset( $subjects[ $status ] ) ) {
			return;
		}

		wp_mail(
			$patient->user_email,
			'[CarePlus] ' . $subjects[ $status ],
			"Hello {$patient->display_name},\n\nYour appointment status is now: " . ucfirst( $status ) . ".\n\n" . self::describe( $appointment ) . "\n\nCarePlus Hospital"
		);
	}
}
