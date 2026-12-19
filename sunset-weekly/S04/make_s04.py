"""S04 · Out of office in Bali — static post, 1080x1350.
Client sheet: one landscape frame, two-thirds of the image for the rice terraces, small phone inset
showing a saved route. White headline over a shaded edge, small logo (no white card).
Real photo: Jatiluwih rice terraces at sunrise, Bali (Adobe Stock 167693979), lifted for a brighter look. Phone screen is a plain drawn map
(no app branding, no real data)."""
import os, sys
import numpy as np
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
    scr = Image.new("RGBA", (sx1 - sx0, sy1 - sy0), (250, 244, 232, 255))
    s = ImageDraw.Draw(scr)
    sw, sh = scr.size
    # plain map: green fields, a river, grey roads
    s.polygon([(0, 180), (140, 140), (sw, 200), (sw, 330), (90, 360), (0, 320)], fill=(222, 234, 200))
    s.polygon([(0, 470), (sw, 420), (sw, 560), (0, 600)], fill=(222, 234, 200))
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
    s.ellipse((22, sh - 80, 62, sh - 40), fill=b.AMBER)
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


def golden(im, warm=1.0):
    """Golden-hour grade: amber highlights, rich emerald mids, soft teal shadows, gentle S-curve, warm sun glow."""
    a = np.asarray(im.convert("RGB")).astype(np.float32) / 255
    l = (0.299 * a[..., 0] + 0.587 * a[..., 1] + 0.114 * a[..., 2])[..., None]
    a = np.clip(a + (a - 0.5) * 0.10 - 0.5 * (a - 0.5) ** 3, 0, 1)            # S-curve
    hi, sh = np.clip((l - 0.45) / 0.55, 0, 1), np.clip((0.40 - l) / 0.40, 0, 1)
    a = a + hi * np.array([0.075, 0.030, -0.060]) * warm + sh * np.array([-0.020, 0.010, 0.030])
    g = a[..., 1:2] - np.maximum(a[..., 0:1], a[..., 2:3])                    # greener than R and B
    a = a + np.clip(g, 0, 1) * np.array([-0.06, 0.10, 0.02])                  # emerald terraces
    h, w = a.shape[:2]; yy, xx = np.mgrid[0:h, 0:w]
    glow = np.exp(-(((xx - w * 0.50) / (w * 0.40)) ** 2 + ((yy - h * 0.36) / (h * 0.22)) ** 2))[..., None]
    a = a + glow * np.array([0.10, 0.055, 0.0]) * warm                         # sun bloom
    sky = np.clip((h * 0.42 - yy) / (h * 0.42), 0, 1)[..., None] ** 0.8        # warm the grey upper sky
    tint = np.array([1.0, 0.55, 0.28])
    a = a * (1 - 0.60 * sky) + (2 * a * tint * (1 - a) + a * a) * 0.60 * sky    # soft-light amber/peach
    vig = 1 - 0.22 * (((xx - w / 2) / (w / 2)) ** 2 + ((yy - h / 2) / (h / 2)) ** 2)[..., None] / 2
    return Image.fromarray((np.clip(a * vig, 0, 1) * 255).astype(np.uint8))


def shadow_text(im, xy, text, font, fill=WHITE, blur=10, alpha=170):
    """White type with a soft dark halo so it reads on a bright sky (no box)."""
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).text((xy[0] + 2, xy[1] + 4), text, font=font, fill=(0, 0, 0, alpha))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(blur)))
    ImageDraw.Draw(im).text(xy, text, font=font, fill=fill)


def cutout_white(path, thr=236):
    """Real product photo on white -> RGBA: flood-fill the white backdrop from the borders, feather the edge."""
    import cv2, numpy as np
    im = cv2.imread(path)
    near = (im.min(axis=2) >= thr).astype(np.uint8)
    h, w = near.shape
    ff = np.zeros((h + 2, w + 2), np.uint8)
    bg = near.copy()
    for seed in ((0, 0), (w - 1, 0), (0, h - 1), (w - 1, h - 1)):
        if bg[seed[1], seed[0]]:
            cv2.floodFill(bg, ff, seed, 2)
    alpha = np.where(bg == 2, 0, 255).astype(np.uint8)
    alpha = cv2.erode(alpha, np.ones((3, 3), np.uint8))
    alpha = cv2.GaussianBlur(alpha, (5, 5), 0)
    ys, xs = np.where(alpha > 0)
    rgba = np.dstack([im[..., ::-1], alpha])[ys.min():ys.max() + 1, xs.min():xs.max() + 1]
    return Image.fromarray(rgba, "RGBA")


