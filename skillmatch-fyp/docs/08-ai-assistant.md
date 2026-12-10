# 08 — AI Assistant (chat in every portal)

Version 1.1 adds an **AI Assistant** page to all three portals. It is the first item in every sidebar,
and when the AI is switched on, users land on it right after logging in.

You can talk to it in **English, Urdu or Roman Urdu**:

| Portal | Example message | What happens |
|---|---|---|
| Student | "Mujhe Python achi aati hai, SQL thori si" | Skills are saved in the profile (Python: Advanced, SQL: Beginner). The **My skills** box on the right updates at once. |
| Student | "Hamare liye best projects kaun se hain?" | Shows the top projects from the weighted algorithm, with score and reasons. |
| Student | "Pehla task start kar do" | The task status becomes In Progress. |
| Supervisor | "Team Nova ka project approve karo" | The request is approved and the students get an email. |
| Supervisor | "Tasks distribute kar do" | The allocation algorithm suggests who should do each task; the tasks are then created. |
| Supervisor | "Agle Monday 11 baje Team Nova ke sath meeting rakh do" | The meeting is saved and the team gets an email. |
| Admin | "Kin teams ka supervisor nahi hai?" / "Team 3 ko Dr. Ayesha do" | Shows the list / assigns the supervisor. |

## How it works (simple version)

```mermaid
sequenceDiagram
    participant U as Student / Supervisor / Admin
    participant WP as WordPress (SkillMatch Core)
    participant C as Claude API (Anthropic)
    U->>WP: types a message (AJAX + nonce)
    WP->>C: conversation + system prompt + list of allowed tools
    C-->>WP: "please run update_my_profile {skills: [...]}"
    WP->>WP: runs the tool as the logged-in user (same code as the portal buttons)
    WP->>C: tool result {"ok":true,"message":"Profile saved."}
    C-->>WP: final reply text
    WP-->>U: reply + ✓ action chips + refreshed side panel
```

1. **The AI never touches the database.** Claude only *asks* for a tool by name. Our PHP code decides whether to run it.
2. **Every tool calls the existing portal code.** For example, `decide_project_request` calls the same
   `sm_do_decide_request()` that the Approve button uses. While the AI runs an action, `sm_back()` hands the
   result message back to the AI instead of redirecting (see `sm_ai_act()` in `includes/ai.php`).
3. **Each role gets its own tool list.** Students do not receive supervisor tools at all. If a student asks for
   one, `sm_ai_run_tool()` refuses it. All the usual permission checks still run inside the tool.
4. **The AI does not invent scores.** The recommendation score and the task allocation still come from the
   weighted algorithms described in `03-algorithms.md`. The AI only explains the reasons those algorithms return.

## Files

| File | What it does |
|---|---|
| `includes/ai.php` | Settings, the **tools** (what the AI can do), system prompt, history, AJAX endpoint and the `[sm_ai_chat]` shortcode |
| `includes/ai-client.php` | The only file that calls the Claude API (the tool loop). It is loaded only when someone sends a message. |
| `vendor/` | Anthropic's official PHP SDK, installed with Composer (`composer install --no-dev`). It is already included in `skillmatch-core.zip`. |
| `assets/skillmatch.js` (part 4) | Chat box: sends a message, shows a typing indicator, inserts the reply and refreshes the side panel |
| table `wp_sm_ai_messages` | Chat history (user_id, role, content, actions, created_at) |

## Tools per role

**Student (17):**
- Profile: `get_my_profile`, `update_my_profile`
- Team: `get_my_team`, `create_team`, `invite_member`, `answer_invitation`, `team_skill_analysis`
- Projects: `recommend_projects`, `request_project`
- Tasks: `my_tasks`, `start_task`, `submit_task`, `team_progress`, `weekly_update`
- Meetings and chat: `request_meeting`, `read_team_chat`, `send_team_message`

**Supervisor (18):**
- Teams: `list_teams`, `team_details`
- Projects: `pending_project_requests`, `decide_project_request`
- Tasks: `suggest_task_distribution`, `create_suggested_tasks`, `create_task`, `update_task`
- Reviews: `pending_submissions`, `review_submission`
- Meetings and milestones: `list_meetings`, `schedule_meeting`, `add_meeting_notes`, `add_milestone`
- Updates and chat: `weekly_updates`, `comment_weekly_update`, `read_team_chat`, `send_team_message`

**Administrator (23):** all supervisor tools for every team, plus `system_overview`, `list_users`,
`update_team_admin` (assign a supervisor or change team status), `add_skill` and `list_projects`.

