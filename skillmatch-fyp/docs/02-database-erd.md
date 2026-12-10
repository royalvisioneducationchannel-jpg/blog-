# 2. Database Design & ERD

SkillMatch uses **three kinds of storage**, each where WordPress normally keeps that kind of data:

| Data | Where | Why |
|---|---|---|
| Users, login, roles | `wp_users`, `wp_usermeta` (standard WordPress) | Secure password hashing, sessions, password reset for free |
| Student profile (reg. no, department, semester, skills, interests, experience, avatar) | `wp_usermeta` keys `sm_*` | One value per student, no joins needed |
| Project catalogue | Custom post type **`sm_project`** + post meta `_sm_*` | Admin edits ideas in the normal WordPress editor |
| Skills catalogue | Custom taxonomy **`sm_skill`** + term meta `sm_resource` | Built-in add/edit/delete screens |
| Teams, members, tasks, submissions, files, chat, meetings… | **11 custom tables** `wp_sm_*` | Relational data with many rows and joins |

## Custom tables

| Table | Purpose | Key columns |
|---|---|---|
| `sm_teams` | One row per team | `leader_id`, `supervisor_id`, `project_id`, `status` (forming/active/completed/archived), `project_status` (none/requested/approved), `repo_url` |
| `sm_team_members` | Who is in which team | `team_id`, `user_id`, `role` (leader/member), `status` (invited/active/rejected), **UNIQUE(team_id,user_id)** |
| `sm_project_requests` | Team → supervisor selection requests | `team_id`, `project_id`, `score`, `note`, `status` (pending/approved/rejected), `feedback`, `reviewed_by` |
| `sm_tasks` | Work items | `team_id`, `assigned_to`, `required_skills` (skill ids), `start_date`, `due_date`, `priority`, `weight` (1–5), `status` (todo/in_progress/submitted/revision/completed), `suggested` |
| `sm_submissions` | Every submission of a task (history) | `task_id`, `user_id`, `note`, `file_id`, `status`, `feedback`, `reviewed_by` |
| `sm_files` | Uploaded files (team files + evidence) | `team_id`, `user_id`, `task_id`, `file_name`, `stored_name` (random), `mime`, `size` |
| `sm_messages` | Team chat + commit references | `team_id`, `user_id`, `type` (text/commit), `message` |
| `sm_milestones` | Supervisor milestones | `team_id`, `title`, `due_date`, `status` (open/done) |
| `sm_meetings` | Review meetings + notes | `team_id`, `supervisor_id`, `meeting_at`, `agenda`, `notes` |
| `sm_weekly_updates` | One update per student per week | `team_id`, `user_id`, `week_start`, `done`, `next_steps`, `blockers`, `supervisor_comment`, **UNIQUE(team_id,user_id,week_start)** |
| `sm_activity` | Activity log (shown on dashboards) | `team_id`, `user_id`, `action`, `message` |

Every table has `id` (primary key, auto increment) and `created_at`. Foreign keys are enforced in PHP (WordPress tables do not use InnoDB FK constraints), and every query uses `$wpdb->prepare()`.

### Business rules enforced in code

* A student can be an **active member of only one** non-archived team (`sm_user_team_id()` is checked before create/accept).
* Team size: min 3, max 4 (settings). Pending invites count towards the maximum.
* Only one **pending** project request per team; a project approved for one team is hidden from others and other teams' pending requests for it are rejected automatically.
* Progress is never stored – it is calculated from `sm_tasks.weight` and `status`.

## Entity Relationship Diagram

