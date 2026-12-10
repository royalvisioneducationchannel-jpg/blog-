# 3. Algorithms (explained step by step)

SkillMatch uses **rule-based weighted scoring**. It is **not** a trained AI or machine-learning model: there is no training data, and every number on screen can be recalculated by hand from the formulas below. Code: `includes/recommend.php`, `includes/tasks.php`, `includes/progress.php`.

Skill levels are numbers: **Beginner = 1, Intermediate = 2, Advanced = 3** (0 = not known).

---

## 3.1 Team skill map (input for everything)

For each skill, the team's level is the **best level of any member** (`sm_team_skill_map()`).
Example – Team Nova (demo):

| Member | Skills |
|---|---|
| Ali Raza | Python 3, Django 3, Machine Learning 2 |
| Sara Khan | UI/UX Design 3, React 2, JavaScript 2 |
| Ahmed Butt | SQL / Databases 3, PHP 2, Python 1 |
| Hina Malik | Testing & QA 3, Technical Writing 3, JavaScript 1 |

Team map → Python 3 (Ali), Django 3, UI/UX 3, SQL 3, Testing 3, Technical Writing 3, ML 2, React 2, JavaScript 2, PHP 2.

**Team Skill Analysis** shows this map, the strongest skills (level 3), and the **Skill Gap Analyzer**: required skills the team does not have (or has below the required level), each with a learning-resource link. Before a project is chosen, the gap is measured against the 8 skills most demanded by the project catalogue.

---

## 3.2 Project Recommendation Algorithm

Each project in the catalogue has **required skills with a minimum level** (set by the admin), a domain (e.g. "Artificial Intelligence") and an ideal team size.

For one project and one team, five factors are computed, each between 0 and 1:

| # | Factor | Formula | Default weight |
|---|---|---|---|
| 1 | Required skill coverage | skills the team has ÷ required skills | **50** |
| 2 | Skill proficiency | average over required skills of `min(1, team level ÷ required level)` | **20** |
| 3 | Student interest | members whose interests include the project's domain ÷ team size | **15** |
| 4 | Team size suitability | 1 if team size = ideal size, 0.75 if off by one, 0.5 otherwise | **10** |
| 5 | Previous experience | required skills found in members' previous-project skills ÷ required skills | **5** |

```
score = (50·F1 + 20·F2 + 15·F3 + 10·F4 + 5·F5) ÷ (sum of weights) × 100
```

The admin can change the weights in **SkillMatch → Settings**; they are always normalised by their sum, so the score stays 0–100.

Then:

1. Projects already **approved for another team** are skipped (every team gets a unique project).
2. Projects are sorted by score (highest first) and the top **3–5** (setting) are shown.
3. Each card shows the score, difficulty, complexity, technologies, required skills coloured as *have / weak / missing*, plain-language **reasons**, the **missing skills**, and a "Score breakdown" with each factor.

### Worked example – "Resume Analysis and Job Recommendation System" × Team Nova

Required: Python 3, Django 2, NLP 1, UI/UX 2, SQL 2, Testing & QA 1 (6 skills). Domain: Artificial Intelligence. Ideal size 4.

| Factor | Calculation | Value |
|---|---|---|
| F1 coverage | has 5 of 6 (NLP missing) | 5/6 = 0.833 |
| F2 proficiency | Python 3/3=1, Django 3/2→1, NLP 0, UI/UX 1, SQL 1, Testing 1 → 5/6 | 0.833 |
| F3 interest | Ali, Ahmed, Hina list "Artificial Intelligence" → 3/4 | 0.75 |
| F4 size | 4 members, ideal 4 | 1 |
| F5 experience | previous-project skills Python, UI/UX, SQL, Testing → 4/6 | 0.667 |

```
score = (50×0.833 + 20×0.833 + 15×0.75 + 10×1 + 5×0.667) ÷ 100 × 100
      = 41.67 + 16.67 + 11.25 + 10 + 3.33 = 82.9 → 83 %
```

This is exactly the 83 % shown on the live site, with the reason list "Your team covers 5 of 6 required skills… Missing skills: NLP".

---

## 3.3 Task Allocation Algorithm

Runs after the supervisor **approves** the project. The admin writes a **task plan** for each project, one line per task:

```
Title | Skill, Skill | weight (1-5) | days from start | priority
Python backend and resume analysis | Python, Django, NLP | 5 | 35 | high
```