Files cannot be uploaded through the chat (task evidence, profile photo). The assistant points the user to the
My Tasks or My Profile page for those.

## Setup (once)

1. Go to **console.anthropic.com**, create an account, add credit (about $5–10 is enough for the demo) and create an **API key**.
2. In WordPress, open **wp-admin → SkillMatch → Settings → AI Assistant (Claude)**. Paste the key and press **Save**.
   - Do not send the key in chat, email or WhatsApp, and never put it in the code.
   - The key is saved in the WordPress database and is never shown again. Leave the field empty to keep it.
3. Choose the model:
   - **Claude Opus 5.5** (default): best quality.
   - **Claude Haiku 5.5**: much cheaper, simpler answers.
4. Set **Messages per user per day** (default 40). This keeps the cost under control.

The server needs **PHP 8.1 or newer** (the live Hostinger site runs PHP 8.3).

## Cost (estimate)

| Model | Price per million tokens (input / output) | About per chat message |
|---|---|---|
| Claude Opus 5.5 | $4 / $20 | about $0.01–0.03 (Rs 3–8) |
| Claude Haiku 5.5 | $0.10 / $0.50 | a fraction of a rupee |

Things that keep the cost down:
- **Prompt caching:** the fixed part of the prompt and the tool list are cached by the API, so repeat messages cost less.
- **Short history:** only the last 16 messages are sent.
- **Low effort:** `effort: low` keeps chat replies short and fast.
- **Daily limit** per user, set on the Settings page.

## Reliability

- **Fixed actions:** the AI can only use the tools listed above, and every tool returns `ok` / `message`.
  The system prompt tells the AI never to claim an action worked unless the tool returned `ok`.
  The chat shows a green ✓ or red ✕ chip for every action, so the user can see what really happened.
- **Fallbacks:** with Opus 5.5, the request includes Anthropic's server-side `fallbacks` option. If a safety filter
  refuses a request, the API retries it on a fallback model automatically.
  If the reply is still a refusal, the user sees "Sorry, I cannot help with that request."
- **Clear errors:** a wrong key, no credit or a busy service each show a clear message.
  Nothing is saved when an error happens, so the user can simply try again.

## Testing done

| # | Test | Result |
|---|---|---|
| A01 | Student says skills in Roman Urdu → `update_my_profile` → panel shows new skills | Pass |
| A02 | Skill not in catalogue (e.g. "Rust") → not saved, reported back | Pass |
| A03 | Student asks for a supervisor tool (`decide_project_request`) | Refused: "not available for your role" |
| A04 | Student reads another team's chat (`team_id` 999) | Refused |
| A05 | Supervisor of another team opens / schedules for team 1 | Refused |
| A06 | Full flow through tools: request → approve → suggest distribution → create tasks → start → submit → review → progress 29% | Pass |
| A07 | `create_suggested_tasks` twice | Second call refused (no duplicate tasks) |
| A08 | `update_task` with only priority keeps the deadline | Pass |
| A09 | Refusal stop reason → polite message | Pass |
| A10 | Wrong API key / no key | Clear error, nothing saved |
| A11 | Daily limit reached | "You reached today's AI message limit" |
| A12 | AJAX with a wrong nonce | 403 |
| A13 | Reply formatting escapes HTML (`<script>` shown as text) | Pass |
| A14 | Live site: 3 AI pages return 200, sidebar shows "AI Assistant" first, no HTML widget, no overflow at 1440 px and 390 px, no JS errors | Pass |

These tests used a **mock Claude server** (a small PHP script that answers like the API). The tests checked that
the request format is correct: tools, system prompt caching, effort, fallbacks, and the tool-result round trip.

**Not tested yet:** real answers from Claude. That needs your API key. After you add the key, try the example
messages from the table at the top of this page.

## Viva questions

- **Is this a trained ML model?**
  No. We use Anthropic's Claude through its API as a *language interface*. The project's own logic (the weighted
  recommendation, task allocation and progress) stays the same and transparent; Claude turns sentences into tool calls.
- **Can the AI break permissions?**
  No. It can only request the tools of the user's role, and each tool runs the same server-side checks as the portal forms.
- **What if the AI understands wrongly?**
  The user sees ✓ or ✕ for every action. The side panel shows the new data, and everything can be fixed on the normal portal pages.
- **Where is the API key?**
  In the WordPress options table, entered by the admin on the Settings page. It is never in the code or in the browser.
