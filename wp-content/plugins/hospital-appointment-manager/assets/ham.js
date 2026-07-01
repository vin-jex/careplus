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
					setTimeOptions('No free slots on this day — try another date.', []);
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