(If a project has no plan, one task per required skill is created.)

### Member score for one task

```
skill    = average over the task's skills of (member level ÷ 3)
workload = 1 − (member's open task weight ÷ (largest open weight in team + 1))
interest = task skills the member starred "want to work on" ÷ task skills

fit = 60·skill + 25·workload + 15·interest      (0–100)
```

* **Skill (60 %)** – proficiency matters most.
* **Workload (25 %)** – members with fewer open task points are preferred, so work is spread.
* **Interest (15 %)** – a member who wants to work on that skill gets a bonus.

### Distribution steps

1. Sort tasks from **heaviest to lightest** (important tasks are placed first).
2. For each task, give it to the member with the highest fit, then **add the task's weight to that member's workload** before the next task.
3. **Fair-share pass:** if a member still has no task, the task they fit best is moved to them from a member who has two or more. The reason "fair share" is shown.
4. The supervisor sees the suggestion as an editable table (title, assignee, weight, deadline, priority), can untick tasks, change anything, and press **Create tasks**. Tasks can later be re-assigned, edited, deleted or created manually. If the assignee is left empty when creating a task by hand, the algorithm chooses.

### Worked example (all workloads 0)

Task "Python backend and resume analysis" – skills Python, Django, NLP:

| Member | skill | workload | interest | fit |
|---|---|---|---|---|
| Ali | (1 + 1 + 0)/3 = 0.667 → 40 | 1 → 25 | Python starred: 1/3 → 5 | **70** |
| Ahmed | (0.333 + 0 + 0)/3 = 0.111 → 6.7 | 25 | 0 | 32 |
| Sara | 0 | 25 | 0 | 25 |
| Hina | 0 | 25 | 0 | 25 |

→ Ali. His workload becomes 5. Next task "Job matching algorithm" (Python, NLP) with Ali = 5, Sara = 4 points: Ali 42, Ahmed 35, Hina 25, Sara 8 → still Ali (he is the only strong Python developer), but the gap has shrunk from 38 to 7 points because of his workload.

Full suggestion produced by the system for this project:

| Task | Assigned to | Reason shown |
|---|---|---|
| Python backend and resume analysis (5) | Ali Raza | Python Advanced, Django Advanced, interested |
| User interface and dashboard design (4) | Sara Khan | UI/UX Design Advanced, React Intermediate, interested |
| Job matching algorithm (4) | Ali Raza | Python Advanced, 5 open task points |
| Database design and management (3) | Ahmed Butt | SQL / Databases Advanced, interested |
| Testing and quality assurance (3) | Hina Malik | Testing & QA Advanced, interested |
| Documentation and user manual (2) | Hina Malik | Technical Writing Advanced |

This matches the example in the project proposal (A backend, B UI, C database, D testing/documentation).

---

## 3.4 Progress calculation

Progress is never typed in by users.

```
team progress = Σ weight of Completed tasks ÷ Σ weight of all tasks × 100
student progress = same formula using only that student's tasks
```

A task counts as **Completed only after the supervisor approves a submission**. Example: tasks of weight 5, 4, 4, 3, 3, 2 (total 21); when the weight-3 testing task is approved, progress = 3 ÷ 21 = 14 %. With equal weights, 6 of 10 done = 60 %.

Also shown: completed / pending / submitted / overdue counts, upcoming deadlines (next 7 days), milestones done.

---

## 3.5 Project Risk Indicator

Points are added for each team (`sm_team_risk()`):

| Signal | Points |
|---|---|
| Each overdue task | +2 |
| Each member with no weekly update in the last 8 days (after project approval) | +1 |
| Each "Needs revision" decision in the last 30 days | +1 |

**0–1 Low · 2–4 Medium · 5+ High.** The supervisor and admin dashboards list teams by risk.

---

## 3.6 Individual Contribution Report

For each member: tasks assigned, tasks completed, overdue, personal progress %, average difficulty (weight) of completed tasks, **share of the team's completed weight**, evidence files, total files shared, chat messages and weekly updates. This lets the supervisor judge each student separately.

---

## 3.7 Limitations (to mention honestly in the viva)

* Skill levels are **self-reported**; the supervisor can see them but the system does not test them.
* Matching uses exact skills; it does not know that "React" is related to "JavaScript".
* Weights are expert-chosen, not learned from data. A future version could tune them from past project outcomes.
