# SkillMatch FYP — WordPress + Elementor (Low-code)

FYP idea: **Student skill analysis · Unique project recommendations · Group & task management · GitHub contribution tracking**

## 1. Approach — kya use hoga

| Layer | Tool | Kaam |
|---|---|---|
| Hosting | Hostinger (Premium/Business plan) | WordPress install, free SSL, temporary domain |
| CMS | WordPress | Users, login/registration, database (MySQL) |
| Design | Elementor (free kaafi hai) + Hello Elementor theme | Saare pages drag-and-drop |
| Logic | **SkillMatch FYP plugin** (is repo mein, ~1,000 lines PHP + CSS) | Skills, matching, groups, tasks, GitHub |
| Data | GitHub REST API | Commits per member, recent activity |

Elementor sirf design karta hai. Logic (score calculation, groups, tasks, GitHub API) ek chhote custom plugin mein hai, jo Elementor ke **Shortcode widget** se page par lagta hai.

## 2. Code base vs WordPress

| | Full code (React/Laravel/Node) | WordPress + Elementor + 1 plugin (yeh) |
|---|---|---|
| Code | 5,000–10,000+ lines | ~1,000 lines PHP + CSS |
| Login/users/DB | Khud banana | WordPress se ready |
| Design | Khud CSS/React | Elementor drag-and-drop |
| Hosting | VPS/Node setup | Hostinger 1-click |
| Time | 3–5 mahine | 3–6 hafte |
| Difficulty | Hard | Easy–Medium |

**Advantages**
- Kam code; login, roles, admin panel, database sab WordPress mein ready hain.
- Design Elementor mein, bina code ke badla ja sakta hai.
- Hostinger par sasta aur jaldi deploy hota hai.
- Viva mein samjhana asaan hai: "WordPress platform + hamara custom plugin".

**Disadvantages**
- Kuch examiners "WordPress = kam coding" samajhte hain. Is liye viva mein plugin ka algorithm (matching score, uniqueness, GitHub API) zaroor dikhayein.
- Real-time features (live chat, drag-drop kanban) ke liye extra JS chahiye; yahan simple form buttons use hue hain.
- AI/ML based recommendation nahi hai; yeh rule-based weighted scoring hai. Chahein to baad mein Python API add ho sakti hai.
- GitHub API limit bina token ke 60 requests/hour hai. Is liye 30 minute cache rakha gaya hai, aur Settings mein optional token diya ja sakta hai.

**Complexity: Medium.** WordPress + Elementor ka hissa easy hai, aur plugin ready hai.

## 3. Modules (shortcodes)

| Shortcode | Module |
|---|---|
| `[skillmatch_profile]` | Student 12 skills ko 1–5 rate karta hai, GitHub username deta hai |
| `[skillmatch_analysis]` | Profile score, strengths, "learn next" (zyada projects mein maangi jaane wali skills) |
| `[skillmatch_recommendations limit="6"]` | Project ranking: **75% skill match + 25% uniqueness**. Ek idea sirf ek group le sakta hai (Settings se on/off) |
| `[skillmatch_group]` | Group banao (max 4), leader, members, progress % |
| `[skillmatch_tasks]` | Kanban: To do → In progress → Done, assignee + due date |
| `[skillmatch_github]` | Har member ke commits aur share %, 0 commits wale members red, recent commits |

Admin (wp-admin → **SkillMatch FYP**): project ideas, skills, groups, tasks, settings (GitHub token, unique-projects rule).
Activation par 12 skills aur 8 sample project ideas khud ban jaate hain.

## 4. Files

```
skillmatch-fyp/
├─ skillmatch-fyp.zip             → ready plugin zip (WordPress → Plugins → Upload)
├─ plugin/skillmatch-fyp/         → plugin source code
├─ elementor/skillmatch-home.json       → Home page template
├─ elementor/skillmatch-dashboard.json  → Dashboard page template
├─ elementor/hero-dashboard.png         → Home hero image (placeholder ki jagah)
└─ preview/index.html                   → Design preview (browser mein kholein)
```

## 5. Hostinger setup (step by step)

1. **hPanel → Websites → Add website → WordPress**. Domain wale step par **"Use a temporary domain"** chunein (free `*.hostingersite.com` milta hai). Baad mein asli domain connect kar sakte hain.
2. WordPress admin → **Appearance → Themes**: *Hello Elementor* install aur activate karein.
3. **Plugins → Add New**: *Elementor* install aur activate karein.
4. **Plugins → Add New → Upload Plugin** → `skillmatch-fyp.zip` upload karke activate karein.
5. **Settings → General**: "Anyone can register" ✔ (students khud register kar saken).
6. **Templates → Saved Templates → Import Templates**: dono JSON files import karein.
7. **Pages → Add New** se "Home" banayein → *Edit with Elementor* → folder icon → **My Templates** → *SkillMatch – Home* → Insert. Hero image ki jagah `hero-dashboard.png` upload karein.
8. Isi tarah "Dashboard" page banayein aur *SkillMatch – Dashboard* insert karein.
9. **Settings → Reading**: Homepage = Home. Menu mein Dashboard, Login aur Register add karein.
10. **Elementor → Site Settings → Global Fonts**: *Inter* set karein. Colors: Primary `#4F46E5`, Accent `#06B6D4`, Text `#0F172A`.
11. (Optional) **SkillMatch FYP → Settings** mein read-only GitHub token daalein.

## 6. Viva ke liye algorithm

```
match(project)  = average over required skills of  min(level, 4) / 4   × 100
unique(project) = max(0, 100 − 50 × groups_already_using_it)
score           = 0.75 × match + 0.25 × unique
```
Contribution share = member ke commits ÷ repo ke total commits (GitHub `/contributors` API, 30 min cache).

## 7. Baad mein add ho sakta hai

Supervisor role aur report page, email reminders (WP-Cron), drag-and-drop kanban (SortableJS), ML-based recommendations (Python API).
