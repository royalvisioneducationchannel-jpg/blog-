"""Boarding Pass 2027: 90 s reel, 1080x1920 @30 fps (Sunset Weekly). On-screen text + music only.
Script: Boarding_Pass_2027_reel_script.docx (23 Dec 2026): 3 s hook, 12 places x 7 s, 3 s end.
Each place: 0.0 s the pass arrives (month, city, travel time) / 0.5-3.5 s one line every 0.7 s with a new
picture each time / 3.5-7.0 s all five lines hold, then the ticket tears.

v2 design (user: "v1 looks AI-made, make it professional / Pinterest motion / better fonts"):
- Follows brand/style-card.md: no emoji, stickers, glow or gradients; Lemon Milk display caps + Inter body,
  Playfair italic accent, IBM Plex Mono tags; red #E92400, amber, blush #FFEDE9, ink; square corners, thin rules,
  small red category tags (like sunsetweekly.com).
- Editorial poster layout: blush paper page, framed photo on top, a real boarding pass below. The pass has
  a perforation under its stub and tears along it at the end of every place.
- Motion: split-flap month (departure board), route line drawn with the plane moving along it, masked type
  reveals, photo push on every line, departure-board end card listing all 12 trips.
- The script's emoji markers become the script's own categories: EVENT, GO, DO, EAT, TIP.
Pictures: real photos (Pexels / Adobe Stock free), see credits.md. Music: AdobeStock_511566983, slowed so one
beat = 0.7 s = one line. Travel times are estimates from London (the script asks for them but gives none)."""
import os, sys, subprocess, wave, random
from functools import lru_cache
import numpy as np
import cv2
from PIL import Image, ImageDraw, ImageFont, ImageFilter

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "R04"))
sys.path.insert(0, HERE)
import render_r04 as r                       # LUT, ease(), ease_out(), make_logo()
from photos_bp27 import PICS

PH, SRC, OUT = (os.path.join(HERE, d) for d in ("photos", "src", "out"))
BRAND = os.path.join(HERE, "..", "brand")
W, H, FPS, SR = 1080, 1920, 30, 48000
HOOK, STEP, NC = 3.0, 7.0, 12
T_END = HOOK + STEP * NC
DUR = T_END + 3.0
BEAT = 0.7
BUL = [0.5 + k * BEAT for k in range(5)]
TEAR = 6.1

FD = "/usr/share/fonts/opentype/inter/"
LEMON = os.path.join(BRAND, "LEMONMILK-Regular.ttf")
INTER_SB, INTER_B = FD + "Inter-SemiBold.otf", FD + "Inter-Bold.otf"
SERIF = os.path.join(BRAND, "playfair-display-latin-700-italic.woff")
MONO = os.path.join(BRAND, "ibm-plex-mono-latin-500-normal.woff")
F = lambda p, s: ImageFont.truetype(p, s)
RED, AMBER, INK, WHITE = (233, 36, 0), (255, 168, 1), (23, 23, 23), (255, 255, 255)
BLUSH, PAPER, GREY = (255, 237, 233), (255, 251, 249), (118, 108, 105)

