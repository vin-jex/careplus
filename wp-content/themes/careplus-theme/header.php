<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header">
	<div class="container header-inner">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="site-logo">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<?php echo careplus_logo_svg( false ); ?>
			<?php endif; ?>
		</a>

		<nav class="main-nav">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu( array(
					'theme_location' => 'primary',
					'container'      => false,
					'items_wrap'     => '<ul>%3$s</ul>',
				) );
			} else {
				careplus_fallback_menu();
			}
			?>
			<div class="main-nav-cta">
				<a href="<?php echo esc_url( home_url( '/login' ) ); ?>" class="btn-login">Login</a>
				<a href="<?php echo esc_url( home_url( '/book-appointment' ) ); ?>" class="btn btn-primary btn-block">Book Appointment</a>
			</div>
		</nav>

		<div class="header-actions">
			<a href="<?php echo esc_url( home_url( '/login' ) ); ?>" class="btn-login">Login</a>
			<a href="<?php echo esc_url( home_url( '/book-appointment' ) ); ?>" class="btn btn-primary">Book Appointment</a>
			<button class="nav-toggle" aria-label="Menu" aria-expanded="false">
				<?php echo careplus_icon( 'menu', 'nav-toggle-icon-open' ); ?>
				<?php echo careplus_icon( 'close', 'nav-toggle-icon-close' ); ?>
			</button>
		</div>
	</div>
</header>

