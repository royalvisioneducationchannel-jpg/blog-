"""C02 · Dubai departure checklist — 8-slide carousel, 1080x1350 (Sunset Weekly brand)."""
import os
from PIL import Image, ImageDraw, ImageFont, ImageFilter, ImageOps
import numpy as np

HERE = os.path.dirname(os.path.abspath(__file__))
BRAND = os.path.join(HERE, "..", "brand")
W, H = 1080, 1350
RED, AMBER, BLUSH, INK, MUTED = (233, 36, 0), (255, 168, 1), (255, 237, 233), (23, 23, 23), (107, 107, 107)
LEMON = os.path.join(BRAND, "LEMONMILK-Regular.ttf")
INTER = "/usr/share/fonts/opentype/inter/Inter-Medium.otf"
TOTAL = 7

# Slide copy exactly as the client sheet (Carousels tab, C02)
STEPS = [  # (small detail photo, full-bleed Dubai background, client copy)
    ("01_passport_552554566.jpg", "bg/1_downtown_114052706.jpg", "Check entry rules for your passport and dates."),
    ("layer_426421111.jpg", "bg/2_mall_315732434.jpg", "Pack a light layer for air-conditioned spaces."),
    ("shoes_223401107.jpg", "bg/3_alfahidi_725882990.jpg", "Bring shoes you can walk in all day."),
    ("03_esim_365836255.jpg", "bg/4_marina_404583729.jpg", "Check your phone supports your chosen eSIM."),
    ("05_taxi_456864344.jpg", "bg/5_szr_393775058.jpg", "Compare airport transfers for your arrival time."),
    ("06_hotel_208868211.jpg", "bg/6_marinanight_438456956.jpg", "Save your hotel name and address offline."),
]
FINAL_PROMPT = "Send this to your travel group."


def font(path, size):
    return ImageFont.truetype(path, size)


def logo(width):
    """Brand logo with its white background keyed out."""
    im = Image.open(os.path.join(BRAND, "logo.png")).convert("RGBA")
    a = np.array(im).astype(np.int16)
    white = (a[..., 0] > 235) & (a[..., 1] > 235) & (a[..., 2] > 235)
    a[..., 3] = np.where(white, 0, a[..., 3])
    im = Image.fromarray(a.astype(np.uint8))
    im = im.crop(im.getbbox())
    return im.resize((width, int(im.height * width / im.width)), Image.LANCZOS)


def logo_chip(width):
    """Logo on a small white rounded card, for use over photos."""
    lg = logo(width - 36)
    chip = Image.new("RGBA", (width, lg.height + 28), (0, 0, 0, 0))
    ImageDraw.Draw(chip).rounded_rectangle((0, 0, chip.width - 1, chip.height - 1), 14, fill=(255, 255, 255, 240))
    chip.alpha_composite(lg, (18, 14))
    return chip


def cover_fit(path, w, h, focus=(0.5, 0.5)):
    im = Image.open(path).convert("RGB")
    return ImageOps.fit(im, (w, h), Image.LANCZOS, centering=focus)


def shade(im, top=0.0, bottom=0.55, strength=0.78):
    """Soft dark edge at the bottom (and optional top) so white text reads; no colour gradient."""
    w, h = im.size
    y = np.linspace(0, 1, h)[:, None]
    a = np.clip((y - (1 - bottom)) / bottom, 0, 1) ** 1.6 * strength
    if top:
        a = np.maximum(a, np.clip((top - y) / top, 0, 1) ** 1.6 * 0.45)
    arr = np.array(im).astype(np.float32) * (1 - a[..., None])
    return Image.fromarray(arr.astype(np.uint8))


def wrap(draw, text, f, max_w):
    lines, cur = [], ""
    for word in text.split():
        t = (cur + " " + word).strip()
        if draw.textlength(t, font=f) <= max_w:
            cur = t
        else:
            lines.append(cur); cur = word
    return lines + [cur]


def tag(d, x, y, text):
    f = font(INTER, 28)
    w = d.textlength(text, font=f)
    d.rectangle((x, y, x + w + 36, y + 50), fill=RED)
    d.text((x + 18, y + 9), text, font=f, fill=(255, 255, 255))


def page_no(d, n, color):
    f = font(INTER, 30)
    t = f"{n}/{TOTAL}"
    d.text((W - 80 - d.textlength(t, font=f), 78), t, font=f, fill=color)


