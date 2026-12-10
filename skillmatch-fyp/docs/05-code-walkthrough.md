# 5. Code Walkthrough (for the viva)

The plugin is in `skillmatch-core/`. Each file covers one feature, and every function has a comment saying what it does. Read the files in this order.

## 5.1 How a WordPress plugin works (30-second version)

* WordPress loads `skillmatch-core.php` on every request because of the `Plugin Name:` header.
* Our code **hooks** into WordPress: `add_action( 'init', … )` means "run this when WordPress reaches the *init* step".
* `add_shortcode( 'sm_recommendations', fn )` means: wherever an Elementor **Shortcode widget** contains `[sm_recommendations]`, WordPress calls `fn` and puts the HTML it returns there.
* `$wpdb` is WordPress's database object; `$wpdb->prepare()` safely inserts values into SQL.

## 5.2 Files

| File | What it does | Main functions |
|---|---|---|
| `skillmatch-core.php` | Plugin header, constants, loads all modules, loads CSS/JS | `sm_activate` hook |
| `includes/db.php` | Small database helpers and **permission helpers** used everywhere | `sm_get`, `sm_insert`, `sm_user_team_id`, `sm_can_view_team`, `sm_can_supervise_team`, `sm_is_team_leader` |
| `includes/ui.php` | **Form dispatcher**, flash messages and reusable HTML pieces (cards, badges, progress bars) | `sm_dispatch_form`, `sm_form_fields`, `sm_back`, `sm_card` |
| `includes/roles.php` | Roles, login redirect, blocking wp-admin, **portal page guard**, login/register forms | `sm_add_roles`, `sm_guard_portal_pages`, `sm_do_register` |
| `includes/catalog.php` | Project catalogue (custom post type) and skills (taxonomy), admin meta box | `sm_project_requirements`, `sm_project_task_plan` |
| `includes/profile.php` | Student profile form, avatar upload, skill levels | `sm_do_save_profile`, `sm_user_skills` |
| `includes/teams.php` | Create team, invite, accept/reject, leave/remove, **team skill analysis** + gap analyzer | `sm_do_invite_member`, `sm_team_skill_map`, `sm_team_analysis` |
| `includes/recommend.php` | **Recommendation algorithm** and project cards, selection request | `sm_score_project`, `sm_recommend_projects`, `sm_do_request_project` |
| `includes/tasks.php` | **Task allocation algorithm**, task manager, student task cards, submissions and reviews | `sm_rank_members_for_task`, `sm_suggest_distribution`, `sm_do_submit_task`, `sm_do_review_submission` |
| `includes/progress.php` | Weighted progress, contribution report, risk indicator | `sm_progress_stats`, `sm_contribution_report`, `sm_team_risk` |
| `includes/workspace.php` | Private files, secure download, chat (AJAX), repository & commits, weekly updates | `sm_store_upload`, `sm_serve_file`, `wp_ajax_sm_chat` |
| `includes/supervisor.php` | Supervisor portal: team detail, approvals, milestones, meetings, weekly report | `sm_do_decide_request`, `sm_render_weekly_report` |
| `includes/admin.php` | wp-admin menu & settings, demo data, front-end admin portal | `sm_settings_page`, `sm_create_demo_accounts` |
| `includes/dashboards.php` | Student & supervisor overview pages, alerts, daily alert e-mails (cron) | `sm_student_alerts`, `sm_daily_alerts` |
| `includes/elementor.php` | Builds the **Elementor page layouts** (containers + widgets) as JSON on activation | `sm_portal_layout`, `sm_layout_home`, `sm_build_pages` |
| `includes/ai.php` | **AI Assistant**: the tools the AI may use per role, system prompt, chat history, AJAX endpoint, `[sm_ai_chat]` | `sm_ai_tools`, `sm_ai_act`, `sm_ai_run_tool`, `sm_ai_reply` |
| `includes/ai-client.php` | The only file that calls the Claude API (tool loop, errors, fallbacks) | `sm_ai_call_claude` |
| `includes/install.php` | Creates tables, default settings, seeds skills & sample projects | `sm_create_tables`, `sm_seed_catalog` |
| `assets/skillmatch.css` | Design system for all plugin components + layout helpers for Elementor containers | – |
| `assets/skillmatch.js` | Confirm dialogs, chat send/poll every 15 s, highlight current menu item | – |

