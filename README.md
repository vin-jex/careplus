# CarePlus Hospital - Local WordPress Site

Hospital Management Website for CarePlus Hospital, built on WordPress with a custom
appointment management plugin (see the PRD for full requirements).

## Quick Facts

| What | Value |
|---|---|
| Site URL | http://localhost:8000 |
| Admin dashboard | http://localhost:8000/wp-admin |
| Login & database details | see `CREDENTIALS.md` (kept out of git) |
| WordPress version | 7.0 |
| Project folder | `~/Desktop/careplus` |

> Change the admin password anytime in **wp-admin → Users → Profile**.
> If you do, update `CREDENTIALS.md` so you don't lose track of it.

## Starting the Site (easy way)

1. Open the `careplus` folder in Finder.
2. Double-click **`Start CarePlus.command`**.
3. A terminal window opens, starts everything, and your browser opens the admin
   login page automatically after a couple of seconds.
4. **Keep that terminal window open** while you work - it *is* the web server.

**To stop the site:** click the terminal window and press `Ctrl+C`, or just close
the window.

> First time only: if macOS blocks the file ("cannot be opened"), right-click it,
> choose **Open**, then confirm. macOS remembers after that.

## Starting the Site Manually (terminal way)

Open the Terminal app and run these two commands:

```sh
# 1. Make sure MySQL (the database) is running
brew services start mysql

# 2. Start the WordPress server from the project folder
cd ~/Desktop/careplus
wp server --host=localhost --port=8000
```

Then visit http://localhost:8000 in your browser.
Stop the server with `Ctrl+C`. MySQL keeps running in the background (that's fine
and normal); if you ever want to stop it too: `brew services stop mysql`.

## What's Installed (via Homebrew)

- **PHP 8.5.7** - runs WordPress
- **MySQL 9.3** - the database, runs as a background service
- **WP-CLI 2.12** - WordPress command-line tool (used for setup/maintenance)
- **Composer** - PHP package manager (for plugin development)

## Troubleshooting

**Browser says "can't connect to localhost:8000"**
The server isn't running. Double-click `Start CarePlus.command` (or use the manual
steps above).

**Site loads but shows "Error establishing a database connection"**
MySQL isn't running. Run `brew services start mysql` in Terminal, wait ~5 seconds,
then reload the page.

**"Address already in use" when starting the server**
The site is already running in another window - check http://localhost:8000 first.
If it's a stuck process, run: `lsof -ti :8000 | xargs kill`

**WP-CLI shows "Deprecated" warnings**
Harmless - a known WP-CLI issue on PHP 8.5. Ignore them.

**WP-CLI fails with "Allowed memory size exhausted"**
Run the command with more memory, e.g.:
`php -d memory_limit=512M /opt/homebrew/bin/wp <command>`

## Team Setup (after cloning from GitHub)

The repo contains only our work (the plugin, docs, scripts) - WordPress core is
not committed. To get a working site:

1. Install PHP, MySQL, and WP-CLI (macOS: `brew install php mysql wp-cli`, then
   `brew services start mysql`).
2. Clone the repo, then download WordPress **into the same folder**:
   `wp core download --skip-content` won't overwrite our files; or download from
   wordpress.org and copy everything except `wp-content` in.
3. Create a database and config:
   `mysql -u root -e "CREATE DATABASE careplus"` then
   `wp config create --dbname=careplus --dbuser=root --dbpass= --dbhost=127.0.0.1`
4. Install the site:
   `wp core install --url=http://localhost:8000 --title="CarePlus Hospital" --admin_user=admin --admin_password=<pick one> --admin_email=<yours> --skip-email`
5. Activate the plugin (creates tables + roles automatically):
   `wp plugin activate hospital-appointment-manager`
6. Set permalinks: `wp rewrite structure '/%postname%/'`
7. Run it: `wp server --host=localhost --port=8000`

### Shortcut: import the shared database instead

Steps 4–6 can be replaced by importing the seed data (sample doctor, departments,
pages, test accounts - see `CREDENTIALS.md` conventions; test logins are
`admin`, `dr.sarah`, `pat.jones`):

```sh
wp db import seed/careplus-seed.sql
```

The seed assumes the site runs at `http://localhost:8000`. If you use a different
port/URL, fix it afterwards with:

```sh
wp search-replace 'http://localhost:8000' 'http://localhost:YOURPORT'
```

To update the seed after adding useful shared data: `wp db export seed/careplus-seed.sql`
and commit it.

## API Documentation

- Interactive (Swagger UI): http://localhost:8000/wp-content/plugins/hospital-appointment-manager/docs/index.html
- Markdown reference: `wp-content/plugins/hospital-appointment-manager/API.md`
- Shortcut base URL: `http://localhost:8000/api/…` (alias of `/wp-json/ham/v1/…`)

## Project Structure Notes

- The custom **Hospital Appointment Manager** plugin (per the PRD) lives in
  `wp-content/plugins/` once created.
- Everything under `wp-content/` (plugins, themes, uploads) is project work;
  the rest is WordPress core - avoid editing core files.
