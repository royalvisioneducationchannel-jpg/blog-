# 4. System Diagrams

All diagrams are Mermaid source. GitHub renders them; for the report paste each block into https://mermaid.live → *Actions → PNG/SVG*.

---

## 4.1 System Architecture

```mermaid
flowchart TB
    subgraph Client["Browser (desktop / tablet / mobile)"]
        UI["Pages designed in Elementor<br/>(containers, headings, buttons, icon lists)"]
        JS["skillmatch.js<br/>chat polling · confirm dialogs · active menu"]
    end

    subgraph Server["Hostinger web server (PHP 8 + LiteSpeed)"]
        WP["WordPress core<br/>users · roles · sessions · nonces · wp_mail · WP-Cron"]
        EL["Elementor<br/>renders page layouts"]
        subgraph Plugin["SkillMatch Core plugin"]
            SC["Shortcodes<br/>(dynamic components)"]
            ACT["Form handler<br/>sm_dispatch_form + nonce check"]
            ALG["Algorithms<br/>recommendation · task allocation · progress · risk"]
            SEC["Access control<br/>portal guard · team permission checks"]
            FILES["Private file storage<br/>+ download gate"]
        end
    end

    DB[("MySQL<br/>wp_users / wp_usermeta<br/>sm_project posts + sm_skill terms<br/>11 wp_sm_* tables")]
    FS[("uploads/skillmatch-private/<br/>.htaccess: deny all")]

    UI -- "HTTPS GET page" --> EL
    EL -- "[sm_*] shortcode widget" --> SC
    UI -- "POST form (sm_action + nonce)" --> ACT
    JS -- "AJAX sm_chat (nonce)" --> SC
    SC --> ALG
    ACT --> SEC
    SC --> SEC
    SEC --> DB
    ALG --> DB
    FILES --> FS
    WP --> DB
```

**Layers:** Presentation (Elementor + CSS) → Application (SkillMatch Core PHP) → Data (MySQL + private files). Elementor only arranges the page; all business logic is in the plugin, so designers can change the look without touching code.

---

## 4.2 Use Case Diagram

```mermaid
flowchart LR
    S(["👤 Student"])
    L(["👤 Team leader<br/>(a student)"])
    SV(["👤 Supervisor"])
    A(["👤 Administrator"])
    CR(["⏰ WP-Cron"])

    subgraph SkillMatch
        UC1([Register / Log in])
        UC2([Manage profile & skills])
        UC3([Create team])
        UC4([Invite member])
        UC5([Accept / reject invitation])
        UC6([View team skill analysis])
        UC7([View recommended projects])
        UC8([Submit project selection request])
        UC9([Start task / submit evidence])
        UC10([Team chat & file sharing])
        UC11([Weekly progress update])
        UC12([View progress & contribution])
        UC13([Approve / reject project])
        UC14([Review & edit suggested tasks])
        UC15([Create / reassign tasks])
        UC16([Review submission & feedback])
        UC17([Milestones & meetings])
        UC18([Weekly report])
        UC19([Manage users & supervisors])
        UC20([Manage skills & project catalogue])
        UC21([Assign supervisor to team])
        UC22([System reports & settings])
        UC23([Send deadline alerts])
    end

    S --- UC1 & UC2 & UC3 & UC5 & UC6 & UC7 & UC9 & UC10 & UC11 & UC12
    L --- UC4 & UC8
    SV --- UC1 & UC6 & UC7 & UC10 & UC12 & UC13 & UC14 & UC15 & UC16 & UC17 & UC18
    A --- UC1 & UC19 & UC20 & UC21 & UC22 & UC13 & UC15
    CR --- UC23
```

*Team leader* is a student who created the team; it inherits all student use cases. The administrator can also act as a supervisor on any team.

---

## 4.3 Data Flow Diagram – Level 0 (Context)

```mermaid
flowchart LR
    ST["Student"] -- "profile, skills, team actions,<br/>submissions, files, messages" --> P0(("0<br/>SkillMatch<br/>System"))
    P0 -- "skill analysis, recommendations,<br/>tasks, feedback, progress, alerts" --> ST
    SV["Supervisor"] -- "approvals, tasks, reviews,<br/>milestones, meetings" --> P0
    P0 -- "team status, submissions,<br/>contribution & weekly reports" --> SV
    AD["Administrator"] -- "users, skills, projects,<br/>settings, supervisor assignment" --> P0
    P0 -- "system reports" --> AD
    P0 -- "e-mails" --> MAIL["Mail server"]
```

## 4.4 Data Flow Diagram – Level 1