TAGS = ["EVENT", "GO", "DO", "EAT", "TIP"]
# month, city, code, travel time (estimate from London), five lines (script, word for word)
PLACES = [
    ("JAN", "Cape Town", "CPT", "≈ 11h 45m", ["Minstrel street parade, 2 Jan", "Rainbow houses of Bo-Kaap",
     "Meet the penguins at Boulders Beach", "Gatsby: a giant chip-stuffed sandwich", "Take the cable car up Table Mountain"]),
    ("FEB", "Rio de Janeiro", "GIG", "≈ 11h 50m", ["Carnival, 5–9 Feb", "Hilltop Santa Teresa",
     "Join a free street party (bloco)", "Feijoada: black bean and pork stew", "Selarón Steps at 6am, no crowds"]),
    ("MAR", "Dublin", "DUB", "≈ 1h 20m", ["St Patrick’s Festival, 13–17 March", "Howth cliffs, 30 min by train",
     "Live trad music at The Cobblestone", "Seafood chowder and brown bread", "The big parade is on the 17th"]),
    ("APR", "Bangkok", "BKK", "≈ 11h 30m", ["Songkran water fight, 13–15 April", "Silom Road or Khao San Road",
     "Start the morning at Wat Pho", "Mango sticky rice", "Buy a waterproof phone pouch"]),
    ("MAY", "Gloucester", "GLO", "≈ 2h by train", ["Cheese rolling race, 31 May", "Super-steep Cooper’s Hill",
     "Walk the cathedral’s film-famous cloisters", "Double Gloucester cheese", "Races start around noon. Come early"]),
    ("JUN", "Lisbon", "LIS", "≈ 2h 40m", ["Santo António street party, 12 June", "The lanes of Alfama",
     "Sunset at Miradouro da Graça", "Grilled sardines and cherry ginjinha", "Day trip: Sintra, 45 min by train"]),
    ("JUL", "Tromsø", "TOS", "≈ 3h 30m", ["Midnight sun until about 22 July", "Mount Storsteinen by cable car",
     "Go kayaking at midnight", "Arctic king crab", "Climb the 1,200 Sherpa steps, ride down"]),
    ("AUG", "Buñol and Valencia", "VLC", "≈ 2h 20m", ["La Tomatina tomato fight, 25 Aug",
     "Futuristic City of Arts and Sciences", "Boat trip on Albufera lake", "Paella in El Palmar, then iced horchata",
     "You need a ticket. Book early"]),
    ("SEP", "Munich", "MUC", "≈ 1h 50m", ["Oktoberfest, 18 Sept–3 Oct", "Viktualienmarkt food stalls",
     "Watch surfers ride a river in the city", "Hendl: crispy roast half-chicken", "Entry is free. Arrive before 11am"]),
    ("OCT", "Jaipur", "JAI", "≈ 11h · 1 stop", ["Diwali, 29 Oct", "Glowing Johari Bazaar and Hawa Mahal",
     "Amber Fort early in the morning", "Pyaaz kachori and a thick lassi", "See the whole city lit from Nahargarh Fort"]),
    ("NOV", "Mexico City", "MEX", "≈ 11h 45m", ["Day of the Dead, 1–2 Nov", "Giant altar in the Zócalo",
     "Candlelit cemetery night in Mixquic", "Pan de muerto and hot chocolate", "Come days early for the big parade"]),
    ("DEC", "Sydney", "SYD", "≈ 22h · 1 stop", ["Harbour fireworks, 31 Dec", "Christmas Day on Bondi Beach",
     "Bondi to Coogee cliff walk, 6 km", "Prawns at the new Sydney Fish Market", "Many fireworks spots are free"]),
]

# ---------------------------------------------------------------- layout (IG safe: top 230, bottom 440, right 150)
M = 36                                       # page margin
PX0, PY0, PX1, PY1 = M, M, W - M, 770        # photo frame
CX0, CY0 = M, 794                            # pass card (runs off the bottom)
TX, TR = 84, 930                             # text column: left / right limit
STUB_Y = 956                                 # perforation under the stub
ROW_Y0, ROW_H = 1150, 66


def fit(text, path, size, maxw, minsize=20):
    d = ImageDraw.Draw(Image.new("RGB", (1, 1)))
    while size > minsize and d.textlength(text, font=F(path, size)) > maxw:
        size -= 2
    return F(path, size)


def ease(t): return r.ease(t)
def eout(t): return r.ease_out(t)
def ein(t):
    t = min(max(t, 0.0), 1.0)
    return t * t * t


# ---------------------------------------------------------------- page + photos
_rng = np.random.default_rng(7)
GRAIN = (_rng.normal(0, 5.0, (H, W, 1))).astype(np.float32)


def page():
    a = np.empty((H, W, 3), np.float32); a[:] = BLUSH[::-1]           # BGR
    return np.clip(a + GRAIN, 0, 255)


PAGE = page().astype(np.uint8)


@lru_cache(maxsize=12)
def load(name):
    im = cv2.imread(os.path.join(PH, name))
    h, w = im.shape[:2]
    if h > 2200:
        im = cv2.resize(im, (int(w * 2200 / h), 2200), interpolation=cv2.INTER_AREA)
    return im


