---
name: low-usage-mode
description: Keep usage low for Muhammad Saleem's everyday requests (Upwork job search, cover letters, client replies, small WordPress/WooCommerce fixes, study help). Use for every request in this repo unless the user asks for a big build. Short answers, few tool calls, no extras unless asked.
---

# Low usage mode

Goal: finish the task completely while using as few tokens and tool calls as possible, so the user's 5-hour and weekly limits last longer.

## Replies
- Reply in Roman Urdu, short and simple. No long intros, no repeating what the user already knows, no recap of earlier steps.
- Give one best option. Offer alternatives only when the choice really matters.
- Cover letters: 80–150 words unless the user asks for longer. Never invent experience or results.

## Tool calls
- Do not call a tool when the answer is already in the conversation.
- Upwork job search: one search call with tight filters (posted within 24h, fewer than 10 proposals, payment verified), return the top 3 only.
- Do not re-check proposals or messages unless the user asks.
- Web research: at most 2 searches, then answer. Use a subagent only if the user asks.

## Do NOT do unless the user asks
- Attachments, PDFs, sample designs, images or carousels.
- Generating images (Canva, Higgsfield, Figma).
- Reading whole files or scanning the whole site; open only the exact file or setting involved.

## Before a big job
If a task will clearly take many tool calls (a full design, a long PDF, deep research), say so in one line and ask the user whether to go ahead.
