"""C05 · Thailand island hopping in four stops — 8-slide carousel, 1080x1350 (Sunset Weekly brand).
Client sheet: adapt the Iceland road-trip carousel -> coastal bases; repeat a small numbered pin on each
photo; NO ferry route lines (routes not confirmed). Copy exactly as the Carousels tab.
Real photos only (Adobe Stock free, isGenTech false) — see credits.md. Logo with no white card."""
import os, sys, zipfile
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
sys.path.insert(0, os.path.join(HERE, "..", "C07"))
import make_c02 as b
import make_c07 as c7          # grade(), scrim(), shadow_text()
from PIL import Image, ImageDraw, ImageFilter

W, H, TOTAL = b.W, b.H, 8
b.TOTAL = TOTAL                # bottom_strip() reads the module total
RED, AMBER, INK, WHITE = b.RED, b.AMBER, b.INK, (255, 255, 255)
P = lambda f: os.path.join(HERE, "photos", f)
OUT = os.path.join(HERE, "slides")
grade, scrim, stext = c7.grade, c7.scrim, c7.shadow_text

STOPS = ["Phuket", "Phi Phi", "Krabi", "Koh Lanta"]
# slide, photo, focus, stop no., name, line (client copy), pin (x, y) on the photo, pin label
STOP_SLIDES = [
    (2, "oldtownwalk_580216483.jpg", (0.42, 0.5), 1, "PHUKET",
     "Start with the colourful streets of the Old Town.", (300, 340), "Phuket Old Town"),
    (3, "mayabay_586632919.jpg", (0.86, 0.5), 2, "PHI PHI",
     "Save time for the limestone cliffs.", (640, 330), "Maya Bay, Phi Phi"),
    (4, "railay_314974972.jpg", (0.5, 0.5), 3, "KRABI",
     "Plan a boat trip to Railay Beach.", (560, 300), "Phra Nang, Railay"),
    (5, "lantasunset_282116181.jpg", (0.5, 0.5), 4, "KOH LANTA",
     "Keep an evening free for sunset.", (540, 640), "Koh Lanta"),
]
TIPS = [  # slide, photo, focus, label, copy
    (6, "chalongpier_391089596.jpg", (0.35, 0.5), "BEFORE YOU BOOK", "Compare pier locations and onward transfers."),
    (7, "luggagepier_622059813.jpg", (0.55, 0.5), "BEFORE YOU BOOK", "Check seasonal sailings and luggage limits before booking."),
]
FINAL_PROMPT = "Save this route for later."


