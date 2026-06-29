<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Contact form messages, stored for admin review (PRD: Contact Management).
 */
class HAM_Messages {

	private static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ham_messages';
	}

	public static function add( $name, $email, $subject, $message, $phone = '' ) {
		global $wpdb;

		$name    = sanitize_text_field( $name );
		$email   = sanitize_email( $email );
		$phone   = sanitize_text_field( $phone );
		$subject = sanitize_text_field( $subject );
		$message = sanitize_textarea_field( $message );

		if ( ! $name || ! is_email( $email ) || ! $message ) {
			return new WP_Error( 'ham_bad_message', 'Please fill in your name, a valid email, and a message.' );
		}

		$ok = $wpdb->insert( self::table(), array(
			'name'       => $name,
			'email'      => $email,
			'phone'      => $phone,
			'subject'    => $subject,
			'message'    => $message,
			'created_at' => current_time( 'mysql' ),
		) );

		return $ok ? (int) $wpdb->insert_id : new WP_Error( 'ham_db', 'Could not send your message. Please try again.' );
	}

	public static function all() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' ORDER BY created_at DESC LIMIT 500' );
	}
}
