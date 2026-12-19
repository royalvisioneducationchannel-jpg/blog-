"""S09 · Glasgow static post, 1080x1350.
Editorial 'gig poster' page in the style of the client's own blog (white page, red tag, thin rules,
Lemon Milk display), mixed with the Time Out reference (one strong photo, short punchy headline)
and the sheet brief (one wide stage shot over two smaller street crops; no dates, no artist names).
Real Adobe Stock photos only (credits.md)."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageEnhance

P = lambda f: os.path.join(HERE, "photos", f)
PAPER, INK = (255, 255, 255), (17, 17, 17)
M = 50
CW = b.W - 2 * M


def grade(im):
    return ImageEnhance.Contrast(ImageEnhance.Color(im).enhance(1.05)).enhance(1.04)


def fit_size(path, text, width, start):
    s = start
    while ImageDraw.Draw(Image.new("L", (1, 1))).textlength(text, font=b.font(path, s + 2)) <= width:
        s += 2
    return s


im = Image.new("RGB", (b.W, b.H), PAPER)
d = ImageDraw.Draw(im)

# masthead: logo large and clear on white, red tag right, thin rule
lg = Image.open(os.path.join(b.BRAND, "logo.png")).convert("RGBA")
lg = lg.crop(lg.getbbox())
lg = lg.resize((360, int(lg.height * 360 / lg.width)), Image.LANCZOS)
im.paste(lg, (M, 44), lg)
tag = "LIVE MUSIC"
ft = b.font(b.MONO, 26)
tw = d.textlength(tag, font=ft)
d.rectangle((b.W - M - tw - 36, 62, b.W - M, 108), fill=b.RED)
d.text((b.W - M - tw - 18, 70), tag, font=ft, fill=PAPER)
rule = 44 + lg.height + 22
d.line((M, rule, b.W - M, rule), fill=INK, width=3)

# one wide stage shot
py = rule + 26
ph = 540
im.paste(grade(b.cover_fit(P("stage_285346012.jpg"), CW, ph, (0.42, 0.45))), (M, py))

# headline block on white (empty space, nothing under the words)
y = py + ph + 30
size = fit_size(b.LEMON, "GLASGOW", CW, 120)
fg = b.font(b.LEMON, size)
x0, y0, x1, y1 = d.textbbox((0, 0), "GLASGOW", font=fg)
d.text((M - x0, y - y0), "GLASGOW", font=fg, fill=b.RED)
y += (y1 - y0) + 22
fi = b.font(b.SERIF, 70)
x0, y0, x1, y1 = d.textbbox((0, 0), "after the encore", font=fi)
d.text((M - x0, y - y0), "after the encore", font=fi, fill=INK)
fs = b.font(b.INTER, 32)
sub = ["One gig and a whole", "weekend to explore"]
sx = b.W - M - max(d.textlength(s, font=fs) for s in sub)
d.text((sx, y - 4), sub[0], font=fs, fill=(90, 90, 90))
d.text((sx, y + 36), sub[1], font=fs, fill=(90, 90, 90))
y += (y1 - y0) + 30
d.line((M, y, b.W - M, y), fill=INK, width=1)

# two smaller street crops with small captions
gy = y + 24
cap_h = 40
gh = b.H - M - cap_h - gy
gw = (CW - 20) // 2
fc = b.font(b.MONO, 22)
for i, (f, focus, label) in enumerate([("sandstone_359130391.jpg", (0.5, 0.4), "MERCHANT CITY"),
                                      ("night_86081542.jpg", (0.5, 0.55), "CITY CHAMBERS")]):
    x = M + i * (gw + 20)
    im.paste(grade(b.cover_fit(P(f), gw, gh, focus)), (x, gy))
    d.rectangle((x, gy + gh + 14, x + 10, gy + gh + 24), fill=b.RED)
    d.text((x + 22, gy + gh + 8), label, font=fc, fill=INK)
print("glasgow size", size, "crop h", gh)
im.save(os.path.join(HERE, "S09_glasgow.jpg"), quality=92)
