<?php
/**
 * CarePlus Hospital Theme functions
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'CAREPLUS_VERSION', '1.0.0' );

/**
 * Theme setup
 */
function careplus_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption' ) );
	add_theme_support( 'custom-logo', array(
		'height'      => 60,
		'width'       => 200,
		'flex-height' => true,
		'flex-width'  => true,
	) );

	register_nav_menus( array(
		'primary' => __( 'Primary Menu', 'careplus' ),
		'footer'  => __( 'Footer Menu', 'careplus' ),
	) );
}

/**
 * This is a patient/doctor-facing app, not a WordPress blog -- nobody using
 * the public site or the portal dashboards should see the wp-admin toolbar.
 * Site admins still get it inside wp-admin itself.
 */
add_filter( 'show_admin_bar', '__return_false' );

/**
 * Route wp_mail() (password resets, appointment notifications) through
 * Resend's HTTP API instead of SMTP. Shared hosts (InfinityFree included)
 * routinely block outbound mail ports (25/465/587) but always allow
 * outbound HTTPS since the site itself depends on it, so the API is the
 * reliable option here. Credentials come from constants defined in
 * wp-config.php (RESEND_API_KEY/FROM_EMAIL/FROM_NAME); if they're not set
 * (e.g. not configured yet on this environment), leave wp_mail() alone.
 */
if ( defined( 'RESEND_API_KEY' ) && defined( 'RESEND_FROM_EMAIL' ) ) {
	add_filter( 'pre_wp_mail', function ( $return, $atts ) {
		$to = is_array( $atts['to'] ) ? $atts['to'] : array( $atts['to'] );
		$from_name = defined( 'RESEND_FROM_NAME' ) ? RESEND_FROM_NAME : 'CarePlus';

		$response = wp_remote_post( 'https://api.resend.com/emails', array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Bearer ' . RESEND_API_KEY,
				'Content-Type'  => 'application/json',
			),
			'body' => wp_json_encode( array(
				'from'    => $from_name . ' <' . RESEND_FROM_EMAIL . '>',
				'to'      => $to,
				'subject' => $atts['subject'],
				'text'    => $atts['message'],
			) ),
		) );

		if ( is_wp_error( $response ) ) {
			return false;
		}
		$code = wp_remote_retrieve_response_code( $response );
		return $code >= 200 && $code < 300;
	}, 10, 2 );
}

/**
 * TEMPORARY diagnostic: visiting this while logged in as an admin shows the
 * raw result of a direct Resend API call, since curl from outside can't get
 * past InfinityFree's bot-protection challenge to reproduce production
 * behaviour. Remove once mail delivery is confirmed working. Admin-only.
 */
add_action( 'admin_post_careplus_mail_debug', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Forbidden' );
	}
	header( 'Content-Type: text/plain' );
	if ( ! defined( 'RESEND_API_KEY' ) || ! defined( 'RESEND_FROM_EMAIL' ) ) {
		echo "RESEND_API_KEY / RESEND_FROM_EMAIL not defined.\n";
		exit;
	}
	echo "RESEND_API_KEY starts with: " . substr( RESEND_API_KEY, 0, 6 ) . "...\n";
	echo "RESEND_FROM_EMAIL: " . RESEND_FROM_EMAIL . "\n\n";

	$response = wp_remote_post( 'https://api.resend.com/emails', array(
		'timeout' => 15,
		'headers' => array(
			'Authorization' => 'Bearer ' . RESEND_API_KEY,
			'Content-Type'  => 'application/json',
		),
		'body' => wp_json_encode( array(
			'from'    => ( defined( 'RESEND_FROM_NAME' ) ? RESEND_FROM_NAME : 'CarePlus' ) . ' <' . RESEND_FROM_EMAIL . '>',
			'to'      => array( wp_get_current_user()->user_email ),
			'subject' => 'CarePlus mail debug',
			'text'    => 'Debug test from careplus_mail_debug.',
		) ),
	) );

	if ( is_wp_error( $response ) ) {
		echo "wp_remote_post failed:\n" . $response->get_error_message();
	} else {
		echo "HTTP " . wp_remote_retrieve_response_code( $response ) . "\n";
		echo wp_remote_retrieve_body( $response );
	}

	echo "\n--- now via wp_mail() itself ---\n";
	echo "pre_wp_mail filters registered: ";
	var_export( has_filter( 'pre_wp_mail' ) );
	echo "\n";

	$captured_error = null;
	add_action( 'wp_mail_failed', function ( $error ) use ( &$captured_error ) {
		$captured_error = $error;
	} );

	$result = wp_mail(
		wp_get_current_user()->user_email,
		'CarePlus wp_mail() debug',
		'Debug test via the real wp_mail() call path.'
	);
	echo 'wp_mail() returned: ';
	var_export( $result );
	echo "\n";
	if ( $captured_error ) {
		echo "wp_mail_failed error: " . $captured_error->get_error_message() . "\n";
	}

	$login = sanitize_text_field( wp_unslash( $_GET['login'] ?? '' ) );
	if ( $login ) {
		echo "\n--- now via retrieve_password('" . esc_html( $login ) . "') ---\n";
		$captured_error = null;
		$reset_result   = retrieve_password( $login );
		if ( is_wp_error( $reset_result ) ) {
			echo "retrieve_password() returned WP_Error: " . $reset_result->get_error_message() . "\n";
		} else {
			echo 'retrieve_password() returned: ';
			var_export( $reset_result );
			echo "\n";
		}
		if ( $captured_error ) {
			echo "wp_mail_failed error: " . $captured_error->get_error_message() . "\n";
		}
	}

	if ( isset( $_GET['list_users'] ) ) {
		echo "\n--- all users ---\n";
		foreach ( get_users() as $u ) {
			echo $u->user_login . " | " . $u->user_email . " | " . implode( ',', $u->roles ) . "\n";
		}
	}
	exit;
} );

