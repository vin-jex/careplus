document.addEventListener('DOMContentLoaded', function () {
	var toggle = document.querySelector('.nav-toggle');
	var nav = document.querySelector('.main-nav');
	var header = document.querySelector('.site-header');
	if (!toggle || !nav) return;

	function setOpen(open) {
		nav.classList.toggle('is-open', open);
		if (header) header.classList.toggle('nav-open', open);
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
	}

	toggle.addEventListener('click', function () {
		setOpen(!nav.classList.contains('is-open'));
	});
	// An outside click (or the toggle button itself) closes the menu, and so
	// does picking any link inside it -- leaving it open after navigating
	// away just means the next page loads with the menu already up.
	document.addEventListener('click', function (e) {
		if (!nav.classList.contains('is-open')) return;
		if (nav.contains(e.target) || toggle.contains(e.target)) return;
		setOpen(false);
	});
	nav.querySelectorAll('a').forEach(function (link) {
		link.addEventListener('click', function () { setOpen(false); });
	});
});

// Dashboard sidebar: off-canvas drawer on mobile (see the 900px breakpoint
// in main.css). Opens via the topbar's hamburger, closes via its own close
// button, the backdrop, or picking a nav link/section.
document.addEventListener('DOMContentLoaded', function () {
	var toggle = document.querySelector('.dashboard-nav-toggle');
	var sidebar = document.querySelector('.dashboard-sidebar');
	var backdrop = document.querySelector('.dashboard-sidebar-backdrop');
	var closeBtn = document.querySelector('.dashboard-sidebar-close');
	if (!toggle || !sidebar || !backdrop) return;

	function setOpen(open) {
		sidebar.classList.toggle('is-open', open);
		backdrop.classList.toggle('is-open', open);
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
	}

	toggle.addEventListener('click', function () { setOpen(true); });
	backdrop.addEventListener('click', function () { setOpen(false); });
	if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); });
	sidebar.querySelectorAll('a').forEach(function (link) {
		link.addEventListener('click', function () { setOpen(false); });
	});
});

// Scroll-reveal: fade/slide sections in as they enter the viewport.
document.addEventListener('DOMContentLoaded', function () {
	var targets = document.querySelectorAll('.section-head, .card, .service-card, .stat-card');
	if (!targets.length || !('IntersectionObserver' in window)) return;
	if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

	targets.forEach(function (el) { el.classList.add('reveal'); });

	var observer = new IntersectionObserver(function (entries) {
		entries.forEach(function (entry) {
			if (entry.isIntersecting) {
				entry.target.classList.add('is-visible');
				observer.unobserve(entry.target);
			}
		});
	}, { threshold: 0.15 });

	targets.forEach(function (el) { observer.observe(el); });
});

// Carousels (leadership team, about-page hero, etc.): auto-plays and loops
// infinitely, pauses while the pointer is over it, and any prev/next buttons
// still work and restart the autoplay timer. Reduced-motion users just get
// a static first slide -- no forced motion.
document.addEventListener('DOMContentLoaded', function () {
	var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	document.querySelectorAll('.carousel').forEach(function (carousel) {
		var track = carousel.querySelector('.carousel-slides');
		var slides = carousel.querySelectorAll('.carousel-slide');
		var prevBtn = carousel.querySelector('.carousel-prev');
		var nextBtn = carousel.querySelector('.carousel-next');
		if (!track || slides.length < 2) return;

		var index = 0;
		var intervalMs = parseInt(carousel.getAttribute('data-interval'), 10) || 4500;
		var timer = null;

		function update() {
			track.style.transform = 'translateX(-' + (index * 100) + '%)';
		}
		function next() { index = (index + 1) % slides.length; update(); }
		function prev() { index = (index - 1 + slides.length) % slides.length; update(); }
		function start() {
			if (reduceMotion) return;
			stop();
			timer = setInterval(next, intervalMs);
		}
		function stop() {
			if (timer) clearInterval(timer);
			timer = null;
		}

		if (nextBtn) nextBtn.addEventListener('click', function () { next(); start(); });
		if (prevBtn) prevBtn.addEventListener('click', function () { prev(); start(); });

		carousel.addEventListener('mouseenter', stop);
		carousel.addEventListener('mouseleave', start);

		update();
		start();
	});
});

// Book Appointment: calendar day selection + doctor list + slot loading is
// handled by the inline script in page-book-appointment.php (it needs to
// coordinate with the booking form's hidden fields).

