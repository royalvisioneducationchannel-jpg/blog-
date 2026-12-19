"""C04 · Three days in Amsterdam by train — 7-slide carousel, 1080x1350 (Sunset Weekly brand).
Client sheet: day-by-day itinerary; coral day label on each canal / museum / neighbourhood photo;
ticket shape on both travel slides; slide number in one corner; final prompt below the last tip.
Real photos only (Adobe Stock free tier) — see credits.md. Logo without a white card (client)."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageFilter

W, H, TOTAL = b.W, b.H, 7
CORAL, CREAM, INK = (255, 111, 89), (255, 250, 240), (23, 23, 23)
WHITE = (255, 255, 255)
P = lambda f: os.path.join(HERE, "photos", f)
OUT = os.path.join(HERE, "slides")

# copy exactly as the client sheet (Carousels tab, C04)
COVER = "Three days in Amsterdam by train"
DAYS = [  # slide, photo, focus, label, copy
    (3, "canalbikes_322170805.jpg", (0.45, 0.5), "DAY 1", "Follow the canals from Centraal towards the Nine Streets."),
    (4, "rijks_455535752.jpg", (0.5, 0.5), "DAY 2", "Pick one Museumplein museum and book a time."),
    (5, "jordaan_379922837.jpg", (0.62, 0.5), "DAY 3", "Browse the Jordaan before heading back."),
    (6, "stroopwafel_244776427.jpg", (0.36, 0.5), "TIP", "Leave a gap for apple pie or a warm stroopwafel."),
]
OUTBOUND = "From London, check your train time and arrival instructions."
RETURN = "Check your return station, departure time and ticket."
FINAL_PROMPT = "Save your long weekend plan."
STRIP = "SAVE YOUR WEEKEND PLAN"


def base(photo, focus, n, logo_top=True):
    im = b.cover_fit(P(photo), W, H, focus)
    im = b.shade(im, top=0.22, bottom=0.6, strength=0.82).convert("RGBA")
    d = ImageDraw.Draw(im)
    if logo_top:
        lg = b.logo(290)
        im.alpha_composite(lg, (40, 18))
    num = f"{n:02d} / {TOTAL:02d}"
    fm = b.font(b.MONO, 28)
    d.text((W - 60 - d.textlength(num, font=fm), 52), num, font=fm, fill=WHITE)
    return im, d


def label(d, x, y, text, fill=CORAL, color=INK):
    f = b.font(b.HEAVY, 40)
    bx = d.textbbox((0, 0), text, font=f)
    w, h = bx[2] - bx[0] + 52, 64
    d.rounded_rectangle((x, y, x + w, y + h), 32, fill=fill)
    d.text((x + 26 - bx[0], y + (h - (bx[3] - bx[1])) / 2 - bx[1]), text, font=f, fill=color)
    return y + h


def text_block(d, copy, bottom, f, max_w=940, gap=10):
    lines = b.wrap(d, copy, f, max_w)
    lh = f.size + gap
    y = bottom - lh * len(lines)
    for ln in lines:
        d.text((60, y), ln, font=f, fill=WHITE)
        y += lh
    return bottom - lh * len(lines)


def cover():
    im, d = base("canalflowers_531792466.jpg", (0.5, 0.62), 1, logo_top=False)
    b.put_logo(im, width=380, y=28)
    d = ImageDraw.Draw(im)
    fh = b.font(b.HEAVY, 96)
    big = b.font(b.HEAVY, 172)
    bx = d.textbbox((0, 0), "AMSTERDAM", font=big)
    big = b.font(b.HEAVY, int(172 * 960 / (bx[2] - bx[0])))
    y = 1238 - 96 - 172 - 104 - 40
    y = label(d, 60, y - 92, "3-DAY ITINERARY") + 28
    d.text((60, y), "THREE DAYS IN", font=fh, fill=WHITE); y += 104
    bx = d.textbbox((0, 0), "AMSTERDAM", font=big)
    d.text((60 - bx[0], y - bx[1] + 6), "AMSTERDAM", font=big, fill=WHITE); y += bx[3] - bx[1] + 34
    d.text((62, y), "by train", font=b.font(b.SERIF, 92), fill=b.AMBER)
    b.bottom_strip(d, 1, label=STRIP)
    return im


def ticket(kind, day, copy):
    """Cream rail ticket: red band, LON -> AMS route, stub with the day, sheet copy inside."""
    tw, th, stub = 900, 470, 210
    tk = Image.new("RGBA", (tw, th), (0, 0, 0, 0))
    d = ImageDraw.Draw(tk)
    d.rounded_rectangle((0, 0, tw - 1, th - 1), 24, fill=CREAM + (255,))
    d.rectangle((0, 0, tw - 1, 64), fill=b.RED + (255,))
    fm = b.font(b.MONO, 28)
    d.text((40, 16), f"{kind}  ·  BY TRAIN", font=fm, fill=WHITE)
    for yy in range(84, th - 20, 22):  # perforation
        d.line((tw - stub, yy, tw - stub, yy + 11), fill=(196, 184, 170, 255), width=3)
    a, z = ("LON", "AMS") if kind == "OUTBOUND" else ("AMS", "LON")
    na, nz = ("London", "Amsterdam") if kind == "OUTBOUND" else ("Amsterdam", "London")
    fb = b.font(b.HEAVY, 112)
    d.text((40, 84), a, font=fb, fill=INK)
    xa = 40 + d.textlength(a, font=fb) + 30
    ax1 = tw - stub - 40 - d.textlength(z, font=fb) - 30
    d.line((xa, 150, ax1, 150), fill=b.RED, width=6)
    d.polygon([(ax1 + 4, 150), (ax1 - 22, 136), (ax1 - 22, 164)], fill=b.RED)
    d.text((tw - stub - 40 - d.textlength(z, font=fb), 84), z, font=fb, fill=INK)
    fs = b.font(b.MONO, 26)
    d.text((42, 214), na.upper(), font=fs, fill=b.MUTED)
    d.text((tw - stub - 40 - d.textlength(nz.upper(), font=fs), 214), nz.upper(), font=fs, fill=b.MUTED)
    d.line((40, 268, tw - stub - 40, 268), fill=(226, 216, 204), width=2)
    fc = b.font(b.INTER, 38)
    y = 292
    for ln in b.wrap(d, copy, fc, tw - stub - 80):
        d.text((40, y), ln, font=fc, fill=INK); y += 50
    sx = tw - stub / 2
    d.text((sx - d.textlength("DAY", font=fm) / 2, 110), "DAY", font=fm, fill=b.MUTED)
    fd = b.font(b.HEAVY, 150)
    d.text((sx - d.textlength(day, font=fd) / 2, 140), day, font=fd, fill=b.RED)
    mask = Image.new("L", (tw, th), 0)
    md = ImageDraw.Draw(mask)
    md.rounded_rectangle((0, 0, tw - 1, th - 1), 24, fill=255)
    for cx in (tw - stub,):  # notches top and bottom of the tear line
        md.ellipse((cx - 22, -22, cx + 22, 22), fill=0)
        md.ellipse((cx - 22, th - 22, cx + 22, th + 22), fill=0)
    tk.putalpha(mask)
    pad = Image.new("RGBA", (tw + 100, th + 100), (0, 0, 0, 0))
    pad.alpha_composite(tk, (50, 50))
    pad = pad.rotate(-2.5, resample=Image.BICUBIC, expand=True)
    sh = Image.new("RGBA", pad.size, (0, 0, 0, 0))
    sh.putalpha(pad.getchannel("A").point(lambda v: v * 0.5))
    out = Image.new("RGBA", pad.size, (0, 0, 0, 0))
    out.alpha_composite(sh.filter(ImageFilter.GaussianBlur(18)), (10, 16))
    out.alpha_composite(pad)
    return out


def travel(n, photo, focus, kind, day, copy, heading, final=False):
    im, d = base(photo, focus, n)
    d.text((60, 190), heading, font=b.font(b.HEAVY, 84), fill=WHITE)
    tk = ticket(kind, day, copy)
    ty = 300
    im.alpha_composite(tk, ((W - tk.width) // 2, ty))
    d = ImageDraw.Draw(im)
    if final:
        f = b.font(b.HEAVY, 64)
        y = ty + tk.height + 10
        t = FINAL_PROMPT
        tw_ = d.textlength(t, font=f)
        d.text(((W - tw_) / 2, y), t, font=f, fill=WHITE)
        d.rectangle(((W - 120) / 2, y + 92, (W + 120) / 2, y + 98), fill=b.AMBER)
        b.bottom_strip(d, n, label=STRIP, swipe=False)
    else:
        b.bottom_strip(d, n, label=STRIP)
    return im


def day_slide(n, photo, focus, lab, copy):
    im, d = base(photo, focus, n)
    f = b.font(b.HEAVY, 68)
    top = text_block(d, copy, H - 140, f, max_w=960)
    label(d, 60, top - 92, lab)
    b.bottom_strip(d, n, label=STRIP)
    return im


def main():
    os.makedirs(OUT, exist_ok=True)
    slides = [cover(),
              travel(2, "londontrain_198902880.jpg", (0.3, 0.5), "OUTBOUND", "1", OUTBOUND, "GETTING THERE")]
    slides += [day_slide(*row) for row in DAYS]
    slides.append(travel(7, "centraal_492009667.jpg", (0.55, 0.5), "RETURN", "3", RETURN, "HEADING HOME", final=True))
    names = ["Cover_Three_Days_In_Amsterdam", "Getting_There_Train_Ticket", "Day1_Canals_Nine_Streets",
             "Day2_Museumplein", "Day3_Jordaan", "Tip_Apple_Pie_Stroopwafel", "Heading_Home_Return_Ticket"]
    for i, (s, nm) in enumerate(zip(slides, names), 1):
        s.convert("RGB").save(os.path.join(OUT, f"C04_{i:02d}_{nm}.jpg"), quality=92)
    th = [s.convert("RGB").resize((270, 338)) for s in slides]
    sheet = Image.new("RGB", (270 * 7 + 60, 338), "white")
    for i, t in enumerate(th):
        sheet.paste(t, (i * 280, 0))
    sheet.save(os.path.join(HERE, "C04_preview.jpg"), quality=88)


if __name__ == "__main__":
    main()