def crop_fit(img, w, h, cx, cy, zoom):
    ih, iw = img.shape[:2]
    s = max(w / iw, h / ih) * zoom
    cw, ch = w / s, h / s
    x0 = min(max(cx * iw - cw / 2, 0), iw - cw)
    y0 = min(max(cy * ih - ch / 2, 0), ih - ch)
    M_ = np.float32([[s, 0, -x0 * s], [0, s, -y0 * s]])
    return cv2.warpAffine(img, M_, (w, h), flags=cv2.INTER_LINEAR, borderMode=cv2.BORDER_REFLECT)


def grade(fr):
    """R04 colour look (warm curve + gentle saturation) without its full-screen vignette."""
    f = cv2.LUT(fr, r.LUT)
    hsv = cv2.cvtColor(f, cv2.COLOR_BGR2HSV).astype(np.float32)
    s_ = hsv[..., 1] / 255
    hsv[..., 1] = np.clip(255 * s_ * (1.08 + 0.2 * (1 - s_)), 0, 255)
    return cv2.cvtColor(hsv.astype(np.uint8), cv2.COLOR_HSV2BGR)


@lru_cache(maxsize=4)
def top_shade(h):
    y = np.arange(h, dtype=np.float32)[:, None, None]
    return 1 - 0.55 * np.clip((380 - y) / 330, 0, 1) ** 1.6


def photo_frame(pic, age, w=PX1 - PX0, h=PY1 - PY0):
    name, cx, cy = pic
    z = 1.04 + 0.05 * ease(min(age / 6.0, 1.0))
    f = grade(crop_fit(load(name), w, h, cx, cy, z)).astype(np.float32)
    return (f * top_shade(h)).astype(np.uint8)


def photo_at(seq, starts, lt, w=PX1 - PX0, h=PY1 - PY0, prev=None):
    """Photo in the frame at place time lt: push-left transition (0.34 s) on each new picture."""
    k = max(i for i, s in enumerate(starts) if lt >= s)
    age = lt - starts[k]
    cur = photo_frame(seq[k], age, w, h)
    old = photo_frame(seq[k - 1], starts[k] - starts[k - 1] + age, w, h) if k > 0 else prev
    if old is None or age >= 0.34:
        return cur
    p = ease(age / 0.34)
    dx = int(round(p * w))
    out = np.empty_like(cur)
    out[:, :w - dx] = old[:, dx:]
    out[:, w - dx:] = cur[:, :dx]
    # thin brand-red seam riding the cut
    x = w - dx
    out[:, max(0, x - 3):min(w, x + 3)] = RED[::-1]
    return out


# ---------------------------------------------------------------- vector bits
def plane_icon(size, col=INK):
    s = 4
    im = Image.new("RGBA", (size * s, size * s), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)
    u = size * s / 100
    P = lambda pts: [(x * u, y * u) for x, y in pts]
    d.polygon(P([(8, 46), (92, 46), (98, 50), (92, 54), (8, 54), (4, 50)]), fill=col)          # fuselage
    d.polygon(P([(40, 50), (62, 50), (40, 10), (32, 10)]), fill=col)                          # wing
    d.polygon(P([(40, 50), (62, 50), (40, 90), (32, 90)]), fill=col)
    d.polygon(P([(10, 50), (20, 50), (12, 30), (6, 30)]), fill=col)                           # tail
    d.polygon(P([(10, 50), (20, 50), (12, 70), (6, 70)]), fill=col)
    return im.resize((size, size), Image.LANCZOS)


PLANE = plane_icon(40)


def tag(text, fill, fg=WHITE, size=20, h=38):
    f = F(INTER_B, size)
    d = ImageDraw.Draw(Image.new("RGB", (1, 1)))
    tw = d.textlength(text, font=f) + size * 0.12 * (len(text) - 1)
    im = Image.new("RGBA", (int(tw + 26), h), fill + (255,))
    dd = ImageDraw.Draw(im)
    x = 13
    for ch in text:                          # letter-spaced caps
        dd.text((x, h / 2), ch, font=f, fill=fg, anchor="lm")
        x += d.textlength(ch, font=f) + size * 0.12
    return im


