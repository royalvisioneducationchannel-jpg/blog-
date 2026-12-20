# Sunset Weekly Jan 2027: handoff for a new chat

Read this first, then `brand/style-card.md`. The client brief for every piece is in `client_sheet.txt`; find a piece with `grep -n "<ID>" sunset-weekly/client_sheet.txt`. Each ID has rows in the Overview, Posts/Carousels/Reels, Partners and References tabs.

## User
- Muhammad Saleem, a WordPress developer in Pakistan. He takes the work through a middleman for a UK travel brand.
- Reply in **short Roman Urdu**. Don't ask questions unless you are blocked; if you must, put them all in one message.
- After each piece: show the image, push it, and end with "X theek hai, agla Y banaun?"

## Status
- **Done** (user approved or moved on): R01, S06 (made by the user), C02, S01, S09, R02, C04, S04, C07, S02, R03, S03.
- **Next, in work order:** C05 → S05 → S08 → R04 → C03 → S07 → S10 → R05 → C06.
- Deadline is about 3 days for the whole sheet, so work fast and in batches.

## Hard rules (from the client and the user's feedback)
- **Photos and video:**
  - Real ones only, **no AI images**. Use Adobe Stock free tier through the Adobe MCP: `asset_search` with filters `{contentType, pricing:"free"}`, check `isGenTech:false`, then `asset_license_and_download_stock` (photo size 2400, video 1080; audio takes no size) and curl the presigned URL.
  - The thumbnail CDN (ftcdn) is blocked, so license free assets and inspect them locally.
  - Paid assets need the user's approval.
  - Record every asset in the piece's `credits.md`.
- **Compositing:** allowed if it looks photo-real, for example the skyline printed on a real book in S03 using the page geometry, the paper's shading and grain, and a hand mask. Never stickers, tickets, handwriting or fake props: the user says these "look AI".
- **Logo:** `brand/logo.png` as supplied (original red lettering + tagline, user wants the main logo), **never on a white card**, soft shadow, always clearly readable. Only on brand red or dark wood use the all-white version.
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
  - S04: photo composite and golden grade
  - S03: print onto a real book
  - C07: carousel with numbered tips
  - R03: reel with curtain wipes, poll card and synthesised SFX
  - R02: beat-synced reel
- Git: develop on branch `claude/modest-feynman-4uazbe`, commit and push after each piece. `.gitignore` excludes `*/src/*.mov` and `*.wav`.
- Also update the Sunset Weekly section of `/STATE.md` with one line per piece.
