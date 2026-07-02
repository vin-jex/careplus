# Frontend Starter

A working example to build from: `doctors-list.html` fetches real doctor data from
the API and renders it, no build tools, no npm, just open the file in a browser.

## Try it

1. Get the local site running (see the main `README.md` in the repo root).
2. Open `doctors-list.html` directly in your browser (double-click it, or
   File > Open in your browser). You should see real doctor cards, pulled live
   from `http://localhost:8000/wp-json/ham/v1/doctors`.

If it says "Could not load doctors", the local site probably isn't running,
or the plugin isn't active yet, both covered in the main README.

## How to build the rest of the dashboards

Same pattern every time:
1. Pick a page from the design mockups (start with something simple, like the
   doctors list or departments list).
2. Copy `doctors-list.html`, rename it, and change the HTML/CSS to match that
   mockup's layout.
3. Find the matching endpoint in `wp-content/plugins/hospital-appointment-manager/API.md`
   (or browse them at `http://localhost:8000/wp-content/plugins/hospital-appointment-manager/docs/`),
   fetch it, and render the response into your HTML.
4. Reload the browser to see changes. That's the whole loop, no build step.

Endpoints that don't need login: `/doctors`, `/departments`, `/slots`, `/availability` (GET).
Anything involving a specific logged-in user (booking, cancelling, admin approval,
doctor's own schedule) needs the nonce/auth setup described at the top of `API.md`,
that part only works once the page is served *from* the WordPress site itself
(not a standalone file), since it relies on the browser's logged-in cookie.

## Turning a finished page into a real WordPress page

Once a page looks right as a standalone file:

1. Copy just the stuff inside `<body>...</body>` (skip the `<!DOCTYPE>`/`<head>`/`<html>` tags).
2. In wp-admin, create a new Page, add a **"Custom HTML"** block, and paste it in.
3. Move the `<style>` and `<script>` blocks into the plugin's `assets/ham.css` and
   `assets/ham.js` files instead of leaving them inline (keeps things tidy and
   means they load correctly on every page that needs them).
4. Publish the page. It's now served from the real domain, so login-dependent
   features (booking, admin actions) work too.
