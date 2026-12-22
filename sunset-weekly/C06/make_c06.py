"""C06 · What to pack for the Maldives: 8-slide carousel, 1080x1350 (Sunset Weekly brand).
Client sheet: "Turn each lesson into one packing choice. Shoot one overhead flat lay, crop six details
and finish with the complete bag." Slides 2-7 carry the six lessons word for word; the final prompt is
"Share this packing checklist." One real overhead flat lay (AdobeStock_250273806, isGenTech false) is
used for every slide: full on the cover and the end, cropped to one detail per lesson in between.
Original logo, no white card. Partners (CALPAK, Crocs UK) stay off the image and the caption."""
import os, sys, zipfile
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
sys.path.insert(0, os.path.join(HERE, "..", "C07"))
import make_c02 as b
import make_c07 as c7          # grade(), scrim(), shadow_text()
from PIL import Image, ImageDraw, ImageFilter

W, H, TOTAL = b.W, b.H, 8
b.TOTAL = TOTAL
RED, AMBER, INK, BLUSH, WHITE = b.RED, b.AMBER, b.INK, b.BLUSH, (255, 255, 255)
OUT = os.path.join(HERE, "slides")
grade, scrim, stext = c7.grade, c7.scrim, c7.shadow_text
FLATLAY = Image.open(os.path.join(HERE, "photos", "concept_250273806.jpg")).convert("RGB")
SX = FLATLAY.width / 1504                       # crop boxes below are in 1504-wide preview units

# slide, crop box (x0, y0, x1, y1) on the flat lay, lesson (client copy, word for word)
LESSONS = [
    (2, (372, 0, 812, 550), "Check your island transfer’s baggage limit first."),
    (3, (430, 0, 1270, 1004), "Choose a case that fits the smallest allowance."),
    (4, (500, 170, 940, 720), "Pack a spare swimsuit for the next dip."),
    (5, (1010, 230, 1450, 780), "Add slip-on shoes for the walk to the beach."),
    (6, (880, 40, 1320, 590), "Bring a cover-up for the trip back to lunch."),
    (7, (560, 330, 1080, 980), "Keep a change of clothes and essentials in your day bag."),
]
PROMPT = ("Share this", ("PACKING", "CHECKLIST."))


def crop(box):
    x0, y0, x1, y1 = (int(v * SX) for v in box)
    return b.cover_fit_img(FLATLAY.crop((x0, y0, x1, y1)), W, H, (0.5, 0.5))


def counter(im, n, on_photo=True):
    f = b.font(b.MONO, 30)
    t = f"{n:02d} / {TOTAL:02d}"
    if on_photo:
        stext(im, (W - 56, 62), t, f, anchor="ra", blur=6)
    else:
        ImageDraw.Draw(im).text((W - 56, 62), t, font=f, fill=INK, anchor="ra")


def lesson_slide(n, box, line):
    im = grade(crop(box)).convert("RGBA")
    top = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(top).rectangle((0, 0, W, 200), fill=(0, 0, 0, 95))
    im.alpha_composite(top.filter(ImageFilter.GaussianBlur(60)))
    scrim(im, 1150, 1350, 150)
    b.put_logo(im, width=300, y=34)
    counter(im, n)
    # blush lesson card: red number tab + the client line in ink
    f = b.font(b.HEAVY, 52)
    d = ImageDraw.Draw(im)
    lines = b.wrap(d, line, f, W - 120 - 200)
    lh = 64
    ch = max(200, 70 + lh * len(lines))
    y0 = 1210 - ch
    card = Image.new("RGBA", (W - 120, ch), (0, 0, 0, 0))
    cd = ImageDraw.Draw(card)
    cd.rounded_rectangle((0, 0, W - 121, ch - 1), 34, fill=BLUSH + (255,))
    cd.rounded_rectangle((0, 0, 150, ch - 1), 34, fill=RED + (255,))
    cd.rectangle((110, 0, 150, ch - 1), fill=RED + (255,))
    cd.text((75, ch // 2), f"{n - 1:02d}", font=b.font(b.HEAVY, 64), fill=WHITE, anchor="mm")
    ty = (ch - lh * len(lines)) // 2 + 4
    for ln in lines:
        cd.text((190, ty), ln, font=f, fill=INK); ty += lh
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    sh.paste((0, 0, 0, 110), (60, y0 + 14, W - 60, y0 + ch + 14), card.getchannel("A"))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(18)))
    im.alpha_composite(card, (60, y0))
    b.bottom_strip(ImageDraw.Draw(im), n, label="PACKING CHECKLIST")
    return im


def strip_slide(n, kicker, serif, heavy, heavy_size):
    """Blush top strip with the headline, the complete flat lay below (cover and end)."""
    ph = round(W * FLATLAY.height / FLATLAY.width)
    im = Image.new("RGBA", (W, H), BLUSH + (255,))
    im.paste(grade(FLATLAY.resize((W, ph), Image.LANCZOS)), (0, H - ph))
    b.put_logo(im, width=300, y=34)
    counter(im, n, on_photo=False)
    d = ImageDraw.Draw(im)
    x, y = 60, 200
    if kicker:
        d.rectangle((x, y + 12, x + 44, y + 20), fill=RED)
        d.text((x + 62, y), kicker, font=b.font(b.MONO, 30), fill=INK); y += 70
    d.text((x - 4, y), serif, font=b.font(b.SERIF, 92), fill=RED); y += 118
    for ln in ((heavy,) if isinstance(heavy, str) else heavy):
        d.text((x - 6, y), ln, font=b.font(b.HEAVY, heavy_size), fill=INK); y += int(heavy_size * 0.98)
    scrim(im, H - 230, H, 140)
    b.bottom_strip(ImageDraw.Draw(im), n, label="PACKING CHECKLIST" if n < TOTAL else "@SUNSET_WEEKLY")
    return im


def main():
    os.makedirs(OUT, exist_ok=True)
    slides = [strip_slide(1, "FAMILY TRAVEL LESSONS", "What to pack for the", "MALDIVES", 168)]
    names = ["C06_01_cover.jpg"]
    for n, box, line in LESSONS:
        slides.append(lesson_slide(n, box, line)); names.append(f"C06_{n:02d}_lesson.jpg")
    slides.append(strip_slide(TOTAL, None, PROMPT[0], PROMPT[1], 130)); names.append("C06_08_share.jpg")
    for im, nm in zip(slides, names):
        im.convert("RGB").save(os.path.join(OUT, nm), quality=92)
    th = [s.convert("RGB").resize((270, 338)) for s in slides]
    pv = Image.new("RGB", (280 * 4 - 10, 348 * 2 - 10), "white")
    for i, t in enumerate(th):
        pv.paste(t, ((i % 4) * 280, (i // 4) * 348))
    pv.save(os.path.join(HERE, "C06_preview.jpg"), quality=88)
    with zipfile.ZipFile(os.path.join(HERE, "C06_Maldives_Packing_Checklist.zip"), "w", zipfile.ZIP_DEFLATED) as z:
        for nm in names:
            z.write(os.path.join(OUT, nm), nm)
        z.write(os.path.join(HERE, "caption.txt"), "C06_Caption_and_Hashtags.txt")


if __name__ == "__main__":
    main()