/**
 * Custom favicon (the CarePlus plus-mark) -- SVG for browsers that support
 * it, PNG/ICO fallbacks for the rest, so nothing shows a default WordPress
 * icon or a missing-favicon glyph.
 */
function careplus_favicon() {
	$base = get_template_directory_uri() . '/assets/images/';
	echo '<link rel="icon" href="' . esc_url( $base . 'favicon.svg' ) . '" type="image/svg+xml">' . "\n";
	echo '<link rel="icon" href="' . esc_url( $base . 'favicon.ico' ) . '" sizes="any">' . "\n";
	echo '<link rel="icon" href="' . esc_url( $base . 'favicon-32.png' ) . '" sizes="32x32" type="image/png">' . "\n";
	echo '<link rel="icon" href="' . esc_url( $base . 'favicon-192.png' ) . '" sizes="192x192" type="image/png">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . esc_url( $base . 'apple-touch-icon.png' ) . '">' . "\n";
}
add_action( 'wp_head', 'careplus_favicon', 1 );

/**
 * /our-doctors was the original [ham_doctors_list] shortcode example page;
 * the doctors post type's own archive at /doctors now covers the same
 * directory with real card styling, so redirect the old URL there instead
 * of leaving two duplicate listings.
 */
function careplus_redirect_our_doctors() {
	if ( is_page( 'our-doctors' ) ) {
		wp_safe_redirect( home_url( '/doctors/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'careplus_redirect_our_doctors' );

/**
 * Basic on-page SEO: meta description, canonical URL, and Open Graph /
 * Twitter Card tags -- no SEO plugin installed, so the theme covers the
 * essentials search engines and link-preview crawlers look for.
 */
function careplus_seo_meta() {
	if ( is_admin() ) {
		return;
	}

	$default_description = 'CarePlus Hospital -- book appointments online, find doctors by department, and manage your care from one place.';

	if ( is_singular() ) {
		global $post;
		$title       = get_the_title( $post );
		$excerpt     = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_strip_all_tags( $post->post_content );
		$description = $excerpt ? wp_trim_words( $excerpt, 30 ) : $default_description;
		$url         = get_permalink( $post );
	} else {
		$title       = wp_get_document_title();
		$description = $default_description;
		$url         = home_url( add_query_arg( array() ) );
	}

	$site_name = get_bloginfo( 'name' );
	$image     = get_template_directory_uri() . '/assets/images/favicon-512.png';

	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
	echo '<meta name="twitter:card" content="summary">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";
}
add_action( 'wp_head', 'careplus_seo_meta', 2 );

/**
 * Small inline-SVG icon set (stroke-based, currentColor) so the theme doesn't
 * depend on an icon font/CDN and doesn't rely on emoji glyphs (which render
 * inconsistently across OS/browsers). Usage: echo careplus_icon( 'home' ).
 */
function careplus_icon( $name, $class = '' ) {
	$body = array(
		'plus'         => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
		'menu'         => '<line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/>',
		'close'        => '<line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/>',
		'arrow-right'  => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="13 6 19 12 13 18"/>',
		'mail'         => '<rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/>',
		'lock'         => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/>',
		'logout'       => '<path d="M15 17l5-5-5-5"/><line x1="20" y1="12" x2="9" y2="12"/><path d="M9 4H6a2 2 0 00-2 2v12a2 2 0 002 2h3"/>',
		'home'         => '<polyline points="4 11 12 4 20 11"/><path d="M6 10v9h12v-9"/><rect x="10" y="13" width="4" height="6"/>',
		'calendar'     => '<rect x="4" y="6" width="16" height="14" rx="2"/><line x1="4" y1="10" x2="20" y2="10"/><line x1="8" y1="3" x2="8" y2="7"/><line x1="16" y1="3" x2="16" y2="7"/>',
		'clock'        => '<circle cx="12" cy="12" r="8"/><polyline points="12 8 12 12 15 14"/>',
		'users'        => '<circle cx="9" cy="8" r="3"/><path d="M4 19c0-3 2.5-5 5-5s5 2 5 5"/><circle cx="17" cy="9" r="2.3"/><path d="M15.5 14c2 .3 3.5 2 3.5 5"/>',
		'user-circle'  => '<circle cx="12" cy="8" r="3.2"/><path d="M5 20c0-4 3-6.5 7-6.5s7 2.5 7 6.5"/>',
		'id-card'      => '<rect x="5" y="4" width="14" height="17" rx="2"/><circle cx="12" cy="9" r="2"/><line x1="9" y1="14" x2="15" y2="14"/><line x1="9" y1="17" x2="15" y2="17"/>',
		'building'     => '<rect x="5" y="3" width="14" height="18" rx="1"/><line x1="9" y1="7" x2="9" y2="7.01"/><line x1="15" y1="7" x2="15" y2="7.01"/><line x1="9" y1="11" x2="9" y2="11.01"/><line x1="15" y1="11" x2="15" y2="11.01"/><line x1="9" y1="15" x2="9" y2="15.01"/><line x1="15" y1="15" x2="15" y2="15.01"/>',
		'clipboard'    => '<rect x="6" y="4" width="12" height="17" rx="2"/><rect x="9" y="2.5" width="6" height="3" rx="1"/><line x1="9" y1="11" x2="15" y2="11"/><line x1="9" y1="15" x2="15" y2="15"/>',
		'megaphone'    => '<path d="M4 10v4h3l6 4V6l-6 4H4z"/><path d="M17 9a4 4 0 010 6"/>',
		'chart'        => '<rect x="4" y="12" width="3" height="8" fill="currentColor" stroke="none"/><rect x="10" y="8" width="3" height="12" fill="currentColor" stroke="none"/><rect x="16" y="4" width="3" height="16" fill="currentColor" stroke="none"/>',
		'phone'        => '<rect x="7" y="2" width="10" height="20" rx="2"/><line x1="11" y1="18" x2="13" y2="18"/>',
		'pin'          => '<path d="M12 21s-7-6.5-7-11a7 7 0 0114 0c0 4.5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'check-circle' => '<circle cx="12" cy="12" r="9"/><polyline points="8 12 11 15 16 9"/>',
	);
	if ( ! isset( $body[ $name ] ) ) {
		return '';
	}
	return '<svg class="icon icon-' . esc_attr( $name ) . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body[ $name ] . '</svg>';
}

/**
 * The CarePlus wordmark, drawn as inline SVG (not a raster <img>) so it's
 * pixel-crisp at any display size -- the old logo.svg was a Figma "flatten
 * to image" export wrapping a small raster, which is why it always looked
 * blurry once scaled up.
 *
 * @param bool $on_dark Whether this renders on a dark background (navy
 *                       dashboard sidebar / footer) or a light one (white
 *                       header, auth pages).
 */
function careplus_logo_svg( $on_dark = true ) {
	$care_color = $on_dark ? '#ffffff' : '#0a1e3f';
	$plus_color = $on_dark ? '#93c5fd' : '#2563eb';
	return '<svg class="site-logo-svg" viewBox="0 0 172 40" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="CarePlus">'
		. '<rect width="40" height="40" rx="11" fill="#2563eb"/>'
		. '<path d="M20 13v14M13 20h14" stroke="#ffffff" stroke-width="3.5" stroke-linecap="round"/>'
		. '<text x="50" y="27" font-family="Inter, -apple-system, BlinkMacSystemFont, sans-serif" font-size="22" font-weight="800" fill="' . esc_attr( $care_color ) . '">Care<tspan fill="' . esc_attr( $plus_color ) . '">Plus</tspan></text>'
		. '</svg>';
}
add_action( 'after_setup_theme', 'careplus_setup' );

/**
 * Enqueue styles & scripts
 */
function careplus_scripts() {
	// A hardcoded version string never changes, so the ?ver= query string
	// stays identical across deploys and browsers that already cached the
	// old file just keep serving it forever. filemtime() ties the cache-
	// busting query string to the file's own last-modified time, so it
	// changes automatically the moment the file's contents change -- no
	// manual version bump, and no visitor ever needs to clear their cache.
	$style_version = filemtime( get_stylesheet_directory() . '/style.css' );
	$main_css_path = get_template_directory() . '/assets/css/main.css';
	$main_js_path  = get_template_directory() . '/assets/js/main.js';

	wp_enqueue_style( 'careplus-style', get_stylesheet_uri(), array(), $style_version );
	wp_enqueue_style( 'careplus-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap', array(), null );
	// This is the file with all the actual design -- edit assets/css/main.css directly.
	wp_enqueue_style( 'careplus-main', get_template_directory_uri() . '/assets/css/main.css', array( 'careplus-style' ), file_exists( $main_css_path ) ? filemtime( $main_css_path ) : CAREPLUS_VERSION );
	wp_enqueue_script( 'careplus-main', get_template_directory_uri() . '/assets/js/main.js', array(), file_exists( $main_js_path ) ? filemtime( $main_js_path ) : CAREPLUS_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'careplus_scripts' );

/**
 * Fallback menu if no menu assigned to 'primary'
 */
function careplus_fallback_menu() {
	echo '<ul>';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">Home</a></li>';
	echo '<li><a href="' . esc_url( home_url( '/about' ) ) . '">About</a></li>';
	echo '<li><a href="' . esc_url( home_url( '/medical-services' ) ) . '">Medical Services</a></li>';
	echo '<li><a href="' . esc_url( home_url( '/contact' ) ) . '">Contact</a></li>';
	echo '</ul>';
}

/**
 * Custom excerpt length
 */
function careplus_excerpt_length( $length ) {
	return 20;
}
add_filter( 'excerpt_length', 'careplus_excerpt_length' );

/**
 * Handle contact form submission (basic wp_mail-based handler).
 * NOTE: For production, swap this for a proper form plugin (WPForms/CF7)
 * or wire it into the Hospital Appointment Manager plugin if it exposes a contact endpoint.
 */
function careplus_handle_contact_form() {
	if ( ! isset( $_POST['careplus_contact_nonce'] ) || ! wp_verify_nonce( $_POST['careplus_contact_nonce'], 'careplus_contact' ) ) {
		wp_die( 'Security check failed.' );
	}

	$name    = sanitize_text_field( $_POST['name'] ?? '' );
	$email   = sanitize_email( $_POST['email'] ?? '' );
	$phone   = sanitize_text_field( $_POST['phone'] ?? '' );
	$subject = sanitize_text_field( $_POST['subject'] ?? 'New Contact Message' );
	$message = sanitize_textarea_field( $_POST['message'] ?? '' );

	if ( $name && is_email( $email ) && $message ) {
		$to      = get_option( 'admin_email' );
		$body    = "Name: $name\nEmail: $email\nPhone: $phone\n\nMessage:\n$message";
		wp_mail( $to, $subject, $body );
	}

	wp_safe_redirect( add_query_arg( 'contact', 'sent', wp_get_referer() ) );
	exit;
}
add_action( 'admin_post_nopriv_careplus_contact', 'careplus_handle_contact_form' );
add_action( 'admin_post_careplus_contact', 'careplus_handle_contact_form' );

/**
 * Auto-create the app pages that have matching template files in this theme:
 *   page-login.php             -> /login
 *   page-book-appointment.php  -> /book-appointment
 *   page-doctor-dashboard.php  -> /doctor-dashboard
 *   page-patient-dashboard.php -> /patient-dashboard
 *   page-admin-dashboard.php   -> /admin-dashboard
 *   page-profile.php           -> /profile
 * WordPress auto-matches page-{slug}.php to a Page with that slug, so no
 * manual template selection is needed as long as the slug matches.
 * Safe to run multiple times -- skips pages that already exist.
 */
function careplus_create_app_pages() {
	$pages = array(
		array( 'title' => 'Login',             'slug' => 'login' ),
		array( 'title' => 'Register',          'slug' => 'register' ),
		array( 'title' => 'Forgot Password',   'slug' => 'forgot-password' ),
		array( 'title' => 'Reset Password',    'slug' => 'reset-password' ),
		array( 'title' => 'Book Appointment',  'slug' => 'book-appointment' ),
		array( 'title' => 'Doctor Dashboard',  'slug' => 'doctor-dashboard' ),
		array( 'title' => 'Patient Dashboard', 'slug' => 'patient-dashboard' ),
		array( 'title' => 'Admin Dashboard',   'slug' => 'admin-dashboard' ),
		array( 'title' => 'Profile',           'slug' => 'profile' ),
		array( 'title' => 'FAQ',               'slug' => 'faq' ),
		array( 'title' => 'Terms & Conditions', 'slug' => 'terms-and-conditions' ),
	);

	foreach ( $pages as $p ) {
		if ( get_page_by_path( $p['slug'] ) ) {
			continue;
		}

		wp_insert_post( array(
			'post_title'   => $p['title'],
			'post_name'    => $p['slug'],
			'post_content' => '',
			'post_status'  => 'publish',
			'post_type'    => 'page',
		) );
	}
}
add_action( 'after_switch_theme', 'careplus_create_app_pages' );

/**
 * Manual trigger: visit yoursite.com/?careplus_create_pages=1 while logged in as admin,
 * to run this without needing to deactivate/reactivate the theme
 * (useful when updating an already-active theme).
 */
function careplus_manual_page_creation_trigger() {
	if ( isset( $_GET['careplus_create_pages'] ) && current_user_can( 'manage_options' ) ) {
		careplus_create_app_pages();
		wp_safe_redirect( admin_url( 'edit.php?post_type=page' ) );
		exit;
	}
}
add_action( 'init', 'careplus_manual_page_creation_trigger' );

/**
 * Handle the login form submission on page-login.php using WordPress's
 * built-in authentication. On success, redirects by role -- adjust the
 * role slugs/redirects once your plugin registers doctor/patient roles.
 */
function careplus_dashboard_url_for( $user ) {
	if ( in_array( 'administrator', (array) $user->roles, true ) ) {
		return home_url( '/admin-dashboard' );
	}
	if ( in_array( 'doctor', (array) $user->roles, true ) ) {
		return home_url( '/doctor-dashboard' );
	}
	return home_url( '/patient-dashboard' );
}

function careplus_handle_login() {
	if ( ! isset( $_POST['careplus_login_nonce'] ) || ! wp_verify_nonce( $_POST['careplus_login_nonce'], 'careplus_login' ) ) {
		wp_die( 'Security check failed.' );
	}

	$creds = array(
		'user_login'    => sanitize_text_field( $_POST['email'] ?? '' ),
		'user_password' => $_POST['password'] ?? '',
		'remember'      => isset( $_POST['remember'] ),
	);

	$user = wp_signon( $creds, false );

	if ( is_wp_error( $user ) ) {
		wp_safe_redirect( add_query_arg( 'login', 'failed', wp_get_referer() ) );
		exit;
	}

	wp_safe_redirect( careplus_dashboard_url_for( $user ) );
	exit;
}
add_action( 'admin_post_nopriv_careplus_login', 'careplus_handle_login' );
add_action( 'admin_post_careplus_login', 'careplus_handle_login' );

/**
 * Self-service patient sign-up. Doctor and admin accounts are created by the
 * administrator (Admin Dashboard -> Users / Doctors), not through this form.
 */
function careplus_handle_register() {
	if ( ! isset( $_POST['careplus_register_nonce'] ) || ! wp_verify_nonce( $_POST['careplus_register_nonce'], 'careplus_register' ) ) {
		wp_die( 'Security check failed.' );
	}

	$name     = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email    = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$password = (string) ( $_POST['password'] ?? '' );

	$error = '';
	if ( ! $name || ! $email || ! $password ) {
		$error = 'Please fill in every field.';
	} elseif ( ! is_email( $email ) ) {
		$error = 'Enter a valid email address.';
	} elseif ( email_exists( $email ) ) {
		$error = 'An account with that email already exists.';
	} elseif ( strlen( $password ) < 8 ) {
		$error = 'Password must be at least 8 characters.';
	}

	if ( $error ) {
		wp_safe_redirect( add_query_arg( array( 'register' => 'failed', 'register_error' => rawurlencode( $error ) ), home_url( '/register' ) ) );
		exit;
	}

	$user_id = wp_insert_user( array(
		'user_login'   => $email,
		'user_email'   => $email,
		'user_pass'    => $password,
		'display_name' => $name,
		'role'         => 'patient',
	) );

	if ( is_wp_error( $user_id ) ) {
		wp_safe_redirect( add_query_arg( array( 'register' => 'failed', 'register_error' => rawurlencode( $user_id->get_error_message() ) ), home_url( '/register' ) ) );
		exit;
	}

	$user = get_user_by( 'id', $user_id );
	wp_set_auth_cookie( $user_id );
	wp_safe_redirect( careplus_dashboard_url_for( $user ) );
	exit;
}
add_action( 'admin_post_nopriv_careplus_register', 'careplus_handle_register' );

/**
 * Password reset: point WordPress's own reset email at our themed
 * /reset-password page instead of wp-login.php.
 */
add_filter( 'retrieve_password_message', function ( $message, $key, $user_login ) {
	$reset_url = add_query_arg(
		array( 'key' => $key, 'login' => rawurlencode( $user_login ) ),
		home_url( '/reset-password' )
	);
	return "Someone has requested a password reset for the following account:\r\n\r\n"
		. home_url( '/' ) . "\r\n\r\n"
		. "If this wasn't you, ignore this email and nothing will happen.\r\n\r\n"
		. "To reset your password, visit the link below:\r\n\r\n"
		. $reset_url . "\r\n";
}, 10, 3 );

function careplus_handle_forgot_password() {
	if ( ! isset( $_POST['careplus_forgot_nonce'] ) || ! wp_verify_nonce( $_POST['careplus_forgot_nonce'], 'careplus_forgot' ) ) {
		wp_die( 'Security check failed.' );
	}

	$login = sanitize_text_field( wp_unslash( $_POST['user_login'] ?? '' ) );
	if ( $login ) {
		retrieve_password( $login ); // Result ignored on purpose -- see note below.
	}

	// Always show the same "check your email" outcome whether or not the
	// account exists, so this form can't be used to discover which emails
	// are registered.
	wp_safe_redirect( add_query_arg( 'sent', '1', home_url( '/forgot-password' ) ) );
	exit;
}
add_action( 'admin_post_nopriv_careplus_forgot_password', 'careplus_handle_forgot_password' );

function careplus_handle_reset_password() {
	if ( ! isset( $_POST['careplus_reset_nonce'] ) || ! wp_verify_nonce( $_POST['careplus_reset_nonce'], 'careplus_reset' ) ) {
		wp_die( 'Security check failed.' );
	}

	$key      = sanitize_text_field( wp_unslash( $_POST['key'] ?? '' ) );
	$login    = sanitize_text_field( wp_unslash( $_POST['login'] ?? '' ) );
	$password = (string) ( $_POST['password'] ?? '' );
	$confirm  = (string) ( $_POST['password_confirm'] ?? '' );
	$back     = add_query_arg( array( 'key' => $key, 'login' => rawurlencode( $login ) ), home_url( '/reset-password' ) );

	$user = check_password_reset_key( $key, $login );
	if ( is_wp_error( $user ) ) {
		careplus_redirect_with_msg( home_url( '/forgot-password' ), 'error', 'This reset link is invalid or has expired. Please request a new one.' );
	}
	if ( strlen( $password ) < 8 ) {
		careplus_redirect_with_msg( $back, 'error', 'Password must be at least 8 characters.' );
	}
	if ( $password !== $confirm ) {
		careplus_redirect_with_msg( $back, 'error', 'Passwords do not match.' );
	}

	reset_password( $user, $password );
	wp_set_auth_cookie( $user->ID );
	wp_safe_redirect( careplus_dashboard_url_for( $user ) );
	exit;
}
add_action( 'admin_post_nopriv_careplus_reset_password', 'careplus_handle_reset_password' );

/**
 * ---------------------------------------------------------------------------
 * Hospital Appointment Manager REST API bridge.
 *
 * These templates are server-rendered PHP, so instead of the browser calling
 * the ham/v1 REST API over HTTP (which needs a nonce + JS), we dispatch the
 * same registered routes in-process via rest_do_request(). Same permission
 * checks, same data shapes documented in API.md, no extra network hop.
 * ---------------------------------------------------------------------------
 */

function careplus_api( $method, $route, $params = array() ) {
	$request = new WP_REST_Request( $method, '/ham/v1' . $route );
	if ( 'GET' === $method ) {
		$request->set_query_params( $params );
	} else {
		$request->set_body_params( $params );
	}
	$response = rest_do_request( $request );
	return array(
		'status' => $response->get_status(),
		'data'   => $response->get_data(),
	);
}

/** GET convenience: returns the decoded data, or an empty array on failure. */
function careplus_api_get( $route, $params = array() ) {
	$result = careplus_api( 'GET', $route, $params );
	return $result['status'] < 300 ? $result['data'] : array();
}

/** Gate a dashboard template: redirect to /login when not allowed. */
function careplus_require_role( $cap = null ) {
	if ( ! is_user_logged_in() || ( $cap && ! current_user_can( $cap ) ) ) {
		wp_safe_redirect( home_url( '/login' ) );
		exit;
	}
}

/** Same notice-banner pattern as the plugin's shortcodes -- reads ?careplus_msg=/?careplus_error=. */
function careplus_notice() {
	if ( empty( $_GET['careplus_msg'] ) ) {
		return '';
	}
	$key = sanitize_key( $_GET['careplus_msg'] );
	if ( 'error' === $key ) {
		$text  = sanitize_text_field( wp_unslash( $_GET['careplus_error'] ?? 'Something went wrong. Please try again.' ) );
		$class = 'err';
	} else {
		$messages = array(
			'booked'  => 'Your appointment request was sent! It is pending review.',
			'updated' => 'Appointment updated.',
			'saved'   => 'Saved successfully.',
			'deleted' => 'Deleted.',
		);
		if ( ! isset( $messages[ $key ] ) ) {
			return '';
		}
		$text  = $messages[ $key ];
		$class = 'ok';
	}
	return '<div class="ham-notice ham-notice-' . esc_attr( $class ) . '" style="margin-bottom:20px; padding:12px 16px; border-radius:8px; ' . ( 'err' === $class ? 'background:#fef2f2; color:#991b1b;' : 'background:#f0fdf4; color:#166534;' ) . '">' . esc_html( $text ) . '</div>';
}

function careplus_redirect_with_msg( $url, $msg, $error = '' ) {
	$url = remove_query_arg( array( 'careplus_msg', 'careplus_error' ), $url );
	$url = add_query_arg( array_filter( array(
		'careplus_msg'   => $msg,
		'careplus_error' => $error ? rawurlencode( $error ) : null,
	) ), $url );
	wp_safe_redirect( $url );
	exit;
}

function careplus_api_error_message( $result, $fallback ) {
	return ( is_array( $result['data'] ) && ! empty( $result['data']['message'] ) ) ? $result['data']['message'] : $fallback;
}

/* ---------- Small view helpers shared by the dashboard templates ---------- */

function careplus_fmt_datetime( $date, $time ) {
	$ts = strtotime( $date . ' ' . $time );
	return $ts ? date_i18n( 'M j, g:i A', $ts ) : trim( $date . ' ' . $time );
}

function careplus_status_badge( $status ) {
	return '<span class="badge badge-' . esc_attr( $status ) . '">' . esc_html( strtoupper( $status ) ) . '</span>';
}

function careplus_initials( $name ) {
	$parts = array_filter( preg_split( '/\s+/', trim( (string) $name ) ) );
	if ( ! $parts ) {
		return '?';
	}
	$initials = array_map( function ( $p ) { return mb_strtoupper( mb_substr( $p, 0, 1 ) ); }, $parts );
	return implode( '', array_slice( $initials, 0, 2 ) );
}

/* ---------- Book appointment (patient) ---------- */

function careplus_handle_book_appointment() {
	if ( ! is_user_logged_in() ) {
		wp_die( 'Please log in first.' );
	}
	check_admin_referer( 'careplus_book' );

	$result = careplus_api( 'POST', '/appointments', array(
		'doctor_id' => absint( $_POST['doctor_id'] ?? 0 ),
		'date'      => sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ),
		'time'      => sanitize_text_field( wp_unslash( $_POST['time'] ?? '' ) ),
		'reason'    => wp_unslash( $_POST['reason'] ?? '' ),
		'type'      => wp_unslash( $_POST['appointment_type'] ?? '' ),
	) );

	if ( $result['status'] >= 300 ) {
		careplus_redirect_with_msg( home_url( '/book-appointment' ), 'error', careplus_api_error_message( $result, 'Could not book that appointment.' ) );
	}
	careplus_redirect_with_msg( home_url( '/patient-dashboard' ), 'booked' );
}
add_action( 'admin_post_careplus_book', 'careplus_handle_book_appointment' );

/* ---------- Appointment status change (approve / reject / cancel / complete) ---------- */

function careplus_handle_appointment_status() {
	if ( ! is_user_logged_in() ) {
		wp_die( 'Please log in first.' );
	}
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'careplus_appointment_status_' . $id );

	$result = careplus_api( 'PATCH', '/appointments/' . $id, array(
		'status' => sanitize_key( $_GET['status'] ?? '' ),
	) );

	$back = remove_query_arg( array( 'careplus_msg', 'careplus_error' ), wp_get_referer() ?: home_url() );
	if ( $result['status'] >= 300 ) {
		careplus_redirect_with_msg( $back, 'error', careplus_api_error_message( $result, 'Could not update that appointment.' ) );
	}
	careplus_redirect_with_msg( $back, 'updated' );
}
add_action( 'admin_post_careplus_appointment_status', 'careplus_handle_appointment_status' );

/* ---------- Doctor: save weekly availability ---------- */

function careplus_handle_save_availability() {
	careplus_require_role( 'ham_doctor' );
	check_admin_referer( 'careplus_availability' );

	$raw      = isset( $_POST['availability'] ) && is_array( $_POST['availability'] ) ? wp_unslash( $_POST['availability'] ) : array();
	$schedule = array();
	foreach ( $raw as $weekday => $window ) {
		$schedule[] = array(
			'weekday' => absint( $weekday ),
			'start'   => sanitize_text_field( $window['start'] ?? '' ),
			'end'     => sanitize_text_field( $window['end'] ?? '' ),
		);
	}

	$result = careplus_api( 'PUT', '/availability', array( 'schedule' => $schedule ) );
	if ( $result['status'] >= 300 ) {
		careplus_redirect_with_msg( home_url( '/doctor-dashboard' ), 'error', careplus_api_error_message( $result, 'Could not save your availability.' ) );
	}
	careplus_redirect_with_msg( home_url( '/doctor-dashboard' ), 'saved' );
}
add_action( 'admin_post_careplus_availability', 'careplus_handle_save_availability' );

/* ---------- Profile / settings (any logged-in user) ---------- */

function careplus_handle_update_profile() {
	if ( ! is_user_logged_in() ) {
		wp_die( 'Please log in first.' );
	}
	check_admin_referer( 'careplus_profile' );

	$params = array(
		'name'  => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
		'email' => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
	);
	if ( ! empty( $_POST['password'] ) ) {
		$params['password'] = $_POST['password'];
	}
	if ( current_user_can( 'ham_doctor' ) ) {
		$params['phone']         = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
		$params['specialty']    = sanitize_text_field( wp_unslash( $_POST['specialty'] ?? '' ) );
		$params['qualification'] = sanitize_text_field( wp_unslash( $_POST['qualification'] ?? '' ) );
	}

	$result = careplus_api( 'PUT', '/me', $params );
	if ( $result['status'] >= 300 ) {
		careplus_redirect_with_msg( home_url( '/profile' ), 'error', careplus_api_error_message( $result, 'Could not update your profile.' ) );
	}
	careplus_redirect_with_msg( home_url( '/profile' ), 'saved' );
}
add_action( 'admin_post_careplus_profile', 'careplus_handle_update_profile' );

/* ---------- Admin: doctors ---------- */

function careplus_handle_save_doctor() {
	careplus_require_role( 'ham_manage' );
	check_admin_referer( 'careplus_doctor_save' );

	$id     = absint( $_POST['doctor_id'] ?? 0 );
	$params = array(
		'name'          => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
		'bio'           => wp_kses_post( wp_unslash( $_POST['bio'] ?? '' ) ),
		'email'         => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
		'phone'         => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
		'specialty'     => sanitize_text_field( wp_unslash( $_POST['specialty'] ?? '' ) ),
		'qualification' => sanitize_text_field( wp_unslash( $_POST['qualification'] ?? '' ) ),
	);
	if ( '' !== ( $_POST['user_id'] ?? '' ) ) {
		$params['user_id'] = absint( $_POST['user_id'] );
	}
	if ( isset( $_POST['departments'] ) ) {
		$params['departments'] = array_map( 'absint', (array) $_POST['departments'] );
	}

	$result = $id
		? careplus_api( 'PATCH', '/doctors/' . $id, $params )
		: careplus_api( 'POST', '/doctors', $params );

	$back = add_query_arg( 'section', 'doctors', home_url( '/admin-dashboard' ) );
	if ( $result['status'] >= 300 ) {
		careplus_redirect_with_msg( $back, 'error', careplus_api_error_message( $result, 'Could not save that doctor.' ) );
	}
	careplus_redirect_with_msg( $back, 'saved' );
}
add_action( 'admin_post_careplus_doctor_save', 'careplus_handle_save_doctor' );

function careplus_handle_delete_doctor() {
	careplus_require_role( 'ham_manage' );
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'careplus_doctor_delete_' . $id );
	careplus_api( 'DELETE', '/doctors/' . $id );
	careplus_redirect_with_msg( add_query_arg( 'section', 'doctors', home_url( '/admin-dashboard' ) ), 'deleted' );
}
add_action( 'admin_post_careplus_doctor_delete', 'careplus_handle_delete_doctor' );

/* ---------- Admin: departments ---------- */

function careplus_handle_save_department() {
	careplus_require_role( 'ham_manage' );
	check_admin_referer( 'careplus_department_save' );

	$id     = absint( $_POST['department_id'] ?? 0 );
	$params = array(
		'name'        => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
		'description' => sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ),
		'head'        => sanitize_text_field( wp_unslash( $_POST['head'] ?? '' ) ),
	);

	$result = $id
		? careplus_api( 'PATCH', '/departments/' . $id, $params )
		: careplus_api( 'POST', '/departments', $params );

	$back = add_query_arg( 'section', 'departments', home_url( '/admin-dashboard' ) );
	if ( $result['status'] >= 300 ) {
		careplus_redirect_with_msg( $back, 'error', careplus_api_error_message( $result, 'Could not save that department.' ) );
	}
	careplus_redirect_with_msg( $back, 'saved' );
}
add_action( 'admin_post_careplus_department_save', 'careplus_handle_save_department' );

function careplus_handle_delete_department() {
	careplus_require_role( 'ham_manage' );
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'careplus_department_delete_' . $id );
	careplus_api( 'DELETE', '/departments/' . $id );
	careplus_redirect_with_msg( add_query_arg( 'section', 'departments', home_url( '/admin-dashboard' ) ), 'deleted' );
}
add_action( 'admin_post_careplus_department_delete', 'careplus_handle_delete_department' );

