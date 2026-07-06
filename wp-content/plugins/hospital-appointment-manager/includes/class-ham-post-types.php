<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Doctor & Service post types, Department taxonomy, and doctor profile fields.
 */
class HAM_Post_Types {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_doctor_meta_box' ) );
		add_action( 'save_post_ham_doctor', array( __CLASS__, 'save_doctor_meta' ) );
		add_action( 'ham_department_add_form_fields', array( __CLASS__, 'department_add_field' ) );
		add_action( 'ham_department_edit_form_fields', array( __CLASS__, 'department_edit_field' ) );
		add_action( 'created_ham_department', array( __CLASS__, 'save_department_field' ) );
		add_action( 'edited_ham_department', array( __CLASS__, 'save_department_field' ) );
	}

	public static function register() {
		register_post_type( 'ham_doctor', array(
			'labels'       => array(
				'name'          => 'Doctors',
				'singular_name' => 'Doctor',
				'add_new_item'  => 'Add New Doctor',
				'edit_item'     => 'Edit Doctor',
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-id-alt',
			'supports'     => array( 'title', 'editor', 'thumbnail' ),
			'rewrite'      => array( 'slug' => 'doctors' ),
			'has_archive'  => true,
			'show_in_rest' => true,
		) );

		register_post_type( 'ham_service', array(
			'labels'       => array(
				'name'          => 'Services',
				'singular_name' => 'Service',
				'add_new_item'  => 'Add New Service',
				'edit_item'     => 'Edit Service',
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-heart',
			'supports'     => array( 'title', 'editor', 'thumbnail' ),
			'rewrite'      => array( 'slug' => 'services' ),
			'has_archive'  => true,
			'show_in_rest' => true,
		) );

		register_taxonomy( 'ham_department', array( 'ham_doctor' ), array(
			'labels'       => array(
				'name'          => 'Departments',
				'singular_name' => 'Department',
			),
			'hierarchical' => true,
			'public'       => true,
			'rewrite'      => array( 'slug' => 'departments' ),
			'show_in_rest' => true,
		) );
	}

	/* ---------- Doctor profile fields (phone, qualification, specialty, linked user) ---------- */

	public static function add_doctor_meta_box() {
		add_meta_box( 'ham_doctor_details', 'Doctor Details', array( __CLASS__, 'render_doctor_meta_box' ), 'ham_doctor', 'normal', 'high' );
	}

	public static function render_doctor_meta_box( $post ) {
		wp_nonce_field( 'ham_doctor_meta', 'ham_doctor_meta_nonce' );
		$phone         = get_post_meta( $post->ID, '_ham_phone', true );
		$email         = get_post_meta( $post->ID, '_ham_email', true );
		$qualification = get_post_meta( $post->ID, '_ham_qualification', true );
		$specialty     = get_post_meta( $post->ID, '_ham_specialty', true );
		$user_id       = (int) get_post_meta( $post->ID, '_ham_user_id', true );
		$doctors       = get_users( array( 'role' => 'doctor' ) );
		?>
		<table class="form-table">
			<tr>
				<th><label for="ham_email">Email</label></th>
				<td><input type="email" id="ham_email" name="ham_email" value="<?php echo esc_attr( $email ); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th><label for="ham_phone">Phone</label></th>
				<td><input type="text" id="ham_phone" name="ham_phone" value="<?php echo esc_attr( $phone ); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th><label for="ham_qualification">Qualification</label></th>
				<td><input type="text" id="ham_qualification" name="ham_qualification" value="<?php echo esc_attr( $qualification ); ?>" class="regular-text" placeholder="e.g. MBBS, MD"></td>
			</tr>
			<tr>
				<th><label for="ham_specialty">Specialty</label></th>
				<td><input type="text" id="ham_specialty" name="ham_specialty" value="<?php echo esc_attr( $specialty ); ?>" class="regular-text" placeholder="e.g. Cardiologist"></td>
			</tr>
			<tr>
				<th><label for="ham_user_id">Linked user account</label></th>
				<td>
					<select id="ham_user_id" name="ham_user_id">
						<option value="0">- None -</option>
						<?php foreach ( $doctors as $user ) : ?>
							<option value="<?php echo esc_attr( $user->ID ); ?>" <?php selected( $user_id, $user->ID ); ?>>
								<?php echo esc_html( $user->display_name . ' (' . $user->user_email . ')' ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description">The WordPress account (role: Doctor) this profile belongs to. Lets the doctor log in to manage availability and see appointments. Leave as "- None -" and just fill in the Email field above to have a login account created automatically when you save.</p>
				</td>
			</tr>
		</table>
		<?php
	}

	public static function save_doctor_meta( $post_id ) {
		if ( ! isset( $_POST['ham_doctor_meta_nonce'] ) || ! wp_verify_nonce( $_POST['ham_doctor_meta_nonce'], 'ham_doctor_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$email = sanitize_email( $_POST['ham_email'] ?? '' );
		update_post_meta( $post_id, '_ham_email', $email );
		update_post_meta( $post_id, '_ham_phone', sanitize_text_field( $_POST['ham_phone'] ?? '' ) );
		update_post_meta( $post_id, '_ham_qualification', sanitize_text_field( $_POST['ham_qualification'] ?? '' ) );
		update_post_meta( $post_id, '_ham_specialty', sanitize_text_field( $_POST['ham_specialty'] ?? '' ) );

		$selected_user_id = absint( $_POST['ham_user_id'] ?? 0 );
		$name             = sanitize_text_field( $_POST['post_title'] ?? get_the_title( $post_id ) );
		$user_id          = self::ensure_doctor_user( $email, $selected_user_id, $name );
		update_post_meta( $post_id, '_ham_user_id', $user_id );
	}

	/**
	 * Resolve the WP User a doctor profile should be linked to. If the admin
	 * explicitly picked an existing account, use that. Otherwise, if there's
	 * an email, either reuse a matching account or create a new one with the
	 * `doctor` role -- so adding a doctor profile in wp-admin is enough on
	 * its own to give that doctor a working login, without a separate trip
	 * to Users > Add New.
	 */
	public static function ensure_doctor_user( $email, $selected_user_id, $display_name ) {
		if ( $selected_user_id ) {
			return $selected_user_id;
		}
		if ( ! $email || ! is_email( $email ) ) {
			return 0;
		}

		$existing = get_user_by( 'email', $email );
		if ( $existing ) {
			if ( ! in_array( 'doctor', $existing->roles, true ) ) {
				$existing->add_role( 'doctor' );
			}
			return $existing->ID;
		}

		$username = sanitize_user( $email, true );
		if ( username_exists( $username ) ) {
			$username = sanitize_user( $email . '-' . wp_generate_password( 4, false ), true );
		}

		$new_user_id = wp_insert_user( array(
			'user_login'   => $username,
			'user_email'   => $email,
			'user_pass'    => wp_generate_password( 20 ),
			'display_name' => $display_name,
			'role'         => 'doctor',
		) );
		if ( is_wp_error( $new_user_id ) ) {
			return 0;
		}

		wp_new_user_notification( $new_user_id, null, 'user' );

		return $new_user_id;
	}

	/** Doctor profile linked to a WP user account, or null. */
	public static function get_doctor_for_user( $user_id ) {
		$posts = get_posts( array(
			'post_type'   => 'ham_doctor',
			'meta_key'    => '_ham_user_id',
			'meta_value'  => (int) $user_id,
			'numberposts' => 1,
		) );
		return $posts ? $posts[0] : null;
	}

	/* ---------- Department "Head of Department" term field ---------- */

	public static function department_add_field() {
		?>
		<div class="form-field">
			<label for="ham_dept_head">Head of Department</label>
			<input type="text" id="ham_dept_head" name="ham_dept_head" value="">
		</div>
		<?php
	}

	public static function department_edit_field( $term ) {
		$head = get_term_meta( $term->term_id, 'ham_dept_head', true );
		?>
		<tr class="form-field">
			<th><label for="ham_dept_head">Head of Department</label></th>
			<td><input type="text" id="ham_dept_head" name="ham_dept_head" value="<?php echo esc_attr( $head ); ?>"></td>
		</tr>
		<?php
	}

	public static function save_department_field( $term_id ) {
		if ( isset( $_POST['ham_dept_head'] ) ) {
			update_term_meta( $term_id, 'ham_dept_head', sanitize_text_field( $_POST['ham_dept_head'] ) );
		}
	}
}
