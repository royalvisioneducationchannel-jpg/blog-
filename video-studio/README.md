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

# ZNS Tyres — Motion Graphics Promo

`ZnsTyresIntro` (16:9, 1920×1080, 30 sec) — fast-cut motion graphics synced to a 120 BPM soundtrack
(1 beat = 15 frames). Client branding from znstyres.com (red #E00000, charcoal #151515, logo).

| Frames | Scene | File |
| --- | --- | --- |
| 0–120 | Kinetic hook "YOUR ROAD SAFETY IS OUR PRIORITY." + tyre zoom-through | `IntroHook.tsx` |
| 120–210 | Logo slam: flash, shake, shockwave, burst lines, shine | `LogoDrop.tsx` |
| 210–390 | 6 hard cuts: services, vehicles, "Trusted brands" | `ServiceCuts.tsx` |
| 390–570 | Premium tyres: logo tiles slam in on the beat | `TierShowcase.tsx` |
| 570–750 | Mid-range tyres | `TierShowcase.tsx` |
| 750–900 | End card: logo, call, website, address | `Finale.tsx` |

Effects (camera punch-zoom, shake, flash, stripe wipe, slam text, grain) live in `src/zns/fx.tsx`.

## Soundtrack

`public/zns/soundtrack.mp3` is synthesized by `scripts/make_zns_audio.py` (music + impacts, whooshes,
risers, ticks) with cue frames matching the timeline. Regenerate after timing changes
(needs numpy + scipy):

```bash
python3 scripts/make_zns_audio.py out/soundtrack.wav
ffmpeg -y -i out/soundtrack.wav -b:a 192k public/zns/soundtrack.mp3
```

- Brands: Studio **Props** → `premiumBrands` / `midRangeBrands` (first 8 shown). Empty `logo` shows the name as text; put a logo file in `public/zns/brands/` and set its file name.
- Render: `npm run render:zns` → `out/zns-tyres-intro.mp4`

---

# BS Alliance — Group of Companies Video

`BsaAllianceVideo` (16:9, 1920×1080, 74.5 sec). It presents the BS Alliance group and its seven
companies. The concept comes from the client's "Indoor final video" showreel, rebuilt with motion graphics
on the same 120 BPM grid (1 beat = 15 frames).

| Frames | Scene | File |
| --- | --- | --- |
| 0–240 | Sector words on the beat → "Seven businesses. One vision." → BS Alliance logo slam | `src/bsa/GroupIntro.tsx` |
| 240–2025 | 7 company sections, 255 frames each: logo, name, tagline, 4 services, website/phone, photo or clip | `src/bsa/CompanySection.tsx` |
| 2025–2235 | All 7 logos, BS Group card, contact, final sting | `src/bsa/GroupOutro.tsx` |

- Company text, colours, logos and media: `src/bsa/theme.ts` (taken from each company's website).
- Assets: `public/bsa/logos`, `public/bsa/photos`, `public/bsa/clips` (clips cut from the client's showreel).
- Soundtrack: `scripts/make_bsa_audio.py` (shared instruments in `scripts/synth.py`). If you change section
  timing in `src/bsa/BsaVideo.tsx`, update the same numbers in the script and regenerate:

```bash
python3 scripts/make_bsa_audio.py out/bsa.wav
ffmpeg -y -i out/bsa.wav -b:a 192k public/bsa/soundtrack.mp3
```

- Render: `npm run render:bsa` → `out/bs-alliance-group.mp4`
