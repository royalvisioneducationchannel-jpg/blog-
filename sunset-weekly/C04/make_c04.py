"""C04 · Three days in Amsterdam by train — 7-slide carousel, 1080x1350 (Sunset Weekly brand).
Client sheet: day-by-day itinerary; coral day label on each canal / museum / neighbourhood photo;
ticket shape on both travel slides; slide number in one corner; final prompt below the last tip.
Real photos only (Adobe Stock free tier) — see credits.md. Logo without a white card (client)."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageFilter
import numpy as np

W, H, TOTAL = b.W, b.H, 7
CORAL, CREAM, INK = (255, 111, 89), (255, 250, 240), (23, 23, 23)
WHITE = (255, 255, 255)
P = lambda f: os.path.join(HERE, "photos", f)
OUT = os.path.join(HERE, "slides")

# copy exactly as the client sheet (Carousels tab, C04)
OUTBOUND = "From London, check your train time and arrival instructions."
RETURN = "Check your return station, departure time and ticket."
FINAL_PROMPT = "Save your long weekend plan."
STRIP = "SAVE YOUR WEEKEND PLAN"
# Day slides adapt the client reference (5 days in Scotland): tinted photo background, location pill,
# white-framed stops with hand-drawn arrows, coral day label pinned on the first photo.
DAYS = [  # slide, bg photo, tint, pill, day label, sheet copy, frames [(photo, focus, title, when)]
    (3, "rijks2_178930062.jpg", (255, 168, 1), "Centraal to the Nine Streets", "DAY 1",
     "Follow the canals from Centraal towards the Nine Streets.",
     [("centraalnight_439258248.jpg", (0.5, 0.6), "Amsterdam Centraal", "START"),
      ("canalbikes_322170805.jpg", (0.4, 0.5), "The canal ring", "ALONG THE WAY"),
      ("canalboats_239908872.jpg", (0.45, 0.6), "Canal-side streets", "NINE STREETS AREA")]),
    (4, "museumplein_567399193.jpg", CORAL, "Museumplein", "DAY 2",
     "Pick one Museumplein museum and book a time.",
     [("rijks_455535752.jpg", (0.5, 0.55), "Rijksmuseum", "OPTION 1"),
      ("vangogh_263790213.jpg", (0.3, 0.6), "Van Gogh Museum", "OPTION 2")]),
    (5, "bikecanal_959133796.jpg", (64, 150, 170), "The Jordaan", "DAY 3",
     "Browse the Jordaan before heading back.",
     [("jordaan_379922837.jpg", (0.6, 0.5), "Jordaan canals", "MORNING"),
      ("jordaanwalk_527436060.jpg", (0.5, 0.4), "Side streets", "LATE MORNING"),
      ("centraal_492009667.jpg", (0.5, 0.6), "Back to Centraal", "AFTERNOON")]),
    (6, "canalcruise_165656455.jpg", (236, 120, 160), "A sweet stop", "TIP",
     "Leave a gap for apple pie or a warm stroopwafel.",
     [("applepie_280707707.jpg", (0.5, 0.55), "Apple pie", "ANY DAY"),
      ("stroopwafel_244776427.jpg", (0.36, 0.5), "Stroopwafel", "WARM, ON THE GO")]),
]


def tinted(photo, color, focus=(0.5, 0.5), k=0.55, dark=0.72):
    """Reference look: colour-washed photo (luminance kept), darkened so white type reads."""
    im = np.array(b.cover_fit(P(photo), W, H, focus)).astype(np.float32) / 255
    lum = (im @ np.array([0.299, 0.587, 0.114], np.float32))[..., None]
    col = np.array(color, np.float32) / 255
    wash = np.clip(lum * 1.25, 0, 1) * col + (1 - col) * 0.0
    out = (im * (1 - k) + wash * k) * dark
    return Image.fromarray((np.clip(out, 0, 1) * 255).astype(np.uint8)).convert("RGBA")


def number(d, n):
    num = f"{n:02d} / {TOTAL:02d}"
    fm = b.font(b.MONO, 28)
    d.text((W - 50 - d.textlength(num, font=fm), 26), num, font=fm, fill=WHITE)


def loc_pill(im, text, y=58):
    d = ImageDraw.Draw(im)
    f = b.font(b.INTER, 40)
    tw = d.textlength(text, font=f)
    w, h = tw + 150, 86
    x = (W - w) / 2
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).rounded_rectangle((x, y + 6, x + w, y + h + 6), h // 2, fill=(0, 0, 0, 90))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(8)))
    d = ImageDraw.Draw(im)
    d.rounded_rectangle((x, y, x + w, y + h), h // 2, fill=WHITE)
    px, py = x + 52, y + h / 2 - 6  # map pin
    d.ellipse((px - 15, py - 17, px + 15, py + 13), fill=b.RED)
    d.polygon([(px - 13, py + 2), (px + 13, py + 2), (px, py + 26)], fill=b.RED)
    d.ellipse((px - 6, py - 8, px + 6, py + 4), fill=WHITE)
    bx = d.textbbox((0, 0), text, font=f)
    d.text((x + 92 - bx[0], y + (h - (bx[3] - bx[1])) / 2 - bx[1]), text, font=f, fill=INK)


def frame(im, photo, focus, x, y, w, h, tag=None):
    pic = b.cover_fit(P(photo), w, h, focus)
    bd = 14
    card = Image.new("RGBA", (w + 2 * bd, h + 2 * bd), WHITE + (255,))
    card.paste(pic, (bd, bd))
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).rectangle((x + 8, y + 12, x + card.width + 8, y + card.height + 12), fill=(0, 0, 0, 120))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(12)))
    im.alpha_composite(card, (x, y))
    if tag:  # coral day label pinned on the photo
        d = ImageDraw.Draw(im)
        label(d, x + bd + 18, y + bd + 18, tag)


def caption(d, x, y, title, when, right=False):
    ft, fw = b.font(b.HEAVY, 42), b.font(b.MONO, 26)
    for txt, f, col, dy in ((title, ft, WHITE, 0), (when, fw, b.AMBER, 60)):
        tx = x - d.textlength(txt, font=f) if right else x
        d.text((tx, y + dy), txt, font=f, fill=col)


def arrow(d, p0, p1, bend):
    """Hand-drawn style curved arrow (quadratic curve + open head)."""
    (x0, y0), (x1, y1) = p0, p1
    cx, cy = (x0 + x1) / 2 + bend[0], (y0 + y1) / 2 + bend[1]
    pts = [((1 - t) ** 2 * x0 + 2 * (1 - t) * t * cx + t * t * x1,
            (1 - t) ** 2 * y0 + 2 * (1 - t) * t * cy + t * t * y1) for t in np.linspace(0, 1, 40)]
    d.line(pts, fill=WHITE, width=5, joint="curve")
    ex, ey = pts[-1]; px, py = pts[-5]
    ang = np.arctan2(ey - py, ex - px)
    for s_ in (2.6, -2.6):
        d.line((ex, ey, ex + 26 * np.cos(ang + s_), ey + 26 * np.sin(ang + s_)), fill=WHITE, width=5)


def copy_line(d, text, y0=1104):
    f = b.font(b.HEAVY, 50)
    y = y0
    for ln in b.wrap(d, text, f, 960):
        d.text((60, y), ln, font=f, fill=WHITE); y += 62


def day_slide(n, bg, tint, place, lab, copy, frames):
    im = tinted(bg, tint)
    loc_pill(im, place)
    d = ImageDraw.Draw(im)
    number(d, n)
    if len(frames) == 3:
        fw, fh = 430, 290
        A, B_, C = (60, 186), (W - 60 - fw - 28, 456), (60, 726)
        for (ph, fo, ti, wh), (x, y), tag in zip(frames, (A, B_, C), (lab, None, None)):
            frame(im, ph, fo, x, y, fw, fh, tag)
        d = ImageDraw.Draw(im)
        caption(d, 560, 236, frames[0][2], frames[0][3])
        caption(d, 60, 530, frames[1][2], frames[1][3])
        caption(d, 560, 790, frames[2][2], frames[2][3])
        arrow(d, (620, 350), (760, 444), (60, -40))
        arrow(d, (160, 640), (230, 716), (-60, 10))
    else:
        fw, fh = 500, 360
        A, B_ = (60, 186), (W - 60 - fw - 28, 620)
        for (ph, fo, ti, wh), (x, y), tag in zip(frames, (A, B_), (lab, None)):
            frame(im, ph, fo, x, y, fw, fh, tag)
        d = ImageDraw.Draw(im)
        caption(d, 630, 250, frames[0][2], frames[0][3])
        caption(d, 60, 700, frames[1][2], frames[1][3])
        arrow(d, (700, 380), (780, 606), (80, -20))
    copy_line(d, copy)
    b.bottom_strip(d, n, label=STRIP)
    return im


def cover():
    im = b.cover_fit(P("prinsengracht_222985940.jpg"), W, H, (0.42, 0.5))
    im = b.shade(im, top=0.55, bottom=0.3, strength=0.55).convert("RGBA")
    b.put_logo(im, width=360, y=26)
    d = ImageDraw.Draw(im)
    fs = b.font(b.SERIF, 70)
    y = 210
    for t in ("Three days in",):
        tw = d.textlength(t, font=fs)
        d.text(((W - tw) / 2, y), t, font=fs, fill=WHITE)
        d.line(((W - tw) / 2 - 150, y + 50, (W - tw) / 2 - 30, y + 50), fill=CORAL, width=4)
        d.line(((W + tw) / 2 + 30, y + 50, (W + tw) / 2 + 150, y + 50), fill=CORAL, width=4)
    big = b.font(b.LEMON, 150)
    bx = d.textbbox((0, 0), "AMSTERDAM", font=big)
    big = b.font(b.LEMON, int(150 * 940 / (bx[2] - bx[0])))
    bx = d.textbbox((0, 0), "AMSTERDAM", font=big)
    d.text(((W - (bx[2] - bx[0])) / 2 - bx[0], 320 - bx[1]), "AMSTERDAM", font=big, fill=WHITE)
    t = "by train"
    ft = b.font(b.SERIF, 84)
    d.text(((W - d.textlength(t, font=ft)) / 2, 320 + bx[3] - bx[1] + 18), t, font=ft, fill=WHITE)
    number(d, 1)
    b.bottom_strip(d, 1, label=STRIP)
    return im


def label(d, x, y, text, fill=CORAL, color=INK):
    f = b.font(b.HEAVY, 40)
    bx = d.textbbox((0, 0), text, font=f)
    w, h = bx[2] - bx[0] + 52, 64
    d.rounded_rectangle((x, y, x + w, y + h), 32, fill=fill)
    d.text((x + 26 - bx[0], y + (h - (bx[3] - bx[1])) / 2 - bx[1]), text, font=f, fill=color)
    return y + h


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


def travel(n, photo, focus, kind, day, copy, place, final=False):
    im = tinted(photo, (40, 40, 48), focus, k=0.35, dark=0.8)
    loc_pill(im, place)
    d = ImageDraw.Draw(im)
    number(d, n)
    tk = ticket(kind, day, copy)
    ty = 210
    im.alpha_composite(tk, ((W - tk.width) // 2, ty))
    d = ImageDraw.Draw(im)
    if final:
        f = b.font(b.HEAVY, 64)
        y = ty + tk.height + 20
        tw_ = d.textlength(FINAL_PROMPT, font=f)
        d.text(((W - tw_) / 2, y), FINAL_PROMPT, font=f, fill=WHITE)
        d.rectangle(((W - 120) / 2, y + 92, (W + 120) / 2, y + 98), fill=b.AMBER)
        b.bottom_strip(d, n, label=STRIP, swipe=False)
    else:
        b.bottom_strip(d, n, label=STRIP)
    return im


def main():
    os.makedirs(OUT, exist_ok=True)
    for f in os.listdir(OUT):
        os.remove(os.path.join(OUT, f))
    slides = [cover(),
              travel(2, "londontrain_198902880.jpg", (0.3, 0.5), "OUTBOUND", "1", OUTBOUND, "London to Amsterdam")]
    slides += [day_slide(*row) for row in DAYS]
    slides.append(travel(7, "centraalnight_439258248.jpg", (0.5, 0.5), "RETURN", "3", RETURN, "Amsterdam to London",
                         final=True))
    names = ["Cover_Three_Days_In_Amsterdam", "London_To_Amsterdam_Ticket", "Day1_Centraal_To_Nine_Streets",
             "Day2_Museumplein", "Day3_Jordaan", "Tip_Apple_Pie_Stroopwafel", "Return_Ticket"]
    for i, (s, nm) in enumerate(zip(slides, names), 1):
        s.convert("RGB").save(os.path.join(OUT, f"C04_{i:02d}_{nm}.jpg"), quality=92)
    th = [s.convert("RGB").resize((270, 338)) for s in slides]
    sheet = Image.new("RGB", (280 * 7 - 10, 338), "white")
    for i, t in enumerate(th):
        sheet.paste(t, (i * 280, 0))
    sheet.save(os.path.join(HERE, "C04_preview.jpg"), quality=88)


if __name__ == "__main__":
    main()
