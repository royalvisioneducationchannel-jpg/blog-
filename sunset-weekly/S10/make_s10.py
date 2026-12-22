"""S10 · Barcelona in two colours: static 1080x1350 (Sunset Weekly brand).
Client sheet: the "Europe map graphic" reference becomes a tiny Spain outline with a Barcelona pin
(not a full map); two mosaic colours are sampled from the photo for the suitcase swatches; a plain
strip is left clear for the headline, subheading below it. Partner stays off the image.
Real photo only (Pexels licence, Barcelona mosaic, see credits.md). Spain outline from Natural Earth
(public domain). Original logo, no card."""
import os, sys, json
HERE = os.path.dirname(os.path.abspath(__file__))
for d in ("C02", "C07", "C05"):
    sys.path.insert(0, os.path.join(HERE, "..", d))
import make_c02 as b
import make_c07 as c7
from PIL import Image, ImageDraw, ImageFilter
import numpy as np

W, H = b.W, b.H
RED, AMBER, BLUSH, INK, WHITE = b.RED, b.AMBER, b.BLUSH, b.INK, (255, 255, 255)
P = lambda f: os.path.join(HERE, "photos", f)
stext = c7.shadow_text
PHOTO = "mosaic_pexels_27348493.jpg"
SUB = "Mediterranean blue or mosaic orange?"
STRIP = 470                                   # plain blush strip for the headline (the "plain pavement")
BCN = (2.17, 41.39)                           # Barcelona lon, lat


def sample_colours(im):
    """Two mosaic colours straight from the photo: median of the saturated blue and orange tiles."""
    a = np.asarray(im.convert("RGB")).reshape(-1, 3).astype(np.float32)
    hsv = np.asarray(im.convert("HSV")).reshape(-1, 3).astype(np.float32)
    h, s, v = hsv[:, 0] * 360 / 255, hsv[:, 1] / 255, hsv[:, 2] / 255
    blue = a[(h > 215) & (h < 245) & (s > 0.55) & (v > 0.30)]
    orange = a[(h > 18) & (h < 36) & (s > 0.70) & (v > 0.75)]
    return tuple(int(x) for x in np.median(blue, 0)), tuple(int(x) for x in np.median(orange, 0))


def spain(im, cx, cy, width, col=INK):
    """Tiny Spain outline (mainland + Balearics) with a red Barcelona pin."""
    polys = json.load(open(os.path.join(HERE, "spain_outline.json")))
    k = np.cos(np.radians(40))
    xs = [p[0] * k for pl in polys for p in pl]; ys = [p[1] for pl in polys for p in pl]
    sc = width / (max(xs) - min(xs))
    x0, y1 = min(xs), max(ys)
    hgt = (max(ys) - min(ys)) * sc
    tf = lambda lon, lat: (cx - width / 2 + (lon * k - x0) * sc, cy - hgt / 2 + (y1 - lat) * sc)
    s = 4
    lay = Image.new("RGBA", (W * s, H * s), (0, 0, 0, 0))
    d = ImageDraw.Draw(lay)
    for pl in polys:
        pts = [tuple(v * s for v in tf(*p)) for p in pl]
        d.polygon(pts, fill=WHITE + (255,), outline=col + (255,), width=3 * s)
    bx, by = tf(*BCN)
    d.ellipse(((bx - 9) * s, (by - 9) * s, (bx + 9) * s, (by + 9) * s), fill=RED + (255,), outline=WHITE + (255,), width=3 * s)
    lay = lay.resize((W, H), Image.LANCZOS)
    im.alpha_composite(lay)
    f = b.font(b.MONO, 22)
    ImageDraw.Draw(im).text((cx, cy + hgt / 2 + 14), "BARCELONA", font=f, fill=INK, anchor="ma")


def swatch(im, x, y, col, name, code, w=330, h=340):
    """Suitcase swatch card: sampled colour block over a white label (paint-chip style)."""
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).rounded_rectangle((x, y + 14, x + w, y + h + 14), 22, fill=(0, 0, 0, 120))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(16)))
    d = ImageDraw.Draw(im)
    d.rounded_rectangle((x, y, x + w, y + h), 22, fill=WHITE)
    d.rounded_rectangle((x + 14, y + 14, x + w - 14, y + h - 104), 14, fill=col)
    d.text((x + 30, y + h - 128), code, font=b.font(b.MONO, 24), fill=WHITE, anchor="ls")
    d.text((x + 22, y + h - 84), name[0], font=b.font(b.HEAVY, 30), fill=INK)
    d.text((x + 22, y + h - 46), name[1], font=b.font(b.HEAVY, 30), fill=INK)


def render():
    im = Image.new("RGBA", (W, H), BLUSH + (255,))
    photo = c7.grade(b.cover_fit(P(PHOTO), W, H - STRIP, (0.5, 0.50)), warm=0.6)
    blue, orange = sample_colours(photo)
    im.paste(photo, (0, STRIP))
    b.put_logo(im, width=280, y=22)
    x = 64
    stext(im, (x, 214), "Barcelona", b.font(b.SERIF, 100), fill=RED, anchor="ls", alpha=0, blur=1)
    stext(im, (x - 2, 334), "IN TWO COLOURS", b.font(b.HEAVY, 104), fill=INK, anchor="ls", alpha=0, blur=1)
    d = ImageDraw.Draw(im)
    d.rectangle((x, 370, x + 8, 420), fill=RED)
    d.text((x + 28, 396), SUB, font=b.font(b.INTER, 40), fill=INK, anchor="lm")
    spain(im, 890, 150, 170)
    # two suitcase swatches over the mosaic, the colours sampled from the tiles behind them
    sw, gap = 330, 100
    sx = (W - 2 * sw - gap) // 2
    swatch(im, sx, 930, blue, ("MEDITERRANEAN", "BLUE"), "#%02X%02X%02X" % blue)
    swatch(im, sx + sw + gap, 930, orange, ("MOSAIC", "ORANGE"), "#%02X%02X%02X" % orange)
    o = b.font(b.SERIF, 64)
    cx = W // 2
    d = ImageDraw.Draw(im)
    d.ellipse((cx - 46, 1054, cx + 46, 1146), fill=WHITE, outline=RED, width=4)
    d.text((cx, 1094), "or", font=o, fill=RED, anchor="mm")
    return im


def main():
    render().convert("RGB").save(os.path.join(HERE, "S10_barcelona_two_colours.jpg"), quality=92)


if __name__ == "__main__":
    main()