## 5.3 Life of a request – example "Submit selection request"

1. The page `/student/projects/` is an Elementor page. One of its widgets is a **Shortcode widget** with `[sm_recommendations]`.
2. `recommend.php` runs the shortcode: gets the user's team → `sm_recommend_projects()` → `sm_score_project()` for each project → HTML cards.
3. Each card has a form:
   ```html
   <form method="post">
     <input type="hidden" name="sm_action" value="request_project">
     <input type="hidden" name="sm_nonce" value="(secret token)">
     <input type="hidden" name="project" value="42"> …
   ```
4. On submit, `sm_dispatch_form()` (ui.php) runs before the page is drawn:
   * is the user logged in?
   * is the **nonce** valid for this user and this action? (stops forged requests)
   * calls `sm_do_request_project( $user_id )`.
5. `sm_do_request_project()` checks the **business rules on the server**: user is the leader, team has ≥ 3 members, a supervisor is assigned, there is no pending request, the project is not taken. Then it inserts a row in `sm_project_requests`, logs activity, e-mails the supervisor.
6. `sm_back( 'Request sent…' )` stores a flash message and redirects to the same page (so refreshing does not resubmit).

Every other button works the same way: `sm_action=X` → `sm_do_X()`.

## 5.4 How the Elementor pages are built

`elementor.php` writes the same JSON that Elementor saves when you design by hand (`_elementor_data` post meta): containers (`elType: container`) holding widgets (`heading`, `text-editor`, `button`, `icon-list`, `icon-box`, `image`, `counter`, `shortcode`). After activation you can open any page with **Edit with Elementor** and change text, colours, spacing or order like any other Elementor page. **No HTML widget is used.**

Portal layout = one row container: **sidebar** (heading + Icon List menu) and **main** (top bar with heading + `[sm_account_bar]`, then one Shortcode widget per component).

## 5.5 Security – where each requirement is implemented

| Requirement | Implementation |
|---|---|
| Secure authentication | WordPress login (hashed passwords, sessions); register form has validation + honeypot field |
| Role-based access | Roles `sm_student`, `sm_supervisor` with capabilities `sm_student`, `sm_supervise`, `sm_manage` |
| Direct-URL protection | `sm_guard_portal_pages()` redirects anyone opening another role's page; students/supervisors cannot open wp-admin |
| Server-side record checks | Every action re-checks ownership: `sm_can_view_team()`, `sm_can_supervise_team()`, `sm_is_team_leader()`, `sm_student_owns_task()`; supervisor `?team=ID` of another supervisor is refused |
| CSRF protection | WordPress **nonces** on every form (`sm_nonce`), AJAX (`sm_ajax`) and file link (`_wpnonce`) |
| Input sanitisation | `sanitize_text_field`, `sanitize_textarea_field`, `absint`, `esc_url_raw`, whitelist checks for status/priority/department |
| Output escaping | `esc_html`, `esc_attr`, `esc_url` on everything printed |
| Secure SQL | `$wpdb->prepare()` / `$wpdb->insert()` / `$wpdb->update()` only |
| Restricted uploads | Allowed: pdf, doc, docx, ppt, pptx, jpg, jpeg, png, zip; size limit (default 10 MB); real file type checked with `wp_check_filetype_and_ext` |
| Secure file access | Files stored with random names in `uploads/skillmatch-private/` (blocked by `.htaccess`); downloaded only through `?sm_file=ID&_wpnonce=…` after checking the user belongs to that team |

## 5.6 Likely viva questions

* **Is this AI?** No. It is a transparent weighted scoring formula (see `03-algorithms.md`).
* **Why WordPress?** Users, roles, security, media, e-mail and an admin panel already exist and are tested; we wrote only the FYP logic (~4,000 lines) instead of a whole framework app.
* **Why custom tables and not only post meta?** Teams, tasks and messages are relational and grow quickly; tables with indexes are faster and easier to query with JOINs.
* **How is a student stopped from opening another team's file?** The file URL is only a ticket; `sm_serve_file()` checks the nonce *and* `sm_can_view_team()` before reading the file, and the folder itself is denied by `.htaccess`.
* **How is progress protected from cheating?** Only supervisor approval sets a task to Completed; percentages are calculated, never typed.
