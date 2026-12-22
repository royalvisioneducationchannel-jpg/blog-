"""C03 · Seven German cities to visit by train: 9-slide carousel, 1080x1350 (Sunset Weekly brand).
Client sheet: adapt the month-by-month reference -> city names; seven full-frame photos; one consistent
station-sign label on every city; independent choices, NOT a connected route (no lines, no arrows, no
"next stop"). Copy exactly as the Carousels tab. Final prompt: "Pick your first rail stop."
Real photos only (Adobe Stock free, isGenTech false), see credits.md. Original logo, no white card."""
import os, sys, zipfile
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
sys.path.insert(0, os.path.join(HERE, "..", "C07"))
import make_c02 as b
import make_c07 as c7          # grade(), scrim(), shadow_text()
from PIL import Image, ImageDraw, ImageFilter

W, H, TOTAL = b.W, b.H, 9
b.TOTAL = TOTAL                # bottom_strip() reads the module total
RED, AMBER, INK, WHITE = b.RED, b.AMBER, b.INK, (255, 255, 255)
P = lambda f: os.path.join(HERE, "photos", f)
OUT = os.path.join(HERE, "slides")
grade, scrim, stext = c7.grade, c7.scrim, c7.shadow_text

# slide, photo, focus (x, y), city, line (client copy, word for word)
CITIES = [
    (2, "berlin_506202477.jpg", (0.70, 0.5), "BERLIN", "Walk through history at the Brandenburg Gate."),
    (3, "hamburg_463450081.jpg", (0.30, 0.5), "HAMBURG", "Head to the harbour for a waterfront walk."),
    (4, "munich_296639933.jpg", (0.72, 0.5), "MUNICH", "Browse the stalls at Viktualienmarkt."),
    (5, "cologne_1095224049.jpg", (0.5, 0.5), "COLOGNE", "Step outside the station for the cathedral."),
    (6, "dresden_289574639.jpg", (0.5, 0.35), "DRESDEN", "Leave an afternoon for the art galleries."),
    (7, "heidelberg_310209530.jpg", (0.5, 0.95), "HEIDELBERG", "Wander the lanes of the old town."),
    (8, "frankfurt_259245655.jpg", (0.72, 0.5), "FRANKFURT", "Photograph the skyline from the riverbank."),
]
PROMPT = "Pick your first rail stop."


def put_logo(im, width=300, y=34):
    b.put_logo(im, width=width, y=y)


def counter(im, n):
    stext(im, (W - 56, 62), f"{n:02d} / {TOTAL:02d}", b.font(b.MONO, 30), anchor="ra", blur=6)


def base(photo, focus, warm=1.0):
    im = grade(b.cover_fit(P(photo), W, H, focus), warm).convert("RGBA")
    top = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(top).rectangle((0, 0, W, 200), fill=(0, 0, 0, 95))
    im.alpha_composite(top.filter(ImageFilter.GaussianBlur(60)))
    return im


