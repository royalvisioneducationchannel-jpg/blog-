# Tech Stack and Architecture for a Student-Built Tourism Email Marketing Software (Pakistan, 2025-2026)

Research note scope: practical, low-code build options for 1-3 final-year students (3-6 months, modest skills, free or near-free), the modules to build, a schema outline, and which third-party APIs to use with free-tier limits. Research date: December 2026.

Method note: several official pricing hosts (developers.facebook.com, aws.amazon.com, mailgun.com, propakistani.pk) could not be fetched from this research session's network, so those figures come from search-result snippets of official pages or from third-party roundups, and are flagged as such. Items marked "[background knowledge, not verified this session]" are well-established facts that the report writer should treat as lower-confidence or re-check before publishing.

## 1. Option comparison: which build route gives the best examiner impression vs. effort, and what counts as "enough custom code"?

### Takeaway
The best balance for a Pakistani final-year project is **Laravel + MySQL + Filament (free, open source)** as the primary recommendation, with **Django + Django admin** as an equally good alternative for Python-leaning teams. The WordPress-plugin route and pure no-code (Bubble/n8n/Zapier/Make/Airtable) are the least code but carry the highest risk of an examiner saying "you just configured someone else's product"; they work best as a demo add-on (e.g., n8n for one automation) rather than as the core.

