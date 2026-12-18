# Template: code-rendered cinematic title (three.js)

Working example (the "BAGGAGE CLAIM" luggage-tag title). Adapt it as follows:
- Change the text, layout and wear in `makeTagTextures()`.
- Change the object geometry in `cardGeometry()`, `eyeletGeometry()` and `ribbonGeometry()`.
- Change the timing in `renderFrame()`.

```bash
npm install
node render.mjs frames
../../scripts/encode.sh frames out.mp4
```
Needs Node 18+, Playwright with Chromium, and ffmpeg.
