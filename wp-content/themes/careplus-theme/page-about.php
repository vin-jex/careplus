<?php
/**
 * Template Name: About Page
 */
get_header(); ?>

<section class="hero">
	<div class="container hero-inner">
		<div>
			<span class="eyebrow">About Us</span>
			<h1>Delivering Exceptional Healthcare with Compassion and Innovation</h1>
			<div class="hero-stats">
				<div><strong>250+</strong><span>Patients Served</span></div>
				<div><strong>30+</strong><span>Expert Doctors</span></div>
				<div><strong>20+</strong><span>Departments</span></div>
				<div><strong>100%</strong><span>Patient Satisfaction</span></div>
			</div>
		</div>
		<div class="hero-media">
			<?php
			$hero_slides = array(
				array( 'about-team.png', 'Our medical team' ),
				array( 'facility.png', 'Our facility' ),
				array( 'reception.png', 'Our reception' ),
			);
			?>
			<div class="carousel hero-carousel" data-interval="5000">
				<div class="carousel-track">
					<div class="carousel-slides">
						<?php foreach ( $hero_slides as $slide ) : ?>
							<div class="carousel-slide">
								<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/' . $slide[0] ); ?>" alt="<?php echo esc_attr( $slide[1] ); ?>">
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>

<section class="section">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow">Who We Are</span>
			<h2>Trusted healthcare with a patient-first focus.</h2>
		</div>

		<div class="about-row">
			<div class="section-text">
				<p>CarePlus Hospital is a leading healthcare institution dedicated to providing comprehensive medical services through innovation, expertise, and compassionate care. We prioritize the wellbeing of every patient we serve.</p>
			</div>
			<div class="section-media">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/facility.png' ); ?>" alt="Our facility">
			</div>
		</div>

		<div class="about-row reverse">
			<div class="section-media">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/mission.png' ); ?>" alt="Our mission">
			</div>
			<div class="section-text">
				<h3>Our Mission</h3>
				<p>To provide accessible, world-class healthcare that puts patients first - combining medical excellence with genuine compassion.</p>
			</div>
		</div>

		<div class="about-row">
			<div class="section-text">
				<h3>Our Vision</h3>
				<p>To be recognized as a leading healthcare institution known for excellence in patient care, innovation, and community impact.</p>
			</div>
			<div class="section-media">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/vision.png' ); ?>" alt="Our vision">
			</div>
		</div>
	</div>
</section>

<section class="section section-alt">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow">Leadership Team</span>
			<h2>Meet Our Board of Directors</h2>
			<p>Our leadership team blends clinical expertise with strategic vision to deliver exceptional patient care across every department.</p>
		</div>

		<div class="about-leadership">
			<div class="leadership-copy">
				<p>Led by experienced clinicians and healthcare leaders, the CarePlus board sets a high standard for clinical quality, patient safety, and innovation.</p>
			</div>

			<?php
			$leaders = array(
				array( 'Dr. Michael Anderson, MD', 'Chief of Cardiology', 'doctor-1.png' ),
				array( 'Dr. Sarah Thompson, MD', 'Chief Neurologist', 'doctor-2.png' ),
				array( 'Dr. David Wilson, MD', 'Lead Orthopedic Surgeon', 'doctor-3.png' ),
			);
			?>
			<div class="carousel" id="leadership-carousel">
				<button class="carousel-btn carousel-prev" aria-label="Previous leader">&#8249;</button>
				<div class="carousel-track">
					<div class="carousel-slides">
						<?php foreach ( $leaders as $l ) : ?>
							<div class="carousel-slide">
								<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/' . $l[2] ); ?>" alt="<?php echo esc_attr( $l[0] ); ?>">
								<div class="card-body">
									<h4><?php echo esc_html( $l[0] ); ?></h4>
									<span><?php echo esc_html( $l[1] ); ?></span>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
				<button class="carousel-btn carousel-next" aria-label="Next leader">&#8250;</button>
			</div>
		</div>
	</div>
</section>

<section class="section">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow">Awards &amp; Certification</span>
			<h2>Recognized for Excellence and Quality Care</h2>
			<p>Our commitment to excellence has earned us numerous recognitions and certifications reflecting the highest standards of patient care.</p>
		</div>
		<div class="about-awards">
			<div class="award-copy">
				<p>From national accreditation to patient satisfaction awards, CarePlus continually invests in quality, safety, and trusted healthcare delivery.</p>
			</div>
			<div class="award-card card">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/award.png' ); ?>" alt="Excellence in Patient Care Award">
				<div class="card-body">
					<h4>Excellence in Patient Care Award</h4>
					<p>Recognized for delivering outstanding care and compassionate support to every patient.</p>
				</div>
			</div>
		</div>
	</div>
</section>

<?php get_footer(); ?>

