<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST API for the custom portal frontends (namespace: ham/v1).
 *
 * Authentication: same-origin JavaScript must send the X-WP-Nonce header
 * (nonce action 'wp_rest'); external clients can use Application Passwords.
 *
 * GET  /stats                  admin → global stats; doctor → own stats
 * GET  /appointments           admin → all (filters); doctor → own; patient → own
 * POST /appointments           logged-in patient books
 * PATCH /appointments/{id}     admin: any status; patient: cancel own
 * GET  /doctors                public directory
 * GET  /departments            public directory
 * GET  /slots                  public: free slots for doctor_id + date
 * GET  /availability           public: weekly schedule for doctor_id
 * PUT  /availability           doctor: own schedule (admin: any via doctor_id)
 * POST /messages               public contact form
 * GET  /messages               admin inbox
 */
class HAM_REST {

	const NS = 'ham/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'init', array( __CLASS__, 'url_shortcut' ) );
	}

	/** Friendly alias: /api/<endpoint> → /wp-json/ham/v1/<endpoint>. */
	public static function url_shortcut() {
		add_rewrite_rule( '^api/(.+)$', 'index.php?rest_route=/' . self::NS . '/$matches[1]', 'top' );
	}

	public static function routes() {
		register_rest_route( self::NS, '/stats', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_stats' ),
			'permission_callback' => function () {
				return current_user_can( 'ham_manage' ) || current_user_can( 'ham_doctor' );
			},
		) );

		register_rest_route( self::NS, '/appointments', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_appointments' ),
				'permission_callback' => 'is_user_logged_in',
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_appointment' ),
				'permission_callback' => 'is_user_logged_in',
			),
		) );

		register_rest_route( self::NS, '/appointments/(?P<id>\d+)', array(
			'methods'             => 'PATCH',
			'callback'            => array( __CLASS__, 'update_appointment' ),
			'permission_callback' => 'is_user_logged_in',
		) );

		register_rest_route( self::NS, '/doctors', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_doctors' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/departments', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_departments' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/slots', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_slots' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/availability', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_availability' ),
				'permission_callback' => '__return_true',
			),
			array(
				'methods'             => 'PUT',
				'callback'            => array( __CLASS__, 'save_availability' ),
				'permission_callback' => function () {
					return current_user_can( 'ham_doctor' ) || current_user_can( 'ham_manage' );
				},
			),
		) );

		register_rest_route( self::NS, '/messages', array(
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_message' ),
				'permission_callback' => '__return_true',
			),
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_messages' ),
				'permission_callback' => function () {
					return current_user_can( 'ham_manage' );
				},
			),
		) );
	}

	/* ---------- Shapers ---------- */

	private static function shape_appointment( $row ) {
		$patient    = get_userdata( $row->patient_id );
		$department = $row->department_id ? get_term( $row->department_id, 'ham_department' ) : null;

		return array(
			'id'         => (int) $row->id,
			'reference'  => HAM_Appointments::reference( $row ),
			'patient'    => array(
				'id'   => (int) $row->patient_id,
				'name' => $patient ? $patient->display_name : null,
			),
			'doctor'     => array(
				'id'   => (int) $row->doctor_id,
				'name' => get_the_title( $row->doctor_id ),
			),
			'department' => ( $department && ! is_wp_error( $department ) )
				? array( 'id' => $department->term_id, 'name' => $department->name )
				: null,
			'date'       => $row->appointment_date,
			'time'       => substr( $row->appointment_time, 0, 5 ),
			'type'       => $row->appointment_type,
			'reason'     => $row->reason,
			'status'     => $row->status,
			'created_at' => $row->created_at,
		);
	}

	private static function doctor_profile_or_error( $user_id ) {
		$doctor = HAM_Post_Types::get_doctor_for_user( $user_id );
		return $doctor ?: new WP_Error( 'ham_no_profile', 'Your account is not linked to a doctor profile.', array( 'status' => 403 ) );
	}

	/* ---------- Callbacks ---------- */

	public static function get_stats() {
		if ( current_user_can( 'ham_manage' ) ) {
			return array( 'role' => 'admin', 'stats' => HAM_Appointments::stats() );
		}
		$doctor = self::doctor_profile_or_error( get_current_user_id() );
		if ( is_wp_error( $doctor ) ) {
			return $doctor;
		}
		return array(
			'role'   => 'doctor',
			'doctor' => array( 'id' => $doctor->ID, 'name' => $doctor->post_title ),
			'stats'  => HAM_Appointments::stats_for_doctor( $doctor->ID ),
		);
	}

	public static function get_appointments( WP_REST_Request $request ) {
		$args = array();

		if ( current_user_can( 'ham_manage' ) ) {
			foreach ( array( 'status', 'date', 'doctor_id', 'patient_id' ) as $filter ) {
				if ( $request->get_param( $filter ) ) {
					$args[ $filter ] = sanitize_text_field( $request->get_param( $filter ) );
				}
			}
		} elseif ( current_user_can( 'ham_doctor' ) ) {
			$doctor = self::doctor_profile_or_error( get_current_user_id() );
			if ( is_wp_error( $doctor ) ) {
				return $doctor;
			}
			$args['doctor_id'] = $doctor->ID;
			if ( $request->get_param( 'status' ) ) {
				$args['status'] = sanitize_key( $request->get_param( 'status' ) );
			}
			if ( $request->get_param( 'upcoming' ) ) {
				$args['upcoming'] = true;
			}
		} else {
			$args['patient_id'] = get_current_user_id();
		}

		return array_map( array( __CLASS__, 'shape_appointment' ), HAM_Appointments::query( $args ) );
	}

	public static function create_appointment( WP_REST_Request $request ) {
		$result = HAM_Appointments::book(
			get_current_user_id(),
			absint( $request->get_param( 'doctor_id' ) ),
			sanitize_text_field( (string) $request->get_param( 'date' ) ),
			sanitize_text_field( (string) $request->get_param( 'time' ) ),
			(string) $request->get_param( 'reason' ),
			(string) $request->get_param( 'type' )
		);

		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 400 ) );
			return $result;
		}
		return new WP_REST_Response( self::shape_appointment( HAM_Appointments::get( $result ) ), 201 );
	}

	public static function update_appointment( WP_REST_Request $request ) {
		$id     = absint( $request['id'] );
		$status = sanitize_key( (string) $request->get_param( 'status' ) );

		$result = HAM_Appointments::set_status( $id, $status, get_current_user_id() );
		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 'ham_forbidden' === $result->get_error_code() ? 403 : 400 ) );
			return $result;
		}
		return self::shape_appointment( HAM_Appointments::get( $id ) );
	}

	public static function get_doctors() {
		$doctors = get_posts( array( 'post_type' => 'ham_doctor', 'numberposts' => -1, 'post_status' => 'publish' ) );

		return array_map( function ( $doctor ) {
			$terms = wp_get_post_terms( $doctor->ID, 'ham_department' );
			return array(
				'id'            => $doctor->ID,
				'name'          => $doctor->post_title,
				'bio'           => wp_strip_all_tags( $doctor->post_content ),
				'specialty'     => get_post_meta( $doctor->ID, '_ham_specialty', true ),
				'qualification' => get_post_meta( $doctor->ID, '_ham_qualification', true ),
				'departments'   => is_wp_error( $terms ) ? array() : array_map( function ( $term ) {
					return array( 'id' => $term->term_id, 'name' => $term->name );
				}, $terms ),
				'photo'         => get_the_post_thumbnail_url( $doctor->ID, 'medium' ) ?: null,
				'link'          => get_permalink( $doctor->ID ),
			);
		}, $doctors );
	}

	public static function get_departments() {
		$terms = get_terms( array( 'taxonomy' => 'ham_department', 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		return array_map( function ( $term ) {
			return array(
				'id'          => $term->term_id,
				'name'        => $term->name,
				'description' => $term->description,
				'head'        => get_term_meta( $term->term_id, 'ham_dept_head', true ),
				'doctors'     => (int) $term->count,
			);
		}, $terms );
	}

	public static function get_slots( WP_REST_Request $request ) {
		$doctor_id = absint( $request->get_param( 'doctor_id' ) );
		$date      = sanitize_text_field( (string) $request->get_param( 'date' ) );
		if ( ! $doctor_id || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return new WP_Error( 'ham_bad_request', 'doctor_id and date (YYYY-MM-DD) are required.', array( 'status' => 400 ) );
		}
		return array(
			'doctor_id' => $doctor_id,
			'date'      => $date,
			'slots'     => HAM_Availability::get_slots( $doctor_id, $date ),
		);
	}

	public static function get_availability( WP_REST_Request $request ) {
		$doctor_id = absint( $request->get_param( 'doctor_id' ) );
		if ( ! $doctor_id && current_user_can( 'ham_doctor' ) ) {
			$doctor = self::doctor_profile_or_error( get_current_user_id() );
			if ( is_wp_error( $doctor ) ) {
				return $doctor;
			}
			$doctor_id = $doctor->ID;
		}
		if ( ! $doctor_id ) {
			return new WP_Error( 'ham_bad_request', 'doctor_id is required.', array( 'status' => 400 ) );
		}

		$schedule = array();
		$rows     = HAM_Availability::get_for_doctor( $doctor_id );
		foreach ( HAM_Availability::DAYS as $number => $day ) {
			$row        = $rows[ $number ] ?? null;
			$schedule[] = array(
				'weekday' => $number,
				'day'     => $day,
				'start'   => $row ? substr( $row->start_time, 0, 5 ) : null,
				'end'     => $row ? substr( $row->end_time, 0, 5 ) : null,
			);
		}
		return array( 'doctor_id' => $doctor_id, 'schedule' => $schedule );
	}

	public static function save_availability( WP_REST_Request $request ) {
		if ( current_user_can( 'ham_manage' ) && $request->get_param( 'doctor_id' ) ) {
			$doctor_id = absint( $request->get_param( 'doctor_id' ) );
		} else {
			$doctor = self::doctor_profile_or_error( get_current_user_id() );
			if ( is_wp_error( $doctor ) ) {
				return $doctor;
			}
			$doctor_id = $doctor->ID;
		}

		$raw = $request->get_param( 'schedule' );
		if ( ! is_array( $raw ) ) {
			return new WP_Error( 'ham_bad_request', 'schedule must be an array of {weekday, start, end}.', array( 'status' => 400 ) );
		}

		$windows = array();
		foreach ( $raw as $window ) {
			if ( ! isset( $window['weekday'] ) ) {
				continue;
			}
			$windows[ absint( $window['weekday'] ) ] = array(
				'start' => sanitize_text_field( $window['start'] ?? '' ),
				'end'   => sanitize_text_field( $window['end'] ?? '' ),
			);
		}

		HAM_Availability::save_for_doctor( $doctor_id, $windows );

		$fresh = new WP_REST_Request( 'GET' );
		$fresh->set_param( 'doctor_id', $doctor_id );
		return self::get_availability( $fresh );
	}

	public static function create_message( WP_REST_Request $request ) {
		$result = HAM_Messages::add(
			(string) $request->get_param( 'name' ),
			(string) $request->get_param( 'email' ),
			(string) $request->get_param( 'subject' ),
			(string) $request->get_param( 'message' ),
			(string) $request->get_param( 'phone' )
		);

		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 400 ) );
			return $result;
		}
		return new WP_REST_Response( array( 'id' => $result, 'received' => true ), 201 );
	}

	public static function get_messages() {
		return array_map( function ( $row ) {
			return array(
				'id'         => (int) $row->id,
				'name'       => $row->name,
				'email'      => $row->email,
				'phone'      => $row->phone,
				'subject'    => $row->subject,
				'message'    => $row->message,
				'created_at' => $row->created_at,
			);
		}, HAM_Messages::all() );
	}
}
