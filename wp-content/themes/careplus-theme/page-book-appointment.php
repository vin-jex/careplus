<?php
/**
 * Template: Book Appointment page (page-book-appointment.php -> /book-appointment)
 * Real doctor list, real month calendar, and real free time slots -- all backed
 * by the Hospital Appointment Manager REST API. Submits to careplus_book
 * (see functions.php), which calls POST /wp-json/ham/v1/appointments.
 */
get_header(); ?>

<section class="section">
	<div class="container">
		<div class="section-head" style="margin-bottom:32px;">
			<span class="eyebrow">Appointments</span>
			<h2>Book Appointment</h2>
		</div>

		<?php echo careplus_notice(); ?>

		<?php if ( ! is_user_logged_in() ) : ?>
			<p class="ham-notice">Please <a href="<?php echo esc_url( wp_login_url( home_url( '/book-appointment' ) ) ); ?>">log in</a> to book an appointment.</p>
		<?php else : ?>

		<?php
		$doctors  = careplus_api_get( '/doctors' );
		$services = get_posts( array( 'post_type' => 'ham_service', 'numberposts' => -1, 'post_status' => 'publish' ) );
		$today    = current_time( 'Y-m-d' );
		$month    = current_time( 'n' );
		$year     = current_time( 'Y' );
		$days_in_month = (int) date( 't', mktime( 0, 0, 0, $month, 1, $year ) );
		$first_weekday = (int) date( 'N', mktime( 0, 0, 0, $month, 1, $year ) ); // 1 (Mon) .. 7 (Sun)
		?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="ham-book-form">
			<input type="hidden" name="action" value="careplus_book">
			<?php wp_nonce_field( 'careplus_book' ); ?>
			<input type="hidden" name="doctor_id" id="ham-doctor-id" value="">
			<input type="hidden" name="date" id="ham-date" value="">

			<div class="book-wrap">
				<div>
					<div class="calendar">
						<div class="calendar-head"><?php echo esc_html( date_i18n( 'F Y', mktime( 0, 0, 0, $month, 1, $year ) ) ); ?></div>
						<div class="calendar-grid">
							<span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span><span>Su</span>
							<?php
							// Leading blanks so day 1 lands under the correct weekday column.
							for ( $i = 1; $i < $first_weekday; $i++ ) {
								echo '<span></span>';
							}
							for ( $day = 1; $day <= $days_in_month; $day++ ) :
								$iso       = sprintf( '%04d-%02d-%02d', $year, $month, $day );
								$is_past   = $iso < $today;
								$is_active = ( $iso === $today );
								?>
								<span class="day<?php echo $is_active ? ' active' : ''; ?><?php echo $is_past ? ' disabled' : ''; ?>" data-day="<?php echo esc_attr( $iso ); ?>"><?php echo esc_html( $day ); ?></span>
							<?php endfor; ?>
						</div>
					</div>

					<h4>Time</h4>
					<div class="time-grid">
						<select name="time" id="ham-time" required>
							<option value="">Choose a doctor and date first…</option>
						</select>
					</div>

					<?php if ( $services ) : ?>
						<h4>Appointment Type</h4>
						<div class="form-row">
							<select name="appointment_type">
								<option value="">- Select a service -</option>
								<?php foreach ( $services as $service ) : ?>
									<option value="<?php echo esc_attr( $service->post_title ); ?>"><?php echo esc_html( $service->post_title ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php endif; ?>

					<h4>Patient Concerns</h4>
					<div class="form-row">
						<textarea name="reason" rows="5" placeholder="Briefly describe your concern..." required></textarea>
					</div>
				</div>

				<div class="card">
					<div class="card-body">
						<h4>Doctor List</h4>
						<ul class="doctor-list" id="ham-doctor-list">
							<?php foreach ( $doctors as $i => $doc ) : ?>
								<li data-doctor-id="<?php echo esc_attr( $doc['id'] ); ?>" class="<?php echo 0 === $i ? 'active' : ''; ?>">
									<img src="<?php echo esc_url( $doc['photo'] ?: ( get_template_directory_uri() . '/assets/images/doctor-1.png' ) ); ?>" alt="<?php echo esc_attr( $doc['name'] ); ?>">
									<?php echo esc_html( $doc['name'] ); ?><?php echo $doc['specialty'] ? ' - ' . esc_html( $doc['specialty'] ) : ''; ?>
								</li>
							<?php endforeach; ?>
							<?php if ( ! $doctors ) : ?>
								<li>No doctors available yet.</li>
							<?php endif; ?>
						</ul>
						<button type="submit" class="btn btn-primary btn-block">Book Appointment</button>
					</div>
				</div>
			</div>
		</form>

		<script>
		document.addEventListener('DOMContentLoaded', function () {
			var form = document.getElementById('ham-book-form');
			if (!form) return;

			var doctorList  = document.getElementById('ham-doctor-list');
			var doctorInput = document.getElementById('ham-doctor-id');
			var dateInput   = document.getElementById('ham-date');
			var timeSelect  = document.getElementById('ham-time');
			var calendar    = form.closest('.section').querySelector('.calendar-grid');

			function currentDoctorId() {
				var active = doctorList.querySelector('li.active');
				return active ? active.getAttribute('data-doctor-id') : '';
			}
			function currentDate() {
				var active = calendar.querySelector('.day.active');
				return active ? active.getAttribute('data-day') : '';
			}

			function loadSlots() {
				var doctorId = currentDoctorId();
				var date     = currentDate();
				doctorInput.value = doctorId;
				dateInput.value   = date;

				timeSelect.innerHTML = '<option value="">Loading…</option>';
				if (!doctorId || !date || typeof hamData === 'undefined') return;

				fetch(hamData.restBase + 'slots?doctor_id=' + encodeURIComponent(doctorId) + '&date=' + encodeURIComponent(date))
					.then(function (r) { return r.json(); })
					.then(function (data) {
						var slots = (data && data.slots) || [];
						if (!slots.length) {
							timeSelect.innerHTML = '<option value="">No free slots that day</option>';
							return;
						}
						timeSelect.innerHTML = slots.map(function (s) {
							return '<option value="' + s + '">' + s + '</option>';
						}).join('');
					})
					.catch(function () {
						timeSelect.innerHTML = '<option value="">Could not load slots</option>';
					});
			}

			if (doctorList) {
				doctorList.addEventListener('click', function (e) {
					var li = e.target.closest('li[data-doctor-id]');
					if (!li) return;
					doctorList.querySelectorAll('li.active').forEach(function (el) { el.classList.remove('active'); });
					li.classList.add('active');
					loadSlots();
				});
			}
			if (calendar) {
				calendar.addEventListener('click', function (e) {
					if (!e.target.classList.contains('day') || e.target.classList.contains('disabled')) return;
					calendar.querySelectorAll('.day.active').forEach(function (d) { d.classList.remove('active'); });
					e.target.classList.add('active');
					loadSlots();
				});
			}

			loadSlots();
		});
		</script>

		<?php endif; ?>
	</div>
</section>

<?php get_footer(); ?>
