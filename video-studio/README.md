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

# ZNS Tyres — Promo / Intro Video

`ZnsTyresIntro` (16:9, 1920×1080, ~31 sec), client branding from znstyres.com (red #E00000, charcoal #151515, Outfit font, logo):

1. **Opening** — speed lines, rolling tyre, "QUALITY TYRES. RELIABLE SERVICE."
2. **Logo** — ZNS logo reveal with shine + red/charcoal bands
3. **Services** — Tyre Fitting, Puncture Repair, Quality Tyres, Wheel Alignment & Tracking + workshop photo
4. **Premium Tyres** — brand logo tiles
5. **Mid-Range Tyres** — brand logo tiles
6. **Vehicles** — Cars, Jeeps & SUVs, Minivans
7. **Contact** — logo, phone, website, address

- Files: `src/zns/`; assets: `public/zns/` (logo, photo, `brands/*.svg`).
- Brands: Studio ke **Props** panel mein `premiumBrands` / `midRangeBrands` edit karein. `logo` khali ho to naam text mein dikhega; logo file `public/zns/brands/` mein rakh kar uska naam likh dein.
- Render: `npm run render:zns` → `out/zns-tyres-intro.mp4`
