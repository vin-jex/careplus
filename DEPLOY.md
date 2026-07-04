# Deploying CarePlus to InfinityFree

Everything browser-based - no terminal needed. Allow ~30 minutes.

## What you need before starting

- The plugin zip: `deploy/hospital-appointment-manager.zip` (regenerate it after
  plugin changes: it's just a zip of `wp-content/plugins/hospital-appointment-manager`)
- The database seed: `seed/careplus-seed.sql`

## 1. Create the hosting account

1. Sign up at https://www.infinityfree.com (free, no card).
2. Create an account and choose a free subdomain, e.g. `careplus.rf.gd`.
3. Wait for it to activate (usually minutes, can take a few hours).

## 2. Install WordPress

1. Control Panel → **Softaculous Apps Installer** → WordPress → Install.
2. Choose HTTPS, leave the directory field empty (install at site root).
3. Pick a **new, strong** admin username/password (do NOT reuse the local ones).

## 3. Upload the plugin

1. Control Panel → **File Manager** (or FileZilla with the shown FTP details).
2. Go to `htdocs/wp-content/plugins/`.
3. Upload `hospital-appointment-manager.zip`, then right-click → **Extract**, and
   delete the zip.

## 4. Import the database

1. Control Panel → **MySQL Databases** → open **phpMyAdmin** for the WordPress DB.
2. **Import** tab → choose `seed/careplus-seed.sql` → Go.
   - If it complains about "Unknown collation", re-export the seed targeting
     MariaDB's collation set (`wp db export --skip-plugins` or open the .sql file
     and replace `utf8mb4_0900_ai_ci` with `utf8mb4_unicode_ci`).
3. Still in phpMyAdmin: open the `wp_options` table and edit rows 1–2:
   - `siteurl` → `https://careplus.ct.ws` (your actual subdomain)
   - `home` → same value
   Without this step the site redirects to localhost and locks you out.
4. Softaculous created its own tables with a different prefix (e.g. `wpXX_`); the
   seed's tables use `wp_`. Check `htdocs/wp-config.php` in File Manager: make sure
   it says `$table_prefix = 'wp_';`

## 5. Fix the remaining URLs

1. Log in at `https://careplus.ct.ws/wp-admin` - use the **seed's** admin login
   (`admin` / the password in CREDENTIALS.md), because the imported DB replaced
   the Softaculous user.
2. Plugins → confirm **Hospital Appointment Manager** is active.
3. Plugins → Add New → install **Better Search Replace** → Tools → run:
   - Search: `http://localhost:8000`  Replace: `https://careplus.ct.ws`
   - Select all tables, un-tick "dry run", Run.
4. Settings → Permalinks → **Post name** → Save (regenerates `/api/...` rules).

## 6. Lock it down & verify

- [ ] Users → change passwords for `admin`, `dr.sarah`, `pat.jones` (they're in a git repo!)
- [ ] Visit `https://careplus.ct.ws/api/doctors` → should return JSON
- [ ] Visit `https://careplus.ct.ws/wp-content/plugins/hospital-appointment-manager/docs/`
      → Swagger UI, "Try it out" works against the live site
- [ ] Book a test appointment at `/book-appointment`, approve it in wp-admin → CarePlus

## Known InfinityFree limitations

- **No outgoing email** - booking notifications silently don't send. Fix: install
  **WP Mail SMTP**, connect a free Brevo (brevo.com) account.
- **Daily hit limits** - fine for a class project, not for real traffic.
- **Bot protection** can 403 REST calls from external origins. Requests from the
  site's own pages are fine; Postman/localhost frontends may be blocked - that's
  the host, not our code.
- Free subdomains are sometimes flagged by browsers/AV as suspicious; it's cosmetic.

## Updating a live site later

- **Code changes:** pushing to `main` auto-deploys both the plugin and the
  `careplus-theme` theme via `.github/workflows/deploy.yml` (FTP upload of
  `wp-content/`). No manual re-upload needed for either one.
- **First time only:** after the theme's files land on the server via that
  workflow, activate it once in wp-admin → **Appearance → Themes → CarePlus
  Hospital → Activate**. InfinityFree's free tier has no SSH/WP-CLI access,
  so activation itself can't be scripted — everything after that first
  activation (page auto-creation, menu, etc.) happens automatically the same
  way it does locally.
- **Data changes:** either redo the DB import (steps 4–5) or make content changes
  directly in the live wp-admin.
