<?php
/**
 * Template Name: Medical Services Page
 */
get_header(); ?>

<section class="section" style="padding-top:40px;">
	<div class="container">
		<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/reception.png' ); ?>" alt="CarePlus reception" style="border-radius:var(--radius-lg); box-shadow:var(--shadow); width:100%; height:340px; object-fit:cover;">
	</div>
</section>

<section class="section" style="padding-top:0;">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow">What We Offer</span>
			<h2>Comprehensive Healthcare Services</h2>
			<p>From preventive care and routine checkups to specialized treatments and emergency services, we provide high-quality healthcare solutions designed to support your health and wellbeing at every stage of life.</p>
		</div>

		<?php
		$services = array(
			array(
				'title' => 'General Medicine',
				'desc'  => 'Comprehensive healthcare services focused on prevention, diagnosis, and treatment of common and chronic medical conditions.',
				'specialists' => array( 'Internal Medicine Physicians', 'Family Medicine Practitioners', 'General Physicians', 'Preventive Care Specialists' ),
				'img' => 'general-medicine\.png',
			),
			array(
				'title' => 'Pediatrics',
				'desc'  => 'Specialized care focused on maintaining child health and treating childhood conditions.',
				'specialists' => array( 'Child Wellness Visits', 'Immunizations', 'Growth Monitoring', 'Pediatric Consultations' ),
				'img' => 'pediatrics\.png',
			),
			array(
				'title' => 'Cardiology',
				'desc'  => 'Specialized cardiovascular care focused on maintaining heart health and treating heart-related conditions.',
				'specialists' => array( 'Cardiac Consultations', 'ECG & Diagnostic Imaging', 'Hypertension Management', 'Heart Disease Screening' ),
				'img' => 'cardiology\.png',
			),
			array(
				'title' => 'Orthopedics',
				'desc'  => 'Expert care for conditions affecting bones, joints, muscles, and the musculoskeletal system.',
				'specialists' => array( 'Joint Pain Treatment', 'Fracture Care', 'Sports Injury Management', 'Physical Rehabilitation' ),
				'img' => 'orthopedic\.png',
			),
			array(
				'title' => 'Neurology',
				'desc'  => 'Specialized care for disorders affecting the brain, spine, and nervous system.',
				'specialists' => array( 'Neurological Testing', 'Headache & Migraine Care', 'Stroke Management', 'Neurological Rehabilitation' ),
				'img' => 'neurologys\.png',
			),
		);
		foreach ( $services as $i => $s ) : ?>
			<div class="service-row">
				<?php if ( $i % 2 === 0 ) : ?>
					<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/' . $s['img'] ); ?>" alt="<?php echo esc_attr( $s['title'] ); ?>">
					<div>
						<h3><?php echo esc_html( $s['title'] ); ?></h3>
						<p><?php echo esc_html( $s['desc'] ); ?></p>
						<h4 style="font-size:15px;">Specialist</h4>
						<ul>
							<?php foreach ( $s['specialists'] as $sp ) : ?>
								<li><?php echo esc_html( $sp ); ?></li>
							<?php endforeach; ?>
						</ul>
						<a href="<?php echo esc_url( home_url( '/book-appointment' ) ); ?>" class="btn btn-primary">Book Appointment</a>
					</div>
				<?php else : ?>
					<div>
						<h3><?php echo esc_html( $s['title'] ); ?></h3>
						<p><?php echo esc_html( $s['desc'] ); ?></p>
						<h4 style="font-size:15px;">Specialist</h4>
						<ul>
							<?php foreach ( $s['specialists'] as $sp ) : ?>
								<li><?php echo esc_html( $sp ); ?></li>
							<?php endforeach; ?>
						</ul>
						<a href="<?php echo esc_url( home_url( '/book-appointment' ) ); ?>" class="btn btn-primary">Book Appointment</a>
					</div>
					<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/' . $s['img'] ); ?>" alt="<?php echo esc_attr( $s['title'] ); ?>">
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
</section>

<?php get_footer(); ?>