def station_sign(im, x, y, name, num=None, size=104, center=False):
    """The one station-sign label used on every slide: ink nameplate, white edge line, white city caps,
    brand-red number tab on the left (choice number, not a stop order). Returns the sign's bottom y."""
    f = b.font(b.HEAVY, size)
    d = ImageDraw.Draw(im)
    x0, y0, x1, y1 = d.textbbox((0, 0), name, font=f)
    th = y1 - y0
    pad_x, pad_y = int(size * 0.36), int(size * 0.30)
    tab = int(th + 2 * pad_y) if num is not None else 0
    w, h = tab + (x1 - x0) + 2 * pad_x, th + 2 * pad_y
    if center:
        x = (W - w) // 2
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).rounded_rectangle((x, y + 12, x + w, y + h + 12), 14, fill=(0, 0, 0, 120))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(14)))
    d = ImageDraw.Draw(im)
    d.rounded_rectangle((x, y, x + w, y + h), 14, fill=INK)
    ins = max(5, size // 14)
    d.rounded_rectangle((x + ins, y + ins, x + w - ins, y + h - ins), 10, outline=WHITE, width=max(2, size // 34))
    if num is not None:
        d.rounded_rectangle((x + ins, y + ins, x + tab, y + h - ins), 10, fill=RED)
        d.rectangle((x + tab - 12, y + ins, x + tab, y + h - ins), fill=RED)
        d.text((x + ins / 2 + tab / 2, y + h / 2), str(num), font=b.font(b.HEAVY, int(size * 0.82)),
               fill=WHITE, anchor="mm")
    d.text((x + tab + pad_x - x0, y + pad_y - y0), name, font=f, fill=WHITE)
    return y + h


def city_slide(n, photo, focus, name, line):
    im = base(photo, focus)
    scrim(im, 600, 1000, 225)
    put_logo(im)
    counter(im, n)
    y = 846
    f = b.font(b.MONO, 30)
    stext(im, (62, y), "BY TRAIN · GERMANY", f, fill=AMBER, blur=6, alpha=200)
    y = station_sign(im, 60, y + 52, name, num=n - 1, size=96 if len(name) > 8 else 104)
    y += 34
    f = b.font(b.SERIF, 60)
    for ln in b.wrap(ImageDraw.Draw(im), line, f, W - 130):
        stext(im, (62, y), ln, f, blur=8, alpha=210); y += 74
    b.bottom_strip(ImageDraw.Draw(im), n, label="PICK YOUR STOP")
    return im


def cover():
    im = base("boarding_217915653.jpg", (0.30, 0.5))
    scrim(im, 620, 1080, 215)
    put_logo(im, width=320)
    counter(im, 1)
    x, y = 60, 760
    stext(im, (x, y), "Seven German cities", b.font(b.SERIF, 84), fill=WHITE, alpha=240, blur=10)
    stext(im, (x, y + 98), "to visit", b.font(b.SERIF, 84), fill=WHITE, alpha=240, blur=10)
    station_sign(im, x, y + 226, "BY TRAIN", size=132)
    b.bottom_strip(ImageDraw.Draw(im), 1, label="PICK YOUR STOP")
    return im


def end_slide():
    im = base("trainseat_391739102.jpg", (0.5, 0.5))
    shade = Image.new("RGBA", im.size, (0, 0, 0, 95))
    im.alpha_composite(shade)
    scrim(im, 560, 1000, 150)
    put_logo(im, width=320)
    counter(im, TOTAL)
    cx = W // 2
    stext(im, (cx, 300), "Pick your first", b.font(b.SERIF, 100), fill=AMBER, anchor="ma", alpha=230)
    stext(im, (cx, 420), "RAIL STOP.", b.font(b.HEAVY, 140), anchor="ma", alpha=210, blur=14)
    # the seven signs as a grid of separate choices (no lines between them: not a route)
    names = [c[3] for c in CITIES]
    rows = [names[:2], names[2:4], names[4:6], names[6:]]
    y = 640
    for row in rows:
        d = ImageDraw.Draw(im)
        fsz = 54
        widths = []
        for nm in row:
            x0, _, x1, _ = d.textbbox((0, 0), nm, font=b.font(b.HEAVY, fsz))
            widths.append((x1 - x0) + 2 * int(fsz * 0.36) + int(fsz * 0.72 + 2 * fsz * 0.30))
        gap = 26
        x = (W - (sum(widths) + gap * (len(row) - 1))) // 2
        for nm, w in zip(row, widths):
            station_sign(im, x, y, nm, num=names.index(nm) + 1, size=fsz)
            x += w + gap
        y += 118
    b.bottom_strip(ImageDraw.Draw(im), TOTAL, label="@SUNSET_WEEKLY")
    return im


def main():
    os.makedirs(OUT, exist_ok=True)
    slides, names = [cover()], ["C03_01_cover.jpg"]
    for s in CITIES:
        slides.append(city_slide(*s)); names.append(f"C03_{s[0]:02d}_{s[3].lower()}.jpg")
    slides.append(end_slide()); names.append("C03_09_pick_your_stop.jpg")
    for im, nm in zip(slides, names):
        im.convert("RGB").save(os.path.join(OUT, nm), quality=92)
    th = [s.convert("RGB").resize((270, 338)) for s in slides]
    pv = Image.new("RGB", (280 * 5 - 10, 348 * 2 - 10), "white")
    for i, t in enumerate(th):
        pv.paste(t, ((i % 5) * 280, (i // 5) * 348))
    pv.save(os.path.join(HERE, "C03_preview.jpg"), quality=88)
    with zipfile.ZipFile(os.path.join(HERE, "C03_German_Cities_By_Train.zip"), "w", zipfile.ZIP_DEFLATED) as z:
        for nm in names:
            z.write(os.path.join(OUT, nm), nm)
        z.write(os.path.join(HERE, "caption.txt"), "C03_Caption_and_Hashtags.txt")


if __name__ == "__main__":
    main()