def warm(im, r=1.06, g=1.0, bl=0.9, lift=1.0):
    import numpy as np
    a = np.array(im.convert("RGB")).astype(np.float32)
    a[..., 0] *= r * lift; a[..., 1] *= g * lift; a[..., 2] *= bl * lift
    return Image.fromarray(np.clip(a, 0, 255).astype(np.uint8))


def contact_shadow(im, box, strength=150, blur=18):
    x0, y0, x1, y1 = box
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).ellipse(box, fill=(0, 0, 0, strength))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(blur)))


def desk_layer(im):
    """Foreground: real wooden table top (Adobe 316352551) with a real closed laptop (Adobe 576372982)."""
    TOP = 1010
    t = Image.open(os.path.join(HERE, "photos", "table_316352551.jpg")).convert("RGB")
    plank = t.crop((260, 1146, 1760, 1572))                      # just the planks, straight front-to-back edge
    k = max((W + 40) / plank.width, (H - TOP + 6) / plank.height)   # cover to the bottom edge
    plank = plank.resize((int(plank.width * k), int(plank.height * k)), Image.LANCZOS)
    plank = warm(plank, 1.10, 1.0, 0.86, 1.04)                     # match the warm sunrise light
    # soften the far edge so the table sits under the scene, not on top of it
    m = Image.new("L", plank.size, 255)
    md = ImageDraw.Draw(m)
    for i in range(6):
        md.line((0, i, plank.width, i), fill=int(255 * (i + 1) / 7))
    im.paste(plank, (-20, TOP), m)
    # haze from the terraces falling onto the table's far edge
    hz = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(hz).rectangle((0, TOP, W, TOP + 30), fill=(0, 0, 0, 70))
    im.alpha_composite(hz.filter(ImageFilter.GaussianBlur(14)))
    lap = cutout_white(os.path.join(HERE, "photos", "laptop_576372982.jpg"))
    lw = 560
    lap = lap.resize((lw, int(lap.height * lw / lap.width)), Image.LANCZOS)
    lap = Image.merge("RGBA", (*warm(lap, 1.05, 1.0, 0.92).split(), lap.getchannel("A")))
    lx, ly = 40, TOP + 300 - lap.height
    contact_shadow(im, (lx + 30, ly + lap.height - 70, lx + lw - 10, ly + lap.height + 6), 170, 16)
    im.alpha_composite(lap, (lx, ly))
    return TOP


def main():
    im = vivid(b.cover_fit(os.path.join(HERE, "photos", "jatiluwih_167693979.jpg"), W, H, (0.58, 0.38)))
    im = b.shade(im, top=0.40, bottom=0.0001, strength=0.0).convert("RGBA")
    top = desk_layer(im)
    im = golden(im).convert("RGBA")
    b.put_logo(im, width=300, y=24)
    fh = b.font(b.HEAVY, 124)
    y = 168
    shadow_text(im, (60, y), "OUT OF", fh); y += 126
    # brand red box behind OFFICE (as on the R02 end card / client's Time Out reference)
    bx = ImageDraw.Draw(im).textbbox((60, y), "OFFICE", font=fh)
    box = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(box).rectangle((bx[0] - 18, bx[1] - 14, bx[2] + 18, bx[3] + 14), fill=(0, 0, 0, 120))
    im.alpha_composite(box.filter(ImageFilter.GaussianBlur(12)))
    ImageDraw.Draw(im).rectangle((bx[0] - 18, bx[1] - 14, bx[2] + 18, bx[3] + 14), fill=b.RED)
    ImageDraw.Draw(im).text((60, y), "OFFICE", font=fh, fill=WHITE); y += 126 + 14
    fb = b.font(b.SERIF, 104)
    shadow_text(im, (64, y + 2), "in Bali", fb, fill=b.AMBER, blur=16, alpha=150)   # soft wide halo
    shadow_text(im, (64, y + 2), "in Bali", fb, fill=b.AMBER, blur=4, alpha=235)    # tight edge
    y += 150
    d = ImageDraw.Draw(im)
    d.rectangle((62, y, 162, y + 7), fill=b.AMBER)
    shadow_text(im, (60, y + 26), SUB, b.font(b.INTER, 42), blur=8, alpha=200)
    ph = phone()
    ph = ph.resize((int(ph.width * 0.80), int(ph.height * 0.80)), Image.LANCZOS)
    px, py = W - ph.width - 30, top + 236 - ph.height + 30
    contact_shadow(im, (px + 70, top + 196, px + ph.width - 40, top + 240), 160, 14)
    im.alpha_composite(ph, (px, py))
    im.convert("RGB").save(os.path.join(HERE, "S04_bali.jpg"), quality=92)


if __name__ == "__main__":
    main()
