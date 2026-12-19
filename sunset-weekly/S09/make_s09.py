"""S09 · Glasgow static post, 1080x1350.
Client sheet: turn the winter night-out angle into a gig poster: one wide stage shot over two smaller
street crops; no dates, no artist names. Real Adobe Stock photos only (credits.md)."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw

WHITE = (255, 255, 255)
P = lambda f: os.path.join(HERE, "photos", f)
M = 40  # outer margin

im = Image.new("RGBA", (b.W, b.H), b.INK + (255,))
b.put_logo(im, width=220, y=34, box=True)
d = ImageDraw.Draw(im)

# one wide stage shot
top, sh = 150, 520
im.paste(b.cover_fit(P("stage_285346012.jpg"), b.W - 2 * M, sh, (0.35, 0.5)), (M, top))

# poster type block on solid ink (empty space, nothing under the words)
y = top + sh + 30
size = 176  # GLASGOW fills the poster width
while b.font(b.HEAVY, size + 2).getbbox("GLASGOW")[2] - b.font(b.HEAVY, size + 2).getbbox("GLASGOW")[0] <= b.W - 2 * M:
    size += 2
fh, fi, fs = b.font(b.HEAVY, size), b.font(b.SERIF, 88), b.font(b.INTER, 38)
x0, y0, x1, y1 = d.textbbox((0, 0), "GLASGOW", font=fh)
d.text((M - x0, y - y0), "GLASGOW", font=fh, fill=WHITE)
y += (y1 - y0) + 16
x0, y0, x1, y1 = d.textbbox((0, 0), "after the encore", font=fi)
d.text((M + 2 - x0, y - y0), "after the encore", font=fi, fill=b.AMBER)
y += (y1 - y0) + 22
d.rectangle((M, y + 6, M + 8, y + 40), fill=b.RED)
d.text((M + 24, y), "One gig and a whole weekend to explore", font=fs, fill=WHITE)
yb = y + 46

# two smaller street crops
gy = yb + 34
gh = b.H - M - gy
gw = (b.W - 2 * M - 20) // 2
im.paste(b.cover_fit(P("sandstone_359130391.jpg"), gw, gh, (0.5, 0.45)), (M, gy))
im.paste(b.cover_fit(P("night_86081542.jpg"), gw, gh, (0.55, 0.6)), (M + gw + 20, gy))
print("type block ends", yb, "crop height", gh)
im.convert("RGB").save(os.path.join(HERE, "S09_glasgow.jpg"), quality=92)