def photo_slide(n, photo, title, sub, focus=(0.5, 0.5), title_size=92, label="TRAVEL TIPS"):
    im = shade(cover_fit(os.path.join(HERE, "photos", photo), W, H, focus), top=0.22)
    im = im.convert("RGBA")
    im.alpha_composite(logo_chip(250), (80, 60))
    d = ImageDraw.Draw(im)
    page_no(d, n, (255, 255, 255))
    ft, fs = font(LEMON, title_size), font(INTER, 40)
    tl = wrap(d, title, ft, W - 160)
    sl = wrap(d, sub, fs, W - 160) if sub else []
    y = H - 110 - len(sl) * 54 - 30 - len(tl) * int(title_size * 1.12)
    tag(d, 80, y - 80, label)
    for line in tl:
        d.text((80, y), line, font=ft, fill=(255, 255, 255)); y += int(title_size * 1.12)
    d.rectangle((80, y + 14, 200, y + 22), fill=AMBER)
    y += 52
    for line in sl:
        d.text((80, y), line, font=fs, fill=(255, 255, 255)); y += 54
    return im.convert("RGB")


def circle_photo(path, d, ring=14):
    """Detail photo in a circle with a red ring and a red tick badge (reference: ⃠ circle → tick)."""
    ph = cover_fit(path, d, d)
    out = Image.new("RGBA", (d + 60, d + 60), (0, 0, 0, 0))
    m = Image.new("L", (d, d), 0)
    ImageDraw.Draw(m).ellipse((0, 0, d - 1, d - 1), fill=255)
    out.paste(ph, (0, 0), m)
    dr = ImageDraw.Draw(out)
    dr.ellipse((0, 0, d - 1, d - 1), outline=RED, width=ring)
    r, cx, cy = 62, d - 40, d - 40
    dr.ellipse((cx - r, cy - r, cx + r, cy + r), fill=RED, outline=(255, 255, 255), width=6)
    dr.line([(cx - 30, cy + 2), (cx - 8, cy + 24), (cx + 32, cy - 22)], fill=(255, 255, 255), width=14, joint="curve")
    return out


def tick_slide(n, idx, photo, bg, text, final=None):
    im = shade(cover_fit(os.path.join(HERE, "photos", bg), W, H), top=0.2, bottom=0.55, strength=0.85).convert("RGBA")
    im.alpha_composite(circle_photo(os.path.join(HERE, "photos", photo), 400), (70, 70))
    chip = logo_chip(230)
    im.alpha_composite(chip, (W - 80 - chip.width, 70))
    d = ImageDraw.Draw(im)
    f = font(INTER, 30)
    t = f"{n}/{TOTAL}"
    d.text((W - 80 - d.textlength(t, font=f), 90 + chip.height), t, font=f, fill=(255, 255, 255))
    # STEP label in amber, client copy in white, one flowing uppercase block
    ft = font(LEMON, 64)
    words = [(w, AMBER) for w in f"STEP {idx}:".split()] + [(w, (255, 255, 255)) for w in text.upper().split()]
    lines, cur, cw = [], [], 0
    sp = d.textlength(" ", font=ft)
    for w, c in words:
        ww = d.textlength(w, font=ft)
        if cur and cw + sp + ww > W - 160:
            lines.append(cur); cur, cw = [], 0
        cur.append((w, c)); cw += (sp if cw else 0) + ww
    lines.append(cur)
    lh = 78
    y = H - 110 - len(lines) * lh - (96 if final else 0)
    for line in lines:
        x = 80
        for w, c in line:
            d.text((x, y), w, font=ft, fill=c); x += d.textlength(w, font=ft) + sp
        y += lh
    if final:
        d.rectangle((80, y + 22, 200, y + 30), fill=AMBER)
        d.text((80, y + 52), final, font=font(INTER, 40), fill=(255, 255, 255))
    return im.convert("RGB")


def main():
    out = os.path.join(HERE, "slides")
    os.makedirs(out, exist_ok=True)
    slides = [photo_slide(1, "00_cover_333020793.jpg", "DUBAI DEPARTURE CHECKLIST",
                          "", focus=(0.5, 0.35), title_size=96)]
    for i, (p, bgp, t) in enumerate(STEPS, 1):
        slides.append(tick_slide(i + 1, i, p, bgp, t, FINAL_PROMPT if i == len(STEPS) else None))
    for i, s in enumerate(slides, 1):
        s.save(os.path.join(out, f"C02_{i:02d}.jpg"), quality=92)
    # preview strip
    thumbs = [s.resize((270, 338)) for s in slides]
    strip = Image.new("RGB", (270 * 4 + 30, 338 * 2 + 10), (255, 255, 255))
    for i, t in enumerate(thumbs):
        strip.paste(t, ((i % 4) * 280, (i // 4) * 348))
    strip.save(os.path.join(HERE, "C02_preview.jpg"), quality=88)


if __name__ == "__main__":
    main()
