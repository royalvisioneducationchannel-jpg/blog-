# 1. Installation & Deployment Guide

## Requirements

| Item | Version used |
|---|---|
| Hosting | Any PHP host (tested on Hostinger shared hosting, LiteSpeed/Apache) |
| PHP | 7.4+ (tested on 8.3) |
| MySQL / MariaDB | 5.7+ |
| WordPress | 6.x |
| Elementor (free) | 3.20+ / 4.x (tested 4.4.3), **Flexbox Container** enabled (the plugin enables it) |
| Theme | Hello Elementor (recommended) |

No other plugins are needed.

## A. Fresh install on Hostinger (or any host)

1. **hPanel → Websites → Add website → WordPress.** Pick a free temporary domain (`*.hostingersite.com`) for the demo.
2. In wp-admin: **Plugins → Add New** → install and activate **Elementor**.
3. **Appearance → Themes → Add New** → install and activate **Hello Elementor**.
4. **Plugins → Add New → Upload Plugin** → choose `skillmatch-core.zip` → **Install → Activate**.

On activation the plugin automatically:

* creates 11 database tables (`wp_sm_*`, see `02-database-erd.md`);
* creates the roles **SkillMatch Student** and **SkillMatch Supervisor**;
* adds 17 skills (with learning-resource links) and 10 sample FYP project ideas;
* creates 20 pages and writes their **Elementor layouts** (Home, Log in, Register, 3 portals);
* sets Home as the front page;
* creates the protected folder `wp-content/uploads/skillmatch-private/` (blocked by `.htaccess`);
* schedules the daily deadline-alert email (WP-Cron, 08:00).

5. **Settings → Permalinks → Post name → Save** (gives clean URLs like `/student/projects/`).
6. **wp-admin → SkillMatch → Settings**:
   * edit departments, semesters, interest areas, team size (3–4), number of recommendations (3–5), upload limit, algorithm weights;
   * optional: **Create demo accounts** (password of your choice).
7. **wp-admin → Users → Profile**: change the admin e-mail to a real address you check (password reset and alerts go there).

## B. Updating the plugin

Upload the new zip with **Plugins → Add New → Upload** → "Replace current with uploaded". Data is kept. If the database version changed, new columns are added automatically (dbDelta) on the next page load.

If someone breaks a page design in Elementor: **wp-admin → SkillMatch → "Rebuild Elementor pages"** restores the original layouts (content of other pages is untouched).

## C. E-mail

Invitations, approvals, reviews, meetings and deadline alerts use `wp_mail()`. On Hostinger, create a mailbox (hPanel → Emails) and, if mails land in spam, set the "From" address with Hostinger's SMTP. No plugin is required for the demo.

## D. Security checklist for deployment

* Use HTTPS (Hostinger gives free SSL).
* Keep WordPress, Elementor and the theme updated.
* Keep the `.htaccess` file inside `uploads/skillmatch-private/` (the plugin recreates it if deleted).
* On **Nginx** hosting `.htaccess` is ignored – add `location ^~ /wp-content/uploads/skillmatch-private/ { deny all; }` to the server config.
* Change the demo passwords or delete demo users before real use.

## E. Moving the site (local → live)

Use Hostinger's migration tool or export with "All-in-One WP Migration" (temporary). Private uploads live in `wp-content/uploads/skillmatch-private/` – copy that folder too.
