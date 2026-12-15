# Build SafarMail: lifecycle email for Pakistani travel agencies

## Khulasa (Roman Urdu mein mukhtasar)

Sab se behtar project: **"SafarMail"**. Yeh Pakistan ki chhoti travel agencies, tour operators aur Umrah operators ke liye ek bilingual (Urdu/English) email marketing system hai. Yeh "trip" ke poore safar ko khud-ba-khud chalata hai: inquiry, phir quote, phir booking, phir rawangi se pehle visa aur passport ki checklist, phir wapsi ke baad review, aur agle saal dobara booking. **Gap yeh hai:** Mailchimp aur Klaviyo jaise tools generic hain. Un ka free plan sirf 250 contacts tak hai, Urdu support kamzor hai, aur Brevo mein WhatsApp sirf $499 wale plan mein milta hai. Doosri taraf TravelJoy, Travefy aur Tourwriter jaise travel CRMs $32 se $299 per user mahana lete hain, Western agents ke liye bane hain, aur bulk email un mein ya naya hai ya "coming soon" hai. **Tech stack:** Laravel + Filament + MySQL rakhein. Is se admin screens khud ban jati hain aur coding kam rehti hai. Email Brevo ke free API se bhejein (300 emails roz), AI subject lines Gemini ke free tier se banayein, template editor Unlayer ka lein, aur WhatsApp ke liye wa.me links aur Meta ka test number istemal karein. **Apna custom code** in hisson mein likhein: campaign bhejne ka engine, segment builder, trip dates par chalne wali automation, click tracking, AI copywriter aur package recommender. **Examiners ko impress karne ke liye:** Faisalabad ki kisi agency se industry letter lein, live demo URL dein, aur A/B test karein (generic email vs AI-personalized email). A/B test mein open rate nahi, balkay clicks aur replies naapein. SUS usability score bhi naapein (68 average hai, 70 se upar achha), aur Ignite NGIRI funding ke liye apply karein. **Timeline:** FYP-I mein proposal, SRS, design aur basic email sending. FYP-II mein automation, AI, testing aur agency ke saath pilot. **Sab se bara risk** yeh hai ke project ko "Mailchimp clone + ChatGPT" samjha jaye. Is liye proposal mein "trip lifecycle + Urdu + WhatsApp + Umrah reminders" saaf saaf likhein. Shuru ke hafton mein 5 se 10 local agencies se interview zaroor karein.

---

