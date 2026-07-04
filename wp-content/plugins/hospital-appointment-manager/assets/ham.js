/* Booking form behavior: filter doctors by department, load free slots for doctor+date. */
(function () {
	'use strict';

	var departmentSelect = document.getElementById('ham-department');
	var doctorSelect = document.getElementById('ham-doctor');
	var dateInput = document.getElementById('ham-date');
	var timeSelect = document.getElementById('ham-time');

	if (!doctorSelect || !dateInput || !timeSelect) {
		return;
	}

	function filterDoctors() {
		var department = departmentSelect ? departmentSelect.value : '';
		Array.prototype.forEach.call(doctorSelect.options, function (option) {
			if (!option.value) {
				return;
			}
			var departments = (option.getAttribute('data-departments') || '').split(',');
			var visible = !department || departments.indexOf(department) !== -1;
			option.hidden = !visible;
			if (!visible && option.selected) {
				doctorSelect.value = '';
			}
		});
		loadSlots();
	}

	function setTimeOptions(label, slots) {
		timeSelect.innerHTML = '';
		var placeholder = document.createElement('option');
		placeholder.value = '';
		placeholder.textContent = label;
		timeSelect.appendChild(placeholder);
		(slots || []).forEach(function (slot) {
			var option = document.createElement('option');
			option.value = slot;
			option.textContent = slot;
			timeSelect.appendChild(option);
		});
	}

	function loadSlots() {
		if (!doctorSelect.value || !dateInput.value) {
			setTimeOptions('Choose a doctor and date first…', []);
			return;
		}
		setTimeOptions('Loading…', []);

		var url = hamData.ajaxUrl + '?action=ham_get_slots&nonce=' + encodeURIComponent(hamData.nonce) +
			'&doctor_id=' + encodeURIComponent(doctorSelect.value) +
			'&date=' + encodeURIComponent(dateInput.value);

		fetch(url, { credentials: 'same-origin' })
			.then(function (response) { return response.json(); })
			.then(function (json) {
				if (json.success && json.data.length) {
					setTimeOptions('Choose a time…', json.data);
				} else {
					setTimeOptions('No free slots on this day - try another date.', []);
				}
			})
			.catch(function () {
				setTimeOptions('Could not load slots. Try again.', []);
			});
	}

	if (departmentSelect) {
		departmentSelect.addEventListener('change', filterDoctors);
	}
	doctorSelect.addEventListener('change', loadSlots);
	dateInput.addEventListener('change', loadSlots);
})();

/* Doctors directory: [ham_doctors_list] shortcode, fetched from the same-origin REST API. */
(function () {
	'use strict';

	var status = document.getElementById('ham-doctors-status');
	var grid = document.getElementById('ham-doctors-grid');
	if (!grid) {
		return;
	}

	fetch(hamData.restBase + 'doctors')
		.then(function (response) { return response.json(); })
		.then(function (doctors) {
			if (status) {
				status.remove();
			}
			doctors.forEach(function (doctor) {
				var departments = doctor.departments.map(function (d) { return d.name; }).join(', ');
				var card = document.createElement('a');
				card.className = 'ham-doctor-card';
				card.href = doctor.link;
				card.innerHTML = '<h3>' + doctor.name + '</h3>'
					+ '<div class="ham-doctor-specialty">' + (doctor.specialty || 'General Practice') + '</div>'
					+ '<p>' + (doctor.qualification || '') + '</p>'
					+ (departments ? '<span class="ham-doctor-dept">' + departments + '</span>' : '');
				grid.appendChild(card);
			});
		})
		.catch(function () {
			if (status) {
				status.textContent = 'Could not load doctors right now.';
			}
		});
})();