/* ---------- Admin: services (plain wp_service CPT, no ham/v1 route for this) ---------- */

function careplus_handle_save_service() {
	careplus_require_role( 'ham_manage' );
	check_admin_referer( 'careplus_service_save' );

	$id      = absint( $_POST['service_id'] ?? 0 );
	$postarr = array(
		'post_type'    => 'ham_service',
		'post_status'  => 'publish',
		'post_title'   => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
		'post_content' => wp_kses_post( wp_unslash( $_POST['description'] ?? '' ) ),
	);
	if ( $id ) {
		$postarr['ID'] = $id;
		wp_update_post( $postarr );
	} else {
		wp_insert_post( $postarr );
	}
	careplus_redirect_with_msg( add_query_arg( 'section', 'services', home_url( '/admin-dashboard' ) ), 'saved' );
}
add_action( 'admin_post_careplus_service_save', 'careplus_handle_save_service' );

function careplus_handle_delete_service() {
	careplus_require_role( 'ham_manage' );
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'careplus_service_delete_' . $id );
	wp_trash_post( $id );
	careplus_redirect_with_msg( add_query_arg( 'section', 'services', home_url( '/admin-dashboard' ) ), 'deleted' );
}
add_action( 'admin_post_careplus_service_delete', 'careplus_handle_delete_service' );

