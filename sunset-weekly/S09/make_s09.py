"""S09 · Glasgow static post, 1080x1350 — gig poster (client sheet).
Sheet: turn the winter night-out angle into a gig poster; one wide stage shot over two smaller street
crops (sandstone façade + late-night street); no dates, no artist names.
Look: screen-printed gig poster on brand red, stacked heavy type, reversed (white) logo, no card.
Real Adobe Stock photos only (credits.md)."""
import os
import numpy as np, sys
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageEnhance

P = lambda f: os.path.join(HERE, "photos", f)
WHITE, INK = (255, 255, 255), (17, 17, 17)
M = 40
CW = b.W - 2 * M


def grade(im):
    return ImageEnhance.Contrast(im).enhance(1.06)


def fill_width(text, path, width):
    s = 40
    while True:
        f = b.font(path, s + 2)
        x0, _, x1, _ = f.getbbox(text)
        if x1 - x0 > width:
            return b.font(path, s)
        s += 2


def put(d, y, text, f, fill):
    x0, y0, x1, y1 = d.textbbox((0, 0), text, font=f)
    d.text((M - x0, y - y0), text, font=f, fill=fill)
    return y + (y1 - y0)


im = Image.new("RGB", (b.W, b.H), b.RED)
d = ImageDraw.Draw(im)

# header: reversed logo, poster info right
lg = Image.open(os.path.join(b.BRAND, "logo.png")).convert("RGBA")
lg = lg.crop(lg.getbbox())
lg = lg.resize((330, int(lg.height * 330 / lg.width)), Image.LANCZOS)
# no white card (client): reversed logo, red lettering knocked out to white on the brand red
px = np.array(lg)
red = (px[..., 0] > 140) & (px[..., 1] < 110) & (px[..., 2] < 110)
px[red, :3] = 255
lg = Image.fromarray(px)
im.paste(lg, (M + 4, M + 13), lg)
hb = M + lg.height + 26
fm = b.font(b.MONO, 26)
for i, t in enumerate(["LIVE MUSIC", "SCOTLAND, UK"]):
    d.text((b.W - M - d.textlength(t, font=fm), M + 8 + i * 38), t, font=fm, fill=WHITE)

# one wide stage shot
y = hb + 22
sh = 470
im.paste(grade(b.cover_fit(P("stage_285346012.jpg"), CW, sh, (0.42, 0.45))), (M, y))
y += sh + 26

# stacked poster type
y = put(d, y, "GLASGOW", fill_width("GLASGOW", b.HEAVY, CW), WHITE) + 22
y = put(d, y, "AFTER THE ENCORE", fill_width("AFTER THE ENCORE", b.HEAVY, CW), INK) + 24
d.line((M, y, b.W - M, y), fill=INK, width=3)
y = put(d, y + 18, "One gig and a whole weekend to explore", b.font(b.INTER, 36), WHITE) + 24

# two smaller street crops
gh = b.H - M - y
gw = (CW - 16) // 2
im.paste(grade(b.cover_fit(P("sandstone_359130391.jpg"), gw, gh, (0.5, 0.4))), (M, y))
im.paste(grade(b.cover_fit(P("night_86081542.jpg"), gw, gh, (0.5, 0.55))), (M + gw + 16, y))
print("crop h", gh)
im.save(os.path.join(HERE, "S09_glasgow.jpg"), quality=92)