```mermaid
erDiagram
    WP_USERS ||--o{ WP_USERMETA : "profile & skills (sm_*)"
    WP_USERS ||--o{ SM_TEAM_MEMBERS : "is member"
    SM_TEAMS ||--|{ SM_TEAM_MEMBERS : has
    WP_USERS ||--o{ SM_TEAMS : "leads (leader_id)"
    WP_USERS ||--o{ SM_TEAMS : "supervises (supervisor_id)"
    SM_PROJECT ||--o{ SM_TEAMS : "selected by (project_id)"
    SM_PROJECT }o--o{ SM_SKILL : "requires (level)"
    WP_USERS }o--o{ SM_SKILL : "has skill (level)"
    SM_TEAMS ||--o{ SM_PROJECT_REQUESTS : sends
    SM_PROJECT ||--o{ SM_PROJECT_REQUESTS : "is requested"
    SM_TEAMS ||--o{ SM_TASKS : has
    WP_USERS ||--o{ SM_TASKS : "assigned_to"
    SM_TASKS ||--o{ SM_SUBMISSIONS : receives
    WP_USERS ||--o{ SM_SUBMISSIONS : submits
    SM_SUBMISSIONS |o--o| SM_FILES : "evidence (file_id)"
    SM_TEAMS ||--o{ SM_FILES : stores
    SM_TEAMS ||--o{ SM_MESSAGES : "chat"
    WP_USERS ||--o{ SM_MESSAGES : writes
    SM_TEAMS ||--o{ SM_MILESTONES : has
    SM_TEAMS ||--o{ SM_MEETINGS : has
    SM_TEAMS ||--o{ SM_WEEKLY_UPDATES : has
    WP_USERS ||--o{ SM_WEEKLY_UPDATES : writes
    SM_TEAMS ||--o{ SM_ACTIVITY : logs

    WP_USERS {
        bigint ID PK
        string user_login
        string user_email
        string role "sm_student / sm_supervisor / administrator"
    }
    SM_PROJECT {
        bigint ID PK "custom post type sm_project"
        string title
        text description
        string _sm_technologies
        string _sm_difficulty
        string _sm_complexity
        string _sm_domain
        int _sm_team_size
        json _sm_requirements "skill_id => min level"
        text _sm_task_plan
    }
    SM_SKILL {
        bigint term_id PK "taxonomy sm_skill"
        string name
        string sm_resource "learning URL"
    }
    SM_TEAMS {
        bigint id PK
        string name
        bigint leader_id FK
        bigint supervisor_id FK
        bigint project_id FK
        string status
        string project_status
        string repo_url
    }
    SM_TEAM_MEMBERS {
        bigint id PK
        bigint team_id FK
        bigint user_id FK
        string role
        string status
        bigint invited_by FK
    }
    SM_PROJECT_REQUESTS {
        bigint id PK
        bigint team_id FK
        bigint project_id FK
        int score
        string status
        text feedback
        bigint reviewed_by FK
    }
    SM_TASKS {
        bigint id PK
        bigint team_id FK
        bigint assigned_to FK
        string title
        string required_skills
        date start_date
        date due_date
        string priority
        int weight
        string status
    }
    SM_SUBMISSIONS {
        bigint id PK
        bigint task_id FK
        bigint user_id FK
        bigint file_id FK
        text note
        string status
        text feedback
    }
    SM_FILES {
        bigint id PK
        bigint team_id FK
        bigint user_id FK
        bigint task_id FK
        string file_name
        string stored_name
        string mime
    }
    SM_MESSAGES {
        bigint id PK
        bigint team_id FK
        bigint user_id FK
        string type
        text message
    }
    SM_MILESTONES {
        bigint id PK
        bigint team_id FK
        string title
        date due_date
        string status
    }
    SM_MEETINGS {
        bigint id PK
        bigint team_id FK
        bigint supervisor_id FK
        datetime meeting_at
        text notes
    }
    SM_WEEKLY_UPDATES {
        bigint id PK
        bigint team_id FK
        bigint user_id FK
        date week_start
        text done
        text supervisor_comment
    }
    SM_ACTIVITY {
        bigint id PK
        bigint team_id FK
        bigint user_id FK
        string action
        string message
    }
```

## Student profile keys (`wp_usermeta`)

| Meta key | Example |
|---|---|
| `sm_reg_no` | `FA21-BCS-011` (unique) |
| `sm_department`, `sm_semester` | `Computer Science`, `8th` |
| `sm_skills` | `{ 3: 3, 5: 2 }` → skill id ⇒ level (1 Beginner, 2 Intermediate, 3 Advanced) |
| `sm_skill_interest` | skill ids the student wants to work on (★ in profile) |
| `sm_interests` | interest areas, e.g. `["Artificial Intelligence","Web Development"]` |
| `sm_experience`, `sm_experience_skills` | text + skill ids used in previous projects |
| `sm_avatar_id` | media attachment id of the profile picture |
