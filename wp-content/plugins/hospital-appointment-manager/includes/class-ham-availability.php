<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Doctor weekly availability and bookable slot generation.
 * Weekdays use PHP's 'w': 0 = Sunday … 6 = Saturday.
 */
class HAM_Availability {

	const DAYS = array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' );

	private static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ham_availability';
	}

	/** All availability rows for a doctor, keyed by weekday. */
	public static function get_for_doctor( $doctor_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT * FROM ' . self::table() . ' WHERE doctor_id = %d ORDER BY weekday, start_time',
			$doctor_id
		) );
		$by_day = array();
		foreach ( $rows as $row ) {
			$by_day[ (int) $row->weekday ] = $row;
		}
		return $by_day;
	}

	/**
	 * Replace a doctor's weekly schedule.
	 * $windows: array of weekday => array( 'start' => 'H:i', 'end' => 'H:i' ). Empty start/end clears the day.
	 */
	public static function save_for_doctor( $doctor_id, $windows ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'doctor_id' => (int) $doctor_id ) );

		foreach ( $windows as $weekday => $window ) {
			$start = $window['start'] ?? '';
			$end   = $window['end'] ?? '';
			if ( '' === $start || '' === $end ) {
				continue;
			}
			if ( ! preg_match( '/^\d{2}:\d{2}$/', $start ) || ! preg_match( '/^\d{2}:\d{2}$/', $end ) || $start >= $end ) {
				continue;
			}
			$wpdb->insert( self::table(), array(
				'doctor_id'  => (int) $doctor_id,
				'weekday'    => min( 6, absint( $weekday ) ),
				'start_time' => $start . ':00',
				'end_time'   => $end . ':00',
			) );
		}
	}

	/**
	 * Bookable 'H:i' slots for a doctor on a date: the day's working window
	 * cut into HAM_SLOT_MINUTES steps, minus already-booked and past slots.
	 */
	public static function get_slots( $doctor_id, $date ) {
		global $wpdb;

		$timestamp = strtotime( $date );
		if ( ! $timestamp ) {
			return array();
		}
		$weekday = (int) date( 'w', $timestamp );

		$windows = $wpdb->get_results( $wpdb->prepare(
			'SELECT start_time, end_time FROM ' . self::table() . ' WHERE doctor_id = %d AND weekday = %d',
			$doctor_id, $weekday
		) );
		if ( ! $windows ) {
			return array();
		}

		$booked = $wpdb->get_col( $wpdb->prepare(
			"SELECT TIME_FORMAT(appointment_time, '%%H:%%i') FROM {$wpdb->prefix}ham_appointments
			 WHERE doctor_id = %d AND appointment_date = %s AND status IN ('pending','approved')",
			$doctor_id, $date
		) );

		$is_today = ( $date === current_time( 'Y-m-d' ) );
		$now      = current_time( 'H:i' );
		$slots    = array();

		foreach ( $windows as $window ) {
			$cursor = strtotime( "$date {$window->start_time}" );
			$end    = strtotime( "$date {$window->end_time}" );
			while ( $cursor + HAM_SLOT_MINUTES * 60 <= $end ) {
				$slot = date( 'H:i', $cursor );
				if ( ! in_array( $slot, $booked, true ) && ( ! $is_today || $slot > $now ) ) {
					$slots[] = $slot;
				}
				$cursor += HAM_SLOT_MINUTES * 60;
			}
		}

		sort( $slots );
		return $slots;
	}
}