```mermaid
flowchart TB
    ST["Student"]; SV["Supervisor"]; AD["Administrator"]

    P1(("1.0<br/>Authentication<br/>& Profiles"))
    P2(("2.0<br/>Team<br/>Management"))
    P3(("3.0<br/>Skill Analysis &<br/>Recommendation"))
    P4(("4.0<br/>Approval & Task<br/>Allocation"))
    P5(("5.0<br/>Progress &<br/>Submissions"))
    P6(("6.0<br/>Collaboration"))
    P7(("7.0<br/>Administration<br/>& Reports"))

    D1[("D1 Users & profiles<br/>wp_users / usermeta")]
    D2[("D2 Teams & members")]
    D3[("D3 Projects & skills catalogue")]
    D4[("D4 Requests")]
    D5[("D5 Tasks & submissions")]
    D6[("D6 Messages, files,<br/>weekly updates")]
    D7[("D7 Milestones & meetings")]

    ST -- "registration, skills" --> P1 --> D1
    ST -- "create / invite / accept" --> P2 --> D2
    D1 --> P3
    D2 --> P3
    D3 --> P3
    P3 -- "ranked projects + reasons" --> ST
    ST -- "selection request" --> P4 --> D4
    SV -- "approve / reject, edit tasks" --> P4
    D3 -- "task plan" --> P4
    P4 -- "tasks" --> D5
    ST -- "start, submit evidence" --> P5
    SV -- "approve / needs revision" --> P5
    P5 <--> D5
    P5 -- "progress %, risk" --> SV
    ST -- "messages, files, weekly update" --> P6 <--> D6
    SV -- "milestones, meetings, comments" --> P6
    P6 <--> D7
    AD -- "users, skills, projects, settings" --> P7
    P7 --> D1
    P7 --> D3
    P7 -- "assign supervisor" --> D2
    D5 --> P7
    P7 -- "reports" --> AD
```

---

## 4.5 Activity Diagram – Team formation & project selection (Student)

```mermaid
flowchart TD
    A([Start]) --> B[Register account]
    B --> C[Fill profile: skills, levels, interests, experience]
    C --> D{Already in a team?}
    D -- No --> E{Has invitation?}
    E -- Yes --> F{Accept?}
    F -- Yes --> G[Join team · other invites cancelled]
    F -- No --> H[Reject]
    H --> E
    E -- No --> I[Create team = leader]
    I --> J[Invite students by reg. no / username / e-mail]
    J --> K{Team has 3–4 active members?}
    K -- No --> J
    D -- Yes --> K
    G --> K
    K -- Yes --> L[View Team Skill Analysis]
    L --> M[View top 3–5 recommended projects]
    M --> N{Is team leader and supervisor assigned?}
    N -- No --> O[Wait / ask admin to assign supervisor]
    N -- Yes --> P[Submit selection request with note]
    P --> Q{Supervisor decision}
    Q -- Rejected --> M
    Q -- Approved --> R([Project approved → tasks])
```

## 4.6 Activity Diagram – Approval & task allocation (Supervisor)

```mermaid
flowchart TD
    A([Request received]) --> B[Open Project Approvals]
    B --> C[See score, reasons, missing skills, team skills]
    C --> D{Decision}
    D -- Reject --> E[Write feedback] --> F([Team notified by e-mail])
    D -- Approve --> G[Project locked for this team<br/>other pending requests for it rejected]
    G --> H[System suggests task per member<br/>skill 60 · workload 25 · interest 15]
    H --> I{Suggestion OK?}
    I -- Edit --> J[Change assignee / weight / deadline / priority or untick]
    J --> I
    I -- Yes --> K[Create tasks]
    K --> L[Add milestones & schedule meetings]
    L --> M([Students notified])
```

## 4.7 Activity Diagram – Task life cycle

```mermaid
flowchart TD
    A([Task created: To Do]) --> B[Student presses Start → In Progress]
    B --> C[Student uploads evidence + note → Submitted]
    C --> D{Supervisor review}
    D -- Needs revision --> E[Feedback saved in history → Needs Revision]
    E --> C
    D -- Approve --> F[Completed]
    F --> G[Team progress = completed weight ÷ total weight]
    G --> H{All tasks completed?}
    H -- No --> I([Next task])
    H -- Yes --> J([Admin marks project Completed])
    B -. "deadline passed" .-> K[Overdue alert + risk points]
```

## 4.8 Sequence – How a protected form is processed

```mermaid
sequenceDiagram
    actor U as User
    participant B as Browser
    participant WP as WordPress
    participant P as SkillMatch Core
    participant DB as MySQL
    U->>B: clicks "Submit for review"
    B->>WP: POST sm_action=submit_task + sm_nonce + file
    WP->>P: template_redirect → sm_dispatch_form()
    P->>P: logged in? nonce valid for this user + action?
    P->>P: sm_do_submit_task(): is this my task? status allowed?
    P->>P: file type (real MIME) + size check, random file name
    P->>DB: INSERT file, submission · UPDATE task status (prepared SQL)
    P-->>B: redirect back + flash message "Submitted for supervisor review"
```
