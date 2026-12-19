"""S01 · Greece static post, 1080x1350.
Client sheet design rule: full-bleed image, white headline over a shaded edge, subheading below
the headline, small Sunset Weekly logo, question kept in the caption. Kept simple on purpose.
Photo: Oia, Santorini, blue domes over the caldera (Adobe Stock 644646885, free, not AI); type sits on the open sea."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageFilter
import numpy as np

WHITE = (255, 255, 255, 255)
src = Image.open(os.path.join(HERE, "photos", os.environ.get("PHOTO", "domes_644646885.jpg"))).convert("RGB")
im = b.cover_fit_img(src, b.W, b.H, (float(os.environ.get("FX", "0.2")), 0.5))

# shaded top edge (soft, neutral) so the white headline reads on the bright sky
arr = np.array(im).astype(np.float32)
y = np.linspace(0, 1, b.H)[:, None]
a = np.clip((0.5 - y) / 0.5, 0, 1) ** 1.3 * 0.25
im = Image.fromarray((arr * (1 - a[..., None])).astype(np.uint8)).convert("RGBA")

b.put_logo(im, width=240, y=40, box=True)  # small logo, top centre

txt = Image.new("RGBA", (b.W, 640), (0, 0, 0, 0))
d = ImageDraw.Draw(txt)
fh, fi, fs = b.font(b.HEAVY, 112), b.font(b.SERIF, 88), b.font(b.INTER, 42)
x, y = 70, 0  # left-aligned on the open sea
for l in ("YOUR NEXT", "CHAPTER"):
    d.text((x, y), l, font=fh, fill=WHITE); y += 116
d.text((x, y + 4), "starts in Greece", font=fi, fill=WHITE); y += 140
d.rectangle((x, y + 6, x + 110, y + 13), fill=b.AMBER + (255,))
d.text((x, y + 34), "Santorini, summer 2027", font=fs, fill=WHITE)
print("text box", txt.getbbox())
sh = Image.new("RGBA", txt.size, (0, 0, 0, 0))
sh.putalpha(txt.getchannel("A").point(lambda v: v * 0.35))
im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(8)), (0, 215))
im.alpha_composite(txt, (0, 210))
im.convert("RGB").save(os.environ.get("OUT", os.path.join(HERE, "S01_greece.jpg")), quality=92)
