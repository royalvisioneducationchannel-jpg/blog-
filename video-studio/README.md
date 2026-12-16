# Royal Vision — Video Studio (Remotion)

YouTube (16:9, 1920×1080, 30fps) videos ke liye branded editing setup.

## Video ka structure

`YouTubeVideo` = **Intro** (4s) → **Title Card** (4s) → **Footage + Lower-third** (8s) → **Outro / Subscribe** (6s)

| File | Kya hai |
| --- | --- |
| `src/scenes/Intro.tsx` | "ROYAL VISION / EDUCATION" brand intro |
| `src/scenes/TitleCard.tsx` | Video ka title + subtitle |
| `src/scenes/Footage.tsx` | Aapki recording + naam wali patti (lower-third) |
| `src/components/LowerThird.tsx` | Naam / role strip |
| `src/scenes/Outro.tsx` | "Dekhne ka shukriya" + Subscribe |
| `src/YouTubeVideo.tsx` | Sab scenes ko transitions ke saath jorta hai |
| `src/fonts.ts` | Brand font (Poppins) aur colors |

## Shuru karna

```bash
npm i
npm run dev
```

Browser mein Remotion Studio khulega. Wahan:
- **Props** panel se title, subtitle, naam aur role badlein.
- Text/elements par click kar ke style, position aur keyframes edit karein.
- Har scene `YouTube-Scenes` folder mein alag se bhi preview ho sakta hai.

## Apni footage lagana

1. Apni video ko `public/footage.mp4` ke naam se rakh dein (purani placeholder replace ho jayegi).
2. Video ki length ke hisaab se `Footage` ka `durationInFrames` badlein (seconds × 30):
   - `src/YouTubeVideo.tsx` → `name="Footage"` wali sequence
   - `src/Root.tsx` → `Footage` composition
3. `src/Root.tsx` mein `YouTubeVideo` ka total `durationInFrames` update karein:
   `Intro + Title + Footage + Outro − 45` (3 transitions × 15 frames).

## Render (MP4 export)

```bash
npm run render
```

Output: `out/youtube.mp4`

---

# ZNS Tyres — Intro Video

`ZnsTyresIntro` (16:9, 16 sec): **Hero** (rolling tyre + ZNS TYRES) → **Premium Tyres** → **Mid-Range Tyres** → **CTA** (znstyres.com)

- Files: `src/zns/` (`Hero.tsx`, `TierScene.tsx`, `TierScenes.tsx`, `Cta.tsx`, `Tyre.tsx`, `theme.ts`)
- Brand list badalni ho to Studio ke **Props** panel mein `premiumBrands` / `midRangeBrands` edit karein (ya `src/Root.tsx`).
- Render: `npm run render:zns` → `out/zns-tyres-intro.mp4`
