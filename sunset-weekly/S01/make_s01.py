"""S01 · Greece static post, 1080x1350 — client Instagram grid style, reuses the C02 helpers."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import ImageDraw

im = b.shade(b.cover_fit(os.path.join(HERE, "photos", "thira_333973283.jpg"), b.W, b.H, (0.5, 0.6)),
             top=0.25, bottom=0.62, strength=0.9).convert("RGBA")
b.put_logo(im)
d = ImageDraw.Draw(im)
fb, fi = b.font(b.HEAVY, 120), b.font(b.SERIF, 140)
y = b.H - 150 - 2 * 124 - 150 - 30 - 56 - 30
y = b.pill(d, b.W / 2, y, "DESTINATIONS", dot=True) + 30
for l in ["YOUR NEXT", "CHAPTER"]:
    b.centered(d, y, l, fb); y += 124
b.centered(d, y + 6, "starts in Greece", fi, fill=b.AMBER)
b.bottom_strip(d, b.TOTAL, label="SANTORINI, SUMMER 2027", swipe=False)
im.convert("RGB").save(os.path.join(HERE, "S01_greece.jpg"), quality=92)
