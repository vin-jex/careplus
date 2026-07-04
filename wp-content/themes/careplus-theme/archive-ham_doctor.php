<?php
/**
 * Template: doctors archive (archive-ham_doctor.php -> /doctors)
 * Public directory of every doctor, same card styling as the homepage's
 * "Feature Doctors" section. Real data from GET /wp-json/ham/v1/doctors.
 */
get_header();

$fallback_photos = array( 'doctor-1.png', 'doctor-2.png', 'doctor-3.png', 'doctor-4.png' );
$doctors         = careplus_api_get( '/doctors' );
$departments     = careplus_api_get( '/departments' );
?>

<section class="section">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow">Our Doctors</span>
			<h1>Meet Our Medical Team</h1>
			<p>Browse our doctors by specialty and department, or book an appointment directly from any profile.</p>
		</div>

		<?php if ( $departments ) : ?>
			<div class="doctor-filter">
				<button type="button" class="doctor-filter-btn is-active" data-filter="">All Departments</button>
				<?php foreach ( $departments as $dept ) : ?>
					<button type="button" class="doctor-filter-btn" data-filter="<?php echo esc_attr( $dept['name'] ); ?>"><?php echo esc_html( $dept['name'] ); ?></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="grid grid-3 doctors-archive-grid" id="doctors-archive-grid">
			<?php foreach ( $doctors as $i => $doc ) :
				$photo      = $doc['photo'] ?: ( get_template_directory_uri() . '/assets/images/' . $fallback_photos[ $i % count( $fallback_photos ) ] );
				$dept_names = wp_list_pluck( $doc['departments'], 'name' );
				?>
				<a class="card doctor-card" href="<?php echo esc_url( $doc['link'] ); ?>" data-departments="<?php echo esc_attr( implode( ',', $dept_names ) ); ?>">
					<img src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( $doc['name'] ); ?>">
					<div class="card-body">
						<h4><?php echo esc_html( $doc['name'] ); ?></h4>
						<span><?php echo esc_html( $doc['specialty'] ?: ( $dept_names[0] ?? '' ) ); ?></span>
					</div>
				</a>
			<?php endforeach;
			if ( ! $doctors ) : ?>
				<p class="muted">No doctors yet -- add some from the Admin Dashboard.</p>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php get_footer(); ?>
