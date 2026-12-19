"""S01 · Greece static post, 1080x1350.
Reference (client sheet): London travel 'invitation' post: view through a window, pen note on the sky.
Adapted with a REAL photo of an open window over Santorini (no composite)."""
import os, sys, math
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageFilter

PEN = os.path.join(b.BRAND, "nanum-pen-script-latin-400-normal.woff")
INK = (22, 24, 34)
FOCUS = float(os.environ.get("FOCUS", "0.95"))

im = b.cover_fit(os.path.join(HERE, "photos", "window_523644188.jpg"), b.W, b.H, (FOCUS, 0.5)).convert("RGBA")

# pen note on its own layer, in the open sky left of the shutter, tilted up like the reference
note = Image.new("RGBA", (b.W, 700), (0, 0, 0, 0))
d = ImageDraw.Draw(note)
f = b.font(PEN, 132)
ink = INK + (255,)
y = 30
for t, x in [("Your next", 90), ("chapter starts", 60), ("in Greece", 110)]:
    d.text((x, y), t, font=f, fill=ink); y += 112
print("widths", [d.textlength(t, font=f) for t in ("Your next", "chapter starts", "in Greece")])
# hand-drawn underline with a slight wobble + small heart, as in the reference
pts = [(120 + i * 11, y + 30 + 5 * math.sin(i / 3.5) - i * 0.4) for i in range(36)]
d.line(pts, fill=ink, width=6, joint="curve")
hx, hy, s = 560, y + 2, 24
heart = [(hx + s * math.sin(t) ** 3, hy - s * (13 * math.cos(t) - 5 * math.cos(2 * t) - 2 * math.cos(3 * t) - math.cos(4 * t)) / 16)
         for t in [i / 48 * 2 * math.pi for i in range(49)]]
d.line(heart, fill=ink, width=6, joint="curve")
note = note.rotate(8, resample=Image.BICUBIC, center=(350, 250))
print("note bbox", note.getbbox())
im.alpha_composite(note, (0, 150))

b.put_logo(im, width=300, y=24)  # centred, sits in the sky above the note
d = ImageDraw.Draw(im)
b.pill(d, b.W / 2, b.H - 110, "SANTORINI, SUMMER 2027", dot=True)
im.convert("RGB").save(os.environ.get("OUT", os.path.join(HERE, "S01_greece.jpg")), quality=92)