/* ---------- Admin: users (edit role/name/email, delete) ---------- */

function careplus_handle_save_user() {
	careplus_require_role( 'ham_manage' );
	check_admin_referer( 'careplus_user_save' );

	$id   = absint( $_POST['user_id'] ?? 0 );
	$back = add_query_arg( 'section', 'users', home_url( '/admin-dashboard' ) );
	if ( ! $id ) {
		careplus_redirect_with_msg( $back, 'error', 'No user selected.' );
	}

	$role = sanitize_key( $_POST['role'] ?? 'patient' );
	if ( ! in_array( $role, array( 'administrator', 'doctor', 'patient' ), true ) ) {
		$role = 'patient';
	}

	$result = wp_update_user( array(
		'ID'           => $id,
		'display_name' => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
		'user_email'   => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
		'role'         => $role,
	) );

	if ( is_wp_error( $result ) ) {
		careplus_redirect_with_msg( $back, 'error', $result->get_error_message() );
	}
	careplus_redirect_with_msg( $back, 'saved' );
}
add_action( 'admin_post_careplus_user_save', 'careplus_handle_save_user' );

function careplus_handle_delete_user() {
	careplus_require_role( 'ham_manage' );
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'careplus_user_delete_' . $id );
	if ( $id !== get_current_user_id() ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $id );
	}
	careplus_redirect_with_msg( add_query_arg( 'section', 'users', home_url( '/admin-dashboard' ) ), 'deleted' );
}
add_action( 'admin_post_careplus_user_delete', 'careplus_handle_delete_user' );

/* ---------- Admin: news & announcements (plain 'post' post type) ---------- */

function careplus_handle_save_news() {
	careplus_require_role( 'ham_manage' );
	check_admin_referer( 'careplus_news_save' );

	$id      = absint( $_POST['news_id'] ?? 0 );
	$postarr = array(
		'post_type'    => 'post',
		'post_status'  => 'publish',
		'post_title'   => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ),
		'post_content' => wp_kses_post( wp_unslash( $_POST['content'] ?? '' ) ),
	);
	if ( $id ) {
		$postarr['ID'] = $id;
		wp_update_post( $postarr );
	} else {
		wp_insert_post( $postarr );
	}
	careplus_redirect_with_msg( add_query_arg( 'section', 'news', home_url( '/admin-dashboard' ) ), 'saved' );
}
add_action( 'admin_post_careplus_news_save', 'careplus_handle_save_news' );

function careplus_handle_delete_news() {
	careplus_require_role( 'ham_manage' );
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'careplus_news_delete_' . $id );
	wp_trash_post( $id );
	careplus_redirect_with_msg( add_query_arg( 'section', 'news', home_url( '/admin-dashboard' ) ), 'deleted' );
}
add_action( 'admin_post_careplus_news_delete', 'careplus_handle_delete_news' );

