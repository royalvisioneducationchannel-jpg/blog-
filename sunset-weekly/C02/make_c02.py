"""C02 · Dubai departure checklist — 7-slide carousel, 1080x1350 (Sunset Weekly brand)."""
import os
from PIL import Image, ImageDraw, ImageFont, ImageFilter, ImageOps
import numpy as np

HERE = os.path.dirname(os.path.abspath(__file__))
BRAND = os.path.join(HERE, "..", "brand")
W, H = 1080, 1350
RED, AMBER, BLUSH, INK, MUTED = (233, 36, 0), (255, 168, 1), (255, 237, 233), (23, 23, 23), (107, 107, 107)
LEMON = os.path.join(BRAND, "LEMONMILK-Regular.ttf")
INTER = "/usr/share/fonts/opentype/inter/Inter-Medium.otf"
HEAVY = "/usr/share/fonts/opentype/inter/InterDisplay-Black.otf"
SERIF = os.path.join(BRAND, "playfair-display-latin-600-italic.woff")
MONO = os.path.join(BRAND, "ibm-plex-mono-latin-500-normal.woff")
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
    """Brand logo as supplied (transparent PNG), with a soft shadow so it holds on any photo."""
    im = Image.open(os.path.join(BRAND, "logo.png")).convert("RGBA")
    im = im.crop(im.getbbox())
    im = im.resize((width, int(im.height * width / im.width)), Image.LANCZOS)
    sh = Image.new("RGBA", (im.width + 40, im.height + 40), (0, 0, 0, 0))
    blk = Image.new("RGBA", im.size, (0, 0, 0, 150)); blk.putalpha(im.getchannel("A").point(lambda v: v * 0.55))
    sh.alpha_composite(blk, (20, 24)); sh = sh.filter(ImageFilter.GaussianBlur(10))
    sh.alpha_composite(im, (20, 20))
    return sh


