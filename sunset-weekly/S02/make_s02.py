"""S02 · Some journeys deserve a window seat — static post, 1080x1350 (Sunset Weekly brand).
Client sheet: freeze the landscape into a postcard; keep the train window border; a single line of
type along the lower edge. Concept: a blush (brand) carriage wall with a rounded train window onto
the Rhine, a postage stamp + red postmark in the corner so the frame reads as a postcard.
Real photo only (Adobe Stock free, isGenTech=false); wall, window and stamp are drawn.
Logo without a white card (client)."""
import os, sys, math
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageFilter
import numpy as np

W, H = b.W, b.H
RED, BLUSH, INK, WHITE = b.RED, b.BLUSH, b.INK, (255, 255, 255)
HEAD = "Some journeys deserve a window seat"
SUB = "The Rhine Valley by rail"
PHOTO = os.path.join(HERE, "photos", "vineyards_542705415.jpg")
WORD = "RHINE"
WIN = (52, 140, W - 52, 1108)          # window opening
R = 96


def grade(im):
    a = np.asarray(im.convert("RGB")).astype(np.float32) / 255
    l = (0.299 * a[..., 0] + 0.587 * a[..., 1] + 0.114 * a[..., 2])[..., None]
    a = np.clip(a + (a - 0.5) * 0.10 - 0.5 * (a - 0.5) ** 3, 0, 1)
    hi = np.clip((l - 0.5) / 0.5, 0, 1)
    a = a + hi * np.array([0.05, 0.02, -0.03])
    m = a.mean(axis=2, keepdims=True)
    a = m + (a - m) * 1.15
    return Image.fromarray((np.clip(a, 0, 1) * 255).astype(np.uint8))


def wall():
    """Blush carriage wall: soft top-to-bottom tone, faint grain."""
    y = np.linspace(0, 1, H)[:, None, None]
    top, bot = np.array([255, 241, 237], np.float32), np.array([250, 226, 219], np.float32)
    a = top + (bot - top) * y
    # shadowed interior under the window (sheet): the wall falls into a warm shade towards the floor
    sh = np.clip((y - 0.80) / 0.20, 0, 1) ** 1.2
    a = a * (1 - 0.16 * sh) + np.array([120, 60, 50], np.float32) * 0.0
    a = np.broadcast_to(a, (H, W, 3)).copy()
    a += np.random.default_rng(3).normal(0, 1.6, (H, W))[..., None]
    return Image.fromarray(np.clip(a, 0, 255).astype(np.uint8)).convert("RGBA")


