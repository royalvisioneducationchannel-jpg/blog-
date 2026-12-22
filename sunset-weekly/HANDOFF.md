# Sunset Weekly Jan 2027: handoff for a new chat

Read this first, then `brand/style-card.md`. The client brief for every piece is in `client_sheet.txt`; find a piece with `grep -n "<ID>" sunset-weekly/client_sheet.txt`. Each ID has rows in the Overview, Posts/Carousels/Reels, Partners and References tabs.

## User
- Muhammad Saleem, a WordPress developer in Pakistan. He takes the work through a middleman for a UK travel brand.
- Reply in **short Roman Urdu**. Don't ask questions unless you are blocked; if you must, put them all in one message.
- After each piece: show the image, push it, and end with "X theek hai, agla Y banaun?"

## Status
- **Done** (user approved or moved on): R01, S06 (made by the user), C02, S01, S09, R02, C04, S04, C07, S02, R03, S03, C05, S05.
- **S08 needs a redo first.** Client feedback: the text "looks like plain text, not right". Keep the photo idea
  (real hand + phone, blurred Seoul neon, two-pin route map on the screen), but give the headline real design:
  layered type, e.g. a red box behind "SEOUL" or "FIRST NIGHT", Playfair amber italic mixed with Inter Display
  Black caps, text partly behind the phone/hand (Pinterest "text behind object"), brand-colour accents.
  Plain white text stacked over a photo is not enough.
- **Then, in work order:** R04 → C03 → S07 → S10 → R05 → C06.
- Deadline is about 3 days for the whole sheet, so work fast and in batches.

## Hard rules (from the client and the user's feedback)
- **Photos and video:**
  - Real ones only, **no AI images**. Use Adobe Stock free tier through the Adobe MCP: `asset_search` with filters `{contentType, pricing:"free"}`, check `isGenTech:false`, then `asset_license_and_download_stock` (photo size 2400, video 1080; audio takes no size) and curl the presigned URL.
  - The thumbnail CDN (ftcdn) is blocked, so license free assets and inspect them locally.
  - Paid assets need the user's approval.
  - **Since 2026-12-20, Adobe free licensing fails** ("request to license the asset is invalid"). Assets that were already licensed still download.
    The user then said: find photos anywhere yourself. Use **Unsplash** (`images.unsplash.com/photo-...?w=2400&q=90&fm=jpg`;
    unsplash.com pages are behind a bot check, so get the image id with a web-fetch agent) or **Pexels** (`images.pexels.com`, `videos.pexels.com`).
    Only real photos, never Unsplash+ (paid). Credit the photographer in `credits.md`.
  - Background removal: upload to Adobe (`asset_initialize_file_upload` → PUT → `asset_finalize_file_upload`), then `image_remove_background`.
    The result downloads from `photoshop-api.adobe.io` (now allowed in the environment). See S08.
  - Record every asset in the piece's `credits.md`.
- **Compositing:** allowed if it looks photo-real, for example the skyline printed on a real book in S03 using the page geometry, the paper's shading and grain, and a hand mask. Never stickers, tickets, handwriting or fake props: the user says these "look AI".
- **Logo:** `brand/logo.png` **as supplied** (original red lettering + tagline). The user asked for the main logo, so do not use an all-white version on photos. **Never put it on a white card**; give it a soft shadow and keep it clearly readable. Use `b.put_logo(im, width, y)`. The all-white version is only for brand red or dark wood.
- **Colours:** red (233,36,0), amber (255,168,1), blush (255,237,233), ink (23,23,23). The user wants brand colours in headlines, for example a red box behind a word or an amber italic. He dislikes dark/black backgrounds that clash with the palette.
- **Type:** Inter Display Black for caps, Inter, and Playfair italic. **Don't add extra fonts or decorations.**
- **Text:** must sit on clear space and be fully readable. Posts must look bright ("khili") and well filled, never empty.
- **Copy from the sheet:**
  - Headline and subheading go on the image; for statics, the subheading goes **below** the headline.
  - The question goes in the caption.
  - Partner names go in the caption only, never on the image.
  - No invented dates, prices or claims.
- **Check every sheet column** (creative note, visual direction, reference) before you deliver. The user complains when anything is missed.
- **Client reference images** carry the most weight. The user also likes Pinterest-style ideas (for example "text behind mountain") mixed with the reference.
- **Reels:**
  - 1080x1920, 30 fps; hook in the first 3 s.
  - Licensed music (Adobe Audio), motion and cuts on the beat, zoom-through transitions, a colour grade.
  - Text clear of app UI (top 230, bottom 440, right 150).
  - End on the audience prompt card.
  - Audio: loudnorm -14 LUFS, true peak about -1.5 dBFS (use a pre-limiter).

## Code layout
- Each piece has its own folder with `make_<id>.py` (or `render_<id>.py`), `photos/` or `src/`, the output jpg/mp4, `caption.txt` and `credits.md`.
- Carousels also have `slides/`, a preview and a named zip that contains the caption file.
- Shared helpers live in `C02/make_c02.py`, imported as `b`:
  - `font`, `logo`, `put_logo`, `cover_fit(path,w,h,focus)`, `cover_fit_img`, `shade`, `wrap`
  - constants `W=1080`, `H=1350`, `RED`, `AMBER`, `BLUSH`, `INK`
  - fonts `HEAVY`, `INTER`, `SERIF`, `MONO`
- Good templates to copy from:
  - C05: carousel with numbered map pins, route row, zip (8 slides)
  - S05: real product cut-out composited into a street photo, blush "quick-reference" strip
  - S08: real hand+phone cut-out (Adobe bg removal), drawn map warped onto the real screen
  - S04: photo composite and golden grade
  - S03: print onto a real book
  - C07: carousel with numbered tips
  - R03: reel with curtain wipes, poll card and synthesised SFX
  - R02: beat-synced reel
- Git: develop on branch `claude/modest-feynman-4uazbe`, commit and push after each piece. `.gitignore` excludes `*/src/*.mov` and `*.wav`.
- Also update the Sunset Weekly section of `/STATE.md` with one line per piece.
