"""S04 · Out of office in Bali — static post, 1080x1350.
Client sheet: one landscape frame, two-thirds of the image for the rice terraces, small phone inset
showing a saved route. White headline over a shaded edge, small logo (no white card).
Real photo: Jatiluwih rice terraces at sunrise, Bali (Adobe Stock 167693979), lifted for a brighter look. Phone screen is a plain drawn map
(no app branding, no real data)."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageFilter

W, H = b.W, b.H
WHITE, INK = (255, 255, 255), (23, 23, 23)
HEAD = "Out of office in Bali"
SUB = "One route to save before you switch off"


def phone():
    pw, ph, r = 330, 660, 46
    ph_ = Image.new("RGBA", (pw, ph), (0, 0, 0, 0))
    d = ImageDraw.Draw(ph_)
    d.rounded_rectangle((0, 0, pw - 1, ph - 1), r, fill=(20, 20, 22, 255))
    sx0, sy0, sx1, sy1 = 14, 14, pw - 14, ph - 14
    scr = Image.new("RGBA", (sx1 - sx0, sy1 - sy0), (236, 240, 230, 255))
    s = ImageDraw.Draw(scr)
    sw, sh = scr.size
    # plain map: green fields, a river, grey roads
    s.polygon([(0, 180), (140, 140), (sw, 200), (sw, 330), (90, 360), (0, 320)], fill=(205, 228, 190))
    s.polygon([(0, 470), (sw, 420), (sw, 560), (0, 600)], fill=(205, 228, 190))
    s.line([(sw - 70, 0), (sw - 110, 160), (sw - 60, 330), (sw - 120, sh)], fill=(170, 205, 230), width=16)
    for pts in ([(0, 120), (sw, 260)], [(40, sh), (120, 0)], [(0, 420), (sw, 380)], [(200, sh), (230, 0)]):
        s.line(pts, fill=(255, 255, 255), width=10)
    # saved route + pins
    route = [(70, 520), (110, 430), (175, 395), (205, 300), (190, 205), (235, 150)]
    s.line(route, fill=b.RED, width=9, joint="curve")
    for (x, y), c in ((route[0], (40, 40, 40)), (route[-1], b.RED)):
        s.ellipse((x - 16, y - 16, x + 16, y + 16), fill=c)
        s.ellipse((x - 6, y - 6, x + 6, y + 6), fill=WHITE)
    fm = b.font(b.MONO, 20)
    s.rounded_rectangle((150, 96, 290, 128), 16, fill=WHITE)
    s.text((162, 101), "Your stay", font=fm, fill=INK)
    # top card + bottom 'saved offline' sheet
    s.rounded_rectangle((14, 22, sw - 14, 76), 16, fill=WHITE)
    s.text((30, 36), "Ubud  >  Your stay", font=b.font(b.INTER, 22), fill=INK)
    s.rounded_rectangle((0, sh - 104, sw, sh + 30), 26, fill=WHITE)
    s.ellipse((22, sh - 80, 62, sh - 40), fill=(36, 150, 90))
    s.line([(32, sh - 60), (40, sh - 52), (53, sh - 68)], fill=WHITE, width=5)
    s.text((76, sh - 84), "Route saved", font=b.font(b.HEAVY, 26), fill=INK)
    s.text((76, sh - 52), "Works offline", font=b.font(b.MONO, 20), fill=(107, 107, 107))
    mask = Image.new("L", scr.size, 0)
    ImageDraw.Draw(mask).rounded_rectangle((0, 0, sw - 1, sh - 1), r - 12, fill=255)
    ph_.paste(scr, (sx0, sy0), mask)
    d.rounded_rectangle((pw / 2 - 50, 24, pw / 2 + 50, 44), 10, fill=(20, 20, 22, 255))  # notch
    pad = Image.new("RGBA", (pw + 80, ph + 80), (0, 0, 0, 0))
    pad.alpha_composite(ph_, (40, 40))
    pad = pad.rotate(-5, resample=Image.BICUBIC, expand=True)
    sh_ = Image.new("RGBA", pad.size, (0, 0, 0, 0))
    sh_.putalpha(pad.getchannel("A").point(lambda v: v * 0.55))
    out = Image.new("RGBA", pad.size, (0, 0, 0, 0))
    out.alpha_composite(sh_.filter(ImageFilter.GaussianBlur(18)), (12, 18))
    out.alpha_composite(pad)
    return out


def vivid(im, sat=1.22, con=1.06, lift=1.04):
    from PIL import ImageEnhance
    im = ImageEnhance.Color(im).enhance(sat)
    im = ImageEnhance.Contrast(im).enhance(con)
    return ImageEnhance.Brightness(im).enhance(lift)


def shadow_text(im, xy, text, font, fill=WHITE, blur=10, alpha=170):
    """White type with a soft dark halo so it reads on a bright sky (no box)."""
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).text((xy[0] + 2, xy[1] + 4), text, font=font, fill=(0, 0, 0, alpha))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(blur)))
    ImageDraw.Draw(im).text(xy, text, font=font, fill=fill)


def main():
    im = vivid(b.cover_fit(os.path.join(HERE, "photos", "jatiluwih_167693979.jpg"), W, H, (0.58, 0.5)))
    im = b.shade(im, top=0.40, bottom=0.12, strength=0.25).convert("RGBA")
    b.put_logo(im, width=300, y=24)
    fh = b.font(b.HEAVY, 124)
    y = 168
    for ln in ("OUT OF", "OFFICE"):
        shadow_text(im, (60, y), ln, fh); y += 126
    shadow_text(im, (64, y + 2), "in Bali", b.font(b.SERIF, 104))
    y += 150
    d = ImageDraw.Draw(im)
    d.rectangle((62, y, 162, y + 7), fill=b.AMBER)
    shadow_text(im, (60, y + 26), SUB, b.font(b.INTER, 42), blur=8, alpha=200)
    ph = phone()
    im.alpha_composite(ph, (W - ph.width + 10, H - ph.height + 70))
    im.convert("RGB").save(os.path.join(HERE, "S04_bali.jpg"), quality=92)


if __name__ == "__main__":
    main()