// Dashboard: simple section switching so one dashboard page can show
// Dashboard / Appointment History / Manage Availability / etc. without
// separate page loads.
document.addEventListener('DOMContentLoaded', function () {
	var navLinks = document.querySelectorAll('.dashboard-nav [data-section]');
	if (!navLinks.length) return;

	var sections = document.querySelectorAll('.dashboard-section');

	function show(target, updateUrl) {
		var link = document.querySelector('.dashboard-nav [data-section="' + target + '"]');
		if (!link) return;
		navLinks.forEach(function (l) { l.classList.remove('active'); });
		link.classList.add('active');
		sections.forEach(function (s) {
			s.style.display = (s.getAttribute('data-section') === target) ? 'block' : 'none';
		});

		// Keep ?section= in the URL in sync so a reload lands back on the same
		// tab instead of always resetting to "dashboard" (clicking a tab never
		// used to touch the URL at all, which is why reloads looked broken).
		if (updateUrl !== false) {
			var url = new URL(window.location.href);
			url.searchParams.set('section', target);
			history.replaceState(null, '', url);
		}
	}

	navLinks.forEach(function (link) {
		link.addEventListener('click', function (e) {
			e.preventDefault();
			show(link.getAttribute('data-section'));
		});
	});

	// Land on whatever tab the URL says -- either because a form redirected
	// back with ?section=doctors, or because of the reload-persistence above.
	var requested = new URLSearchParams(window.location.search).get('section');
	if (requested) show(requested, false);
});

// Confirmation modal: any link/button with data-confirm="message" shows a
// styled <dialog> instead of the browser's native confirm() popup. Confirming
// simply follows the original href (or submits the original form), so no
// extra wiring is needed at each call site.
document.addEventListener('DOMContentLoaded', function () {
	var modal = document.getElementById('careplus-confirm-modal');
	if (!modal) return;

	var titleEl = document.getElementById('careplus-confirm-title');
	var msgEl = document.getElementById('careplus-confirm-message');
	var okBtn = document.getElementById('careplus-confirm-ok');
	var pending = null;

	document.addEventListener('click', function (e) {
		var el = e.target.closest('[data-confirm]');
		if (!el) return;
		e.preventDefault();
		pending = el;
		titleEl.textContent = el.getAttribute('data-confirm-title') || 'Are you sure?';
		msgEl.textContent = el.getAttribute('data-confirm');
		okBtn.textContent = el.getAttribute('data-confirm-label') || 'Confirm';
		modal.showModal();
	});

	okBtn.addEventListener('click', function () {
		modal.close();
		if (!pending) return;
		if (pending.tagName === 'A') {
			window.location.href = pending.getAttribute('href');
		} else if (pending.form) {
			pending.form.submit();
		}
		pending = null;
	});

	modal.querySelectorAll('[data-modal-cancel]').forEach(function (btn) {
		btn.addEventListener('click', function () { modal.close(); pending = null; });
	});
	modal.addEventListener('click', function (e) {
		if (e.target === modal) modal.close();
	});
});

// Generic <dialog> openers: any element with data-open-modal="modal-id"
// opens that dialog. data-modal-reset clears the form first (for "Add new");
// otherwise pass data-field-<name>="value" attributes to prefill named
// form fields (for "Edit").
document.addEventListener('DOMContentLoaded', function () {
	document.querySelectorAll('[data-open-modal]').forEach(function (opener) {
		opener.addEventListener('click', function () {
			var modal = document.getElementById(opener.getAttribute('data-open-modal'));
			if (!modal) return;
			var form = modal.querySelector('form');
			if (form) {
				form.reset();
				if (!opener.hasAttribute('data-modal-reset')) {
					Array.prototype.slice.call(opener.attributes).forEach(function (attr) {
						if (attr.name.indexOf('data-field-') !== 0) return;
						var fieldName = attr.name.slice('data-field-'.length);
						var field = form.elements.namedItem(fieldName);
						if (field) field.value = attr.value;
					});
				}
				var titleTarget = modal.querySelector('[data-modal-title]');
				if (titleTarget) {
					titleTarget.textContent = opener.getAttribute('data-modal-title') || titleTarget.getAttribute('data-modal-title');
				}
			}
			modal.showModal();
		});
	});

	document.querySelectorAll('.cp-modal [data-modal-cancel]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			btn.closest('dialog').close();
		});
	});
});

// Button loading state: any submit button shows a spinner once its form is
// submitted (also covers the confirm-modal's follow-through above).
document.addEventListener('DOMContentLoaded', function () {
	document.addEventListener('submit', function (e) {
		var form = e.target;
		var submitBtn = form.querySelector('button[type="submit"]');
		if (submitBtn) submitBtn.classList.add('is-loading');
	});
});

