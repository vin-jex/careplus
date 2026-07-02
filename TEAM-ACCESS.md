# CarePlus - Team Access

Where to find everything for this project, live and in the repo.

## Live Site (InfinityFree)

| What | Link |
|---|---|
| Public site | https://careplus.ct.ws |
| Admin dashboard (wp-admin) | https://careplus.ct.ws/wp-admin |
| API - shortcut base | https://careplus.ct.ws/api/ |
| API - canonical base | https://careplus.ct.ws/wp-json/ham/v1/ |
| Interactive API docs (Swagger) | https://careplus.ct.ws/wp-content/plugins/hospital-appointment-manager/docs/ |

Try it without logging in: https://careplus.ct.ws/api/doctors should return JSON.

Need login credentials (admin or a test patient/doctor account)? Ask Vin-Jex directly -
they're not written down anywhere in this repo on purpose.

## Code

- GitHub repo: https://github.com/vin-jex/careplus
- Custom plugin (all booking/appointment logic): `wp-content/plugins/hospital-appointment-manager/`
- API reference (markdown): `wp-content/plugins/hospital-appointment-manager/API.md`

## Docs in the repo

| Doc | What it's for |
|---|---|
| `README.md` | Running the site locally on your own machine |
| `DEPLOY.md` | How the live site was deployed (InfinityFree steps) |
| `wp-content/plugins/hospital-appointment-manager/API.md` | Full REST API reference |
| `wp-content/plugins/hospital-appointment-manager/docs/` | Same API reference, interactive (Swagger UI) |
| `seed/careplus-seed.sql` | Shared sample data (doctors, departments, pages) for local setup |

## Getting set up locally

See `README.md` in the repo root - short version: clone the repo, install PHP/MySQL/WP-CLI,
download WordPress into the same folder, then import `seed/careplus-seed.sql` to get the
same sample data as everyone else.
