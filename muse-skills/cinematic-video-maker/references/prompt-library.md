# Prompt Library for AI image / video generators

## Formula
[shot type] of [subject] + [material & wear details] + [environment/background]
+ [lighting: key direction, colour temp, rim] + [lens, aperture, depth of field]
+ [camera move] + [motion limits] + [texture/grade] + [aspect ratio] + negatives

## Vocabulary that raises quality
- **Shot:** macro product shot, extreme close-up, medium close-up, hero shot, top-down flat lay
- **Light:** single soft key light from above-left, tungsten 3200K, low-key lighting, rim light,
  backlight, practical light, hard light with crisp shadows, light falloff into pure black, chiaroscuro
- **Lens:** 85mm, 50mm, macro 100mm, f/1.8 shallow depth of field, soft focus falloff, anamorphic
- **Camera:** locked-off, very slow push-in (dolly in), slow orbit, rack focus, slow tilt up, parallax
- **Motion limits:** barely perceptible sway, no camera shake, no fast motion, gentle, steady
- **Texture/grade:** 35mm film grain, Kodak Vision3 500T look, subtle vignette, crushed blacks,
  warm highlights, desaturated mids, filmic contrast
- **Realism:** scuffed, scratched, creased, fingerprints, worn edges, patina, dust, imperfections

## Negative prompt (default)
cartoon, CGI look, plastic look, oversaturated, bounce, lens flare, glow, neon, bloom, outline text,
gradient text, drop shadow, extra text, misspelled text, watermark, cluttered background, warped hands,
jitter, flicker, morphing

## Templates
**Title on an object (still):**
Cinematic macro photograph of [object] in total darkness, [material + wear], printed text "[TITLE]"
in bold condensed capitals, single soft warm spotlight from above-left, faint [colour] rim light
from behind, pure black background, shallow depth of field, 85mm, 35mm film grain, subtle vignette,
minimal premium film title --ar 16:9

**Image-to-video motion:**
Locked camera with a very slow push-in. [Subject] stays still with a barely perceptible [sway/drift].
Light slowly fades up from darkness, focus racks onto [title area], faint rim light appears.
No shake, no fast motion, no particles, no glow. 35mm film grain.

**Logo reveal:**
Dark studio, [logo material e.g. brushed metal / embossed paper], light sweeps slowly across
from left to right revealing the logo, soft reflections, shallow depth of field, slow push-in, 24fps.

**Product film:**
Hero shot of [product] on [surface], slow orbit 20 degrees, soft key from left, rim from behind,
macro details of [feature], shallow depth of field, premium commercial grade.

## Text rule
AI models misspell text. Generate the plate WITHOUT text (or with blank label), then add the real
typography in code/editor, matched to the scene's perspective and lighting.
