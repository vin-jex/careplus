<?php
/**
 * Template: single doctor profile (single-ham_doctor.php -> /doctors/{slug})
 * Public by design -- mirrors the public "Our Doctors" directory and the
 * public GET /doctors endpoint, so there's nothing here that isn't already
 * visible elsewhere without logging in.
 *
 * Real data from GET /wp-json/ham/v1/doctors -- matched by post ID so the
 * fields (specialty, departments, etc.) come from the same shape the API
 * documents, not raw post meta lookups duplicated here.
 */
get_header();

while ( have_posts() ) :
	the_post();
	$doctors = careplus_api_get( '/doctors' );
	$doctor  = null;
	foreach ( $doctors as $d ) {
		if ( (int) $d['id'] === get_the_ID() ) {
			$doctor = $d;
			break;
		}
	}
	$photo = ( $doctor['photo'] ?? '' ) ?: ( get_template_directory_uri() . '/assets/images/doctor-1.png' );
	?>

	<section class="section">
		<div class="container" style="max-width:900px;">
			<div class="doctor-profile">
				<div class="doctor-profile-photo">
					<img src="<?php echo esc_url( $photo ); ?>" alt="<?php the_title_attribute(); ?>">
				</div>
				<div class="doctor-profile-body">
					<span class="eyebrow"><?php echo esc_html( $doctor['specialty'] ?? '' ); ?></span>
					<h1><?php the_title(); ?></h1>
					<?php if ( ! empty( $doctor['departments'] ) ) : ?>
						<p class="doctor-profile-dept">
							<?php echo esc_html( implode( ', ', wp_list_pluck( $doctor['departments'], 'name' ) ) ); ?>
						</p>
					<?php endif; ?>
					<?php if ( ! empty( $doctor['qualification'] ) ) : ?>
						<p class="muted"><?php echo esc_html( $doctor['qualification'] ); ?></p>
					<?php endif; ?>

					<div class="entry-content"><?php the_content(); ?></div>

					<a href="<?php echo esc_url( home_url( '/book-appointment' ) ); ?>" class="btn btn-primary">
						<?php echo careplus_icon( 'calendar' ); ?> Book Appointment
					</a>
				</div>
			</div>
		</div>
	</section>

<?php endwhile;

get_footer();
