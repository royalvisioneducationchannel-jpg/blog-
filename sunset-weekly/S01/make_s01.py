"""S01 · Greece static post, 1080x1350.
Mix: client reference (window view + pen note on the sky) + client grid style (heavy caps, logo, red)
+ own idea: a paper 'invite ticket' as the one bright focal point (stands in for the suitcase).
Real photo only: open window over Thera, Santorini (Adobe Stock 523644188)."""
import os, sys, math
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageFilter

PEN = os.path.join(b.BRAND, "nanum-pen-script-latin-400-normal.woff")
INK = (22, 24, 34, 255)
WHITE = (255, 255, 255, 255)


def shadowed(layer, blur=10, alpha=0.45, off=(6, 8)):
    sh = Image.new("RGBA", layer.size, (0, 0, 0, 0))
    sh.putalpha(layer.getchannel("A").point(lambda v: v * alpha))
    out = Image.new("RGBA", layer.size, (0, 0, 0, 0))
    out.alpha_composite(sh.filter(ImageFilter.GaussianBlur(blur)), off)
    out.alpha_composite(layer)
    return out


im = b.cover_fit(os.path.join(HERE, "photos", "window_523644188.jpg"), b.W, b.H, (0.95, 0.5)).convert("RGBA")
b.put_logo(im, width=340, y=30)  # no white card (client)

# 1) heavy caps in the open sky (client grid style)
cap = Image.new("RGBA", (b.W, 360), (0, 0, 0, 0))
d = ImageDraw.Draw(cap)
fh = b.font(b.HEAVY, 112)
d.text((64, 10), "YOUR NEXT", font=fh, fill=WHITE)
d.text((64, 124), "CHAPTER", font=fh, fill=WHITE)
im.alpha_composite(shadowed(cap, blur=14, alpha=0.35, off=(0, 6)), (0, 185))

# 2) pen note under it (reference): "starts in Greece" + wobbly underline + heart
note = Image.new("RGBA", (b.W, 300), (0, 0, 0, 0))
d = ImageDraw.Draw(note)
fp = b.font(PEN, 124)
d.text((80, 10), "starts in Greece", font=fp, fill=WHITE)
w = d.textlength("starts in Greece", font=fp)
pts = [(100 + i * 12, 140 + 5 * math.sin(i / 3.5) - i * 0.3) for i in range(int((w - 40) / 12))]
d.line(pts, fill=b.AMBER + (255,), width=7, joint="curve")
hx, hy, s = 80 + w + 36, 80, 24
heart = [(hx + s * math.sin(t) ** 3, hy - s * (13 * math.cos(t) - 5 * math.cos(2 * t) - 2 * math.cos(3 * t) - math.cos(4 * t)) / 16)
         for t in [i / 48 * 2 * math.pi for i in range(49)]]
d.line(heart, fill=b.RED + (255,), width=7, joint="curve")
note = note.rotate(5, resample=Image.BICUBIC, center=(350, 120))
im.alpha_composite(shadowed(note, blur=6, alpha=0.5, off=(2, 4)), (0, 410))

# 3) own idea: paper invite ticket, the bright focal point
tw, th = 560, 230
tk = Image.new("RGBA", (tw, th), (0, 0, 0, 0))
d = ImageDraw.Draw(tk)
d.rounded_rectangle((0, 0, tw - 1, th - 1), 18, fill=(255, 250, 240, 255))
for cy in (th // 2,):  # side notches
    d.ellipse((-26, cy - 26, 26, cy + 26), fill=(0, 0, 0, 0))
    d.ellipse((tw - 26, cy - 26, tw + 26, cy + 26), fill=(0, 0, 0, 0))
stub = 150
for y in range(16, th - 16, 18):  # perforation
    d.line((tw - stub, y, tw - stub, y + 9), fill=(190, 180, 170, 255), width=3)
d.rectangle((0, 0, tw - stub, 46), fill=b.RED + (255,))
d.rounded_rectangle((0, 0, tw - 1, 46), 18, fill=None)
fm = b.font(b.MONO, 24)
d.text((34, 10), "YOU'RE INVITED", font=fm, fill=WHITE)
d.text((34, 70), "SANTORINI", font=b.font(b.LEMON, 58), fill=(23, 23, 23, 255))
d.text((36, 150), "SUMMER 2027", font=b.font(b.MONO, 34), fill=b.RED + (255,))
sx = tw - stub // 2
d.text((sx - d.textlength("GR", font=b.font(b.HEAVY, 64)) / 2, 78), "GR", font=b.font(b.HEAVY, 64), fill=(23, 23, 23, 255))
d.text((sx - d.textlength("2027", font=fm) / 2, 160), "2027", font=fm, fill=(107, 107, 107, 255))
# keep top corners rounded after the red band
mask = Image.new("L", (tw, th), 0)
ImageDraw.Draw(mask).rounded_rectangle((0, 0, tw - 1, th - 1), 18, fill=255)
md = ImageDraw.Draw(mask)
md.ellipse((-26, th // 2 - 26, 26, th // 2 + 26), fill=0)
md.ellipse((tw - 26, th // 2 - 26, tw + 26, th // 2 + 26), fill=0)
tk.putalpha(mask)
pad = Image.new("RGBA", (tw + 80, th + 80), (0, 0, 0, 0))
pad.alpha_composite(tk, (40, 40))
pad = shadowed(pad.rotate(-6, resample=Image.BICUBIC, expand=True), blur=16, alpha=0.5, off=(10, 14))
im.alpha_composite(pad, (40, b.H - pad.height - 40))

im.convert("RGB").save(os.environ.get("OUT", os.path.join(HERE, "S01_greece.jpg")), quality=92)
