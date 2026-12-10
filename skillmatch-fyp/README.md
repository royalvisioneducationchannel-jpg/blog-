# SkillMatch – Smart FYP Recommendation, Team Management & Progress Tracking System

**Stack:** WordPress + Elementor (free) + MySQL + one custom plugin, **SkillMatch Core** (PHP, ~1 small CSS and 1 small JS file).
No other plugins, no frameworks, no Elementor HTML widget.
**New in 1.1:** an **AI Assistant** chat (Claude) in every portal — users can do their portal work by chatting. See `docs/08-ai-assistant.md`.

**Live demo site:** https://teeming-darkturquoise-dotterel-31.hostingersite.com

## Yeh system kya karta hai? (Roman Urdu)

1. Student account banata hai aur apni skills (Beginner / Intermediate / Advanced), interests aur experience daalta hai.
2. 3–4 students team banate hain (invite → accept/reject). Ek student sirf ek active team mein ho sakta hai.
3. System team ki skills combine karke **Team Skill Analysis** dikhata hai: strongest skills, missing skills, aur learning resources.
4. **Weighted algorithm** (AI nahi) har project ka compatibility score nikalta hai aur top 3–5 projects reasons ke sath dikhata hai.
5. Team leader project select karke supervisor ko request bhejta hai.
6. Supervisor approve kare to system **har task ke liye best student** suggest karta hai (skill + workload + interest). Supervisor change kar sakta hai.
7. Students task start/submit karte hain, files upload karte hain, chat karte hain aur weekly update dete hain.
8. Supervisor submissions review karta hai (Approve / Needs revision), feedback deta hai, meetings aur milestones set karta hai, weekly report print karta hai.
9. Progress sirf **completed task weights** se calculate hoti hai (koi manual % nahi).
10. Admin users, supervisors, skills, project catalogue, departments, semesters aur settings manage karta hai.
11. **AI Assistant:** har portal mein ek chat hai. Student likhta hai "mujhe Python achi aati hai" to skills profile mein save ho jaati hain. Supervisor likhta hai "Team Nova ke sath Monday 11 baje meeting rakh do" to meeting ban jaati hai. AI sirf wahi kaam kar sakta hai jo us user ka portal allow karta hai. Scores aur task allocation ab bhi weighted algorithm se aate hain.

## Folder structure

```
skillmatch-fyp/
├── README.md                ← yeh file
├── skillmatch-core/         ← the custom plugin (complete source code)
│   ├── skillmatch-core.php  ← plugin header, loads every module
│   ├── includes/            ← one file per module (explained in docs/05; AI in ai.php + ai-client.php)
│   ├── assets/              ← skillmatch.css, skillmatch.js, hero.png
│   └── composer.json        ← installs the Anthropic PHP SDK into vendor/ (composer install --no-dev)
├── skillmatch-core.zip      ← same plugin incl. vendor/, ready for Plugins → Add New → Upload
└── docs/
    ├── 01-installation-deployment.md
    ├── 02-database-erd.md
    ├── 03-algorithms.md
    ├── 04-diagrams.md        ← use case, architecture, DFD, activity diagrams
    ├── 05-code-walkthrough.md
    ├── 06-testing.md
    ├── 07-user-manual.md
    └── 08-ai-assistant.md    ← AI chat: how it works, tools, setup, cost, tests
```

All diagrams are written in **Mermaid**. GitHub draws them automatically; for your report you can paste them into https://mermaid.live and export PNG.

## Pages (all built with Elementor containers + built-in widgets)

| Portal | Pages |
|---|---|
| Public | Home, Log in, Register |
| Student | AI Assistant, Dashboard, My Profile, My Team, Project Ideas, My Tasks, Workspace, Progress |
| Supervisor | AI Assistant, Dashboard, My Teams (team detail + weekly report), Project Approvals, Submissions, Meetings |
| Administrator | AI Assistant, Dashboard, Manage Teams, Manage Users, Reports (+ wp-admin → SkillMatch for catalogue & settings) |

Every dynamic block is a **Shortcode widget** (for example `[sm_recommendations]`). Headings, buttons, sidebar menu, icons and layout are normal Elementor widgets, so everything stays editable in Elementor.

## AI Assistant: switch it on

1. Create an API key at **console.anthropic.com** (add a little credit).
2. Open **wp-admin → SkillMatch → Settings → AI Assistant**, paste the key and save. Never paste the key in chat or in code.
3. From then on, users land on the AI Assistant page after logging in. Without a key, the page shows a notice and the normal pages work as before.

## Demo accounts

wp-admin → **SkillMatch → Settings → Create demo accounts** creates one supervisor (`demo_supervisor`) and a team of 4 students (`demo_ali`, `demo_sara`, `demo_ahmed`, `demo_hina`) with the password you type there.

## Is it complex?

The plugin is ~4,000 lines of commented PHP split into 15 small files, each covering one feature. A student who knows basic PHP + SQL can follow it with `docs/05-code-walkthrough.md`. Nothing is a black box: every score shown on screen can be recalculated by hand with `docs/03-algorithms.md`.