A Faisalabad student should build **SafarMail**: a bilingual (Urdu/English/Roman Urdu) email marketing system that automates the trip lifecycle for small travel agencies, tour operators and Umrah operators, with WhatsApp handoff. The lifecycle runs inquiry → quote → booking → pre-departure → post-trip → re-booking. Build it on **Laravel + Filament + MySQL** and send through **Brevo's free API (300 emails/day)**. Add an LLM copywriter grounded in the agency's own package data and a rule-based package recommender. The topic is defensible because no single tool combines these pieces. Mainstream platforms have cut free tiers to **250 contacts**, have no concept of a travel date, and lock WhatsApp behind premium plans. Travel CRMs cost **US$32–$299 per user per month** and treat bulk marketing as new or "coming soon". Umrah software handles rooming lists and visas, not repeat-customer marketing. The local need is real: Pakistan led all countries with about **200,000 pilgrims at the start of the 1448 AH Umrah season** ([Arab News PK](https://www.arabnews.pk/node/2651416/saudi-arabia)), and Saudi rules now require pilgrims to enter within one month of visa issuance. Those are time-critical, date-driven messages that agencies currently send by hand. The coding load stays moderate because Filament generates the CRUD screens, which leaves about six modules of genuine custom logic for the team to write and defend. Pakistani FYP marking puts the most weight on the final defense and viva (45% at NUST SEECS), and the biggest threat is examiners seeing a "Mailchimp clone plus ChatGPT". The project therefore has to show its novelty with evidence: an industry partner, an A/B experiment scored on clicks and replies rather than opens, and a usability study with agency staff. One caution: the "no such tool exists" claim rests on what vendor and review-site searches did not find, so the student must confirm it by interviewing local agencies in the first weeks.

## Generic tools cap free use at 250 contacts and ignore the trip

The research gap comes from two families of software. Each solves half of the problem, and neither suits a small Pakistani agency.

The first family is **general email platforms**. Their free tiers have shrunk sharply. Mailchimp's free plan now allows **250 contacts and 500 sends per month**, capped at 250 sends a day ([Mailchimp](https://mailchimp.com/pricing/free/)). Klaviyo matches that 250/500 limit, and since February 2025 every active profile counts toward it ([Sender.net](https://www.sender.net/reviews/klaviyo/pricing/)). MailerLite reportedly cut its free plan to 250 subscribers and 2,500 emails in June 2026 ([Mailmodo](https://www.mailmodo.com/guides/mailerlite-pricing/)). Brevo is the most generous, with 300 emails/day and storage for 100,000 contacts ([Brevo Help](https://help.brevo.com/hc/en-us/articles/208589409)). However, Brevo offers WhatsApp campaigns only on its Professional plan, which starts at **$499/month** ([Brevo pricing](https://www.brevo.com/pricing/see-all-features/?facet1=excel)). These tools are built for e-commerce and newsletters. None of them stores a trip with departure and return dates, so a message like "send the visa checklist 30 days before departure" has to be assembled by hand from custom fields. Support for Urdu and other right-to-left (RTL) text is uneven. ActiveCampaign has an explicit RTL option for Urdu ([ActiveCampaign](https://help.activecampaign.com/hc/en-us/articles/5169811754140)), but no official Mailchimp documentation on RTL was found.

The second family is **travel CRMs and Umrah systems**. They model trips well but treat marketing as an afterthought. A TravelJoy help article describes the product as transactional only, with no newsletters and no unsubscribe management ([TravelJoy help](https://help.traveljoy.com/hc/en-us/articles/4409211863188-How-can-I-send-my-client-a-message-on-their-birthday-or-anniversary)). A newer "Marketing tab" has since added campaigns and passport-expiry reminders ([TravelJoy blog](https://traveljoy.com/blog/post/meet-your-new-marketing-tab)). Travefy still lists "email marketing at scale" as **coming soon** ([Travefy](https://travefy.com/solutions/agency)). Tourwriter costs $149–$299 per user per month and shows no email-marketing features ([Tourwriter](https://www.tourwriter.com/software-pricing-plans/)). Umrah tools such as PHPTravels' module focus on package building, rooming lists, visa tracking and sub-agents ([PHPTravels](https://phptravels.com/features/umrah)). In other words, they cover operations, not retention.

| Tool | What it does well | Entry cost (2026) | What a Pakistani agency still lacks |
|---|---|---|---|
| Mailchimp | Polished campaigns, templates | Free: 250 contacts/500 sends; Essentials ~$13/mo ([ActiveCampaign](https://www.activecampaign.com/blog/mailchimp-price-increase)) | No trip/date triggers, no documented Urdu RTL, USD card billing |
| Klaviyo | E-commerce flows | Free: 250 profiles/500 emails ([Sender.net](https://www.sender.net/reviews/klaviyo/pricing/)) | Shopify-style product events, not trips |
| Brevo | Generous free sending, API | Free: 300/day; Starter $9; WhatsApp only at $499+ ([Brevo](https://help.brevo.com/hc/en-us/articles/208589409)) | WhatsApp priced out; no travel lifecycle |
| TravelJoy | Advisor CRM, invoicing | Pro ~$32–39/mo ([Agiled](https://agiled.app/blog/traveljoy-pricing)) | Marketing features only recently added; US-centric |
| Travefy | Itineraries, CRM suite | $39 first seat + $20/seat ([Travefy](https://travefy.com/pricing)) | Bulk email "coming soon" |
| Tourwriter | B2B quoting/itineraries | $149–$299/user/mo ([Tourwriter](https://www.tourwriter.com/software-pricing-plans/)) | No email marketing surfaced |
| Umrah360 / PHPTravels Umrah | Packages, rooming, visas, sub-agents | No Pakistan price / free self-hosted version ([Capterra](https://www.capterra.com/p/10041165/Umrah360/); [PHPTravels](https://phptravels.com/umrah-booking-software)) | Operations, not lifecycle marketing |
| Listmonk (open source) | Fast self-hosted newsletters | Free ([listmonk.app](https://www.listmonk.app)) | Generic; useful as an architecture reference |

The Pakistani context makes this gap sharper. A UMT study of Lahore travel agents found they market through print, TV, mobile messaging, WhatsApp and Facebook ([UMT](https://escholar.umt.edu.pk/items/2a5fe3ed-9318-4b0f-86ff-ec051a40898d/full)). A 2025 University of Sindh study found limited digital skills and money among tourism entrepreneurs ([Sindh University](https://sujo.usindh.edu.pk/index.php/ASIA-PACIFIC/article/download/7771/4880/14594)). The industry is described as lagging regional peers in digital adoption ([Express Tribune](https://tribune.com.pk/story/2569369/global-travel-giants-eye-pakistan)). Saudi Arabia has also added hard deadlines: no visas without pre-arranged transport, and entry within one month of visa issuance ([ProPakistani](https://propakistani.pk/2025/05/13/saudi-arabia-announces-umrah-schedule-for-2025-26-season/amp/)). Social media reached **94.1 million Pakistani identities by October 2026** ([DataReportal](https://datareportal.com/reports/digital-2027-pakistan)), so the audience is reachable, but agencies lack the structured customer database that would let them follow up systematically.

A problem statement the student can adapt directly:

> Small travel agencies and Umrah/Hajj operators in Pakistan manage customer communication manually through personal WhatsApp and phone calls, without a structured customer database. As a result, quote follow-ups, document deadlines and repeat-trip prompts are missed. Existing email platforms (Mailchimp, Brevo, Klaviyo, MailerLite) are generic, priced in USD with restrictive free tiers, lack travel-date triggers and documented Urdu support, and charge premium prices for WhatsApp. Travel CRMs (TravelJoy, Travefy, Tourwriter) target Western advisors or B2B operators at US$32–$299 per user per month, and their bulk marketing is new or unfinished. Umrah software focuses on bookings and compliance, not retention. This project designs, builds and evaluates an affordable, bilingual email marketing system that models the trip lifecycle, automates date-driven messages and hands time-critical reminders to WhatsApp, for the Pakistani small-agency context.

The claim has limits that the student should state openly. It rests on what searches of major vendors and review sites did not find. One Pakistan-based product, **Travora Hub** (founded 2026, offering Umrah services), may partly overlap ([SourceForge](https://sourceforge.net/software/product/Travora-Hub/)). Unlisted local software houses may also exist. No survey measures how Pakistani agencies actually follow up with customers. Interviews with 5–10 Faisalabad agencies in the first month are therefore part of the research method, not optional.

## SafarMail makes the trip, not the newsletter, the core object

The single design decision that separates this project from a Mailchimp clone is the data model: a **booking with a travel date** is a first-class record, and automations fire relative to that date. Everything distinctive follows from that. The evidence says this is where email pays off. Cross-industry, automated emails earned about **$3.41 per email versus $0.155 for campaigns, roughly 22x** ([Omnisend](https://www.omnisend.com/blog/email-marketing-benchmarks/)). Travel abandonment emails convert best within 30 minutes, and conversion falls **51% if they are sent after 24 hours** ([Amadeus/SaleCycle](https://amadeus.com/en/insights/blog/converting-abandoned-bookings-airlines-salecycle)). Broadcast travel emails, by contrast, earn weak click rates, between 1.4% and 5.3% depending on the vendor ([Destination BC](https://www.destinationbc.ca/?p=27469); [ActiveCampaign](https://www.activecampaign.com/blog/activecampaign-email-benchmarks)).

The recommended lifecycle is shown below. The timings are design choices for the student to tune with partner agencies. They are not published standards.

| Stage | Trigger | Channel | Purpose |
|---|---|---|---|
| Unanswered inquiry | 30 min after a web inquiry with no booking | Email + wa.me chat button | Recover the lead while it is warm |
| Quote follow-up | 2 days after quote sent, still unbooked | Email | Close the sale |
| Booking confirmed | Booking status → confirmed | WhatsApp utility template + email | Reassure; low-cost utility message |
| Umrah visa window | Visa issued; reminders before the one-month entry deadline | WhatsApp + email | Compliance-critical reminder |
| Pre-departure T-30 / T-7 | Days before `travel_date` | Email (Urdu/English) | Document checklist, packing, weather |
| Post-trip T+3 | Days after return | Email | Review request, referral |
| Re-booking T+11 months | Anniversary of trip | Email + recommended package | Repeat purchase |
| Seasonal | Ramadan Umrah, summer northern areas, Hajj registration | Scheduled campaign to segment | Seasonal demand |
| Dormant traveller | No booking in 12 months | Email | Win-back |

On top of this engine, four features turn "travel-aware" into "impressive".

The first is **bilingual templates with RTL rendering**. Research on a Swiss destination-marketing organisation's newsletters found that adapting content to the audience's language and culture matters for personalization ([Garbani-Nerini et al., ENTER 2022](https://link.springer.com/chapter/10.1007/978-3-030-94751-4_34)).

The second is an **AI copywriter**. It generates 3–5 subject lines and a body from the package record (destination, price in PKR, season, customer's first name, language). A staff member must approve the output before anything is sent, which keeps a human in the loop.

The third is a **package recommender**. Start with rules (category, season, budget band), then add item co-occurrence ("customers who booked Hunza also booked Skardu"), which a single SQL `GROUP BY` can compute. It stays explainable in the viva.

The fourth is **WhatsApp handoff**. Use free `wa.me` click-to-chat links in every email, plus a WhatsApp Cloud API utility template for booking confirmations. The cost case for this hybrid is clear. A marketing message on WhatsApp costs about **US$0.047 per message in Pakistan** ([Heltar](https://heltar.com/blogs/whatsapp-api-pricing-in-pakistan-cm7fs8nhf004aip0lbhxqtv3z)), so a 5,000-contact WhatsApp blast costs about US$235, while email is close to free. Bulk content should therefore go by email, and only time-critical reminders by WhatsApp.

Stretch goals belong in the "future work" chapter unless time allows. They include send-time optimisation (sending to each contact at their usual click hour), a subject-line open-likelihood scorer modelled on the NLORP open-rate predictor ([arXiv](https://arxiv.org/pdf/2302.00651)), RFM or k-means customer segmentation, and a real SMS gateway.

If this is a **one-semester project** rather than a two-semester FYP, cut the scope to the following: contacts with consent, packages and bookings, an Unlayer template editor, Brevo campaign sending with unsubscribe and click tracking, **one** lifecycle automation (the T-30 pre-departure checklist), the AI copywriter, and a dashboard. That still shows the core idea, and every piece is demoable.

## Laravel plus Filament leaves six modules of genuinely custom code

The best route for moderate coding is **Laravel + MySQL + Filament**. Filament is a free, open-source admin-panel builder. It generates tables, forms, filters, dashboard widgets and role-based panels from the database models. Version 4 became stable around August 2025, and v5 followed on 16 January 2026, mainly to add Livewire v4 support ([Laravel News](https://laravel-news.com/filament-v4-is-stable); [DEV](https://dev.to/hafiz619/filament-v5-released-whats-new-what-changed-and-should-you-upgrade-2h8l)). MySQL and PHP are what most Pakistani computing programs teach, and cheap PHP hosting is easy to find locally. **Django + Django admin** is an equal alternative for a Python-leaning team and makes the AI parts more natural.

The low-code extremes carry the highest examiner risk. One is WordPress with FluentCRM/MailPoet; the other is a pure no-code stack (Bubble, Zapier, Make). With either, an examiner can say "you configured someone else's product". Use no-code at most as a garnish, for example one n8n workflow diagram.

| Option | Effort | Examiner risk | Verdict |
|---|---|---|---|
| A. Laravel + Filament + MySQL + queues/scheduler | Moderate | Low if custom modules are clear | **Recommended** |
| B. Django + Django admin + PostgreSQL/SQLite | Moderate | Low; strong for an "AI/data" angle | Strong alternative |
| C. WordPress + email plugin + custom plugin | Low | High unless the custom plugin is substantial | Only with a real plugin |
| D. No-code (Bubble, Airtable, Zapier, Make, n8n) | Lowest | Highest ("not your code") | Component only |

What counts as "enough custom code"? No Pakistani rubric defines it, so this is a judgement drawn from how FYPs are assessed. A sound rule is to let the framework handle authentication and CRUD screens, and make sure 4–6 modules contain logic the team wrote and can explain line by line. For SafarMail those modules are the campaign send engine (a queue job that fills in merge tags and sends in batches under the provider's daily cap), the tracking endpoints and webhook receiver, the segment rule builder (JSON rules translated into SQL), the trip-date automation engine, the AI copywriter service, and the recommender with its analytics queries.

The free services for each need are summarised below. Free tiers change often, so the student should re-check each live page before writing the proposal.

| Need | Use | Free allowance (2026) | Why / caveat |
|---|---|---|---|
| Email sending | **Brevo** API/SMTP + webhooks | 300/day, 100k contacts, "Sent with Brevo" badge ([Brevo](https://help.brevo.com/hc/en-us/articles/208580669)) | Most generous permanent free tier |
| Email alternative | Mailjet or Resend | Mailjet 6,000/mo, 200/day ([Mailjet](https://www.mailjet.com/de/pricing/)); Resend 3,000/mo, 100/day ([Resend](https://resend.com/docs/knowledge-base/account-quotas-and-limits)) | Resend has the cleanest developer API |
| Avoid | SendGrid, Postmark, Amazon SES | SendGrid free retired, new accounts get a 60-day trial ([Twilio](https://www.twilio.com/en-us/changelog/changes-coming-to-sendgrid-s-free-plans)); Postmark 100/mo ([Postmark](https://postmarkapp.com/pricing.txt)); SES has no free plan and starts in sandbox mode ([Email SDK](https://email-sdk.dev/blog/email-api-pricing)) | The trial expires mid-semester; SES needs AWS billing |
| WhatsApp | `wa.me` links + Meta Cloud API test number | Marketing ~$0.047, utility ~$0.010–0.015 per message in Pakistan ([ChatMaxima](https://chatmaxima.com/whatsapp-api-pricing/pakistan/)); per-message pricing since 1 July 2025 ([Meta](https://developers.facebook.com/docs/whatsapp/pricing)) | Use utility templates, not marketing blasts |
| SMS | Interface with a fake "log-only" driver | Twilio $0.4734/segment to Pakistan ([Twilio](https://www.twilio.com/en-us/sms/pricing/pk)) | Too costly; document how a local gateway would plug in |
| AI copy | Gemini API free tier | Quotas per project; vary by model ([Google AI](https://ai.google.dev/gemini-api/docs/rate-limits)) | Free-tier limits have been cut before ([forum](https://discuss.ai.google.dev/t/do-they-really-think-we-wouldnt-notice-a-92-free-tier-quota/111262)); write a provider-swappable service class |
| Template editor | Unlayer free embed, or [GrapesJS](https://grapesjs.com) + [MJML](https://mjml.io) | Unlayer has a permanent free tier ([Unlayer](https://unlayer.com/embed/pricing)) | Store both the editor JSON and the rendered HTML |
| Charts | Filament chart widgets (Chart.js) | Free | Dashboard with little extra work |

Deliverability rules are part of the build, and explaining them earns marks. Google's bulk-sender rules are the key reference ([Google](https://support.google.com/a/answer/81126)). Send from a domain the team controls, not @gmail.com. Publish SPF, DKIM and DMARC DNS records (SPF and DKIM let receiving servers check the sender is genuine; DMARC says what to do when checks fail). Add a visible unsubscribe link plus `List-Unsubscribe` and one-click unsubscribe headers. Use double opt-in: a new subscriber confirms by clicking a link before they receive marketing. Suppress hard bounces (addresses that do not exist). Keep the queue under the provider's daily cap. During development, use a fake SMTP inbox so test sends do not burn the quota, and use a tunnel such as ngrok to receive webhooks locally.

## Twelve modules and twenty tables make a defensible design

Open-source **Listmonk** gives a citable architecture to borrow from. It has a business-logic core for subscribers, lists and templates; a many-to-many subscriber–list table that stores a per-list subscription status (unconfirmed, confirmed, unsubscribed); and an asynchronous campaign manager that records status in the campaigns table ([DeepWiki: Listmonk](https://deepwiki.com/knadh/listmonk)). SafarMail adds the travel layer on top: destinations, packages, bookings, automations and WhatsApp.

| # | Module | Framework-generated | Custom code the team writes |
|---|---|---|---|
| 1 | Users & roles (Admin, Marketing Manager, Agent) | Filament Shield / Django groups | Role policy rules |
| 2 | Contacts | CRUD screens | CSV import with dedupe, double opt-in, consent capture, public sign-up form |
| 3 | Tags & segments | Tag CRUD | JSON rule builder → SQL, live audience count |
| 4 | Destinations & packages | CRUD | Season/region metadata for recommendations |
| 5 | Bookings & inquiries | CRUD | Status machine that feeds automations |
| 6 | Templates | Unlayer embed | Merge tags, Urdu/English variants, RTL wrapper |
| 7 | Campaigns | List/forms | Audience selection, A/B variants, throttled queue send, status machine |
| 8 | Automations | — | Trigger → wait → action engine driven by the scheduler, date-relative triggers |
| 9 | Tracking & compliance | — | Pixel and click-redirect endpoints, provider webhooks, unsubscribe page, bounce suppression |
| 10 | Analytics dashboard | Chart widgets | KPI queries, booking attribution, A/B significance test |
| 11 | AI assistant | — | Prompt templates, JSON output parsing, audit log, recommender |
| 12 | Channels | — | WhatsApp utility templates, `wa.me` links, SMS interface stub |

```text
users(id, name, email, password_hash, role_id)            roles / permissions (framework)
contacts(id, first_name, last_name, email UNIQUE, phone_whatsapp, city, date_of_birth,
         preferred_language[en|ur|roman_ur], budget_band, travel_style, passport_expiry,
         status[unconfirmed|subscribed|unsubscribed|bounced|complained],
         consent_source, consent_at, confirmed_at, opt_in_token, attributes JSON)
tags(id, name)  contact_tag(contact_id, tag_id)
lists(id, name, double_opt_in)  contact_list(contact_id, list_id, subscription_status, subscribed_at)
segments(id, name, rules JSON, is_dynamic, last_count)
destinations(id, name, region[GB|KPK|Punjab|Sindh|Balochistan|AJK|Saudi], category, best_months)
packages(id, destination_id, title, trip_type[umrah|hajj|leisure|domestic], duration_days,
         price_pkr, start_dates JSON, capacity, inclusions, is_active)
bookings(id, contact_id, package_id, travel_date, return_date, visa_issued_at, pax, amount_pkr,
         status[enquiry|quoted|confirmed|paid|completed|cancelled], source_campaign_id)
email_templates(id, name, language, subject, preheader, design_json JSON, html)
campaigns(id, name, type[regular|ab_test|automation], template_id, segment_id, status
          [draft|scheduled|sending|sent|paused|failed], scheduled_at, ab_test_percent, ab_winner_variant_id)
campaign_variants(id, campaign_id, label, subject, template_id, ai_generated)
campaign_messages(id UUID, campaign_id, variant_id, contact_id, provider_message_id, status, sent_at)
email_events(id, message_id, contact_id, campaign_id,
             type[delivered|open|click|bounce_hard|bounce_soft|spam_complaint|unsubscribe], url, occurred_at, raw_payload JSON)
suppressions(id, email, contact_id, reason[user_request|hard_bounce|complaint|manual], created_at)
automations(id, name, trigger_type, trigger_config JSON, is_active)
automation_steps(id, automation_id, position, action_type[wait|send_email|send_whatsapp|add_tag], config JSON)
automation_runs(id, automation_id, contact_id, booking_id, current_step, next_run_at, status)
whatsapp_messages(id, contact_id, template_name, category, wa_message_id, status, cost_estimate_usd)
ai_generations(id, user_id, purpose[subject|body|recommendation], prompt, response, model, approved_by)
recommendations(id, contact_id, package_id, score, reason)     settings(key, value)   jobs / failed_jobs
```

The travel-specific columns carry the novelty argument in the ER diagram: `travel_date`, `return_date`, `visa_issued_at`, `passport_expiry`, `trip_type`, `preferred_language` and `automation_runs.booking_id`. Mention the indexes on `email_events(campaign_id, type)`, `email_events(contact_id, occurred_at)` and `campaign_messages(campaign_id, status)` in the design document. Examiners notice performance thinking. For the demo, seed about 500 fake contacts and bookings with Faker, then pilot on the partner agency's real (anonymised) list.

## Clicks, replies and SUS scores beat open rates as proof

Open rates are now unreliable evidence. Apple Mail Privacy Protection pre-loads tracking pixels, which inflates opens ([HubSpot](https://blog.hubspot.com/marketing/email-open-click-rate-benchmark); [EmailCalculator](https://emailcalculator.com/benchmarks/hospitality-hotels)). Even the benchmarks disagree widely: travel opens range from **30.10% (MailerLite)** to **40.87% (ActiveCampaign)** ([MailerLite](https://mailerlite.com/blog/compare-your-email-performance-metrics-industry-benchmarks); [ActiveCampaign](https://www.activecampaign.com/blog/activecampaign-email-benchmarks)). The evaluation chapter should therefore lead with click-through rate (CTR), reply rate, WhatsApp responses, inquiries and bookings, and report opens only as a secondary figure with that caveat.

| Method | What it demonstrates | Metric and target |
|---|---|---|
| Functional and integration tests mapped to SRS requirement IDs | System correctness | Pass rate; requirements traceability table |
| A/B field test: generic template vs AI-personalized, bilingual email | The core hypothesis | CTR, reply/inquiry rate, unsubscribe rate; two-proportion z-test or chi-square |
| Task comparison against Mailchimp/Brevo | The gap is real | Steps and minutes to set up a T-30 pre-departure automation |
| System Usability Scale (SUS) with 8–15 agency staff | Usability | Mean SUS; 68 is average, 70–80 good, above 80 excellent ([Bentley UX Center](https://www.bentley.edu/centers/user-experience-center/what-every-client-should-know-about-sus-scores)) |
| TAM-style questionnaire | Adoption intent | Perceived usefulness and ease of use ([Hasni et al.](https://www.emerald.com/jtf/article/12/1/70/1256405/The-technology-acceptance-model-revisited)) |
| Human rating of AI copy | AI quality | Likert scores for relevance, fluency and Urdu correctness |
| Performance | Engineering quality | Time to generate N emails, queue throughput, API cost per 100 emails |
| Deliverability | Professional practice | SPF/DKIM/DMARC pass, spam-score result, bounce handling demo |

The A/B design follows a strong precedent. Sahni, Wheeler and Chintagunta ran randomized field experiments in which adding the recipient's name to the subject line raised open probability by **20% (9.05% → 10.80%)**, sales leads by **31%**, and cut unsubscribes by **17%** ([Marketing Science 2018](https://econpapers.repec.org/RePEc:inm:ormksc:v:37:y:2018:i:2:p:236-258)). A tourism study comparing ChatGPT-4o promotional content with human-written content gives a direct model for an "AI vs generic" comparison ([JTAER 2026](https://doi.org/10.3390/jtaer21020067)).

The student must be honest about statistical power. Sahni's effects were small and needed very large lists, and a Faisalabad pilot will not have that. By a standard two-proportion calculation (5% significance, 80% power), detecting a CTR jump from 3% to 8% needs about **325 recipients per group**. Smaller differences need far more. Brevo's 300/day cap means about 650 sends take three days. If the partner's consenting list is smaller than that, frame the experiment as a pilot, report confidence intervals rather than claiming significance, and lean on the SUS, human ratings and task-comparison results as the main evidence. A counter-finding helps here: hotel-newsletter subject lines using generic persuasion principles did **not** raise opens ([Sustainability 2023](https://mdpi-res.com/d_attachment/sustainability/sustainability-15-03358/article_deploy/sustainability-15-03358.pdf)). That sharpens the hypothesis into *content-level* personalization (destination, budget, season, language) versus generic blasts.

## Four literature strands justify bilingual, personalized lifecycle email

The literature review can be built on four strands, closed with the Pakistani gap.

The first strand is **email marketing in tourism**. It is small but citable. Garbani-Nerini et al.'s longitudinal study of a Swiss regional destination-marketing organisation's newsletters, segmented by language, supports language and cultural tailoring ([Springer](https://link.springer.com/chapter/10.1007/978-3-030-94751-4_34)). The 2023 hotel-newsletter study supplies the counter-finding on persuasion cues ([MDPI](https://mdpi-res.com/d_attachment/sustainability/sustainability-15-03358/article_deploy/sustainability-15-03358.pdf)). Sahni et al. anchor the general personalization evidence ([Stanford GSB](https://gsb.stanford.edu/faculty-research/working-papers/personalization-email-marketing-role-non-informative-advertising)).

The second strand is **tourism recommender systems**, which justify the AI core. Useful sources are Shambour et al.'s 2024 personalized tourism recommendations ([IJIKM](http://www.ijikm.org/Volume19/IJIKMv19Art017Shambour10348.pdf)), a 2024 hybrid hotel recommender that combines content-based and collaborative filtering with review sentiment ([Springer](https://link.springer.com/article/10.1007/s41060-024-00598-7)), and session-based hotel recommendation on Trivago data ([arXiv](https://arxiv.org/pdf/1908.00071)).

The third strand is **CRM in tourism and hospitality**, which frames SafarMail as a retention system. Key sources are Rahimi et al.'s 2017 state-of-the-art review ([Tourism Review](https://www.doi.org/10.1108/TR-01-2017-0011)) and Law et al.'s 2018 systematic review, which identifies technology and tools as a research focus ([PolyU](https://research.polyu.edu.hk/en/publications/systematic-review-of-hospitality-crm-research/)).

The fourth strand is **generative AI in tourism marketing**. Ali et al. surveyed practitioners on its risks and benefits ([JGHT](https://digitalcommons.usf.edu/cgi/viewcontent.cgi?article=1046&context=jght)). The 2026 JTAER experiment compares AI-written and human-written content ([MDPI](https://doi.org/10.3390/jtaer21020067)). A 2026 bibliometric map in *Current Issues in Tourism* is useful for finding further 2024–2026 papers ([T&F](https://www.tandfonline.com/doi/full/10.1080/13683500.2026.2674077)).

The Pakistani close draws on TAM applied to Pakistani tourists' social-media adoption ([Journal of Tourism Futures](https://www.emerald.com/jtf/article/12/1/70/1256405/The-technology-acceptance-model-revisited)) and Tunio's 2025 study of barriers to digital marketing among Pakistani tourism entrepreneurs ([SUJO](https://sujo.usindh.edu.pk/index.php/ASIA-PACIFIC/article/view/7771)). No peer-reviewed study of email marketing by Pakistani travel agencies was found. That absence is itself a gap the report can claim.

Two cautions apply. These papers were seen through abstracts and summaries, so the student must read the originals before quoting effect sizes. A Scopus or Google Scholar search should also fill the missing 2020–2024 tourism-CRM review.

## Industry letters, live demos and Ignite funding lift marks

Pakistani FYPs are six-credit-hour, two-semester capstones under the HEC 2023 computing curriculum ([NCEAC](https://nceac.org.pk/Documents/Curriculums/BS%20Curriculm%20Computing%20Disciplines-2023.pdf)). They are judged in stages, and the defense and viva weigh most. NUST SEECS allocates Design Expo 10%, Mid Defense 30% and Final Defense 45% ([NUST SEECS](https://seecs.nust.edu.pk/wp-content/uploads/2020/06/FYP_Guidelines_02_11_2017_v1.4.pdf)). NED gives the final report 16% ([NED](https://se.neduet.edu.pk/sites/default/files/SE/FYP/new_template/12-Rubric%20for%20Final%20Report.pdf)). Virtual University's CS619 reportedly gives the final viva 25% and fails copy cases outright ([VU blog](https://vu-final-project-cs619-help.blogspot.com/2014/11/final-project-viva-voce-marking.html)). Rubrics are mapped to course and programme learning outcomes (CLOs/PLOs, the official outcome lists rubrics are scored against) and to solving a "complex computing problem" ([NED CCP](https://cct.neduet.edu.pk/sites/default/files/csit/T_facility/SE_CCP.pdf)). Grammar and plagiarism are checked ([IIU](https://iiu.edu.pk/wp-content/uploads/2023/06/FYP-Evaluation-Form-20062023.pdf); [UET](https://eesr.uet.edu.pk/wp-content/uploads/2020/03/fyp_guide_bok_mech-ksk__version.1.0.pdf)). Rubrics for Faisalabad universities such as GCUF could not be retrieved, so the student should get the department handbook from the FYP coordinator and label report sections to match its rubric rows.

Several extras turn a working system into a memorable one. The strongest is **a signed industry-partner letter** from a Faisalabad travel or Umrah agency, backed by an anonymised pilot on their customers. Next comes **a live deployed URL**, with a demo video and a GitHub repository that has a README and CI. A **visible human-approval step** for AI-written emails, plus an AI-disclosure line in the email footer, answers the ethics question before it is asked. **Consent features built ahead of the law** are another easy win: Pakistan's Personal Data Protection Bill (May 2023 draft) remained unenacted in 2026 guides ([Chambers](https://chambers.com/practice-guides/guides/data-protection-privacy-2026/pakistan/law-and-practice)), so double opt-in, one-click unsubscribe and bounce suppression make a strong viva point. The team should also apply to **Ignite's National Grassroots ICT Research Initiative (NGIRI)**, which funds prototypes of final-year ICT projects for students in semesters 7–8 and sends selected projects to a national championship ([NGIRI FAQs](https://ignite.org.pk/wp-content/uploads/2024/09/NGIRI-2023-24-FAQs.pdf)); current funding amounts are unverified. Finally, **a short paper** submitted to an HEC-recognised journal or a local IEEE-sponsored conference shows research output beyond the report.

Expo and exhibition marks exist at NUST and Sukkur IBA ([Sukkur IBA handbook](https://www.scribd.com/document/714845375/FYP-Handbook-V1-0-WPS)), so a polished live demo is directly rewarded. The most valuable habit costs nothing: every member must be able to explain the send engine, the automation loop and the AI prompt flow. A VU student account says buyers of code are exposed in the viva ([VU blog](https://vu-final-project-cs619-help.blogspot.com/2014/11/who-fails-final-year-project-cs619.html)).

## A two-semester plan mapped to defense milestones

The schedule below is a recommendation aligned to the usual sequence of proposal, SRS, design, mid defense, final defense and expo. It assumes a team of two to three students.

| Weeks | Phase | Deliverables |
|---|---|---|
| 1–3 (FYP-I) | Discovery | Interviews with 5–10 Faisalabad agencies, competitor scan (including Travora Hub), partner letter, scope document, proposal defense; start the NGIRI application |
| 4–7 | Requirements | SRS with use cases and numbered functional/non-functional requirements; literature review draft |
| 8–11 | Design and scaffold | ERD, class/sequence/activity diagrams, architecture; Laravel + Filament CRUD for contacts, packages, bookings |
| 12–16 | Core sending | Unlayer templates, Brevo queue sending, unsubscribe, click tracking, webhooks; **mid-defense demo** |
| 17–20 (FYP-II) | Automation | Segment builder, trip-date automation engine, Umrah/visa reminders, WhatsApp utility template, `wa.me` links |
| 21–24 | Intelligence | AI copywriter with approval, recommender, A/B campaigns, Urdu/RTL templates, dashboard |
| 25–28 | Evaluation | Test suite, deployment, SPF/DKIM/DMARC, partner pilot, A/B experiment, SUS and TAM surveys |
| 29–32 | Close-out | Final report, paper draft, demo video, **final defense and expo** |

A one-semester project compresses weeks 1–16 into about 14 weeks and stops after one automation and the AI copywriter.

## Free tiers shift and samples stay small: the main risks

| Risk | Why it matters | Mitigation |
|---|---|---|
| Seen as "Mailchimp clone + ChatGPT" | Lack of novelty is the classic rejection reason ([UMT](https://admin.umt.edu.pk/Media/Site/THA/FileManager/Main%20Reasons%20for%20NRPU%20Rejection.pdf)) | Lead with the trip data model, date-relative triggers, Urdu and WhatsApp; show the task comparison against Mailchimp/Brevo |
| Free tiers change mid-project | Gemini quotas have been cut; MailerLite and SendGrid changed in 2025–2026 | Driver/adapter pattern for email and LLM providers; keep Mailjet/Resend as fallbacks |
| WhatsApp cost and Meta verification | Marketing messages ~$0.047 each; Pakistani rates rose again in October 2026 ([Gupshup](https://partner-docs.gupshup.io/changelog/october-2026)) | Test number, utility templates only, `wa.me` links for everything else |
| Emails land in spam | Gmail/Yahoo bulk-sender rules | Own domain, SPF/DKIM/DMARC, one-click unsubscribe, double opt-in |
| Too few recipients for significance | About 325 per group needed for a 3%→8% CTR lift | Pilot framing, confidence intervals, triangulate with SUS and human ratings |
| No partner agency | Weakens relevance and the A/B test | Approach several agencies in week 1; fall back to volunteer recipients plus Faker data |
| Urdu rendering differs across email clients | Breaks the bilingual claim | Test in Gmail, Outlook and mobile apps early; keep a Roman Urdu fallback |
| Privacy of agency customer data | No enacted Pakistani law, but ethics committees care | Anonymise, keep API keys out of the code, record consent, keep an audit log |
| Scope creep | Twelve modules is ambitious | Freeze the MVP at mid defense; move send-time optimisation, the subject-line scorer and SMS to future work |

## Conclusion

The contribution worth defending is integration and context, not a new algorithm. Every component exists somewhere, but no affordable product found joins travel-date automation, Urdu, Umrah compliance reminders and low-cost WhatsApp handoff for a small Pakistani agency. That makes the data model (bookings with travel and visa dates driving automations) the intellectual heart of the project. The AI features add marks, but they will not carry the defense on their own.

The evaluation design matters as much as the build. Because opens are inflated and pilot lists are small, a team that reports clicks, replies, SUS scores and a side-by-side setup comparison with Mailchimp, and states its statistical limits plainly, will look more rigorous than one that claims a big open-rate lift. Partner interviews in the first month serve three purposes at once: they validate the gap, they supply the industry letter, and they feed the NGIRI application.
