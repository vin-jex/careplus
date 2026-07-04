# Contributing to CarePlus

Hey, welcome. Here's how I'd explain this codebase if you sat down next to me, so you
can get oriented without having to ask me every question.

## The big picture

Everything custom I've built lives in one place:
[`wp-content/plugins/hospital-appointment-manager/`](wp-content/plugins/hospital-appointment-manager/).
Everything else in this repo is either stock WordPress (not ours to touch) or supporting
docs and config. If you're wondering "where's the actual app," it's that folder and
nowhere else.

## Start here, no matter what you're touching

Open [`hospital-appointment-manager.php`](wp-content/plugins/hospital-appointment-manager/hospital-appointment-manager.php)
first. It's the entry point: it defines a few constants, loads every other file in the
plugin, and wires up an `ham_init()` function that starts each piece. Reading it top to
bottom is basically the table of contents for everything else, it tells you every file
that exists and roughly what it does.

## If you're jumping into the backend

Follow the request through these files, in this order:

1. **[`includes/class-ham-install.php`](wp-content/plugins/hospital-appointment-manager/includes/class-ham-install.php)**
   , the database schema (three custom tables: appointments, availability, contact
   messages) and the two custom roles (`patient`, `doctor`). Start here to understand
   what data exists.
2. **[`includes/class-ham-post-types.php`](wp-content/plugins/hospital-appointment-manager/includes/class-ham-post-types.php)**
   , registers Doctors and Services as WordPress post types, Departments as a
   taxonomy, and the custom profile fields (specialty, qualification, etc.) on a doctor.
3. **[`includes/class-ham-appointments.php`](wp-content/plugins/hospital-appointment-manager/includes/class-ham-appointments.php)**
   and **[`includes/class-ham-availability.php`](wp-content/plugins/hospital-appointment-manager/includes/class-ham-availability.php)**
   , the actual business logic: booking rules, status transitions (pending to
   approved or rejected to completed), and the slot-generation math (a doctor's
   weekly hours, minus already-booked times, minus past times). This is the heart of
   the app, spend real time here.
4. **[`includes/class-ham-rest.php`](wp-content/plugins/hospital-appointment-manager/includes/class-ham-rest.php)**
   , every API endpoint (`/stats`, `/appointments`, `/doctors`, `/slots`, and so on)
   and who's allowed to call each one. This is what turns the logic above into
   something a frontend can actually call.
5. **[`includes/class-ham-emails.php`](wp-content/plugins/hospital-appointment-manager/includes/class-ham-emails.php)**
   and **[`includes/class-ham-messages.php`](wp-content/plugins/hospital-appointment-manager/includes/class-ham-messages.php)**
   , smaller and self-contained: notification emails, and contact form storage.
6. **[`admin/class-ham-admin.php`](wp-content/plugins/hospital-appointment-manager/admin/class-ham-admin.php)**
   , the wp-admin side: the CarePlus dashboard menu and the appointment
   approve/reject screen.

A good first task: pick one endpoint in `class-ham-rest.php`, trace it back to the
method it calls in `class-ham-appointments.php`, and follow the whole path from HTTP
request to database query. Once that clicks, the rest of the plugin reads the same way.

## If you're jumping into the frontend

You don't need to read any PHP to get moving. You need three things:

1. **[`wp-content/plugins/hospital-appointment-manager/API.md`](wp-content/plugins/hospital-appointment-manager/API.md)**
   , every endpoint, in plain English, with example requests and responses. This is
   the actual interface contract between what I built and what you're building.
2. **[`wp-content/plugins/hospital-appointment-manager/docs/`](wp-content/plugins/hospital-appointment-manager/docs/)**
   , the same thing as an interactive Swagger UI. Click "Try it out" and see real
   responses without writing a line of code.
3. **[`wp-content/plugins/hospital-appointment-manager/assets/ham.js`](wp-content/plugins/hospital-appointment-manager/assets/ham.js)**
   , there's already one working example in here (the doctors directory, near the
   bottom of the file). Copy that pattern for anything new you build.

The one backend file worth knowing even if you're purely frontend is
[`public/class-ham-public.php`](wp-content/plugins/hospital-appointment-manager/public/class-ham-public.php),
specifically the `assets()` method near the top. That's where `hamData.restBase` gets
defined, the variable every fetch call uses to find the API without hardcoding a URL.

A good first task: open the `[ham_doctors_list]` rendering code in `ham.js` and build a
second version the same way for departments (`GET /departments` is already public, no
login needed).

## Getting set up locally

See [`README.md`](README.md) for the full walkthrough. Short version: clone the repo,
install PHP, MySQL, and WP-CLI, download WordPress into the same folder, then import
[`seed/careplus-seed.sql`](seed/careplus-seed.sql) so you have the same sample data
(doctors, departments, pages) as everyone else on the team.

## One thing worth knowing before you touch the live site

Database tables and the standard pages (booking form, doctor panel, and so on)
recreate themselves automatically on every deploy, that's what `ensure_pages()` in
`class-ham-install.php` does. But real content, actual bookings, actual doctors an
admin adds, is never touched automatically. So you should never need to manually run
a database migration, just `git pull` and reload the site. If you ever find yourself
about to hand-edit the live database to fix something that should just work after a
code change, stop and ask me first, there's probably a cleaner way to do it.

## Where to find everything else

[`TEAM-ACCESS.md`](TEAM-ACCESS.md) has every live link (site, API docs, admin) in one
place, and [`DEPLOY.md`](DEPLOY.md) explains how the live site is actually hosted, in
case you ever need to touch that side of things.
