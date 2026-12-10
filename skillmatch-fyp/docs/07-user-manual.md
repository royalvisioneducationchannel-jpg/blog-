# 7. User Manual

Site: https://teeming-darkturquoise-dotterel-31.hostingersite.com — log in at **/login/**. After login each user goes to their own portal automatically.

---

## 7.1 Student

### 1. Create account
**Register** → full name, registration number (unique), e-mail, username, department, semester, password.

### 2. Profile (My Profile)
* Upload a photo (JPG/PNG/WebP, max 2 MB).
* For each skill choose **None / Beginner / Intermediate / Advanced**. Tick ★ on skills you *want* to work on (used for task allocation).
* Pick interest areas (used for project recommendation).
* Describe previous projects and tick the skills you used in them.

### 3. Team (My Team)
* **Create team** → you become the **leader**. Invite 2–3 classmates by registration number, username or e-mail.
* Invited students see the invitation at the top of *My Team* and on the Dashboard → **Accept** or **Reject**. Accepting cancels your other invitations (only one active team).
* The page shows each member's skills and the **Team Skill Analysis** (strongest skills, missing skills, learning resources).
* A supervisor is assigned by the administrator; it shows on the team card.

### 4. Choose a project (Project Ideas)
* Shows the top 3–5 projects with a **match %**, reasons and missing skills. Open *Score breakdown* to see each factor.
* The **leader** can write a note and press **Submit selection request** (needs ≥ 3 members and a supervisor). Only one request can be pending.

### 5. Tasks (My Tasks)
* After approval, the supervisor creates tasks. Your cards show deadline, priority, weight and required skills.
* **Start task** → *In Progress*. Then upload evidence (PDF, Word, PowerPoint, image, ZIP) with a short note → **Submit for review**.
* If the supervisor chooses **Needs revision**, read the feedback in the history and submit again.
* The team board shows all tasks by status.

### 6. Workspace
* **Team chat** (updates every 15 s; Enter sends, Shift+Enter new line).
* **Files**: upload/download team files (only your team and supervisor can open them).
* **Repository**: leader saves the GitHub URL; anyone shares commit links/hashes.
* **Weekly update**: what you did, next steps, blockers — once per week (editable until Sunday).

### 7. Progress
Team and personal progress (from completed task weights), overdue and upcoming tasks, milestones, contribution of each member.

---

## 7.2 Supervisor

Accounts are created by the administrator (an e-mail with a password link is sent).

| Page | What you do |
|---|---|
| **Dashboard** | Totals (teams, students, active/completed projects, pending submissions, requests, overdue tasks) and a progress/risk table |
| **Project Approvals** | See each request with score, reasons and team skills → write feedback → **Approve** or **Reject** |
| **My Teams → open a team** | Tabs: *Overview* (members, skills, analysis) · *Project* · *Tasks* · *Progress* · *Workspace* · *Milestones & meetings* · *Weekly report* |
| Tasks tab | After approval: review the **suggested distribution**, edit and **Create tasks**. Add tasks manually (leave assignee empty to let the system choose). Change assignee, status, deadline, priority or weight; delete tasks |
| **Submissions** | Open evidence, write feedback → **Approve (Completed)** or **Needs revision** |
| Milestones & meetings | Add milestones (tick when done); schedule meetings (team is e-mailed); write meeting notes afterwards |
| Weekly report | Printable report of the last 7 days (progress, contribution per student, updates, risk) → **Print / Save PDF** |

---

## 7.3 Administrator

### Front-end Admin portal (`/admin-portal/`)
* **Dashboard**: system statistics, teams at risk, recent activity, quick links.
* **Manage Teams**: assign a supervisor to each team, change status (forming / active / completed / archived).
* **Manage Users**: add supervisors, list students and supervisors.
* **Reports**: printable system-wide project report (team, supervisor, project, progress, tasks, overdue) and skill distribution across students.

### wp-admin (`/wp-admin/`)
* **FYP Projects** (menu): add/edit projects — description, technologies, difficulty, complexity, domain, ideal team size, **required skills with minimum level**, and the **task plan** (`Title | Skills | weight | days | priority`, one per line).
* **SkillMatch → Skills**: add skills and their learning-resource URL.
* **SkillMatch → Settings**: departments, semesters, interest areas, team size, number of recommendations, upload limit, alert e-mails, **algorithm weights**, demo accounts, *Rebuild Elementor pages*.
* **Users**: change roles (SkillMatch Student / SkillMatch Supervisor), reset passwords.

### Editing the design
Open any page → **Edit with Elementor**. Change headings, colours, buttons, menu items and spacing freely. Keep the Shortcode widgets (`[sm_…]`) — they hold the live data. If a page gets broken, use *SkillMatch → Rebuild Elementor pages*.