### Cited Findings
- Filament v4 beta was presented at Laravel Live UK on June 10, 2025; v4 went stable around August 2025; Filament v5 followed on January 16, 2026, mainly adding Livewire v4 support with no new features vs v4 — [Laravel News: Filament v4 beta](https://laravel-news.com/all-about-the-filament-v4-beta-release); [Laravel News: Filament v4 is stable](https://laravel-news.com/filament-v4-is-stable); [DEV: Filament v5 released](https://dev.to/hafiz619/filament-v5-released-whats-new-what-changed-and-should-you-upgrade-2h8l)
- Filament is free and open source; Laravel Nova is paid (a third-party blog cites roughly $99 one-time per project for solo devs, with a licence needed per project — not confirmed against Laravel's own pricing page) — [DEV: Laravel Nova vs Filament](https://dev.to/varzoeaa/laravel-nova-vs-filament-the-best-admin-panels-5f9a)
- Comparison opinion: Nova suits teams wanting a polished ready-made admin; Filament suits those wanting a budget-friendly open-source option with flexibility — [DEV: Laravel Nova vs Filament](https://dev.to/varzoeaa/laravel-nova-vs-filament-the-best-admin-panels-5f9a)
- Reference architecture from the open-source tool Listmonk: a single Go binary + PostgreSQL only (no Redis, no separate worker/queue), layered into HTTP server, business-logic core (CRUD for subscribers, lists, templates), and an asynchronous campaign "manager" that processes campaigns and tracks status in the campaigns table — [DeepWiki: knadh/listmonk](https://deepwiki.com/knadh/listmonk); [listmonk.app](https://www.listmonk.app)

### Inferences
**Recommended options (ranked):**

**Option A (recommended) — Laravel 11/12 + MySQL + Filament v4/v5 + Laravel Queues (database driver) + Laravel Scheduler**
- Why: Filament auto-generates CRUD screens, tables, filters, forms, dashboards widgets and role-based panels from Eloquent models, so ~60-70% of "admin" screens come almost for free; Laravel has a built-in Mail system with drivers for SMTP, Mailgun, Postmark, SES, Resend [background knowledge, not verified this session]. MySQL/XAMPP is what most Pakistani CS programs already teach; cheap PHP shared hosting is easy to find locally.
- Custom code students must write (this is what makes it "theirs"): campaign send engine (queue job that personalizes merge tags and batches sends respecting the provider's daily cap), tracking pixel + click-redirect endpoints and/or webhook receiver, segment rule builder (e.g., "visited Northern Areas AND budget > 100k PKR"), automation triggers (booking created -> wait 3 days -> send review request), AI copy generator service, recommendation logic, public booking/sign-up page with double opt-in, analytics queries.
- Risk: Filament has a learning curve on top of Laravel; v4->v5 version mismatch in tutorials.

**Option B — Django + Django admin (+ Celery or simple cron/management commands) + PostgreSQL/SQLite**
- Why: Django admin gives free CRUD/auth/permissions; Python makes AI/recommendation parts (pandas, scikit-learn, LLM SDKs) natural; good fit if the team plans to emphasise the "AI/data" angle in the viva.
- Effort: similar to Option A. Celery+Redis adds ops complexity; a simpler path is `django-q2`/APScheduler or a cron'd management command [background knowledge, not verified this session].

**Option C (lowest code, highest "configuration" risk) — WordPress + WooCommerce (bookings) + FluentCRM/MailPoet/Mailster + a small custom plugin**
- Workable only if students write a genuine custom plugin (e.g., the AI subject-line generator, destination recommender, WhatsApp notifier, custom analytics page). Otherwise examiners may judge it as "installed plugins".
- No pricing/feature verification of FluentCRM/MailPoet/Mailster/WooCommerce Bookings was done in this session (see Gaps).

**Option D — No-code (Bubble, Airtable, Zapier, Make, n8n)**
- Best used as a component, not the whole project: e.g., n8n (self-hostable) to orchestrate one "abandoned enquiry" workflow and show a workflow diagram. As the whole project it typically fails the "enough custom code" bar of most university SRS/viva processes and free tiers are restrictive [inference; free-tier limits of these tools not verified this session].

**What counts as "enough custom code" (inference, based on typical FYP expectations):** examiners usually want (1) an original ER diagram/schema the team designed, (2) business logic they wrote (send engine, segmentation, automation rules, tracking, analytics aggregation, AI/recommendation module), (3) integration code with at least one external API, (4) testing evidence. Generated admin CRUD screens are acceptable scaffolding as long as the team can explain and extend them. A good rule of thumb: let the framework do auth/CRUD, and make sure 4-6 modules contain logic the team can demo and explain line-by-line.

### Gaps
- No primary source found on Pakistani university (HEC/FYP) rubrics defining minimum custom code; the "enough code" guidance above is inference.
- Laravel Nova's current official price was not verified (third-party figure only). Voyager's maintenance status not checked.
- Free-tier limits for Bubble, Zapier, Make, Airtable, n8n Cloud and pricing of FluentCRM/MailPoet/Mailster/WooCommerce Bookings were not researched within the tool-call budget.

## 2. Email sending APIs (free tiers 2025-2026), tracking via webhooks, and deliverability basics

### Takeaway
For a student demo, **Brevo (300 emails/day free, REST API + SMTP + webhooks)** is the most generous permanent free tier, followed by **Mailjet (6,000/month, 200/day)** and **Resend (3,000/month, 100/day, best developer experience)**. **SendGrid no longer has a permanent free plan** (60-day trial since 2025), **Postmark's free tier is only 100 emails/month** (testing), and **Amazon SES has no ongoing free plan for new accounts** (credits-based, sandbox until approved). For local development, use a fake SMTP inbox (Mailtrap/Mailpit) so test sends don't burn quota.

### Cited Findings
**Free tiers (verify live before publishing):**
- **Brevo**: Free plan includes 300 email sends per day, resetting daily with no rollover; free plan stores up to 100,000 contacts; free-plan emails carry a "Sent with Brevo" sticker; REST API, SMTP relay, webhooks and SDKs are offered — [Brevo Help: Free plan limits](https://help.brevo.com/hc/en-us/articles/208580669); [Brevo Email API page](https://www.brevo.com/features/email-api/); [Brevo pricing plans help](https://help.brevo.com/hc/en-us/articles/208589409)
- A third-party review reports Brevo trimmed the free plan in October 2025 (e.g., removing the landing-page builder) — not verified against Brevo — [DEV: Brevo pricing 2026](https://dev.to/techsifted/brevo-pricing-2026-every-plan-explained-with-the-hidden-costs-4oe3)
- **SendGrid**: Twilio retired SendGrid's Free Email API and Free Marketing Campaigns plans starting May 2025 (changelog dated May 27/28, 2025); existing free accounts got 60 days; since March 25, 2025 new accounts get a 60-day timed trial after which sending stops unless upgraded — [Twilio changelog](https://www.twilio.com/en-us/changelog/changes-coming-to-sendgrid-s-free-plans); [SendGrid support: Trial Account Plan](https://support.sendgrid.com/hc/en-us/articles/35270136965403). Note: SendGrid's own pricing page still shows a "Free $0/mo" column, which conflicts with the retirement notices — [SendGrid pricing](https://sendgrid.com/pricing/)
- **Resend**: free accounts have a daily quota of 100 emails and a monthly quota of 3,000; quota counts sent and received emails; paid plans have no daily limit — [Resend docs: account quotas and limits](https://resend.com/docs/knowledge-base/account-quotas-and-limits); [Resend pricing docs](https://resend.com/docs/knowledge-base/what-is-resend-pricing). Third-party sources list Pro at ~$20/month for 50,000 emails (unverified) — [Activepieces: Resend pricing 2026](https://www.activepieces.com/blog/resend-pricing-2026-free-tier-plans-and-limits)
- **Mailjet**: Free $0/month, 6,000 emails/month, 200/day — [Mailjet pricing (DE)](https://www.mailjet.com/de/pricing/); Capterra adds the free plan is limited to a contact list of 1,500 recipients — [Capterra: Mailjet pricing](https://www.capterra.com/p/130105/Mailjet/pricing/). (Another roundup says 1,000 contacts — [Rework: SendGrid alternatives](https://resources.rework.com/tools/messaging-sms/best-sendgrid-alternatives); conflicting.)
- **Postmark**: "Free: Test your integration with 100 emails/month"; Free plan does not allow overages — [Postmark pricing.txt](https://postmarkapp.com/pricing.txt)
- **Mailgun**: most 2026 roundups say the free plan is 100 emails/day with no expiry, 1 sending domain, 1 day of logs; one older article describes it as a 30-day trial (conflicting); official page could not be fetched — [Rework: SendGrid alternatives](https://resources.rework.com/tools/messaging-sms/best-sendgrid-alternatives); [Email SDK: Email API pricing 2026](https://email-sdk.dev/blog/email-api-pricing)
- **Amazon SES**: several 2026 comparisons say there is no free plan; new AWS customers instead get up to $200 in Free Tier credits; SES starts in sandbox mode limited to verified addresses; older claims of "62K free emails/month from EC2" are outdated — [Email SDK: Email API pricing 2026](https://email-sdk.dev/blog/email-api-pricing); [MailFlowAuthority: Email API comparison](https://mailflowauthority.com/esp-reviews/email-api-service-comparison) (official SES pricing page not fetchable this session)

**Tracking & architecture reference:**
- Listmonk tracks per-list subscription status (unconfirmed, confirmed, unsubscribed) on the subscriber-list join table and processes campaigns asynchronously — [DeepWiki: knadh/listmonk](https://deepwiki.com/knadh/listmonk)

### Inferences
- **Recommended pick:** Brevo as primary sending API (300/day is plenty for a demo; webhooks give delivered/opened/clicked/bounced/unsubscribed events). Resend as alternative if using Laravel/Node (clean API, official Laravel/Node SDKs [background knowledge]). Avoid building on SendGrid (trial expires mid-semester) and SES (sandbox approval + AWS billing setup is friction for students without international cards).
- **Two ways to track opens/clicks** (implement at least one yourself — good "custom code" evidence):
  1. *Own tracking*: insert a 1x1 pixel `/t/o/{message_uuid}.gif` and rewrite links to `/t/c/{message_uuid}?u=...` that log to `email_events` then 302-redirect. Note Apple Mail Privacy Protection pre-fetches images, inflating opens [background knowledge, not verified this session] — so present clicks as the more reliable metric.
  2. *Provider webhooks*: expose `POST /webhooks/brevo` (or `/webhooks/resend`), verify signature/secret, map events to `email_events`. Locally, use ngrok/Cloudflare Tunnel to receive webhooks [background knowledge].
- **Deliverability checklist to implement/explain in the report** [background knowledge, not verified this session — Google's bulk-sender rules from Feb 2024 are the key reference: https://support.google.com/a/answer/81126]:
  - Send from a domain you control (a cheap .com or free subdomain), not @gmail.com; add **SPF** (TXT record including provider), **DKIM** (provider-generated CNAME/TXT), **DMARC** (`v=DMARC1; p=none; rua=mailto:...` to start).
  - Every marketing email: visible **unsubscribe link** + `List-Unsubscribe` and `List-Unsubscribe-Post: List-Unsubscribe=One-Click` headers (RFC 8058) — Gmail/Yahoo require one-click unsubscribe for bulk senders; honour within 2 days; keep spam complaint rate below 0.3%.
  - **Double opt-in**: sign-up form creates contact as `unconfirmed`, sends confirmation link with signed token, flips to `confirmed` — mirrors Listmonk's status model above.
  - **Bounce handling**: on hard-bounce webhook, set `contacts.status='bounced'` and suppress; on soft bounce, retry/count and suppress after N.
  - Respect provider daily caps in the send queue (e.g., throttle to 300/day on Brevo free).
- Pakistan has the Prevention of Electronic Crimes Act 2016 with a spamming provision; students can mention consent-based sending as a compliance point [background knowledge, not verified this session].

### Gaps
- Official Mailgun and Amazon SES pricing pages could not be fetched (network-blocked); their numbers are from third-party roundups and conflict.
- Brevo's exact webhook event list and signature mechanism not verified this session.
- No Pakistan-specific deliverability data (e.g., local ISP/webmail behaviour) found.

## 3. WhatsApp and SMS options for Pakistan

### Takeaway
WhatsApp Cloud API (Meta, direct) is the cheapest WhatsApp route and is per-message priced since July 1, 2025: **marketing templates to Pakistan cost about $0.047/message**, utility/authentication about **$0.010-0.015**, and service replies inside the 24-hour customer-service window have been free (with Meta announcing service-message charges + a 1,000/month free tier from Aug/Oct 2026 — verify). For a student demo, use Meta's **test phone number** and send to a handful of verified test recipients; marketing broadcasts are not "free". **Twilio SMS to Pakistan is expensive (~$0.47/segment)** and sender-ID registration is bureaucratic; for SMS, demo via a local Pakistani SMS gateway or only show WhatsApp.

### Cited Findings
- Meta switched WhatsApp Business Platform from conversation-based to per-message pricing on July 1, 2025; marketing and authentication messages are charged per message; utility templates sent inside the 24-hour customer-service window are free from July 2025; service conversations have been free and unlimited since November 1, 2024 — [Meta: Pricing on the WhatsApp Business Platform](https://developers.facebook.com/docs/whatsapp/pricing); [Twilio support: WhatsApp pricing changes July 2025](https://support.twilio.com/hc/en-us/articles/30304057900699-Notice-Changes-to-WhatsApp-s-Pricing-July-2025); [Zoho community notice](https://help.zoho.com/portal/es/community/topic/whatsapp-pricing-changes-pay-per-message-starting-july-1-2025)
- Meta's (deprecated) pricing page mentions pricing updates launching August 1, 2026 and October 1, 2026, including charging for service messages by market (at utility/authentication-like rates) with a free monthly tier of 1,000 service messages per business phone number — seen in a search snippet only; whether in effect as of Dec 2026 is unconfirmed — [Meta pricing (deprecated)](https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing/deprecated/)
- Pakistan marketing rate ~$0.0473 per delivered message (Meta rate card effective Oct 1, 2026 per one source; July 1, 2026 per ChatMaxima); SleekFlow lists Pakistan marketing $0.0544 and utility/auth $0.0115 (date unclear); ChatMaxima lists utility $0.0100 — [ChatMaxima: WhatsApp API pricing Pakistan](https://chatmaxima.com/whatsapp-api-pricing/pakistan/); [SleekFlow pricing](https://help.sleekflow.io/en_US/whatsapp/pricing); [useinvent: WhatsApp pricing Pakistan](https://www.useinvent.com/whatsapp-pricing/pakistan)
- ProPakistani (Sept 15, 2026) reports Meta charges Pakistan ~11x more than India for WhatsApp business messages and that Pakistani businesses will pay $0.015 per utility, authentication or service message under new rates (headline/snippet only; article not fetchable) — [ProPakistani](https://propakistani.pk/2026/09/15/meta-charges-pakistan-11x-more-than-india-for-whatsapp-business-messages/)
- Gupshup's October 2026 changelog lists Pakistan among utility-rate increases effective October 1, 2026 — [Gupshup partner docs: October 2026](https://partner-docs.gupshup.io/changelog/october-2026)
- Twilio SMS to Pakistan: $0.4734 per segment (carrier fees may apply); dynamic alphanumeric sender IDs are not supported by all Pakistani operators and may be overwritten; P2P traffic prohibited — [Twilio SMS pricing Pakistan](https://www.twilio.com/en-us/sms/pricing/pk); [Twilio Pakistan SMS guidelines](https://www.twilio.com/en-us/guidelines/pk/sms)
- Plivo: Pakistan outbound SMS ~$0.2574 (Zong) to $0.4734 (Mobilink), "Pakistan All" $0.3564 — [Plivo SMS pricing PK](https://www.plivo.com/sms/pricing/pk/)
- Aggregator claim (unverified): Pakistani alphanumeric sender-ID registration needs PTA-approved documentation, PKR 5,000-25,000 fees, 2-4 weeks — [sent.dm: Pakistan SMS pricing](https://www.sent.dm/resources/pakistan-sms-pricing)

### Inferences
- **WhatsApp for the demo:** register a Meta developer app, use the free test number, add up to a few verified recipient numbers, send an approved template (e.g., `booking_confirmation` utility template) via `POST /{phone-number-id}/messages`, and receive inbound/status webhooks [background knowledge on test-number mechanics, not verified this session]. Frame WhatsApp as a **transactional/utility channel** (booking confirmations, trip reminders) — cheaper and more defensible than WhatsApp marketing blasts at ~$0.047 each (~PKR 13 each).
- Twilio's WhatsApp sandbox is an easy alternative for a demo but adds Twilio's per-message fee on top of Meta's [background knowledge].
- **SMS:** at ~$0.26-0.47/SMS via international CPaaS, SMS is costlier than WhatsApp for Pakistan; local bulk-SMS gateways (sold in PKR with HTTP APIs) are typically cheaper, but none were verified in this session. A good student compromise: implement an `SmsChannel` interface with a "log-only/fake" driver for the demo and document how a real gateway plugs in.

### Gaps
- developers.facebook.com and propakistani.pk could not be fetched; current official Pakistan rate card and whether the 2026 service-message charges are live are unconfirmed.
- Local Pakistani SMS gateways (pricing, API docs, PTA requirements) not researched.
- Exact Meta test-number recipient limit not verified.

## 4. Easy-to-add AI features (LLM copy, recommendations, A/B tests, send-time optimisation)

### Takeaway
The cheapest high-impact AI feature is an "AI Copywriter" button that calls an LLM API to generate 3-5 subject lines and a personalised email body from trip/package data; Gemini's free tier makes this ~free for a demo, though its daily quotas have changed repeatedly. Recommendations, A/B testing and send-time optimisation can all be done with simple rules/SQL rather than ML, which keeps them explainable in the viva.

### Cited Findings
- Gemini API rate limits are applied per project (not per API key), daily quotas reset at midnight Pacific, limits vary by model, and live numbers are shown in AI Studio — [Google AI: Gemini API rate limits](https://ai.google.dev/gemini-api/docs/rate-limits)
- Third-party figures conflict: one Oct-2026 guide cites ~1,500 requests/day for Gemini 2.5 Flash / Flash-Lite free tier; a developer forum post reports a cut of Flash free-tier from 250 RPD to 20 RPD — [neuraplus: Gemini API free tier (Oct 2026)](https://neuraplus-ai.github.io/blog/gemini-api-free-tier.html); [Google AI developer forum](https://discuss.ai.google.dev/t/do-they-really-think-we-wouldnt-notice-a-92-free-tier-quota/111262)

### Inferences
- **AI copywriter (1-2 weeks of work):** prompt template filled with `{destination, package highlights, price PKR, season, customer first_name, past_trips, tone, language (English/Roman Urdu/Urdu)}` -> return JSON `{subjects:[...], preheader, body_html}`. Store prompt + output in `ai_generations` for audit. Provider-agnostic service class so Gemini (free tier), OpenAI or Claude can be swapped; current model IDs/prices for Claude/OpenAI were not verified in this session.
- **Destination recommendation (rule-based first, then optional CF):**
  - Rules: map customers' past bookings to destination categories (mountains/Northern Areas, beaches/Karachi-Gwadar, heritage/Lahore-Taxila, religious tourism) and season (e.g., don't recommend Deosai in winter); recommend top packages in same category or "next-level" region; also filter by budget band and group type.
  - Item-based collaborative filtering: co-occurrence matrix "customers who booked Hunza also booked Skardu" via a single SQL GROUP BY on `bookings` — explainable and no ML library needed; optionally scikit-learn cosine similarity in Option B.
- **A/B testing subject lines:** campaign has `variants` (A, B); send each to a random 10-20% test slice; after N hours pick winner by open or (better) click rate; send winner to the rest. Optional chi-square/two-proportion z-test to show statistical significance — strong viva talking point.
- **Send-time optimisation (simple):** per-contact histogram of open/click hours from `email_events`; schedule each contact's send at their modal hour (fallback: campaign default, e.g., 8-9 pm PKT). Implement as a scheduled job that releases queued messages per hour bucket.
- **Other cheap wins:** churn/"dormant traveller" segment (no booking in 12 months), birthday/anniversary-of-trip automation, AI-generated alt text, spam-word checker for subject lines.

### Gaps
- No authoritative current (Dec 2026) Gemini free-tier RPD; Claude/OpenAI pricing not checked (would require the claude-api skill/official pricing pages).
- No published benchmarks found on LLM-generated subject lines' effect on open rates.

## 5. Embeddable email template builders (avoid building drag-and-drop from scratch)

### Takeaway
Use **Unlayer (free embed tier, easiest drop-in, exports HTML+JSON)** or **GrapesJS with the newsletter preset (fully open source)**; use **MJML** if you want responsive code-based templates instead of drag-and-drop. Students should store both the editor JSON (for re-editing) and rendered HTML (for sending).

### Cited Findings
- Unlayer offers a permanent free tier for its embeddable builders (email, page, popup, document) with no credit card; paid tiers start around $250/month (Launch) and ~$750/month (Scale); premium features like white-labelling require paid plans — [Unlayer embed pricing](https://unlayer.com/embed/pricing); [Unlayer: free trial embeddable editor](https://unlayer.com/blog/free-trial-embeddable-editor-for-developers); [Capterra: Unlayer](https://www.capterra.com/p/10028944/Unlayer/)

### Inferences
- Unlayer free tier likely shows Unlayer branding and has usage limits; fine for a demo [inference].
- GrapesJS is an open-source (BSD-3) web builder framework with a `grapesjs-preset-newsletter` plugin for email layouts; MJML (MIT, by Mailjet) compiles `<mjml>` markup into responsive, Outlook-safe HTML; there is also a `grapesjs-mjml` plugin combining both [background knowledge, not verified this session — https://grapesjs.com, https://mjml.io].
- Practical recommendation: Unlayer embed in a Filament/Django custom page (JS `unlayer.init` + `exportHtml`) = 1-3 days of work. Merge tags like `{{first_name}}`, `{{recommended_package}}`, `{{unsubscribe_url}}` replaced server-side at send time.

### Gaps
- GrapesJS/MJML licences, maintenance status and Unlayer free-tier exact limits were not verified from official pages in this session.

## 6. Charts/dashboard libraries for analytics

### Takeaway
Either Chart.js or ApexCharts is sufficient; Filament ships chart widgets built on Chart.js, so Option A gets dashboards nearly free.

### Cited Findings
- No sources were fetched for this question within the tool-call budget.

### Inferences
- [background knowledge, not verified this session] Chart.js (MIT, https://www.chartjs.org) is simple canvas charts; ApexCharts (MIT for most uses, https://apexcharts.com) has nicer interactive/timeline charts. Filament's dashboard "ChartWidget" uses Chart.js; community plugins provide ApexCharts widgets. Django: render Chart.js via a JSON endpoint.
- Suggested KPIs: sent, delivered, open rate, click rate (CTR), click-to-open, bounce rate, unsubscribe rate, revenue/bookings attributed to campaign (UTM `utm_campaign` or tracked link -> booking within 7 days), top destinations clicked, A/B variant comparison, best send hours heatmap, list growth over time.

### Gaps
- Licences and Filament chart internals not verified from official docs this session.

## 7. Module list and database schema outline

### Takeaway
Ten modules cover a convincing demo: Auth/Roles, Contacts (+import), Tags & Segments, Packages/Destinations, Bookings, Templates, Campaigns (+A/B), Automations, Tracking/Events & Unsubscribes, Analytics, plus AI and WhatsApp as differentiators. Listmonk's design (subscriber-list join table carrying subscription status; async campaign manager tracking status in the campaigns table) is a good, citable reference.

### Cited Findings
- Listmonk models subscriber-to-list membership as a many-to-many join table that stores `subscription_status` (unconfirmed, confirmed, unsubscribed) per relationship; uses JSONB attributes, arrays and ENUM types; campaigns are processed asynchronously by a manager with status tracked in the campaigns table; only dependency is PostgreSQL — [DeepWiki: knadh/listmonk](https://deepwiki.com/knadh/listmonk); [Railway listmonk template](https://railway.com/deploy/listmonk-high-volume-newsletter-engine-go-postgresql--listmonk-high-volume-newsletter-engine-g)

### Inferences
**Modules (with what's framework-generated vs custom):**
1. Users & roles (Admin, Marketing Manager, Agent) — framework (Filament Shield / Django groups).
2. Contacts/customers — CRUD generated; custom: CSV import with dedupe/validation, double opt-in, consent capture, public sign-up form.
3. Tags & segments — custom rule builder (JSON rules -> SQL query), dynamic count preview.
4. Destinations & packages (tour catalogue) — CRUD generated.
5. Bookings/enquiries — CRUD + booking status; feeds recommendations and automations.
6. Templates — embedded Unlayer/GrapesJS; merge tags.
7. Campaigns — custom: audience selection, schedule, A/B variants, queue-based batched send respecting provider limits, status machine (draft -> scheduled -> sending -> sent/paused/failed).
8. Automations/workflows — custom: trigger (signup, booking_created, trip_completed, birthday, inactivity N days) -> steps (wait, send email, send WhatsApp, add tag) processed by scheduler.
9. Tracking & compliance — pixel/click endpoints, provider webhooks, unsubscribe/preferences page, bounce suppression.
10. Analytics dashboard — KPIs and charts.
11. AI assistant — subject/body generation, recommendations, send-time optimisation.
12. Channels — WhatsApp (Cloud API) for booking confirmations/reminders; SMS stub.

**Schema outline (MySQL/PostgreSQL):**
- `users`(id, name, email, password_hash, role_id, created_at); `roles`(id, name); `permissions` / `role_permission` (or framework package tables).
- `contacts`(id, first_name, last_name, email UNIQUE, phone_whatsapp, city, country, date_of_birth, preferred_language, budget_band, travel_style, status ENUM[unconfirmed, subscribed, unsubscribed, bounced, complained], consent_source, consent_at, confirmed_at, opt_in_token, attributes JSON, created_at, updated_at).
- `tags`(id, name); `contact_tag`(contact_id, tag_id).
- `lists`(id, name, description, double_opt_in BOOL); `contact_list`(contact_id, list_id, subscription_status ENUM[unconfirmed, confirmed, unsubscribed], subscribed_at) — Listmonk-style.
- `segments`(id, name, rules JSON, is_dynamic BOOL, last_count, created_by).
- `destinations`(id, name, region [e.g., Gilgit-Baltistan, KPK, Punjab, Sindh, Balochistan, AJK], category, best_months, image_url).
- `packages`(id, destination_id, title, duration_days, price_pkr, start_dates JSON, capacity, inclusions, image_url, is_active).
- `bookings`(id, contact_id, package_id, travel_date, pax, amount_pkr, status ENUM[enquiry, confirmed, paid, completed, cancelled], source_campaign_id NULL, created_at).
- `email_templates`(id, name, subject, preheader, design_json JSON, html LONGTEXT, created_by, updated_at).
- `campaigns`(id, name, type ENUM[regular, ab_test, automation], template_id, segment_id/list_id, from_name, from_email, reply_to, status ENUM[draft, scheduled, sending, sent, paused, failed], scheduled_at, sent_at, ab_test_percent, ab_winner_metric, ab_winner_variant_id, created_by).
- `campaign_variants`(id, campaign_id, label ['A','B'], subject, template_id, ai_generated BOOL).
- `campaign_messages` (one row per recipient)(id UUID, campaign_id, variant_id, contact_id, provider_message_id, status ENUM[queued, sent, delivered, bounced, failed], sent_at, error).
- `email_events`(id, message_id FK campaign_messages, contact_id, campaign_id, type ENUM[delivered, open, click, bounce_hard, bounce_soft, spam_complaint, unsubscribe], url NULL, ip, user_agent, occurred_at, raw_payload JSON).
- `unsubscribes` / `suppressions`(id, email, contact_id, reason ENUM[user_request, hard_bounce, complaint, manual], campaign_id NULL, created_at).
- `automations`(id, name, trigger_type, trigger_config JSON, is_active); `automation_steps`(id, automation_id, position, action_type ENUM[wait, send_email, send_whatsapp, add_tag, remove_tag], config JSON); `automation_runs`(id, automation_id, contact_id, current_step, next_run_at, status).
- `whatsapp_messages`(id, contact_id, template_name, category ENUM[marketing, utility, authentication, service], wa_message_id, status, cost_estimate_usd, sent_at).
- `ai_generations`(id, user_id, purpose ENUM[subject, body, recommendation], prompt TEXT, response TEXT, model, tokens, created_at).
- `recommendations`(id, contact_id, package_id, score, reason, generated_at) — optional cache.
- `settings`(key, value) for API keys (encrypted) and sending limits; `jobs`/`failed_jobs` (framework queue tables).

**Indexes worth mentioning in the report:** `email_events(campaign_id, type)`, `email_events(contact_id, occurred_at)`, `campaign_messages(campaign_id, status)`, `contacts(status)`, unique `contacts(email)`.

**Suggested timeline for 3-6 months (inference):** Month 1 requirements, ERD, Laravel/Filament (or Django) scaffolding of CRUD; Month 2 templates + campaign send via Brevo + tracking/unsubscribe; Month 3 segments, automations, WhatsApp utility templates; Month 4 AI copywriter, recommendations, A/B testing, dashboard; Months 5-6 testing, deployment (free/cheap host), report and viva demo with seeded data (~500 fake contacts via Faker).

### Gaps
- Mautic, Mailtrain and Sendy schemas were not examined in this session (only Listmonk via a secondary DeepWiki summary, not the source code).
- Hosting options in Pakistan and free hosting tiers (e.g., Railway/Render/shared PHP hosting) not researched.
