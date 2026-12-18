# Motion, timing and grade recipes

## Timing structure (title / intro, 8–15 s)
| Beat | Share | Example (13 s) |
|---|---|---|
| Black / breath | 5% | 0–0.8 s grain only |
| Reveal (light up) | 20% | 0.6–3.4 s key fades up |
| Focus / settle | 15% | 1.8–4.2 s rack focus |
| Accent appears | 15% | 3–5 s rim light |
| Secondary text | 15% | 6.2–8.2 s subtitle |
| Hold | 20% | 8–11 s |
| Exit | 10% | 11–12.4 s fade, accent lingers |

## Easing
- Default: easeInOutSine for camera moves, easeInOutCubic for focus pulls, easeOutCubic for text settling.
- Never use linear for visible moves. Never use bounce or elastic unless asked.
- A camera push-in should cover 10–20% of the distance over the whole shot, not more.
- Sway or drift: amplitude ≤ 1°, period 4–7 s.

## Lighting values (three.js, physical)
- Key spot: warm, linear RGB (1.0, 0.64, 0.38), cone 0.25 rad, penumbra 1.0. Ramp the colour from
  deep amber (1, 0.32, 0.07) to warm while it fades up. This looks like a tungsten bulb warming up.
- Rim: the accent colour, placed behind and to one side. It should show only on edges.
- Fade environment reflections together with the key. In three.js r163+, set `material.envMap` on each
  material instead of using `scene.environment`, because `scene.environment` ignores each material's
  `envMapIntensity`.

## Grade (shader or editor)
1. ACES filmic tone map.
2. Saturation 0.9.
3. Split tone: shadows slightly cool, about (0.97, 0.99, 1.02); highlights warm, about (1.03, 1.0, 0.95).
4. Convert to sRGB, then add a gentle S-curve (20–25%).
5. Vignette: corners down to 70%.
6. Grain: about 1.35 px, animated every frame. Amount ~0.016 in the blacks, ~0.075 in the mids, less in the highlights.
7. Gate weave: under 0.4 px, slow sine motion.
8. Exposure flicker: under 0.5%.

## Depth of field
- Focus on the hero (the title). Angle the object 15–20° so its ends fall out of focus.
- Circle of confusion in pixels = aperture × |z − focus| / z. Aperture 90–140 and a maximum radius of 16–20 px at 1080p.

## Export
```
ffmpeg -framerate 24 -i frames/f%04d.png -c:v libx264 -preset slow -crf 14 -tune grain -pix_fmt yuv420p -movflags +faststart out.mp4
```
Vertical reel: render at 1080×1920 and recompose. Do not just crop the 16:9 frame.