// Custom select: wraps every <select> in a styled trigger + option list. The
// real <select> stays in the DOM (visually hidden, not disabled) so forms,
// `required`, and any existing JS that reads/sets .value keep working
// unchanged -- this is a skin, not a replacement.
document.addEventListener('DOMContentLoaded', function () {

	function enhance(select) {
		if (select.dataset.cpEnhanced) return;
		select.dataset.cpEnhanced = '1';

		var wrapper = document.createElement('div');
		wrapper.className = 'cp-select';
		select.parentNode.insertBefore(wrapper, select);
		wrapper.appendChild(select);
		select.classList.add('cp-select-native');
		select.setAttribute('tabindex', '-1');
		select.setAttribute('aria-hidden', 'true');

		var trigger = document.createElement('button');
		trigger.type = 'button';
		trigger.className = 'cp-select-trigger';
		wrapper.appendChild(trigger);

		var list = document.createElement('div');
		list.className = 'cp-select-list';
		list.setAttribute('role', 'listbox');
		wrapper.appendChild(list);

		var focusedIndex = -1;

		function render() {
			list.innerHTML = '';
			Array.prototype.forEach.call(select.options, function (opt, i) {
				var item = document.createElement('div');
				item.className = 'cp-select-option' + (i === select.selectedIndex ? ' is-selected' : '');
				item.setAttribute('role', 'option');
				item.textContent = opt.textContent;
				item.addEventListener('click', function () {
					select.selectedIndex = i;
					select.dispatchEvent(new Event('change', { bubbles: true }));
					sync();
					close();
					trigger.focus();
				});
				list.appendChild(item);
			});
			sync();
		}

		function sync() {
			var opt = select.options[select.selectedIndex];
			trigger.textContent = opt ? opt.textContent : '';
			var options = list.querySelectorAll('.cp-select-option');
			options.forEach(function (el, i) {
				el.classList.toggle('is-selected', i === select.selectedIndex);
			});
		}

		function open() {
			wrapper.classList.add('is-open');
			focusedIndex = select.selectedIndex;
			highlight();
		}
		function close() {
			wrapper.classList.remove('is-open');
			focusedIndex = -1;
		}
		function highlight() {
			list.querySelectorAll('.cp-select-option').forEach(function (el, i) {
				el.classList.toggle('is-focused', i === focusedIndex);
			});
		}

		trigger.addEventListener('click', function () {
			wrapper.classList.contains('is-open') ? close() : open();
		});

		trigger.addEventListener('keydown', function (e) {
			var options = list.querySelectorAll('.cp-select-option');
			if (!options.length) return;
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
				e.preventDefault();
				if (!wrapper.classList.contains('is-open')) { open(); return; }
				focusedIndex += (e.key === 'ArrowDown' ? 1 : -1);
				focusedIndex = Math.max(0, Math.min(options.length - 1, focusedIndex));
				highlight();
				options[focusedIndex].scrollIntoView({ block: 'nearest' });
			} else if (e.key === 'Enter' || e.key === ' ') {
				e.preventDefault();
				if (wrapper.classList.contains('is-open') && focusedIndex >= 0) {
					options[focusedIndex].click();
				} else {
					open();
				}
			} else if (e.key === 'Escape') {
				close();
			}
		});

		document.addEventListener('click', function (e) {
			if (!wrapper.contains(e.target)) close();
		});

		// Some selects (e.g. the booking page's time picker) get their option
		// list replaced dynamically via fetch -- keep the custom UI in sync.
		new MutationObserver(render).observe(select, { childList: true });

		render();
	}

	document.querySelectorAll('select').forEach(enhance);
});

// Mobile card view for data tables: read each column's header text once and
// stamp it onto every cell in that column as data-label, which main.css then
// re-shows via ::before at narrow widths. Keeps every dashboard table's PHP
// template untouched -- the label wiring lives in one place instead of every
// <td>.
document.addEventListener('DOMContentLoaded', function () {
	document.querySelectorAll('table.data-table').forEach(function (table) {
		var headers = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) {
			return th.textContent.trim();
		});
		if (!headers.length) return;
		table.querySelectorAll('tbody tr').forEach(function (row) {
			Array.prototype.forEach.call(row.querySelectorAll('td'), function (td, i) {
				if (!td.hasAttribute('colspan') && headers[i]) td.setAttribute('data-label', headers[i]);
			});
		});
	});
});

// Modals/drawers: a click on the backdrop closes the <dialog>, same as
// data-modal-cancel -- except while a form inside it is mid-submit, where an
// accidental outside tap shouldn't dismiss a save that's already in flight.
document.addEventListener('DOMContentLoaded', function () {
	document.querySelectorAll('dialog').forEach(function (dialog) {
		var form = dialog.querySelector('form');
		if (form) {
			form.addEventListener('submit', function () {
				dialog.dataset.busy = '1';
			});
		}
		dialog.addEventListener('click', function (e) {
			if (e.target !== dialog) return;
			if (dialog.dataset.busy === '1') return;
			dialog.close();
		});
		dialog.addEventListener('close', function () {
			delete dialog.dataset.busy;
		});
	});
});

// Doctors archive (/doctors): filter the grid by department.
document.addEventListener('DOMContentLoaded', function () {
	var buttons = document.querySelectorAll('.doctor-filter-btn');
	var cards = document.querySelectorAll('#doctors-archive-grid .doctor-card');
	if (!buttons.length || !cards.length) return;

	buttons.forEach(function (btn) {
		btn.addEventListener('click', function () {
			var filter = btn.getAttribute('data-filter');
			buttons.forEach(function (b) { b.classList.remove('is-active'); });
			btn.classList.add('is-active');

			cards.forEach(function (card) {
				var depts = (card.getAttribute('data-departments') || '').split(',');
				var match = !filter || depts.indexOf(filter) !== -1;
				card.classList.toggle('is-hidden', !match);
			});
		});
	});
});

