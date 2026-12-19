"""S01 · Greece static post, 1080x1350.
Reference (client sheet): London travel 'invitation' post, handwritten note in the sky.
Adapted: real Santorini photo, handwritten headline in the open blue sky, no composite."""
import os, sys, math
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageFilter

HAND = os.path.join(b.BRAND, "caveat-latin-700-normal.woff")
WHITE = (255, 255, 255)

src = Image.open(os.path.join(HERE, "photos", "oia_104144551.jpg")).convert("RGB")
src = src.crop((0, 0, src.width, int(src.height * 0.86)))  # trim some foreground pebbles
im = b.cover_fit_img(src, b.W, b.H, (0.8, 0.5)).convert("RGBA")

# handwritten note on its own layer, tilted like a pen note on the sky
note = Image.new("RGBA", (b.W, 760), (0, 0, 0, 0))
d = ImageDraw.Draw(note)
f1, f2 = b.font(HAND, 134), b.font(HAND, 150)
d.text((80, 50), "Your next chapter", font=f1, fill=WHITE)
d.text((150, 210), "starts in Greece", font=f2, fill=WHITE)
# hand-drawn underline (slight wobble) + small heart
pts = [(160 + i * 13, 420 + 6 * math.sin(i / 4.0) - i * 0.35) for i in range(48)]
d.line(pts, fill=WHITE, width=9, joint="curve")
hx, hy, s = 850, 430, 30
heart = [(hx + s * 16 * math.sin(t) ** 3 / 16, hy - s * (13 * math.cos(t) - 5 * math.cos(2 * t) - 2 * math.cos(3 * t) - math.cos(4 * t)) / 16)
         for t in [i / 40 * 2 * math.pi for i in range(41)]]
d.line(heart, fill=b.RED, width=9, joint="curve")
note = note.rotate(6, resample=Image.BICUBIC, center=(b.W / 2, 300))
sh = Image.new("RGBA", note.size, (0, 0, 0, 0))
sh.putalpha(note.getchannel("A").point(lambda v: v * 0.35))
im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(6)), (4, 196))
im.alpha_composite(note, (0, 190))
print("note bbox", note.getbbox())

b.put_logo(im)
d = ImageDraw.Draw(im)
b.pill(d, b.W / 2, b.H - 120, "SANTORINI, SUMMER 2027", dot=True)
im.convert("RGB").save(os.path.join(HERE, "S01_greece.jpg"), quality=92)