def word_behind_hills(view):
    """Pinterest 'text behind the landscape': big word in the sky, the near ridge and vineyards in front.
    Per column, the sky ends where the photo first turns clearly darker than the sky above it."""
    a = np.asarray(view.convert("RGB")).astype(np.float32)
    lum = 0.299 * a[..., 0] + 0.587 * a[..., 1] + 0.114 * a[..., 2]
    hgt, wid = lum.shape
    sky_ref = np.median(lum[5:40], axis=0)
    ridge = np.full(wid, hgt, np.int32)
    for x in range(wid):
        col = lum[:, x]
        below = np.nonzero(col[20:] < sky_ref[x] * 0.62)[0]
        if below.size:
            ridge[x] = below[0] + 20
    k = 15                                                        # smooth out single-pixel noise
    pad = np.pad(ridge, k, mode="edge")
    ridge = np.array([np.median(pad[i:i + 2 * k + 1]) for i in range(wid)]).astype(np.int32)
    yy = np.arange(hgt)[:, None]
    front = Image.fromarray(((yy >= ridge[None, :]) * 255).astype(np.uint8)).filter(ImageFilter.GaussianBlur(1.2))
    txt = Image.new("RGBA", view.size, (0, 0, 0, 0))
    td = ImageDraw.Draw(txt)
    size = 320
    while td.textlength(WORD, font=b.font(b.HEAVY, size)) > wid - 90:
        size -= 4
    f = b.font(b.HEAVY, size)
    top = int(np.percentile(ridge, 35)) - int(size * 0.80)
    sh = Image.new("RGBA", view.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).text((wid // 2, top + 6), WORD, font=f, fill=(90, 30, 10, 70), anchor="ma")
    txt.alpha_composite(sh.filter(ImageFilter.GaussianBlur(10)))
    ImageDraw.Draw(txt).text((wid // 2, top), WORD, font=f, fill=RED + (255,), anchor="ma")
    out = view.copy()
    out.alpha_composite(txt)
    out.paste(view, (0, 0), front)                                # landscape back in front of the word
    return out


def window(im):
    x0, y0, x1, y1 = WIN
    view = grade(b.cover_fit(PHOTO, x1 - x0, y1 - y0, (0.40, 0.5))).convert("RGBA")
    view = word_behind_hills(view)
    # inset shadow: the wall has depth, so the glass edge sits in shade (top/left heavier)
    ins = Image.new("RGBA", view.size, (0, 0, 0, 0))
    ImageDraw.Draw(ins).rounded_rectangle((-6, -10, view.width + 4, view.height + 2), R, outline=(60, 20, 10, 150), width=34)
    view.alpha_composite(ins.filter(ImageFilter.GaussianBlur(16)))
    gl = Image.new("RGBA", view.size, (0, 0, 0, 0))                         # faint glass reflection
    ImageDraw.Draw(gl).polygon([(view.width * 0.62, 0), (view.width * 0.80, 0), (view.width * 0.40, view.height),
                                (view.width * 0.22, view.height)], fill=(255, 255, 255, 20))
    view.alpha_composite(gl.filter(ImageFilter.GaussianBlur(34)))
    mask = Image.new("L", view.size, 0)
    ImageDraw.Draw(mask).rounded_rectangle((0, 0, view.width - 1, view.height - 1), R, fill=255)
    # thin rubber seal + a soft rim light on the wall edge
    d = ImageDraw.Draw(im)
    d.rounded_rectangle((x0 - 7, y0 - 7, x1 + 7, y1 + 7), R + 7, fill=(70, 44, 40))
    rim = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(rim).rounded_rectangle((x0 - 16, y0 - 16, x1 + 16, y1 + 16), R + 16, outline=(255, 255, 255, 170), width=4)
    im.alpha_composite(rim.filter(ImageFilter.GaussianBlur(2)))
    im.paste(view, (x0, y0), mask)


def stamp(im):
    """Postage stamp (perforated) with a crop of the castle, plus a red wavy postmark."""
    sw, sh, pad = 200, 244, 14
    st = Image.new("RGBA", (sw, sh), (0, 0, 0, 0))
    sd = ImageDraw.Draw(st)
    sd.rectangle((0, 0, sw - 1, sh - 1), fill=(255, 252, 247))
    src = Image.open(PHOTO).convert("RGB")
    crop = src.crop((int(src.width * 0.13), int(src.height * 0.47), int(src.width * 0.36), int(src.height * 0.80)))
    pic = grade(b.cover_fit_img(crop, sw - 2 * pad, sh - 2 * pad - 40))
    st.paste(pic, (pad, pad))
    sd.text((sw // 2, sh - pad - 18), "RHEIN", font=b.font(b.HEAVY, 26), fill=RED, anchor="mm")
    hole = Image.new("L", st.size, 255)                                     # perforations
    hd = ImageDraw.Draw(hole)
    r, step = 7, 20
    for x in range(0, sw + 1, step):
        hd.ellipse((x - r, -r, x + r, r), fill=0); hd.ellipse((x - r, sh - r, x + r, sh + r), fill=0)
    for y in range(0, sh + 1, step):
        hd.ellipse((-r, y - r, r, y + r), fill=0); hd.ellipse((sw - r, y - r, sw + r, y + r), fill=0)
    st.putalpha(hole)
    st = st.rotate(-6, resample=Image.BICUBIC, expand=True)
    shd = Image.new("RGBA", st.size, (0, 0, 0, 0))
    shd.putalpha(st.getchannel("A").point(lambda v: v * 0.35))
    px, py = W - st.width - 34, 92
    layer = Image.new("RGBA", im.size, (0, 0, 0, 0))
    layer.alpha_composite(shd, (px + 6, py + 10))
    im.alpha_composite(layer.filter(ImageFilter.GaussianBlur(8)))
    im.alpha_composite(st, (px, py))
    # postmark: ring + wavy cancel lines, part on the stamp, part on the glass
    pm = Image.new("RGBA", im.size, (0, 0, 0, 0))
    pd = ImageDraw.Draw(pm)
    cx, cy, rr = px - 30, py + 150, 74
    pd.ellipse((cx - rr, cy - rr, cx + rr, cy + rr), outline=RED + (220,), width=5)
    pd.ellipse((cx - rr + 12, cy - rr + 12, cx + rr - 12, cy + rr - 12), outline=RED + (220,), width=2)
    fm = b.font(b.MONO, 20)
    pd.text((cx, cy - 16), "RHINE", font=fm, fill=RED + (230,), anchor="mm")
    pd.text((cx, cy + 14), "BY RAIL", font=fm, fill=RED + (230,), anchor="mm")
    for k in range(4):
        pts = [(x, cy - 54 + k * 34 + 9 * math.sin(x / 22)) for x in range(cx + rr + 8, cx + rr + 250, 4)]
        pd.line(pts, fill=RED + (210,), width=5)
    im.alpha_composite(pm.rotate(-6, resample=Image.BICUBIC, center=(cx, cy)))


def main():
    im = wall()
    window(im)
    b.put_logo(im, width=300, y=34)
    d = ImageDraw.Draw(im)
    cx = W // 2
    size = 78   # single line of type along the lower edge (client), subheading below it (sheet rule)
    while d.textlength(HEAD, font=b.font(b.SERIF, size)) > W - 100:
        size -= 1
    d.text((cx, WIN[3] + 66), HEAD, font=b.font(b.SERIF, size), fill=INK, anchor="ma")
    d.text((cx, WIN[3] + 176), SUB, font=b.font(b.INTER, 34), fill=RED, anchor="ma")
    im.convert("RGB").save(os.path.join(HERE, "S02_rhine.jpg"), quality=92)


if __name__ == "__main__":
    main()
