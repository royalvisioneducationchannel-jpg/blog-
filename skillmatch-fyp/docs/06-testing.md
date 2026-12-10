# 6. Testing Documentation

## 6.1 Test environments

| Env | Details |
|---|---|
| **Local** | WordPress 6.8 + SQLite database integration, PHP 8.3 built-in server, `WP_DEBUG` on, Chromium (Playwright) for browser tests |
| **Live** | Hostinger shared hosting, WordPress + Elementor 4.4.3 + Hello Elementor 3.5.2, https://teeming-darkturquoise-dotterel-31.hostingersite.com |

Test data: 4 demo students (Ali, Sara, Ahmed, Hina), 1 demo supervisor, 1 extra student registered during the test (Zara), 10 sample projects, 17 skills.

## 6.2 Static checks

| Check | Result |
|---|---|
| `php -l` on all 16 PHP files | ✅ no syntax errors |
| Plugin activation (local + live) | ✅ 11 tables, 2 roles, 17 skills, 10 projects, 20 pages created; no PHP warnings in `debug.log` |
| No Elementor HTML widget on any page | ✅ 0 `.elementor-widget-html` elements (checked on Home, Log in, Register and all portal pages) |

## 6.3 Functional tests (automated browser run, local)

The full acceptance workflow was run end-to-end in a real browser. ✅ = observed result matched expected.

| ID | Test case | Expected | Result |
|---|---|---|---|
| F01 | Register new student with all fields | Account created, logged in, redirected to profile with welcome message | ✅ |
| F02 | Save profile with skills + interests | "Profile saved." | ✅ |
| F03 | Create team | "Team created…", warning "needs at least 3 members" | ✅ |
| F04 | Invite a student who is already in a team | Refused: "That student is already in a team." | ✅ |
| F05 | Invite unknown username | Refused: "No student found…" | ✅ |
| F06 | Team of 4 views recommendations | 5 cards, scores 83 %, 83 %, 76 %, 73 %, 73 % with reasons and missing skills | ✅ |
| F07 | Hand check of score for "Resume Analysis…" | 82.9 → 83 % (see `03-algorithms.md`) | ✅ |
| F08 | Leader submits selection request | "Request sent to your supervisor", request form hidden while pending | ✅ |
| F09 | Supervisor approves request | Redirect to team → Tasks, "Project approved…" | ✅ |
| F10 | Suggested distribution shown | 5–6 suggested tasks, each with assignee + reason | ✅ |
| F11 | Supervisor creates tasks | "5 tasks created", 5 tasks in task manager | ✅ |
| F12 | Task allocation hand check (proposal example) | Ali → Python backend, Sara → UI, Ahmed → DB, Hina → Testing/Docs | ✅ |
| F13 | Every member gets a task (fair-share pass) | Member without matching skills still gets one task, reason "fair share" | ✅ |
| F14 | Student starts task | "Task started." status In Progress | ✅ |
| F15 | Student submits evidence (PDF) | "Submitted for supervisor review." secure download link created | ✅ |
| F16 | Team chat (AJAX) | Message appears without page reload | ✅ |
| F17 | Weekly update | "Weekly update saved." | ✅ |
| F18 | Upload team file | "File uploaded." | ✅ |
| F19 | Progress before approval | 0 % (submitted ≠ completed) | ✅ |
| F20 | Supervisor approves submission | "Review saved."; team progress becomes weighted % (12 %) | ✅ |
| F21 | Supervisor sees team chat | Student's message visible on team page | ✅ |
| F22 | Weekly report page | Report rendered with sections | ✅ |
| F23 | Admin portal pages | Dashboard, Teams, Users, Reports render; `/dashboard/` → admin portal | ✅ |
| F24 | Teammate downloads shared file | HTTP 200, `application/pdf` | ✅ |
| F25 | Alerts | Student without weekly update sees "Submit your weekly progress update." | ✅ |

## 6.4 Security tests

| ID | Attack / case | Expected | Result |
|---|---|---|---|
| S01 | Student opens `/supervisor/` | Redirected to own portal | ✅ → `/student/` |
| S02 | Student opens `/admin-portal/` | Redirected | ✅ |
| S03 | Student opens `/supervisor/teams/?team=1` | Redirected | ✅ |
| S04 | Student opens `/wp-admin/` | Redirected | ✅ |
| S05 | Logged-out user opens `/student/` | Redirect to login with `redirect_to` | ✅ (local + live) |
| S06 | Outsider student opens another team's evidence file link | 403 | ✅ |
| S07 | Outsider sends AJAX chat request for another team | 403 | ✅ |
| S08 | Another supervisor opens `?team=1` | "You are not the supervisor of this team." | ✅ |
| S09 | Direct URL to private uploads folder (live) | 403 for folder, `index.php`, `.htaccess`, any file | ✅ |
| S10 | File link without login (live) | 403 | ✅ |
| S11 | Form posted without valid nonce | "Security check failed" (code path in `sm_dispatch_form`) | ✅ by code review |
| S12 | Permission matrix | outsider: no access · member: view · supervisor: view + supervise · admin: all teams | ✅ |

## 6.5 UI / responsive tests (live site)

| ID | Check | Result |
|---|---|---|
| U01 | Home, Log in, Register at 1440 px and 390 px | ✅ no horizontal overflow, no JS errors |
| U02 | Student, supervisor and admin portals at 1440 px | ✅ no overflow, current menu item highlighted |
| U03 | Recommended projects at 390 px | ✅ cards stack, sidebar menu becomes horizontal scroll |
| U04 | Counters animate on scroll | ✅ 3 / 5 / 5 / 100 % |

## 6.5b AI Assistant tests

The 14 AI tests (A01–A14) are listed in `08-ai-assistant.md` → *Testing done*. All passed against a mock Claude server. Real Claude answers are not tested yet, because they need the API key.

Bug found and fixed: on mobile, the chat suggestion buttons made the page wider than the screen. The grid column now uses `minmax(0, 1fr)` and the buttons wrap their text.

## 6.6 Bugs found during testing and fixed

| Bug | Cause | Fix |
|---|---|---|
| After any form, user landed on the Home page | `wp_get_referer()` returns false when the form posts to the same URL | Use `wp_get_raw_referer()` (validated by `wp_safe_redirect`) |
| Submit form hidden after starting a task | `<details>` was only open for "Needs revision" | Open for every started task |
| "Testing & QA" in task plans not matched | WordPress stores `&` as `&amp;` in term names | Decode names in `sm_all_skills()` |
| A member could get zero tasks | Greedy allocation by skill | Added fair-share pass |
| "Submit selection request" button invisible on live | Hello Elementor theme button reset overrides plugin style | Higher-specificity button selectors |
| "Log out" pushed off screen for long names | Top bar widget squeezed | Flex rules for top bar |
| Theme table borders on dashboard tables | Theme reset | Plugin table border rules |

## 6.7 Not tested / limitations

* E-mail delivery (wp_mail) was not verified on the live server.
* Daily cron alerts were not triggered manually.
* Tested in Chromium only; Firefox/Safari not tested.
* No load testing.
