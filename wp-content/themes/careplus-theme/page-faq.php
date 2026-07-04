<?php
/**
 * Template: FAQ page (page-faq.php -> /faq)
 */
get_header(); ?>

<section class="section">
	<div class="container" style="max-width:760px;">
		<div class="section-head">
			<span class="eyebrow">Support</span>
			<h2>Frequently Asked Questions</h2>
		</div>

		<?php
		$faqs = array(
			array(
				'q' => 'How do I book an appointment?',
				'a' => 'Create an account or log in, then go to Book Appointment, choose a doctor, pick an available date and time, and submit your request. You\'ll get a confirmation once it\'s approved.',
			),
			array(
				'q' => 'How will I know if my appointment is approved?',
				'a' => 'You\'ll see the status update in your Patient Dashboard, and a confirmation email is sent once a doctor or admin approves, rejects, or reschedules your request.',
			),
			array(
				'q' => 'Can I cancel or change an appointment?',
				'a' => 'Yes -- pending and approved appointments can be cancelled from your Patient Dashboard under "My Appointment". To change the time, cancel and book a new slot.',
			),
			array(
				'q' => 'Do I need an account to contact the hospital?',
				'a' => 'No -- the Contact page is open to everyone. An account is only required for booking and managing appointments.',
			),
			array(
				'q' => 'How do I become a doctor on the platform?',
				'a' => 'Doctor accounts are created by hospital administrators. If you are a practitioner joining CarePlus, contact the admin team via the Contact page.',
			),
		);
		foreach ( $faqs as $faq ) : ?>
			<details class="faq-item">
				<summary><?php echo esc_html( $faq['q'] ); ?></summary>
				<p><?php echo esc_html( $faq['a'] ); ?></p>
			</details>
		<?php endforeach; ?>
	</div>
</section>

<?php get_footer(); ?>
