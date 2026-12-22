"""S07 · What's in your Maldives beach bag? Static 1080x1350 (Sunset Weekly brand).
Client sheet: a single resort postcard; beach shoes beside a wooden boardwalk with turquoise water below;
the water stays clear as negative space for the headline, type aligned with the boardwalk.
Headline + subheading below it ("Start with the shoes"). Partner stays off the image.
Real photo only (Pexels licence, see credits.md), no compositing. Original logo, no card."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
for d in ("C02", "C07"):
    sys.path.insert(0, os.path.join(HERE, "..", d))
import make_c02 as b
import make_c07 as c7
from PIL import Image, ImageDraw, ImageFilter, ImageEnhance
import numpy as np

W, H = b.W, b.H
RED, AMBER, WHITE = b.RED, b.AMBER, (255, 255, 255)
P = lambda f: os.path.join(HERE, "photos", f)
stext = c7.shadow_text
PHOTO = "dock_pexels_39103501.jpg"
SUB = "Start with the shoes"


def postcard():
    """Bright resort grade: lift the overcast exposure, push the lagoon towards turquoise, keep the wood warm."""
    src = Image.open(P(PHOTO)).convert("RGB")
    w, h = src.size
    cw = int(h * W / H)
    x = int(0.44 * w - cw / 2)
    im = src.crop((x, 0, x + cw, h)).resize((W, H), Image.LANCZOS)
    a = np.asarray(im).astype(np.float32) / 255
    a = np.clip(a * 1.10 + 0.03, 0, 1) ** 0.9                                   # brighter, open mids
    r, g, bl = a[..., 0], a[..., 1], a[..., 2]
    water = np.clip((g + bl) / 2 - r - 0.02, 0, 0.25)[..., None] / 0.25         # cyan-leaning pixels
    a = a + water * np.array([-0.06, 0.03, 0.08])                               # lagoon -> turquoise
    m = a.mean(axis=2, keepdims=True)
    a = m + (a - m) * (1.0 + 0.55 * water)                                      # extra saturation in the water only
    im = Image.fromarray((np.clip(a, 0, 1) * 255).astype(np.uint8))
    im = c7.grade(im, warm=0.7)
    return im.convert("RGBA")


def render():
    im = postcard()
    top = Image.new("RGBA", im.size, (0, 0, 0, 0))                              # soft shade for logo + headline
    g = Image.new("L", (1, H), 0)
    for y in range(H):
        g.putpixel((0, y), int(120 * max(0, 1 - y / 640) ** 1.3))
    top.paste((0, 0, 0, 255), (0, 0, W, H)); top.putalpha(g.resize((W, H)))
    im.alpha_composite(top)
    b.put_logo(im, width=300, y=26)
    x = 64
    stext(im, (x, 250), "What’s in your", b.font(b.SERIF, 96), fill=AMBER, anchor="ls", alpha=230, blur=12)
    stext(im, (x - 4, 384), "MALDIVES", b.font(b.HEAVY, 132), anchor="ls", alpha=200, blur=16)
    stext(im, (x - 4, 512), "BEACH BAG?", b.font(b.HEAVY, 132), anchor="ls", alpha=200, blur=16)
    d = ImageDraw.Draw(im)
    d.rectangle((x, 552, x + 8, 606), fill=RED)
    stext(im, (x + 30, 579), SUB, b.font(b.INTER, 46), anchor="lm", alpha=210, blur=8)
    return im


def main():
    render().convert("RGB").save(os.path.join(HERE, "S07_maldives_beach_bag.jpg"), quality=92)


if __name__ == "__main__":
    main()