TAG_RED = {t: tag(t, RED) for t in TAGS}
TAG_INK = {t: tag(t, INK) for t in TAGS}

FLAP_W, FLAP_H, FLAP_GAP = 76, 100, 6
CHARS = "ABCDEFGHIJKLMNOPRSTUVWXYZ0123456789"


def flap_tile(ch, squash=1.0):
    im = Image.new("RGBA", (FLAP_W, FLAP_H), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)
    d.rectangle((0, 0, FLAP_W - 1, FLAP_H - 1), fill=INK + (255,))
    d.rectangle((0, 0, FLAP_W - 1, FLAP_H // 2 - 1), fill=(36, 34, 34, 255))
    g = Image.new("RGBA", (FLAP_W, FLAP_H), (0, 0, 0, 0))
    ImageDraw.Draw(g).text((FLAP_W / 2, FLAP_H / 2 + 2), ch, font=F(LEMON, 58), fill=WHITE, anchor="mm")
    if squash < 1.0:                         # top half folding down
        top = g.crop((0, 0, FLAP_W, FLAP_H // 2)).resize((FLAP_W, max(1, int(FLAP_H // 2 * squash))))
        g2 = Image.new("RGBA", g.size, (0, 0, 0, 0))
        g2.alpha_composite(g.crop((0, FLAP_H // 2, FLAP_W, FLAP_H)), (0, FLAP_H // 2))
        g2.alpha_composite(top, (0, FLAP_H // 2 - top.height))
        g = g2
    im.alpha_composite(g)
    d.line((0, FLAP_H // 2, FLAP_W, FLAP_H // 2), fill=(0, 0, 0, 255), width=3)
    return im


@lru_cache(maxsize=256)
def flap_cached(ch, sq):
    return flap_tile(ch, sq / 4)


def flaps(word, lt, t0, seed, settle_each=0.09, spin=0.42):
    """Split-flap word: each tile spins through letters, then lands (staggered)."""
    tiles = []
    rnd = random.Random(seed)
    for i, ch in enumerate(word):
        tl = t0 + spin + i * settle_each
        if lt >= tl or ch == " ":
            tiles.append(flap_cached(ch, 4))
        elif lt < t0:
            tiles.append(flap_cached(" ", 4))
        else:
            step = int((lt - t0) / 0.045)
            rnd.seed(seed * 997 + i * 31 + step)
            tiles.append(flap_cached(rnd.choice(CHARS), 1 + int(((lt - t0) / 0.045 % 1) * 3)))
    w = len(word) * FLAP_W + (len(word) - 1) * FLAP_GAP
    im = Image.new("RGBA", (w, FLAP_H), (0, 0, 0, 0))
    for i, t in enumerate(tiles):
        im.alpha_composite(t, (i * (FLAP_W + FLAP_GAP), 0))
    return im


def text_layer(text, font, fill):
    d = ImageDraw.Draw(Image.new("RGB", (1, 1)))
    x0, y0, x1, y1 = d.textbbox((0, 0), text, font=font)
    im = Image.new("RGBA", (x1 - x0 + 8, y1 - y0 + 16), (0, 0, 0, 0))
    ImageDraw.Draw(im).text((4 - x0, 8 - y0), text, font=font, fill=fill)
    return im


def mask_up(ov, img, x, y, p, dist=None):
    """Masked reveal: the layer slides up from below its own baseline (clip = its box)."""
    if p <= 0:
        return
    dist = img.height if dist is None else dist
    off = int(round((1 - eout(p)) * dist))
    if off >= img.height:
        return
    part = img.crop((0, 0, img.width, img.height - off))
    ov.alpha_composite(part, (int(x), int(y + off)))


# ---------------------------------------------------------------- the pass (static parts per place)
def card_base(idx):
    mon, city, code, travel, lines = PLACES[idx]
    cw, ch = W - 2 * M, H - CY0 + 40
    im = Image.new("RGBA", (cw, ch), PAPER + (255,))
    d = ImageDraw.Draw(im)
    for x in range(14, cw, 30):                                   # perforated top edge
        d.ellipse((x - 8, -8, x + 8, 8), fill=(0, 0, 0, 0))
    sy = STUB_Y - CY0                                            # stub perforation + side notches
    for x in range(40, cw - 30, 22):
        d.line((x, sy, x + 11, sy), fill=(190, 180, 176, 255), width=2)
    d.ellipse((-22, sy - 22, 22, sy + 22), fill=(0, 0, 0, 0))
    d.ellipse((cw - 22, sy - 22, cw + 22, sy + 22), fill=(0, 0, 0, 0))
    lx = TX - M
    fm = F(MONO, 20)
    d.text((lx, sy + 20), "DESTINATION", font=fm, fill=GREY)
    d.text((TR - M, sy + 20), f"{idx + 1:02d} / 12", font=fm, fill=GREY, anchor="ra")
    for i in range(5):                                            # row rules (thin, square)
        y = ROW_Y0 - CY0 + (i + 1) * ROW_H - 6
        d.line((lx, y, TR - M, y), fill=(23, 23, 23, 40), width=2)
    # footer (sits under the IG caption area: decorative)
    fy = ROW_Y0 - CY0 + 5 * ROW_H + 40
    d.text((lx, fy), "SUNSET WEEKLY  ·  BOARDING PASS 2027", font=F(MONO, 18), fill=GREY)
    rng = random.Random(idx)
    x = TR - M - 220
    while x < TR - M:
        bw = rng.choice((2, 2, 3, 5))
        d.rectangle((x, fy - 4, x + bw, fy + 40), fill=INK)
        x += bw + rng.choice((3, 4, 6))
    return im


CARDS = [card_base(i) for i in range(NC)]
CARD_SH = None


def card_shadow():
    cw, ch = W - 2 * M, H - CY0 + 40
    sh = Image.new("RGBA", (cw + 80, ch + 80), (0, 0, 0, 0))
    ImageDraw.Draw(sh).rectangle((40, 46, 40 + cw, 46 + ch), fill=(120, 40, 20, 46))
    return sh.filter(ImageFilter.GaussianBlur(16))


CARD_SH = card_shadow()


def stub_route(idx, lt):
    """Stub content: split-flap month left, LON — plane — CODE right, travel time under it."""
    mon, city, code, travel, _ = PLACES[idx]
    im = Image.new("RGBA", (W, STUB_Y - CY0), (0, 0, 0, 0))
    fl = flaps(mon, lt, 0.08, seed=idx + 1)
    im.alpha_composite(fl, (TX, 30))
    d = ImageDraw.Draw(im)
    fc = F(LEMON, 46)
    rx1 = TR
    cw = d.textlength(code, font=fc)
    lw = d.textlength("LON", font=fc)
    rx0 = TX + fl.width + 44
    y = 36
    d.text((rx0, y), "LON", font=fc, fill=INK)
    d.text((rx1, y), code, font=fc, fill=INK, anchor="ra")
    a, b = rx0 + lw + 16, rx1 - cw - 16 - PLANE.width // 2
    p = eout((lt - 0.15) / 0.7)
    ly = y + 26
    for x in range(int(a), int(a + (b - a) * p), 14):              # dotted route, drawn left to right
        d.line((x, ly, min(x + 7, b), ly), fill=INK, width=3)
    px = a + (b - a) * p
    if p > 0:
        im.alpha_composite(PLANE, (int(px - PLANE.width / 2), int(ly - PLANE.height / 2)))
    fs = F(INTER_SB, 22)
    d.text((rx0, y + 72), "LONDON", font=F(MONO, 18), fill=GREY)
    d.text((rx1, y + 72), "TRAVEL TIME  " + travel, font=fs, fill=INK, anchor="ra")
    return im


@lru_cache(maxsize=16)
def city_layer(idx):
    city = PLACES[idx][1]
    return text_layer(city, fit(city, SERIF, 104, TR - TX), RED)


@lru_cache(maxsize=80)
def row_text(idx, k):
    s = PLACES[idx][4][k]
    return text_layer(s, fit(s, INTER_SB, 36, TR - (TX + 128)), INK)


def card_layer(idx, lt):
    """The pass at place time lt (in card coordinates, full width canvas)."""
    im = Image.new("RGBA", (W, H - CY0 + 40), (0, 0, 0, 0))
    im.alpha_composite(CARD_SH, (M - 40, -40))
    im.alpha_composite(CARDS[idx], (M, 0))
    im.alpha_composite(stub_route(idx, lt), (0, 0))
    cy = STUB_Y - CY0 + 44
    mask_up(im, city_layer(idx), TX - 4, cy, (lt - 0.22) / 0.45)
    for k in range(5):
        t0 = BUL[k]
        if lt < t0:
            continue
        y = ROW_Y0 - CY0 + k * ROW_H
        active = k == max(i for i in range(5) if lt >= BUL[i]) and lt < 3.9
        tg = (TAG_RED if active or lt >= 3.9 else TAG_INK)[TAGS[k]]
        p = eout((lt - t0) / 0.22)
        tw = max(1, int(tg.width * p))
        im.alpha_composite(tg.crop((0, 0, tw, tg.height)), (TX, y + 4))
        mask_up(im, row_text(idx, k), TX + 128, y - 2, (lt - t0 - 0.04) / 0.3)
    return im


def tear_split(card, lt):
    """After TEAR: the lower part rips off along the perforation and drops; the stub slides away left."""
    sy = STUB_Y - CY0
    top = card.crop((0, 0, W, sy))
    bot = card.crop((0, sy, W, card.height))
    # ragged rip edge on the falling part
    m = Image.new("L", bot.size, 255)
    dm = ImageDraw.Draw(m)
    rng = random.Random(3)
    pts = [(0, 0)] + [(x, rng.randint(0, 7)) for x in range(0, W + 1, 12)] + [(W, 0)]
    dm.polygon(pts, fill=0)
    bot.putalpha(Image.fromarray(np.minimum(np.asarray(bot.getchannel("A")), np.asarray(m))))
    k = ein((lt - TEAR) / 0.62)
    out = Image.new("RGBA", (W, H + 400), (0, 0, 0, 0))
    b2 = bot.rotate(-7 * k, Image.BICUBIC, expand=True, center=(0, 0))
    out.alpha_composite(b2, (int(30 * k), int(sy + 8 + 1100 * k)))
    ks = ein((lt - TEAR - 0.3) / 0.55)
    out.alpha_composite(top, (int(-1150 * ks), 0))
    return out


# ---------------------------------------------------------------- hook + end
LOGO = r.make_logo(230)


def hook_frame(t):
    fr = PAGE.copy()
    HB = 1130
    ph = (PX1 - PX0, HB - PY0)
    pic = PICS["HOOK"][0]
    fr[PY0:HB, PX0:PX1] = photo_frame(pic, t + 1.0, *ph)
    ov = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    ov.alpha_composite(LOGO, ((W - LOGO.width) // 2, 236))
    fl = flaps("2027", t, 0.0, seed=99)
    ov.alpha_composite(fl, (TX - 20, HB - FLAP_H - 32))
    ImageDraw.Draw(ov).text((TX - 20 + fl.width + 18, HB - FLAP_H - 32 + 34), "BOARDING\nPASS", font=F(MONO, 22),
                            fill=WHITE, spacing=6)
    lines = [("PEOPLE WILL THROW", F(LEMON, 82), INK, 0.10), ("TOMATOES AT YOU.", F(LEMON, 82), RED, 0.80),
             ("And you’ll book", F(SERIF, 74), INK, 1.50), ("a flight for it.", F(SERIF, 74), INK, 1.62)]
    y = HB + 40
    for s, f, c, t0 in lines:
        L = text_layer(s, f, c)
        mask_up(ov, L, TX - 4, y, (t - t0) / 0.32)
        y += L.height + 14
    return fr, ov


END_ROWS = [(p[0], p[1], p[2]) for p in PLACES]


def end_frame(t):
    fr = PAGE.copy()
    ov = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(ov)
    ov.alpha_composite(LOGO, ((W - LOGO.width) // 2, 236))
    mask_up(ov, text_layer("12 FLIGHTS.", F(LEMON, 96), INK), TX - 4, 360, t / 0.3)
    mask_up(ov, text_layer("1 SUITCASE.", F(LEMON, 96), RED), TX - 4, 470, (t - 0.25) / 0.3)
    y0, rh = 640, 56
    d.text((TX, y0 - 34), "DEPARTURES  2027", font=F(MONO, 20), fill=GREY)
    d.text((TR, y0 - 34), "FROM LONDON", font=F(MONO, 20), fill=GREY, anchor="ra")
    d.line((TX, y0 - 6, TR, y0 - 6), fill=INK, width=2)
    for i, (mon, city, code) in enumerate(END_ROWS):
        y = y0 + i * rh
        t0 = 0.15 + i * 0.07
        if t < t0:
            continue
        p = eout((t - t0) / 0.25)
        row = Image.new("RGBA", (TR - TX, rh), (0, 0, 0, 0))
        rd = ImageDraw.Draw(row)
        rd.rectangle((0, 6, 78, rh - 8), fill=INK)
        rd.text((39, rh / 2 - 1), mon, font=F(LEMON, 22), fill=WHITE, anchor="mm")
        rd.text((100, rh / 2), city, font=F(INTER_SB, 31), fill=INK, anchor="lm")
        rd.text((TR - TX, rh / 2), code, font=F(LEMON, 26), fill=RED, anchor="rm")
        rd.line((0, rh - 1, TR - TX, rh - 1), fill=(23, 23, 23, 40), width=2)
        if p < 1:
            row.putalpha(row.getchannel("A").point(lambda v: int(v * p)))
        ov.alpha_composite(row, (TX, int(y + (1 - p) * 16)))
    yq = y0 + 12 * rh + 26
    mask_up(ov, text_layer("Which one are you boarding?", F(SERIF, 56), RED), TX - 4, yq, (t - 1.2) / 0.35)
    if t >= 1.7:
        p = eout((t - 1.7) / 0.25)
        tg = tag("@SUNSET_WEEKLY", RED, size=26, h=52)
        ov.alpha_composite(tg.crop((0, 0, max(1, int(tg.width * p)), tg.height)), (TX, yq + 92))
    return fr, ov


# ---------------------------------------------------------------- frame
def place_at(t):
    if t < HOOK:
        return "HOOK", t
    if t >= T_END:
        return "END", t - T_END
    n = int((t - HOOK) // STEP)
    return n, t - HOOK - n * STEP


STARTS = [0.0] + BUL[1:]


def frame(t):
    p, lt = place_at(t)
    if p == "HOOK":
        fr, ov = hook_frame(lt)
    elif p == "END":
        fr, ov = end_frame(lt)
    else:
        fr = PAGE.copy()
        seq = [tuple(x) for x in PICS[PLACES[p][2]]]
        prev = None
        if lt < 0.34:                         # push in from the previous place's last picture (or the hook)
            if p == 0:
                prev = photo_frame(PICS["HOOK"][0], 4.0)
            else:
                prev = photo_frame(tuple(PICS[PLACES[p - 1][2]][-1]), 6.6 + lt)
        img = photo_at(seq, STARTS, lt, prev=prev)
        fr[PY0:PY1, PX0:PX1] = img
        ov = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        ov.alpha_composite(LOGO, ((W - LOGO.width) // 2, 236))
        # category tag pinned to the photo (which line this picture belongs to)
        k = max(i for i, s in enumerate(STARTS) if lt >= s)
        if lt >= BUL[0] and lt < TEAR:
            tg = TAG_RED[TAGS[k]]
            ov.alpha_composite(tg, (PX0 + 24, PY1 - 24 - tg.height))
        card = card_layer(p, lt)
        rise = eout(lt / 0.45)
        if lt < TEAR:
            ov.alpha_composite(card, (0, int(CY0 + (1 - rise) * 900)))
        else:
            torn = tear_split(card, lt)
            ov.alpha_composite(torn.crop((0, 0, W, H - CY0 + 300)), (0, CY0))
    o = np.asarray(ov).astype(np.float32)
    al = o[..., 3:4] / 255
    return (fr * (1 - al) + o[..., :3][..., ::-1] * al).astype(np.uint8)


# ---------------------------------------------------------------- audio + render
MUSIC, STRETCH = "music_journey_511566983.wav", 0.64 / 0.70
MUSIC_OFF = 13.41                            # a beat of the slowed track lands on reel t = 0, 0.7, 1.4 ...


def audio(dur):
    st = os.path.join(OUT, "music_stretched.wav")
    if not os.path.exists(st):
        subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", os.path.join(SRC, MUSIC), "-af", f"atempo={STRETCH:.5f}",
                        "-ar", str(SR), "-ac", "2", st], check=True)
    raw = subprocess.run(["ffmpeg", "-v", "error", "-i", st, "-f", "f32le", "-ac", "2", "-ar", str(SR), "-"],
                         capture_output=True).stdout
    x = np.frombuffer(raw, np.float32).reshape(-1, 2)
    n, off = int(dur * SR), int(MUSIC_OFF * SR)
    m = x[off:off + n].copy()
    if len(m) < n:
        m = np.vstack([m, np.zeros((n - len(m), 2), np.float32)])
    t = np.arange(n) / SR
    env = np.minimum(t / 0.4, 1) * np.clip((dur - t) / 2.2, 0, 1) ** 1.3
    return m * env[:, None]


def main():
    arg = sys.argv[1] if len(sys.argv) > 1 else ""
    if arg == "stills":                       # QA frames only
        os.makedirs(OUT, exist_ok=True)
        for t in [float(x) for x in sys.argv[2:]]:
            cv2.imwrite(os.path.join(OUT, f"qa_{t:05.2f}.jpg"), frame(t))
        return
    dur = 12.0 if arg == "preview" else DUR
    os.makedirs(OUT, exist_ok=True)
    wav = os.path.join(OUT, "bp27_audio.wav")
    a = audio(dur); a /= max(np.abs(a).max(), 1e-6)
    with wave.open(wav, "wb") as wf:
        wf.setnchannels(2); wf.setsampwidth(2); wf.setframerate(SR)
        wf.writeframes((a * 0.9 * 32767).astype(np.int16).tobytes())
    out = os.path.join(OUT, "BP27_preview.mp4" if arg == "preview" else "Boarding_Pass_2027.mp4")
    enc = subprocess.Popen(["ffmpeg", "-v", "error", "-y", "-f", "rawvideo", "-pix_fmt", "bgr24", "-s", f"{W}x{H}",
                            "-r", str(FPS), "-i", "-", "-c:v", "libx264", "-preset", "medium", "-crf", "18",
                            "-pix_fmt", "yuv420p", "-an", out + ".v.mp4"], stdin=subprocess.PIPE)
    for i in range(int(dur * FPS)):
        enc.stdin.write(frame(i / FPS).tobytes())
    enc.stdin.close(); enc.wait()
    chain = "highpass=f=30,acompressor=threshold=-20dB:ratio=2.5:attack=5:release=150:makeup=1"
    rr = subprocess.run(["ffmpeg", "-hide_banner", "-i", wav, "-af", chain + ",ebur128", "-f", "null", "-"],
                        capture_output=True, text=True).stderr
    i_lufs = float([l for l in rr.splitlines() if l.strip().startswith("I:")][-1].split()[1])
    subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", out + ".v.mp4", "-i", wav, "-map", "0:v", "-map", "1:a",
                    "-c:v", "copy", "-af",
                    f"{chain},volume={-14 - i_lufs:.2f}dB,alimiter=limit=0.70:attack=1:release=60:level=false",
                    "-c:a", "aac", "-b:a", "192k", "-ar", "48000", "-movflags", "+faststart", "-shortest", out],
                   check=True)
    os.remove(out + ".v.mp4")
    print("wrote", out, "measured", i_lufs)


if __name__ == "__main__":
    main()