def put_logo(im, width=420, y=30, box=False):
    if box:  # logo on a clean white card so it reads on any photo
        lg = Image.open(os.path.join(BRAND, "logo.png")).convert("RGBA")
        lg = lg.crop(lg.getbbox())
        lg = lg.resize((width, int(lg.height * width / lg.width)), Image.LANCZOS)
        px, py = 28, 18
        card = Image.new("RGBA", (lg.width + 2 * px, lg.height + 2 * py), (0, 0, 0, 0))
        ImageDraw.Draw(card).rounded_rectangle((0, 0, card.width - 1, card.height - 1), 16, fill=(255, 255, 255, 255))
        card.alpha_composite(lg, (px, py))
        sh = Image.new("RGBA", (card.width + 40, card.height + 40), (0, 0, 0, 0))
        blk = Image.new("RGBA", card.size, (0, 0, 0, 90))
        sh.alpha_composite(blk, (20, 26)); sh = sh.filter(ImageFilter.GaussianBlur(10))
        sh.alpha_composite(card, (20, 20))
        im.alpha_composite(sh, ((W - sh.width) // 2, y - 20))
        return
    lg = logo(width)
    im.alpha_composite(lg, ((W - lg.width) // 2, y))


def cover_fit(path, w, h, focus=(0.5, 0.5)):
    return cover_fit_img(Image.open(path).convert("RGB"), w, h, focus)


def cover_fit_img(im, w, h, focus=(0.5, 0.5)):
    return ImageOps.fit(im, (w, h), Image.LANCZOS, centering=focus)


def shade(im, top=0.0, bottom=0.55, strength=0.78):
    """Soft dark edge at the bottom (and optional top) so white text reads; no colour gradient."""
    w, h = im.size
    y = np.linspace(0, 1, h)[:, None]
    a = np.clip((y - (1 - bottom)) / bottom, 0, 1) ** 1.4 * strength
    if top:
        a = np.maximum(a, np.clip((top - y) / top, 0, 1) ** 1.6 * 0.5)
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


def centered(d, y, text, f, fill=(255, 255, 255)):
    x0, y0, x1, y1 = d.textbbox((0, 0), text, font=f)
    d.text(((W - (x1 - x0)) / 2 - x0, y - y0), text, font=f, fill=fill)
    return y + (y1 - y0)


def pill(d, cx, y, text, f=None, fill=RED, color=(255, 255, 255), dot=False):
    """Red pill tag, centred on cx (Instagram grid style)."""
    f = f or font(MONO, 30)
    tw = d.textlength(text, font=f)
    extra = 30 if dot else 0
    w, h = tw + 56 + extra, 56
    x = cx - w / 2
    d.rounded_rectangle((x, y, x + w, y + h), h // 2, fill=fill)
    if dot:
        d.rectangle((x + 26, y + 23, x + 36, y + 33), fill=color)
    bx = d.textbbox((0, 0), text, font=f)
    d.text((x + 28 + extra - bx[0], y + (h - (bx[3] - bx[1])) / 2 - bx[1]), text, font=f, fill=color)
    return y + h


def bottom_strip(d, n, label="SAVE BEFORE YOU FLY", swipe=True):
    """Bottom bar from the client's grid: mono pill left, SWIPE + progress line right."""
    y = H - 92
    f = font(MONO, 26)
    tw = d.textlength(label, font=f)
    d.rounded_rectangle((60, y - 6, 60 + tw + 82, y + 46), 26, outline=(255, 255, 255), width=2)
    d.rectangle((84, y + 15, 94, y + 25), fill=RED)
    d.text((110, y + 6), label, font=f, fill=(255, 255, 255))
    if swipe:
        if n < TOTAL:
            ax = W - 60
            d.line((ax - 44, y + 21, ax, y + 21), fill=(255, 255, 255), width=3)
            d.line((ax - 14, y + 9, ax, y + 21, ax - 14, y + 33), fill=(255, 255, 255), width=3)
            d.text((ax - 58 - d.textlength("SWIPE", font=f), y + 6), "SWIPE", font=f, fill=(255, 255, 255))
        else:
            t = f"{n:02d} / {TOTAL:02d}"
            d.text((W - 60 - d.textlength(t, font=f), y + 6), t, font=f, fill=(255, 255, 255))
    if not swipe:
        return
    # progress line with red dot
    x0, x1, ly = 60, W - 60, H - 26
    d.line((x0, ly, x1, ly), fill=(255, 255, 255, 120), width=2)
    px = x0 + (x1 - x0) * n / TOTAL
    d.line((x0, ly, px, ly), fill=RED, width=4)
    d.ellipse((px - 9, ly - 9, px + 9, ly + 9), fill=RED)


def cover_slide(photo, tag_text, big, italic, focus=(0.5, 0.5)):
    im = shade(cover_fit(os.path.join(HERE, "photos", photo), W, H, focus), top=0.25, bottom=0.62, strength=0.9)
    im = im.convert("RGBA")
    put_logo(im)
    d = ImageDraw.Draw(im)
    fi = font(SERIF, 170)
    fb = font(HEAVY, 132)
    lines = wrap(d, big, fb, W - 120)
    y = H - 150 - len(lines) * 128 - 168 - 90
    y = pill(d, W / 2, y, tag_text, dot=True) + 30
    y = centered(d, y, italic, fi) + 30
    for l in lines:
        centered(d, y, l, fb); y += 136
    bottom_strip(d, 1)
    return im.convert("RGB")


def circle_photo(path, d, ring=12):
    """Detail photo in a circle with a red ring and a red tick badge (reference: circle-with-icon)."""
    ph = cover_fit(path, d, d)
    out = Image.new("RGBA", (d + 60, d + 60), (0, 0, 0, 0))
    m = Image.new("L", (d, d), 0)
    ImageDraw.Draw(m).ellipse((0, 0, d - 1, d - 1), fill=255)
    out.paste(ph, (30, 30), m)
    dr = ImageDraw.Draw(out)
    dr.ellipse((30, 30, 30 + d - 1, 30 + d - 1), outline=(255, 255, 255), width=ring)
    r, cx, cy = 56, d - 10, d - 10
    dr.ellipse((cx - r, cy - r, cx + r, cy + r), fill=RED, outline=(255, 255, 255), width=6)
    dr.line([(cx - 27, cy + 2), (cx - 7, cy + 22), (cx + 29, cy - 20)], fill=(255, 255, 255), width=13, joint="curve")
    return out


def tick_slide(n, idx, photo, bg, text, final=None):
    im = shade(cover_fit(os.path.join(HERE, "photos", bg), W, H), top=0.25, bottom=0.7, strength=0.92).convert("RGBA")
    put_logo(im)
    d = ImageDraw.Draw(im)
    fb = font(HEAVY, 100)
    lines = wrap(d, text.upper(), fb, W - 120)
    # stack bottom-up so the copy sits on the strip: no dead space
    y = H - 150 - (96 if final else 0) - len(lines) * 108 + 8
    cp = circle_photo(os.path.join(HERE, "photos", photo), 400)
    top = y - 34 - 56 - cp.height
    im.alpha_composite(cp, ((W - cp.width) // 2, max(150, top)))
    y = pill(d, W / 2, y - 34 - 56, f"STEP {idx:02d}") + 34
    for l in lines:
        centered(d, y, l, fb); y += 108
    if final:
        centered(d, y + 26, final, font(SERIF, 66), fill=AMBER)
    bottom_strip(d, n)
    return im.convert("RGB")


def main():
    out = os.path.join(HERE, "slides")
    os.makedirs(out, exist_ok=True)
    slides = [cover_slide("00_cover_333020793.jpg", "TRAVEL TIPS", "DEPARTURE CHECKLIST", "Dubai",
                          focus=(0.5, 0.3))]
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
