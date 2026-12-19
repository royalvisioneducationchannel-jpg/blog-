"""S02 · Some journeys deserve a window seat — static post, 1080x1350 (Sunset Weekly brand).
Client sheet: freeze the landscape into a postcard; keep the train window border; a single line of
type along the lower edge, set against the shadowed interior. Rhine vineyard + river bend through
the window. Real photo only (Adobe Stock free, isGenTech=false); the window and interior are drawn.
Logo without a white card (client)."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageFilter
import numpy as np

W, H = b.W, b.H
WHITE, YELLOW = (255, 255, 255), (255, 199, 0)
HEAD = "Some journeys deserve a window seat"
SUB = "THE RHINE VALLEY BY RAIL"
WIN = (84, 176, W - 84, 1000)          # window glass box
R = 70


def grade(im):
    a = np.asarray(im.convert("RGB")).astype(np.float32) / 255
    l = (0.299 * a[..., 0] + 0.587 * a[..., 1] + 0.114 * a[..., 2])[..., None]
    a = np.clip(a + (a - 0.5) * 0.10 - 0.5 * (a - 0.5) ** 3, 0, 1)
    hi = np.clip((l - 0.5) / 0.5, 0, 1)
    a = a + hi * np.array([0.05, 0.02, -0.03])                              # warm afternoon light
    m = a.mean(axis=2, keepdims=True)
    a = m + (a - m) * 1.15
    return Image.fromarray((np.clip(a, 0, 1) * 255).astype(np.uint8))


def interior():
    """Dark train-carriage wall: vertical gradient, light spill round the window, fine grain."""
    y = np.linspace(0, 1, H)[:, None]
    x = np.linspace(-1, 1, W)[None, :]
    base = np.array([44, 40, 42], np.float32)
    shade = (0.78 + 0.22 * (1 - np.abs(x)) ** 0.6) * (1.04 - 0.30 * y)    # darker towards the floor
    a = base[None, None, :] * shade[..., None]
    rng = np.random.default_rng(7)
    a = a + rng.normal(0, 2.2, a.shape[:2])[..., None]
    im = Image.fromarray(np.clip(a, 0, 255).astype(np.uint8)).convert("RGBA")
    spill = Image.new("RGBA", im.size, (0, 0, 0, 0))                       # daylight spilling onto the wall
    ImageDraw.Draw(spill).rounded_rectangle((WIN[0] - 30, WIN[1] - 30, WIN[2] + 30, WIN[3] + 60), R + 30,
                                            fill=(255, 226, 190, 60))
    im.alpha_composite(spill.filter(ImageFilter.GaussianBlur(70)))
    return im


def window(im):
    x0, y0, x1, y1 = WIN
    view = grade(b.cover_fit(os.path.join(HERE, "photos", "reichenstein_359471030.jpg"),
                             x1 - x0, y1 - y0, (0.52, 0.55))).convert("RGBA")
    # glass: soft diagonal reflection + slight inner vignette
    gl = Image.new("RGBA", view.size, (0, 0, 0, 0))
    gd = ImageDraw.Draw(gl)
    gd.polygon([(view.width * 0.55, 0), (view.width * 0.75, 0), (view.width * 0.35, view.height),
                (view.width * 0.15, view.height)], fill=(255, 255, 255, 22))
    view.alpha_composite(gl.filter(ImageFilter.GaussianBlur(30)))
    vg = Image.new("RGBA", view.size, (0, 0, 0, 0))
    ImageDraw.Draw(vg).rounded_rectangle((0, 0, view.width - 1, view.height - 1), R, outline=(0, 0, 0, 120), width=40)
    view.alpha_composite(vg.filter(ImageFilter.GaussianBlur(26)))
    mask = Image.new("L", view.size, 0)
    ImageDraw.Draw(mask).rounded_rectangle((0, 0, view.width - 1, view.height - 1), R, fill=255)
    # frame: outer light-grey moulding, dark rubber seal, cast shadow on the glass edge
    d = ImageDraw.Draw(im)
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).rounded_rectangle((x0 - 34, y0 - 26, x1 + 34, y1 + 46), R + 34, fill=(0, 0, 0, 150))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(24)))
    d.rounded_rectangle((x0 - 30, y0 - 30, x1 + 30, y1 + 30), R + 30, fill=(150, 148, 146))
    d.rounded_rectangle((x0 - 26, y0 - 26, x1 + 26, y1 + 26), R + 26, fill=(176, 174, 171))
    d.rounded_rectangle((x0 - 12, y0 - 12, x1 + 12, y1 + 12), R + 12, fill=(26, 26, 28))
    im.paste(view, (x0, y0), mask)
    hl = Image.new("RGBA", im.size, (0, 0, 0, 0))                           # top highlight on the moulding
    ImageDraw.Draw(hl).line((x0 + R, y0 - 28, x1 - R, y0 - 28), fill=(255, 255, 255, 110), width=2)
    im.alpha_composite(hl)
    # window ledge under the glass
    ly = y1 + 30
    d = ImageDraw.Draw(im)
    led = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(led).rectangle((x0 - 50, ly + 18, x1 + 50, ly + 46), fill=(0, 0, 0, 140))
    im.alpha_composite(led.filter(ImageFilter.GaussianBlur(10)))
    d.rounded_rectangle((x0 - 50, ly, x1 + 50, ly + 22), 8, fill=(190, 186, 180))
    d.line((x0 - 44, ly + 2, x1 + 44, ly + 2), fill=(236, 232, 226), width=2)
    return ly + 22


def main():
    im = interior()
    ledge = window(im)
    b.put_logo(im, width=300, y=40)
    d = ImageDraw.Draw(im)
    cx = W // 2
    # small label, then the single headline line along the lower edge (client)
    fs = b.font(b.MONO, 28)
    d.text((cx, ledge + 92), SUB, font=fs, fill=YELLOW, anchor="ma")
    size = 74
    while True:
        fh = b.font(b.SERIF, size)
        if d.textlength(HEAD, font=fh) <= W - 90:
            break
        size -= 1
    d.text((cx, ledge + 150), HEAD, font=fh, fill=WHITE, anchor="ma")
    im.convert("RGB").save(os.path.join(HERE, "S02_rhine.jpg"), quality=92)


if __name__ == "__main__":
    main()
