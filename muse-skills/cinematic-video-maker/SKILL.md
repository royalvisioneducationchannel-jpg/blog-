---
name: cinematic-video-maker
description: Make premium, cinematic videos (movie titles, intros, logo reveals, product films, social promos) instead of simple slideshow-style videos. Use whenever the user asks to make, improve, animate or "make proper" any video, title, intro, motion graphic, reel or promo, especially from a client brief. Covers research, creative brief, typography, colour, lighting, shot list, prompts for AI video generators, code-based 3D/motion rendering, colour grading, film texture and final QA.
---

# Cinematic Video Maker

Goal: every video should look like it was designed by a senior motion designer and
shot by a cinematographer. A simple fade-in of text on a background is never the
final answer.

Always follow the five phases in order. Do not jump straight to generating.

## Phase 1: Read the brief like a director
1. Extract every client instruction into a checklist. Sort it into: style, colours (with hex),
   typography, visual concept, lighting, texture/lens, duration/format, and things that are forbidden.
2. Rank the instructions. Hard rules (exact text, hex colours, "no glow") come before taste.
3. When something is missing, pick a sensible default and state it. Only ask about decisions that
   change the whole piece (for example, the aspect ratio for a reel compared with a film).

## Phase 2: Research and moodboard
- Look for references first: Pinterest, Behance, Art of the Title, film title sequences, product photography.
  If a site can't be reached, describe the references from knowledge and say so.
- Write a moodboard table: each reference and the one thing taken from it.
- Use `references/brief-template.md` to write the creative brief **before** making anything.

## Phase 3: Design decisions (write them down)
- **Typography:** pick a real font family with the weights you need (see `references/typography.md`).
  Use one family for title and subtitle, with a contrast of weight and tracking. Add a mono or small
  sans only for micro-text.
- **Colour:** exact hex values. Assign a role to every colour (text, accent, background, materials).
  The accent colour covers at most about 5% of the frame.
- **Lighting:** name the key, rim and fill. Give the direction, colour temperature and softness of each.
- **Shot list:** a timed table (see `references/motion-and-grade.md`). There is one main move per beat,
  and the moves never compete.

## Phase 4: Produce
Choose the route that fits the tools you have:

**A. AI video generator** (Runway, Kling, Veo, Sora, Firefly, Higgsfield and similar):
- First generate a perfect still (image model), then animate it with image-to-video.
- Build every prompt with the formula in `references/prompt-library.md`:
  subject, material details, environment, lighting, lens, camera move, motion limits, texture, then the negatives.
- Generate 3 to 4 variations, pick the best one and fix problems with targeted re-prompts.
- AI models often misspell text. Generate the plate without text, then add the typography in an editor
  or in code.

**B. Code-rendered** (when you can run code): use `assets/template/`.
- Use three.js for a real 3D scene, with PBR materials, a spot key light, a rim light and shadows.
- Make textures procedurally on canvas: wear, scratches, creases, print abrasion and fingerprints
  (as a roughness map).
- Post-processing: depth-of-field, an ACES tone curve, a grade, film grain, vignette and gate weave.
- Make it deterministic: `renderFrame(i)`. Capture with Playwright and encode with ffmpeg
  (`scripts/encode.sh`).
- Remotion or After Effects-style keyframing is also fine for 2D motion graphics. Apply the same
  rules for easing, grain and grade.

**C. Editor** (Premiere, DaVinci, CapCut, After Effects): follow the shot list, use the grade
recipe and add grain as an overlay layer.

## Phase 5: Finish and QA (mandatory)
- Make a contact sheet (6 frames) and look at it. Check the first frame, the last frame, the key moments
  and text spelling.
- Check against the client checklist from Phase 1, item by item, and fix anything that is missed.
- Check that the true blacks really are black and that no forbidden effect has crept in.
- Deliver: the final MP4 (H.264, CRF 14 to 18, `-tune grain`), the brief, and a note of what was
  checked and what was not.

## Quality rules (always)
- Motion uses ease-in-out (sine or cubic). Never use bounce or elastic easing unless the brief asks for it.
- Movement is slow and motivated: a push-in, a rack focus, a light fading up, a gentle sway.
- The light reveals the subject. Avoid "flying text".
- Real-world detail sells realism: wear, imperfections, light falloff and shallow depth of field.
- Use 24 fps for a film feel. Use 1920×1080 unless the brief says otherwise (1080×1920 for reels).
- Leave negative space. One hero element per frame.
- Grain goes over everything, including the text. Grain in the blacks stays very low so they still read as black.