def pin(im, x, y, num, r=34, fill=RED, ring=WHITE, fnt=None, numcol=WHITE):
    """Map pin (teardrop) with its number; (x, y) is the tip."""
    s = 4                                                       # draw large, then downsample = smooth edges
    pad = r * 2
    lay = Image.new("RGBA", ((2 * r + 2 * pad) * s, (3 * r + 2 * pad) * s), (0, 0, 0, 0))
    d = ImageDraw.Draw(lay)
    cx, cy, R = (r + pad) * s, (r + pad) * s, r * s
    tip = (cx, cy + int(R * 2.05))
    sh = Image.new("RGBA", lay.size, (0, 0, 0, 0))
    ds = ImageDraw.Draw(sh)
    ds.ellipse((cx - R, cy - R + 14 * s // 4, cx + R, cy + R + 14 * s // 4), fill=(0, 0, 0, 120))
    ds.polygon([(cx - R * 0.72, cy + R * 0.7 + 14), (cx + R * 0.72, cy + R * 0.7 + 14), (tip[0], tip[1] + 14)], fill=(0, 0, 0, 120))
    lay.alpha_composite(sh.filter(ImageFilter.GaussianBlur(8 * s)))
    d = ImageDraw.Draw(lay)
    bw = 5 * s
    d.ellipse((cx - R - bw, cy - R - bw, cx + R + bw, cy + R + bw), fill=ring)
    d.polygon([(cx - R * 0.78 - bw, cy + R * 0.6), (cx + R * 0.78 + bw, cy + R * 0.6), (tip[0], tip[1] + bw)], fill=ring)
    d.ellipse((cx - R, cy - R, cx + R, cy + R), fill=fill)
    d.polygon([(cx - R * 0.78, cy + R * 0.6), (cx + R * 0.78, cy + R * 0.6), tip], fill=fill)
    f = fnt or b.font(b.HEAVY, int(r * 1.15 * s))
    d.text((cx, cy + s), str(num), font=f, fill=numcol, anchor="mm")
    lay = lay.resize((lay.width // s, lay.height // s), Image.LANCZOS)
    im.alpha_composite(lay, (int(x - (r + pad)), int(y - tip[1] // s)))


def label_tag(im, x, y, text):
    """Small white location tag beside a pin (ink mono text)."""
    d = ImageDraw.Draw(im)
    f = b.font(b.MONO, 26)
    tw = d.textlength(text, font=f)
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).rounded_rectangle((x, y + 6, x + tw + 36, y + 50), 22, fill=(0, 0, 0, 110))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(8)))
    d = ImageDraw.Draw(im)
    d.rounded_rectangle((x, y, x + tw + 36, y + 44), 22, fill=WHITE)
    d.text((x + 18, y + 22), text, font=f, fill=INK, anchor="lm")


def put_logo(im, width=300, y=34):
    """Logo all white with a soft shadow (no card): reads on every photo, incl. red/purple skies."""
    lg = Image.open(os.path.join(b.BRAND, "logo.png")).convert("RGBA")
    lg = lg.crop(lg.getbbox())
    lg = lg.resize((width, int(lg.height * width / lg.width)), Image.LANCZOS)
    white = Image.new("RGBA", lg.size, WHITE); white.putalpha(lg.getchannel("A"))
    sh = Image.new("RGBA", (lg.width + 60, lg.height + 60), (0, 0, 0, 0))
    blk = Image.new("RGBA", lg.size, (0, 0, 0, 0)); blk.putalpha(lg.getchannel("A").point(lambda v: v * 0.75))
    sh.alpha_composite(blk, (30, 34)); sh = sh.filter(ImageFilter.GaussianBlur(9))
    sh.alpha_composite(white, (30, 30))
    im.alpha_composite(sh, ((W - sh.width) // 2, y - 30))


def counter(im, n):
    stext(im, (W - 56, 62), f"{n:02d} / {TOTAL:02d}", b.font(b.MONO, 30), anchor="ra", blur=6)


def base(photo, focus, warm=1.0):
    im = grade(b.cover_fit(P(photo), W, H, focus), warm).convert("RGBA")
    top = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(top).rectangle((0, 0, W, 200), fill=(0, 0, 0, 95))
    im.alpha_composite(top.filter(ImageFilter.GaussianBlur(60)))
    return im


def red_box_word(im, x, y, text, size, pad=(26, 14)):
    """Headline word in white caps on a brand-red box (left aligned at x)."""
    f = b.font(b.HEAVY, size)
    d = ImageDraw.Draw(im)
    x0, y0, x1, y1 = d.textbbox((0, 0), text, font=f)
    w, h = x1 - x0 + 2 * pad[0], y1 - y0 + 2 * pad[1]
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).rectangle((x, y + 10, x + w, y + h + 10), fill=(0, 0, 0, 110))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(12)))
    d = ImageDraw.Draw(im)
    d.rectangle((x, y, x + w, y + h), fill=RED)
    d.text((x + pad[0] - x0, y + pad[1] - y0), text, font=f, fill=WHITE)
    return x + w, y + h


def route_row(im, y, current=None, size=22, x0=None):
    """The four stops as small numbered pins in a row (no lines: ferry routes are not drawn)."""
    d = ImageDraw.Draw(im)
    f = b.font(b.MONO, 28)
    widths = [2 * size + 14 + d.textlength(s.upper(), font=f) for s in STOPS]
    gap = 34
    x = (W - (sum(widths) + gap * 3)) // 2 if x0 is None else x0
    for i, (s, w) in enumerate(zip(STOPS, widths)):
        on = current in (None, i + 1)
        pin(im, x + size + 6, y + 2 * size + 6, i + 1, r=size,
            fill=RED if on else WHITE, ring=WHITE if on else RED, numcol=WHITE if on else RED)
        stext(im, (x + 2 * size + 18, y + size + 2), s.upper(), f, anchor="lm", blur=6, alpha=200)
        x += w + gap


def stop_slide(n, photo, focus, num, name, line, pxy, tag):
    im = base(photo, focus, warm=0.6 if num == 4 else 1.0)
    if num == 4:  # lift the deep purple sky so the slide stays bright, not dark
        im = Image.eval(im.convert("RGB"), lambda v: int(255 * (v / 255) ** 0.8)).convert("RGBA")
    scrim(im, 700, 1060, 210)
    put_logo(im, width=300, y=34)
    counter(im, n)
    pin(im, pxy[0], pxy[1], num, r=36)
    label_tag(im, pxy[0] + 52, pxy[1] - 96, tag)
    d = ImageDraw.Draw(im)
    y = 836
    f = b.font(b.MONO, 30); t = f"STOP {num:02d} / 04"
    tw = ImageDraw.Draw(im).textlength(t, font=f)
    ImageDraw.Draw(im).rounded_rectangle((60, y, 60 + tw + 40, y + 50), 25, fill=AMBER)
    ImageDraw.Draw(im).text((80, y + 25), t, font=f, fill=INK, anchor="lm")
    y += 66
    _, y = red_box_word(im, 60, y, name, 128)
    y += 34
    f = b.font(b.SERIF, 60)
    for ln in b.wrap(ImageDraw.Draw(im), line, f, W - 130):
        stext(im, (62, y), ln, f, blur=8, alpha=210); y += 74
    b.bottom_strip(ImageDraw.Draw(im), n, label="SAVE THIS ROUTE")
    return im


def tip_slide(n, photo, focus, label, copy):
    im = base(photo, focus)
    scrim(im, 600, 1000, 215)
    put_logo(im, width=300, y=34)
    counter(im, n)
    d = ImageDraw.Draw(im)
    f = b.font(b.HEAVY, 34)
    lw = d.textlength(label, font=f)
    y = 800
    d.rounded_rectangle((60, y, 60 + lw + 48, y + 60), 30, fill=RED)
    d.text((84, y + 30), label, font=f, fill=WHITE, anchor="lm")
    y += 92
    f = b.font(b.HEAVY, 76)
    for ln in b.wrap(d, copy, f, W - 130):
        stext(im, (60, y), ln, f, blur=10, alpha=210); y += 88
    # bottom strip: the four numbered stops (left), swipe + progress (from the shared strip)
    strip = Image.new("RGBA", im.size, (0, 0, 0, 0))
    b.bottom_strip(ImageDraw.Draw(strip), n, label="X")
    strip.paste((0, 0, 0, 0), (0, H - 110, 560, H - 40))           # drop the shared pill, keep swipe + line
    im.alpha_composite(strip)
    route_row(im, H - 118, size=20, x0=60)
    return im


def cover():
    im = base("longtail_282042204.jpg", (0.30, 0.5))
    scrim(im, 760, 1150, 200)
    put_logo(im, width=320, y=34)
    counter(im, 1)
    cx = W // 2
    y = 820
    stext(im, (cx, y), "THAILAND", b.font(b.HEAVY, 150), anchor="ma", alpha=210, blur=12)
    y += 168
    stext(im, (cx, y), "island hopping", b.font(b.SERIF, 92), fill=AMBER, anchor="ma", alpha=220)
    y += 116
    f = b.font(b.HEAVY, 62)
    d = ImageDraw.Draw(im)
    tw = d.textlength("IN FOUR STOPS", font=f)
    red_box_word(im, int(cx - (tw + 48) / 2), y, "IN FOUR STOPS", 62, pad=(24, 12))
    route_row(im, 178)
    b.bottom_strip(ImageDraw.Draw(im), 1, label="SAVE THIS ROUTE")
    return im


def end_slide():
    im = base("krabicouple_641917135.jpg", (0.5, 0.62))
    scrim(im, 640, 1020, 215)
    put_logo(im, width=320, y=34)
    counter(im, TOTAL)
    cx = W // 2
    d = ImageDraw.Draw(im)
    bx, by, bw, bh = cx - 44, 760, 88, 114                       # bookmark (save) icon
    d.polygon([(bx, by), (bx + bw, by), (bx + bw, by + bh), (cx, by + bh - 32), (bx, by + bh)], fill=RED)
    stext(im, (cx, 905), "Save this route", b.font(b.HEAVY, 96), anchor="ma", alpha=210)
    stext(im, (cx, 1012), "for later.", b.font(b.SERIF, 100), fill=AMBER, anchor="ma", alpha=220)
    route_row(im, 178)
    b.bottom_strip(ImageDraw.Draw(im), TOTAL, label="@SUNSET_WEEKLY")
    return im


def main():
    os.makedirs(OUT, exist_ok=True)
    slides, names = [cover()], ["C05_01_cover.jpg"]
    for s in STOP_SLIDES:
        slides.append(stop_slide(*s)); names.append(f"C05_{s[0]:02d}_stop{s[3]}_{s[4].lower().replace(' ', '-')}.jpg")
    for s in TIPS:
        slides.append(tip_slide(*s)); names.append(f"C05_{s[0]:02d}_tip.jpg")
    slides.append(end_slide()); names.append("C05_08_save.jpg")
    for im, nm in zip(slides, names):
        im.convert("RGB").save(os.path.join(OUT, nm), quality=92)
    th = [s.convert("RGB").resize((270, 338)) for s in slides]
    pv = Image.new("RGB", (280 * 4 - 10, 348 * 2 - 10), "white")
    for i, t in enumerate(th):
        pv.paste(t, ((i % 4) * 280, (i // 4) * 348))
    pv.save(os.path.join(HERE, "C05_preview.jpg"), quality=88)
    with zipfile.ZipFile(os.path.join(HERE, "C05_Thailand_Island_Hopping.zip"), "w", zipfile.ZIP_DEFLATED) as z:
        for nm in names:
            z.write(os.path.join(OUT, nm), nm)
        z.write(os.path.join(HERE, "caption.txt"), "C05_Caption_and_Hashtags.txt")


if __name__ == "__main__":
    main()
