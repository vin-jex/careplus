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
		add_action( 'rest_api_init', array( __CLASS__, 'cors_headers' ) );
		add_action( 'init', array( __CLASS__, 'url_shortcut' ) );
	}

	/**
	 * Allow the API to be called from outside the site (a plain HTML file opened via
	 * file://, a dev server on a different port, Postman, etc.) during frontend work.
	 * GET requests are opened to any origin; state-changing requests still require the
	 * usual nonce/auth checks in each endpoint, so this doesn't weaken write access.
	 */
	public static function cors_headers() {
		remove_filter( 'rest_pre_serve_request', 'rest_send_cors_headers' );
		add_filter( 'rest_pre_serve_request', function ( $value ) {
			header( 'Access-Control-Allow-Origin: *' );
			header( 'Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS' );
			header( 'Access-Control-Allow-Headers: X-WP-Nonce, Content-Type, Authorization' );
			return $value;
		} );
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

		$admin_only = function () {
			return current_user_can( 'ham_manage' );
		};

		register_rest_route( self::NS, '/doctors', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_doctors' ),
				'permission_callback' => '__return_true',
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_doctor' ),
				'permission_callback' => $admin_only,
			),
		) );

		register_rest_route( self::NS, '/doctors/(?P<id>\d+)', array(
			array(
				'methods'             => 'PATCH',
				'callback'            => array( __CLASS__, 'update_doctor' ),
				'permission_callback' => $admin_only,
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'delete_doctor' ),
				'permission_callback' => $admin_only,
			),
		) );

		register_rest_route( self::NS, '/departments', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_departments' ),
				'permission_callback' => '__return_true',
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_department' ),
				'permission_callback' => $admin_only,
			),
		) );

		register_rest_route( self::NS, '/departments/(?P<id>\d+)', array(
			array(
				'methods'             => 'PATCH',
				'callback'            => array( __CLASS__, 'update_department' ),
				'permission_callback' => $admin_only,
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'delete_department' ),
				'permission_callback' => $admin_only,
			),
		) );

		register_rest_route( self::NS, '/patients', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_patients' ),
			'permission_callback' => function () {
				return current_user_can( 'ham_manage' ) || current_user_can( 'ham_doctor' );
			},
		) );

		register_rest_route( self::NS, '/me', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_me' ),
				'permission_callback' => 'is_user_logged_in',
			),
			array(
				'methods'             => 'PUT, PATCH',
				'callback'            => array( __CLASS__, 'update_me' ),
				'permission_callback' => 'is_user_logged_in',
			),
		) );

		register_rest_route( self::NS, '/reports', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_reports' ),
			'permission_callback' => $admin_only,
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

		// Everyone may narrow by status and time direction; admin gets extra filters.
		if ( $request->get_param( 'status' ) ) {
			$args['status'] = sanitize_key( $request->get_param( 'status' ) );
		}
		if ( $request->get_param( 'upcoming' ) ) {
			$args['upcoming'] = true;
		}
		if ( $request->get_param( 'past' ) ) {
			$args['past'] = true;
		}

		if ( current_user_can( 'ham_manage' ) ) {
			foreach ( array( 'date', 'doctor_id', 'patient_id' ) as $filter ) {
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

	private static function shape_doctor( $doctor ) {
		$terms = wp_get_post_terms( $doctor->ID, 'ham_department' );
		return array(
			'id'            => $doctor->ID,
			'name'          => $doctor->post_title,
			'bio'           => wp_strip_all_tags( $doctor->post_content ),
			'email'         => get_post_meta( $doctor->ID, '_ham_email', true ),
			'phone'         => get_post_meta( $doctor->ID, '_ham_phone', true ),
			'specialty'     => get_post_meta( $doctor->ID, '_ham_specialty', true ),
			'qualification' => get_post_meta( $doctor->ID, '_ham_qualification', true ),
			'user_id'       => (int) get_post_meta( $doctor->ID, '_ham_user_id', true ) ?: null,
			'departments'   => is_wp_error( $terms ) ? array() : array_map( function ( $term ) {
				return array( 'id' => $term->term_id, 'name' => $term->name );
			}, $terms ),
			'photo'         => get_the_post_thumbnail_url( $doctor->ID, 'medium' ) ?: null,
			'link'          => get_permalink( $doctor->ID ),
		);
	}

	public static function get_doctors() {
		$doctors = get_posts( array( 'post_type' => 'ham_doctor', 'numberposts' => -1, 'post_status' => 'publish' ) );
		return array_map( array( __CLASS__, 'shape_doctor' ), $doctors );
	}

	public static function create_doctor( WP_REST_Request $request ) {
		$name = sanitize_text_field( (string) $request->get_param( 'name' ) );
		if ( ! $name ) {
			return new WP_Error( 'ham_bad_request', 'name is required.', array( 'status' => 400 ) );
		}
		$id = wp_insert_post( array(
			'post_type'    => 'ham_doctor',
			'post_status'  => 'publish',
			'post_title'   => $name,
			'post_content' => wp_kses_post( (string) $request->get_param( 'bio' ) ),
		), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		self::apply_doctor_fields( $id, $request );
		return new WP_REST_Response( self::shape_doctor( get_post( $id ) ), 201 );
	}

	public static function update_doctor( WP_REST_Request $request ) {
		$id = absint( $request['id'] );
		if ( get_post_type( $id ) !== 'ham_doctor' ) {
			return new WP_Error( 'ham_not_found', 'Doctor not found.', array( 'status' => 404 ) );
		}
		$update = array( 'ID' => $id );
		if ( null !== $request->get_param( 'name' ) ) {
			$update['post_title'] = sanitize_text_field( (string) $request->get_param( 'name' ) );
		}
		if ( null !== $request->get_param( 'bio' ) ) {
			$update['post_content'] = wp_kses_post( (string) $request->get_param( 'bio' ) );
		}
		wp_update_post( $update );
		self::apply_doctor_fields( $id, $request );
		return self::shape_doctor( get_post( $id ) );
	}

	public static function delete_doctor( WP_REST_Request $request ) {
		$id = absint( $request['id'] );
		if ( get_post_type( $id ) !== 'ham_doctor' ) {
			return new WP_Error( 'ham_not_found', 'Doctor not found.', array( 'status' => 404 ) );
		}
		wp_trash_post( $id );
		return array( 'deleted' => true, 'id' => $id );
	}

	/** Shared meta/term handling for doctor create + update. */
	private static function apply_doctor_fields( $id, WP_REST_Request $request ) {
		$meta_map = array(
			'email'         => '_ham_email',
			'phone'         => '_ham_phone',
			'qualification' => '_ham_qualification',
			'specialty'     => '_ham_specialty',
		);
		foreach ( $meta_map as $param => $key ) {
			if ( null !== $request->get_param( $param ) ) {
				$value = 'email' === $param
					? sanitize_email( (string) $request->get_param( $param ) )
					: sanitize_text_field( (string) $request->get_param( $param ) );
				update_post_meta( $id, $key, $value );
			}
		}
		$selected_user_id = null !== $request->get_param( 'user_id' )
			? absint( $request->get_param( 'user_id' ) )
			: (int) get_post_meta( $id, '_ham_user_id', true );
		$email    = null !== $request->get_param( 'email' )
			? sanitize_email( (string) $request->get_param( 'email' ) )
			: get_post_meta( $id, '_ham_email', true );
		$user_id  = HAM_Post_Types::ensure_doctor_user( $email, $selected_user_id, get_the_title( $id ) );
		update_post_meta( $id, '_ham_user_id', $user_id );

		if ( null !== $request->get_param( 'departments' ) ) {
			$term_ids = array_map( 'absint', (array) $request->get_param( 'departments' ) );
			wp_set_post_terms( $id, $term_ids, 'ham_department' );
		}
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

	/* ---------- Departments CRUD (admin) ---------- */

	private static function shape_department( $term ) {
		return array(
			'id'          => $term->term_id,
			'name'        => $term->name,
			'description' => $term->description,
			'head'        => get_term_meta( $term->term_id, 'ham_dept_head', true ),
			'doctors'     => (int) $term->count,
		);
	}

	public static function create_department( WP_REST_Request $request ) {
		$name = sanitize_text_field( (string) $request->get_param( 'name' ) );
		if ( ! $name ) {
			return new WP_Error( 'ham_bad_request', 'name is required.', array( 'status' => 400 ) );
		}
		$result = wp_insert_term( $name, 'ham_department', array(
			'description' => sanitize_textarea_field( (string) $request->get_param( 'description' ) ),
		) );
		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 400 ) );
			return $result;
		}
		if ( $request->get_param( 'head' ) ) {
			update_term_meta( $result['term_id'], 'ham_dept_head', sanitize_text_field( (string) $request->get_param( 'head' ) ) );
		}
		return new WP_REST_Response( self::shape_department( get_term( $result['term_id'], 'ham_department' ) ), 201 );
	}

	public static function update_department( WP_REST_Request $request ) {
		$id   = absint( $request['id'] );
		$term = get_term( $id, 'ham_department' );
		if ( ! $term || is_wp_error( $term ) ) {
			return new WP_Error( 'ham_not_found', 'Department not found.', array( 'status' => 404 ) );
		}
		$update = array();
		if ( null !== $request->get_param( 'name' ) ) {
			$update['name'] = sanitize_text_field( (string) $request->get_param( 'name' ) );
		}
		if ( null !== $request->get_param( 'description' ) ) {
			$update['description'] = sanitize_textarea_field( (string) $request->get_param( 'description' ) );
		}
		if ( $update ) {
			wp_update_term( $id, 'ham_department', $update );
		}
		if ( null !== $request->get_param( 'head' ) ) {
			update_term_meta( $id, 'ham_dept_head', sanitize_text_field( (string) $request->get_param( 'head' ) ) );
		}
		return self::shape_department( get_term( $id, 'ham_department' ) );
	}

	public static function delete_department( WP_REST_Request $request ) {
		$id   = absint( $request['id'] );
		$term = get_term( $id, 'ham_department' );
		if ( ! $term || is_wp_error( $term ) ) {
			return new WP_Error( 'ham_not_found', 'Department not found.', array( 'status' => 404 ) );
		}
		wp_delete_term( $id, 'ham_department' );
		return array( 'deleted' => true, 'id' => $id );
	}

	/* ---------- Patients (admin: all; doctor: own) ---------- */

	public static function get_patients( WP_REST_Request $request ) {
		global $wpdb;
		$t = $wpdb->prefix . 'ham_appointments';

		if ( current_user_can( 'ham_manage' ) ) {
			$query = array( 'role' => 'patient', 'orderby' => 'registered', 'order' => 'DESC' );
			if ( $request->get_param( 'search' ) ) {
				$query['search']         = '*' . sanitize_text_field( $request->get_param( 'search' ) ) . '*';
				$query['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
			}
			$users = get_users( $query );
		} else {
			$doctor = self::doctor_profile_or_error( get_current_user_id() );
			if ( is_wp_error( $doctor ) ) {
				return $doctor;
			}
			$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT patient_id FROM $t WHERE doctor_id = %d", $doctor->ID ) );
			$users = $ids ? get_users( array( 'include' => array_map( 'intval', $ids ) ) ) : array();
		}

		return array_map( function ( $user ) use ( $wpdb, $t ) {
			$last = $wpdb->get_row( $wpdb->prepare(
				"SELECT COUNT(*) total, MAX(appointment_date) last_date FROM $t WHERE patient_id = %d",
				$user->ID
			) );
			return array(
				'id'           => $user->ID,
				'name'         => $user->display_name,
				'email'        => $user->user_email,
				'registered'   => $user->user_registered,
				'appointments' => (int) $last->total,
				'last_visit'   => $last->last_date,
			);
		}, $users );
	}

	/* ---------- Profile / settings ---------- */

	public static function get_me() {
		// Not wp_get_current_user(): its instance goes stale after wp_update_user() in the same request.
		$user   = get_userdata( get_current_user_id() );
		$doctor = HAM_Post_Types::get_doctor_for_user( $user->ID );
		return array(
			'id'             => $user->ID,
			'name'           => $user->display_name,
			'email'          => $user->user_email,
			'role'           => $user->roles ? $user->roles[0] : null,
			'registered'     => $user->user_registered,
			'doctor_profile' => $doctor ? self::shape_doctor( $doctor ) : null,
		);
	}

	public static function update_me( WP_REST_Request $request ) {
		$user   = wp_get_current_user();
		$update = array( 'ID' => $user->ID );

		if ( $request->get_param( 'name' ) ) {
			$update['display_name'] = sanitize_text_field( (string) $request->get_param( 'name' ) );
		}
		if ( $request->get_param( 'email' ) ) {
			$email = sanitize_email( (string) $request->get_param( 'email' ) );
			if ( ! is_email( $email ) || ( email_exists( $email ) && email_exists( $email ) !== $user->ID ) ) {
				return new WP_Error( 'ham_bad_email', 'That email address is invalid or already in use.', array( 'status' => 400 ) );
			}
			$update['user_email'] = $email;
		}
		if ( $request->get_param( 'password' ) ) {
			$password = (string) $request->get_param( 'password' );
			if ( strlen( $password ) < 8 ) {
				return new WP_Error( 'ham_weak_password', 'Password must be at least 8 characters.', array( 'status' => 400 ) );
			}
			$update['user_pass'] = $password;
		}

		$result = wp_update_user( $update );
		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 400 ) );
			return $result;
		}

		// Doctors may edit their public profile card from settings.
		$doctor = HAM_Post_Types::get_doctor_for_user( $user->ID );
		if ( $doctor && current_user_can( 'ham_doctor' ) ) {
			foreach ( array( 'phone' => '_ham_phone', 'specialty' => '_ham_specialty', 'qualification' => '_ham_qualification' ) as $param => $key ) {
				if ( null !== $request->get_param( $param ) ) {
					update_post_meta( $doctor->ID, $key, sanitize_text_field( (string) $request->get_param( $param ) ) );
				}
			}
		}

		return self::get_me();
	}

	/* ---------- Reports (admin) ---------- */

	public static function get_reports() {
		global $wpdb;
		$t = $wpdb->prefix . 'ham_appointments';

		$by_status = array();
		foreach ( $wpdb->get_results( "SELECT status, COUNT(*) c FROM $t GROUP BY status" ) as $row ) {
			$by_status[ $row->status ] = (int) $row->c;
		}

		$by_month = array_map( function ( $row ) {
			return array( 'month' => $row->m, 'appointments' => (int) $row->c );
		}, $wpdb->get_results( "SELECT DATE_FORMAT(appointment_date, '%Y-%m') m, COUNT(*) c FROM $t GROUP BY m ORDER BY m DESC LIMIT 12" ) );

		$by_department = array_map( function ( $row ) {
			$term = $row->department_id ? get_term( $row->department_id, 'ham_department' ) : null;
			return array(
				'id'           => (int) $row->department_id,
				'name'         => ( $term && ! is_wp_error( $term ) ) ? $term->name : 'Unassigned',
				'appointments' => (int) $row->c,
			);
		}, $wpdb->get_results( "SELECT department_id, COUNT(*) c FROM $t GROUP BY department_id ORDER BY c DESC" ) );

		$by_doctor = array_map( function ( $row ) {
			return array(
				'id'           => (int) $row->doctor_id,
				'name'         => get_the_title( $row->doctor_id ),
				'appointments' => (int) $row->c,
			);
		}, $wpdb->get_results( "SELECT doctor_id, COUNT(*) c FROM $t GROUP BY doctor_id ORDER BY c DESC LIMIT 10" ) );

		return array(
			'totals'        => HAM_Appointments::stats(),
			'by_status'     => $by_status,
			'by_month'      => $by_month,
			'by_department' => $by_department,
			'by_doctor'     => $by_doctor,
		);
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
