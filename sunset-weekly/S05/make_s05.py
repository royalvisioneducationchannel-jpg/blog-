"""S05 · Lisbon with one cabin bag — static 1080x1350 (Sunset Weekly brand).
Client sheet: street-level Lisbon with the yellow tram HIGH in frame and cobbles below; a cabin case in the
scene; the 'quick-reference' idea from the Italian menu guide becomes a three-item packing strip on the
pavement (blush cards with real product cut-outs + labels, like the reference). Headline + subheading below it.
Real photos only (Adobe Stock free, isGenTech false); the case is a real product photo composited onto the
pavement with matched grade, contact shadow and cast shadow. Logo all white, no card."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
for d in ("C02", "C07", "S04", "C05"):
    sys.path.insert(0, os.path.join(HERE, "..", d))
import make_c02 as b
import make_c07 as c7
import make_s04 as s4
import make_c05 as c5
from PIL import Image, ImageDraw, ImageFilter, ImageEnhance
import numpy as np

W, H = b.W, b.H
RED, AMBER, BLUSH, INK, WHITE = b.RED, b.AMBER, b.BLUSH, b.INK, (255, 255, 255)
P = lambda f: os.path.join(HERE, "photos", f)
stext = c7.shadow_text

HEADLINE = ("LISBON", "with one cabin bag")
SUB = "Walking shoes, a light layer and a day bag"
ITEMS = [("shoes_286330613.jpg", "Walking shoes"), ("jacket_130239977.jpg", "A light layer"),
         ("daybag_475599820.jpg", "A day bag")]
STRIP_Y = 1052


def cutout_white(path, thr=236):
    """Real product photo on white -> RGBA (PIL-only version of S04's cutout): flood-fill the white
    backdrop from the borders, erode 1px and feather the edge."""
    src = Image.open(path).convert("RGB")
    a = np.asarray(src)
    near = Image.new("L", src.size); near.putdata(np.where(a.min(axis=2) >= thr, 255, 0).astype(np.uint8).ravel().tolist())
    w, h = near.size
    for seed in ((0, 0), (w - 1, 0), (0, h - 1), (w - 1, h - 1)):
        if near.getpixel(seed) == 255:
            ImageDraw.floodfill(near, seed, 128)
    # enclosed backdrop (e.g. the gap inside a trolley handle): any large near-white pocket goes too
    for yy in range(0, h, 24):
        for xx in range(0, w, 24):
            if near.getpixel((xx, yy)) == 255:
                ImageDraw.floodfill(near, (xx, yy), 77)
                arr = np.asarray(near)
                big = (arr == 77).sum() > 1500
                near.putdata(np.where(arr == 77, 128 if big else 200, arr).ravel().tolist())
    alpha = Image.fromarray(np.where(np.asarray(near) == 128, 0, 255).astype(np.uint8))
    alpha = alpha.filter(ImageFilter.MinFilter(3)).filter(ImageFilter.GaussianBlur(1.2))
    out = src.convert("RGBA"); out.putalpha(alpha)
    return out.crop(alpha.getbbox())


def scene():
    im = b.cover_fit(P("funicularv_182280148.jpg"), W, H, (0.5, 1.0))          # keep the cobbles, tram sits high
    im = c7.grade(im, warm=0.8).convert("RGBA")
    top = Image.new("RGBA", im.size, (0, 0, 0, 0))                               # soft shade behind the headline
    g = Image.new("L", (1, H), 0)
    for y in range(H):
        g.putpixel((0, y), int(130 * max(0, 1 - y / 330) ** 1.3))
    top.putalpha(g.resize(im.size)); im.alpha_composite(top)
    return im


def add_case(im):
    """Real cabin case (Adobe 76092299) standing on the right-hand pavement, tram behind it."""
    case = cutout_white(P("case_76092299.jpg"))
    hgt = 450
    case = case.resize((int(case.width * hgt / case.height), hgt), Image.LANCZOS)
    rgb = c7.grade(case.convert("RGB"), warm=1.1)                                # same warm grade as the street
    a = np.asarray(rgb).astype(np.float32)
    a = a * np.array([1.06, 1.0, 0.88]) + np.array([10, 4, -6])                   # warm bounce from the street
    ramp = np.linspace(1.12, 0.78, a.shape[1])[None, :, None]                    # sunlight from the left
    a = a * ramp
    a += np.random.default_rng(5).normal(0, 3.5, a.shape[:2])[..., None]         # match the photo grain
    rgb = Image.fromarray(np.clip(a, 0, 255).astype(np.uint8)).filter(ImageFilter.GaussianBlur(0.6))
    case = Image.merge("RGBA", (*rgb.split(), case.getchannel("A")))
    x, foot = 800, STRIP_Y - 18
    y = foot - case.height
    # cast shadow falls to the right/back on the cobbles, then a tight contact shadow under the wheels
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    blk = Image.new("RGBA", case.size, (0, 0, 0, 0)); blk.putalpha(case.getchannel("A").point(lambda v: v * 0.45))
    blk = blk.resize((case.width, case.height // 4))
    blk = blk.transform(blk.size, Image.AFFINE, (1, 0.9, 0, 0, 1, 0), Image.BICUBIC)
    sh.alpha_composite(blk, (x + 40, foot - blk.height + 6))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(10)))
    s4.contact_shadow(im, (x + 8, foot - 16, x + case.width - 4, foot + 8), strength=170, blur=8)
    im.alpha_composite(case, (x, y))


def headline(im):
    c5.put_logo(im, width=290, y=32)
    cx = W // 2
    stext(im, (cx, 100), HEADLINE[0], b.font(b.HEAVY, 172), anchor="ma", alpha=210, blur=12)
    # second line: white Playfair italic on a brand-red box (reads over the bright façades)
    f = b.font(b.SERIF, 70)
    d = ImageDraw.Draw(im)
    x0, y0, x1, y1 = d.textbbox((0, 0), HEADLINE[1], font=f)
    bw, bh = x1 - x0 + 56, y1 - y0 + 30
    bx, by = cx - bw // 2, 284
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).rectangle((bx, by + 10, bx + bw, by + bh + 10), fill=(0, 0, 0, 110))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(12)))
    d = ImageDraw.Draw(im)
    d.rectangle((bx, by, bx + bw, by + bh), fill=RED)
    d.text((bx + 28 - x0, by + 15 - y0), HEADLINE[1], font=f, fill=WHITE)
    # subheading below the headline: ink on a blush pill (same blush as the packing strip)
    fs = b.font(b.INTER, 34)
    tw = d.textlength(SUB, font=fs)
    py = by + bh + 22
    d.rounded_rectangle((cx - tw / 2 - 28, py, cx + tw / 2 + 28, py + 58), 29, fill=BLUSH)
    d.text((cx, py + 29), SUB, font=fs, fill=INK, anchor="mm")


def strip(im):
    """Quick-reference packing strip on the pavement: three blush cards, numbered, real cut-outs."""
    x0, x1, y0, y1 = 44, W - 44, STRIP_Y, H - 36
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).rounded_rectangle((x0, y0 + 10, x1, y1 + 10), 28, fill=(0, 0, 0, 120))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(14)))
    d = ImageDraw.Draw(im)
    d.rounded_rectangle((x0, y0, x1, y1), 28, fill=BLUSH)
    gap, pad = 18, 18
    cw = (x1 - x0 - 2 * pad - 2 * gap) / 3
    for i, (photo, label) in enumerate(ITEMS):
        cx0 = x0 + pad + i * (cw + gap)
        cy0, cy1 = y0 + pad, y1 - pad
        d.rounded_rectangle((cx0, cy0, cx0 + cw, cy1), 20, fill=WHITE)
        cut = cutout_white(P(photo))
        box_w, box_h = cw - 60, 150
        sc = min(box_w / cut.width, box_h / cut.height)
        cut = cut.resize((int(cut.width * sc), int(cut.height * sc)), Image.LANCZOS)
        px = int(cx0 + (cw - cut.width) / 2); py = int(cy0 + 22 + (box_h - cut.height) / 2)
        s4.contact_shadow(im, (px + 10, py + cut.height - 10, px + cut.width - 10, py + cut.height + 8), strength=60, blur=8)
        im.alpha_composite(cut, (px, py))
        d = ImageDraw.Draw(im)
        r = 22                                                                      # red number badge
        d.ellipse((cx0 + 14, cy0 + 14, cx0 + 14 + 2 * r, cy0 + 14 + 2 * r), fill=RED)
        d.text((cx0 + 14 + r, cy0 + 14 + r + 1), str(i + 1), font=b.font(b.HEAVY, 28), fill=WHITE, anchor="mm")
        d.text((cx0 + cw / 2, cy1 - 30), label, font=b.font(b.HEAVY, 34), fill=INK, anchor="mm")


def main():
    im = scene()
    add_case(im)
    headline(im)
    strip(im)
    im.convert("RGB").save(os.path.join(HERE, "S05_lisbon.jpg"), quality=93)


if __name__ == "__main__":
    main()
