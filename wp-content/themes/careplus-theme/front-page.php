<?php
/**
 * Front page template — CarePlus Homepage
 */
get_header(); ?>

<!-- Hero -->
<section class="hero">
	<div class="container hero-inner">
		<div>
			<span class="eyebrow">Careplus Hospital</span>
			<h1>Transforming Healthcare Through Intelligent Hospital Management</h1>
			<p>Comprehensive, patient-first care backed by technology that keeps every appointment, doctor, and department connected.</p>
			<a href="<?php echo esc_url( home_url( '/book-appointment' ) ); ?>" class="btn btn-primary">Book Appointment &rarr;</a>

			<div class="hero-stats">
				<div><strong>250+</strong><span>Patients Served</span></div>
				<div><strong>30+</strong><span>Expert Doctors</span></div>
				<div><strong>20+</strong><span>Departments</span></div>
				<div><strong>100%</strong><span>Patient Satisfaction</span></div>
			</div>
		</div>
		<div class="hero-media">
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/hero-team.svg' ); ?>" alt="CarePlus medical team">
		</div>
	</div>
</section>

<!-- Services -->
<section class="section section-alt">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow">Our Services</span>
			<h2>Comprehensive Care for Every Need</h2>
			<p>We provide a wide range of specialized care delivered by experienced professionals using advanced technology.</p>
		</div>
		<div class="services-layout">
			<div class="services-media">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/new.png' ); ?>" alt="CarePlus medical team">
			</div>
			<div class="services-items">
				<?php
				$services = array(
					array( 'General Consultation', 'Comprehensive checkups focused on prevention, diagnosis and treatment.' ),
					array( 'Pediatrics', 'Specialized care supporting healthy growth and wellbeing in children.' ),
					array( 'Cardiology', 'Advanced heart care including diagnostics and long-term management.' ),
					array( 'Orthopedics', 'Expert care for bones, joints, muscles and related injuries.' ),
					array( 'Neurology', 'Specialized care for brain, spine and nervous system conditions.' ),
					array( 'Surgery', 'Modern surgical treatments delivered with precision and safety.' ),
				);
				foreach ( $services as $s ) : ?>
					<div class="service-card">
						<h4><?php echo esc_html( $s[0] ); ?></h4>
						<p><?php echo esc_html( $s[1] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>

<!-- Departments -->
<section class="section">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow">Our Departments</span>
			<h2>Expert Care Across Specialized Departments</h2>
			<p>From preventive care to advanced treatment, our departments support every stage of life.</p>
		</div>
		<div class="grid grid-3 department-grid">
			<?php
			// Real departments from the Hospital Appointment Manager plugin.
			// Icon filenames match the department name (falls back to a generic icon).
			$department_icons = array(
				'surgery'     => 'surgery.png',
				'cardiology'  => 'cardiology.png',
				'pediatrics'  => 'pediatrics.png',
				'orthopedics' => 'orthopedics.png',
				'neurology'   => 'neurology.png',
				'laboratory'  => 'lab.png',
			);
			$departments = careplus_api_get( '/departments' );
			foreach ( array_slice( $departments, 0, 5 ) as $d ) :
				$icon = $department_icons[ strtolower( $d['name'] ) ] ?? 'general-medicine.png';
				?>
				<div class="card department-card">
					<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/' . $icon ); ?>" alt="<?php echo esc_attr( $d['name'] ); ?>">
					<div class="card-body">
						<h4><?php echo esc_html( $d['name'] ); ?></h4>
						<p><?php echo esc_html( $d['description'] ?: 'Dedicated specialists and modern facilities.' ); ?></p>
					</div>
				</div>
			<?php endforeach;
			if ( ! $departments ) : ?>
				<p class="muted">No departments yet -- add some from the Admin Dashboard.</p>
			<?php endif; ?>
		</div>
	</div>
</section>

<!-- Feature Doctors -->
<section class="section section-alt">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow">Our Doctors</span>
			<h2>Feature Doctors</h2>
			<p>Led by some of the region's most respected medical professionals.</p>
		</div>
		<div class="grid grid-3 doctors-feature-grid">
			<?php
			$fallback_photos = array( 'doctor-1.png', 'doctor-2.png', 'doctor-3.png', 'doctor-4.png' );
			$doctors          = array_slice( careplus_api_get( '/doctors' ), 0, 3 );
			foreach ( $doctors as $i => $doc ) :
				$photo = $doc['photo'] ?: ( get_template_directory_uri() . '/assets/images/' . $fallback_photos[ $i % count( $fallback_photos ) ] );
				?>
				<a class="card doctor-card" href="<?php echo esc_url( $doc['link'] ); ?>">
					<img src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( $doc['name'] ); ?>">
					<div class="card-body">
						<h4><?php echo esc_html( $doc['name'] ); ?></h4>
						<span><?php echo esc_html( $doc['specialty'] ?: ( $doc['departments'][0]['name'] ?? '' ) ); ?></span>
					</div>
				</a>
			<?php endforeach;
			if ( ! $doctors ) : ?>
				<p class="muted">No doctors yet -- add some from the Admin Dashboard.</p>
			<?php endif; ?>
		</div>
	</div>
</section>

<!-- Why Choose Us -->
<section class="section">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow">Why Choose Us</span>
			<h2>Why Choose CarePlus?</h2>
		</div>
		<div class="grid grid-2">
			<div class="card"><div class="card-body"><h4>Secure Records</h4><p>Patient data protected with enterprise-grade security.</p></div></div>
			<div class="card"><div class="card-body"><h4>Specialists</h4><p>Experienced doctors across every major department.</p></div></div>
			<div class="card"><div class="card-body"><h4>Fast Appointments</h4><p>Quick and convenient online booking process.</p></div></div>
			<div class="card"><div class="card-body"><h4>24/7 Support</h4><p>Dedicated support whenever you need it.</p></div></div>
		</div>
	</div>
</section>

<!-- CTA -->
<section class="section">
	<div class="container">
		<div class="cta">
			<div>
				<h2>Ready to Schedule Your Visit?</h2>
				<p style="color:#e0e8ff;">Connect with our healthcare professionals and let us take care of you.</p>
			</div>
			<a href="<?php echo esc_url( home_url( '/book-appointment' ) ); ?>" class="btn btn-white">Book Appointment &rarr;</a>
		</div>
	</div>
</section>

<?php get_footer(); ?>

