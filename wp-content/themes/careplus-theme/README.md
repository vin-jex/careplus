# CarePlus Hospital - WordPress Theme

Classic PHP theme for the CarePlus Hospital application: public marketing
site, authentication (login/registration), appointment booking, doctor
profiles, and role-gated Admin / Doctor / Patient dashboards. All dynamic
data is wired to the Hospital Appointment Manager REST API (`ham/v1`) via
an in-process bridge - see `careplus_api()` in `functions.php`.

## File structure
```
style.css                     -- WP-required theme header only (see assets/css/main.css for actual styles)
assets/css/main.css           -- all real styling (design tokens, layout, components, animations)
assets/js/main.js             -- mobile nav, carousel, calendar/slot loading, dashboard tab switching, scroll reveal
assets/images/                -- photos and favicon assets (the logo/favicon mark is drawn as inline SVG in functions.php, not a file here)

functions.php                 -- theme setup, icon helper, logo/favicon SVG, SEO meta, page auto-creation, auth handlers, REST API bridge, admin-post handlers
header.php / footer.php       -- public site chrome (nav, footer)
header-app.php / footer-app.php -- minimal chrome for dashboard/app pages (no public nav/footer)

front-page.php                -- Homepage
page-about.php                -- About (mission/vision/leadership carousel/awards)
page-medical-services.php     -- Medical Services
page-contact.php              -- Contact (info panel + form)
page-login.php / page-register.php -- Auth
page-book-appointment.php     -- Book Appointment (calendar, live slots, doctor list)
page-doctor-dashboard.php     -- Doctor Dashboard
page-patient-dashboard.php    -- Patient Dashboard
page-admin-dashboard.php      -- Admin Dashboard
page-profile.php              -- Profile / Settings
page-faq.php                  -- FAQ (accordion)
single-ham_doctor.php         -- Individual doctor profile page
404.php                       -- Not found
page.php / index.php          -- generic WP fallbacks (e.g. Privacy Policy)
```

## Setup
1. Activate the theme (Appearance → Themes). This auto-creates the app pages
   (Login, Register, Book Appointment, the three dashboards, Profile, FAQ)
   matched by slug to the templates above.
   - If the theme is already active and you're updating files, visit
     `/?careplus_create_pages=1` once while logged in as admin to re-run
     page creation without deactivating.
2. **Settings → Reading** → set a static homepage.
3. Confirm Pages named `About`, `Medical Services`, `Contact` exist with
   those exact slugs so their templates match.
4. **Appearance → Menus** → build the primary menu, assign to "Primary Menu".
5. Add real photos to `assets/images/` (see filenames referenced in
   `front-page.php`, `page-about.php`, `page-medical-services.php`).

## Roles & dashboards
Three roles come from the Hospital Appointment Manager plugin: `administrator`
(cap `ham_manage`), `doctor` (cap `ham_doctor`), `patient` (default for new
sign-ups). Each dashboard template gates itself with `careplus_require_role()`
and redirects to `/login` if the current user doesn't qualify. Login and
registration both redirect by role via `careplus_dashboard_url_for()`.

## Connecting to the Hospital Appointment Manager REST API
`careplus_api( $method, $route, $params )` in `functions.php` dispatches
`ham/v1` routes in-process via `rest_do_request()` - same permission checks
and data shapes as `wp-content/plugins/hospital-appointment-manager/API.md`,
no HTTP round trip or nonce handling needed since it runs in the same
request as the logged-in page. `careplus_api_get()` is a GET-only shortcut
that returns decoded data (or an empty array on failure).

Writes (booking, approve/reject, availability, profile updates, doctor/
department CRUD) go through `admin-post.php` handlers in `functions.php`,
each gated by capability and a nonce, following the same pattern as the
plugin's own shortcode handlers.
