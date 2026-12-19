"""C07 · 10 things to check before New York — 7-slide carousel, 1080x1350 (Sunset Weekly brand).
Client sheet: keep the count, drop the ranking; two numbered tips per card with one New York photo;
numbers highlighted in yellow. Reference (top-ten list posts): full-bleed bright photo, big bold
type with a soft drop shadow, one highlighted word. Real photos only (Adobe Stock free) — credits.md.
Logo without a white card (client)."""
import os, sys, zipfile
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageFilter
import numpy as np

W, H, TOTAL = b.W, b.H, 7
YELLOW, INK, WHITE = (255, 199, 0), (23, 23, 23), (255, 255, 255)
P = lambda f: os.path.join(HERE, "photos", f)
OUT = os.path.join(HERE, "slides")

# copy exactly as the client sheet (Carousels tab, C07)
TIPS = [  # slide, photo, focus, label, [(num, tip)]
    (2, "cabs_358383906.jpg", (0.52, 0.5), "ARRIVAL",
     [("01", "Compare airport transfers."), ("02", "Pin your hotel neighbourhood.")]),
    (3, "subway_499121501.jpg", (0.55, 0.5), "GETTING AROUND",
     [("03", "Check subway changes."), ("04", "Map the walk from the station.")]),
    (4, "phone_522261389.jpg", (0.5, 0.42), "STAY CONNECTED",
     [("05", "Compare mobile data options."), ("06", "Download an offline map.")]),
    (5, "theatre_496323488.jpg", (0.5, 0.5), "SHOWS",
     [("07", "Book shows through official sellers."), ("08", "Check venue bag rules.")]),
    (6, "coffee_323418800.jpg", (0.42, 0.5), "MONEY",
     [("09", "Budget for meals and tax."), ("10", "Allow for tips.")]),
]
FINAL_PROMPT = "Save these ten planning tips."


def grade(im, warm=1.0):
    """Warm, bright travel look: gentle S-curve, amber highlights, cleaner shadows, light vibrance."""
    a = np.asarray(im.convert("RGB")).astype(np.float32) / 255
    l = (0.299 * a[..., 0] + 0.587 * a[..., 1] + 0.114 * a[..., 2])[..., None]
    a = np.clip(a + (a - 0.5) * 0.12 - 0.5 * (a - 0.5) ** 3, 0, 1)
    hi, sh = np.clip((l - 0.45) / 0.55, 0, 1), np.clip((0.40 - l) / 0.40, 0, 1)
    a = a + hi * np.array([0.06, 0.025, -0.05]) * warm + sh * np.array([-0.015, 0.005, 0.025])
    m = a.mean(axis=2, keepdims=True)
    a = m + (a - m) * 1.18                                                       # vibrance
    return Image.fromarray((np.clip(a, 0, 1) * 255).astype(np.uint8))


def scrim(im, y0, y1, alpha=190):
    """Soft dark gradient behind the text area only (y0 -> y1 ramps in)."""
    g = Image.new("L", (1, H), 0)
    for y in range(H):
        t = 0 if y < y0 else min(1, (y - y0) / max(1, y1 - y0))
        g.putpixel((0, y), int(alpha * (t ** 1.4)))
    sh = Image.new("RGBA", im.size, (0, 0, 0, 255))
    sh.putalpha(g.resize(im.size))
    im.alpha_composite(sh)


def shadow_text(im, xy, text, f, fill=WHITE, blur=10, alpha=180, anchor="la"):
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).text((xy[0] + 2, xy[1] + 5), text, font=f, fill=(0, 0, 0, alpha), anchor=anchor)
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(blur)))
    ImageDraw.Draw(im).text(xy, text, font=f, fill=fill, anchor=anchor)


def counter(im, n):
    shadow_text(im, (W - 56, 62), f"{n:02d} / {TOTAL:02d}", b.font(b.MONO, 30), anchor="ra", blur=6)


def base(photo, focus, warm=1.0, top_cut=0):
    src = Image.open(P(photo)).convert("RGB")
    if top_cut:  # drop the top rows (e.g. a building's corporate sign on the cover photo)
        src = src.crop((0, top_cut, src.width, src.height))
    im = grade(b.cover_fit_img(src, W, H, focus), warm).convert("RGBA")
    top = Image.new("RGBA", im.size, (0, 0, 0, 0))                                # light top shade for logo
    ImageDraw.Draw(top).rectangle((0, 0, W, 190), fill=(0, 0, 0, 90))
    im.alpha_composite(top.filter(ImageFilter.GaussianBlur(60)))
    return im


