# CarePlus Hospital — Local WordPress Site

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
4. **Keep that terminal window open** while you work — it *is* the web server.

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

- **PHP 8.5.7** — runs WordPress
- **MySQL 9.3** — the database, runs as a background service
- **WP-CLI 2.12** — WordPress command-line tool (used for setup/maintenance)
- **Composer** — PHP package manager (for plugin development)

## Troubleshooting

**Browser says "can't connect to localhost:8000"**
The server isn't running. Double-click `Start CarePlus.command` (or use the manual
steps above).

**Site loads but shows "Error establishing a database connection"**
MySQL isn't running. Run `brew services start mysql` in Terminal, wait ~5 seconds,
then reload the page.

**"Address already in use" when starting the server**
The site is already running in another window — check http://localhost:8000 first.
If it's a stuck process, run: `lsof -ti :8000 | xargs kill`

**WP-CLI shows "Deprecated" warnings**
Harmless — a known WP-CLI issue on PHP 8.5. Ignore them.

**WP-CLI fails with "Allowed memory size exhausted"**
Run the command with more memory, e.g.:
`php -d memory_limit=512M /opt/homebrew/bin/wp <command>`

## Project Structure Notes

- The custom **Hospital Appointment Manager** plugin (per the PRD) lives in
  `wp-content/plugins/` once created.
- Everything under `wp-content/` (plugins, themes, uploads) is project work;
  the rest is WordPress core — avoid editing core files.
