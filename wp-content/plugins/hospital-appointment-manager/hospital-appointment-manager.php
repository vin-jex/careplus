<?php
/**
 * Plugin Name:       Hospital Appointment Manager
 * Description:       Custom appointment management for CarePlus Hospital - online booking, admin approval workflow, doctor availability scheduling, and email notifications.
 * Version:           1.0.0
 * Author:            CarePlus Team
 * Text Domain:       ham
 * Requires at least: 6.0
 * Requires PHP:      8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HAM_VERSION', '1.2.0' );
define( 'HAM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'HAM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'HAM_SLOT_MINUTES', 30 );

require_once HAM_PLUGIN_DIR . 'includes/class-ham-install.php';
require_once HAM_PLUGIN_DIR . 'includes/class-ham-post-types.php';
require_once HAM_PLUGIN_DIR . 'includes/class-ham-appointments.php';
require_once HAM_PLUGIN_DIR . 'includes/class-ham-availability.php';
require_once HAM_PLUGIN_DIR . 'includes/class-ham-messages.php';
require_once HAM_PLUGIN_DIR . 'includes/class-ham-emails.php';
require_once HAM_PLUGIN_DIR . 'includes/class-ham-rest.php';
require_once HAM_PLUGIN_DIR . 'admin/class-ham-admin.php';
require_once HAM_PLUGIN_DIR . 'public/class-ham-public.php';

register_activation_hook( __FILE__, array( 'HAM_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'HAM_Install', 'deactivate' ) );

add_action( 'plugins_loaded', 'ham_init' );

function ham_init() {
	HAM_Post_Types::init();
	HAM_Emails::init();
	HAM_Admin::init();
	HAM_Public::init();
	HAM_REST::init();

	// Apply schema/setup changes when the plugin is updated in place (activation hook won't re-fire).
	if ( get_option( 'ham_db_version' ) !== HAM_VERSION ) {
		HAM_Install::create_tables();
		HAM_Install::ensure_pages();
		update_option( 'ham_db_version', HAM_VERSION );
	}
}