def cover():
    im = base("aerial_231608971.jpg", (0.5, 1.0), top_cut=150)
    mid = Image.new("RGBA", im.size, (0, 0, 0, 0))                                 # soft centre pool for the type
    ImageDraw.Draw(mid).ellipse((-120, 330, W + 120, 1060), fill=(0, 0, 0, 150))
    im.alpha_composite(mid.filter(ImageFilter.GaussianBlur(90)))
    b.put_logo(im, width=320, y=34)
    counter(im, 1)
    cx = W // 2
    shadow_text(im, (cx, 430), "10 THINGS", b.font(b.HEAVY, 170), fill=YELLOW, anchor="ma", alpha=210)
    shadow_text(im, (cx, 628), "to check before", b.font(b.SERIF, 92), anchor="ma", alpha=210)
    f = b.font(b.LEMON, 150)
    shadow_text(im, (cx, 760), "NEW YORK", f, anchor="ma", alpha=220, blur=12)
    d = ImageDraw.Draw(im)
    # swipe cue: yellow pill with an arrow
    pw, ph, py = 230, 74, 1150
    d.rounded_rectangle((cx - pw // 2, py, cx + pw // 2, py + ph), ph // 2, fill=YELLOW)
    d.text((cx - 22, py + ph // 2), "SWIPE", font=b.font(b.HEAVY, 30), fill=INK, anchor="mm")
    ax = cx + 66
    d.line((ax - 18, py + ph // 2, ax + 18, py + ph // 2), fill=INK, width=6)
    d.polygon([(ax + 26, py + ph // 2), (ax + 10, py + ph // 2 - 13), (ax + 10, py + ph // 2 + 13)], fill=INK)
    return im


def tip_slide(n, photo, focus, label, tips):
    im = base(photo, focus)
    scrim(im, 560, 1010, 215)
    b.put_logo(im, width=270, y=34)
    counter(im, n)
    d = ImageDraw.Draw(im)
    fl = b.font(b.HEAVY, 30)
    lw = d.textlength(label, font=fl)
    y = 690
    d.rounded_rectangle((60, y, 60 + lw + 44, y + 54), 27, outline=WHITE, width=3)
    d.text((82, y + 27), label, font=fl, fill=WHITE, anchor="lm")
    y += 96
    fnum, ftip = b.font(b.HEAVY, 92), b.font(b.HEAVY, 60)
    for num, tip in tips:
        # yellow number block (client: numbers highlighted in yellow)
        bw, bh = 168, 132
        sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
        ImageDraw.Draw(sh).rounded_rectangle((60, y + 8, 60 + bw, y + bh + 8), 22, fill=(0, 0, 0, 120))
        im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(10)))
        d = ImageDraw.Draw(im)
        d.rounded_rectangle((60, y, 60 + bw, y + bh), 22, fill=YELLOW)
        d.text((60 + bw // 2, y + bh // 2 + 2), num, font=fnum, fill=INK, anchor="mm")
        lines = b.wrap(d, tip, ftip, W - 60 - (60 + bw + 36))
        ty = y + bh // 2 - (len(lines) * 70) // 2 + 4
        for ln in lines:
            shadow_text(im, (60 + bw + 36, ty), ln, ftip, blur=8, alpha=200); ty += 70
        y += bh + 48
    return im


def end_slide():
    im = base("bridgesunset_358310618.jpg", (0.56, 0.5), warm=1.2)
    scrim(im, 520, 980, 220)
    b.put_logo(im, width=320, y=34)
    counter(im, 7)
    cx = W // 2
    d = ImageDraw.Draw(im)
    # bookmark icon in yellow
    bx, by, bw, bh = cx - 46, 700, 92, 120
    d.polygon([(bx, by), (bx + bw, by), (bx + bw, by + bh), (cx, by + bh - 34), (bx, by + bh)], fill=YELLOW)
    shadow_text(im, (cx, 860), "Save these ten", b.font(b.HEAVY, 92), anchor="ma", alpha=210)
    shadow_text(im, (cx, 962), "planning tips.", b.font(b.SERIF, 96), fill=YELLOW, anchor="ma", alpha=220)
    d = ImageDraw.Draw(im)
    d.rectangle((cx - 60, 1104, cx + 60, 1110), fill=YELLOW)
    shadow_text(im, (cx, 1140), "@SUNSET_WEEKLY", b.font(b.MONO, 34), anchor="ma", blur=6)
    return im


def main():
    os.makedirs(OUT, exist_ok=True)
    names = ["C07_01_cover.jpg"]
    slides = [cover()]
    for n, photo, focus, label, tips in TIPS:
        slides.append(tip_slide(n, photo, focus, label, tips))
        names.append(f"C07_{n:02d}_tips_{tips[0][0]}-{tips[1][0]}.jpg")
    slides.append(end_slide()); names.append("C07_07_save.jpg")
    for im, nm in zip(slides, names):
        im.convert("RGB").save(os.path.join(OUT, nm), quality=92)
    th = [s.convert("RGB").resize((270, 338)) for s in slides]
    pv = Image.new("RGB", (270 * 4 + 30, 338 * 2 + 10), "white")
    for i, t in enumerate(th):
        pv.paste(t, ((i % 4) * 280, (i // 4) * 348))
    pv.save(os.path.join(HERE, "C07_preview.jpg"), quality=88)
    with zipfile.ZipFile(os.path.join(HERE, "C07_New_York_10_Tips.zip"), "w", zipfile.ZIP_DEFLATED) as z:
        for nm in names:
            z.write(os.path.join(OUT, nm), nm)
        z.write(os.path.join(HERE, "caption.txt"), "C07_Caption_and_Hashtags.txt")


if __name__ == "__main__":
    main()
