# BAGGAGE CLAIM — Main Title

- `BAGGAGE_CLAIM_title_1080p.mp4` — final render (1920×1080, 24 fps, 13 s, H.264)
- `BRIEF.md` — creative brief: moodboard, fonts, colours, lighting, timing, grade, AI prompts
- `main.js` / `index.html` — the scene (three.js): worn tag, brass eyelet, leather strap, lights, DOF, grade, grain
- `render.mjs` — frame-accurate capture with Playwright

Re-render:

```bash
npm install
node render.mjs frames
ffmpeg -framerate 24 -i frames/f%04d.png -c:v libx264 -preset slow -crf 14 -tune grain -pix_fmt yuv420p -movflags +faststart BAGGAGE_CLAIM_title_1080p.mp4
```
