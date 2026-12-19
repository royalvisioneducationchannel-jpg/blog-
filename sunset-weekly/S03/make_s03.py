"""S03 · Which New York photo makes the cover? — static post, 1080x1350 (Sunset Weekly brand).
Client sheet: magazine-cover treatment (client reference: Time Out 'Best museums' — photo top, stacked
red title boxes, black sub box, clean white lower panel); duplicate one skyline photo in a book
mock-up; small NYC label above the title; keep the book spine visible.
Real photos only (Adobe Stock free, isGenTech=false): hands holding a blank open book on a wooden table,
with the skyline photo printed across the spread (shading kept). Logo without a white card."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageFilter
import numpy as np

W, H = b.W, b.H
RED, INK, WHITE = b.RED, (16, 16, 16), (255, 255, 255)
PHOTO = os.path.join(HERE, "photos", "skyline_127833924.jpg")
BAND = 770                                     # photo band height (reference: photo top, white panel below)
TITLE = ["WHICH NEW YORK", "PHOTO MAKES", "THE COVER?"]
SUB = "Your trip in print"


def grade(im):
    a = np.asarray(im.convert("RGB")).astype(np.float32) / 255
    a = np.clip(a + (a - 0.5) * 0.08, 0, 1)
    m = a.mean(axis=2, keepdims=True)
    a = m + (a - m) * 1.12
    return Image.fromarray((np.clip(a, 0, 1) * 255).astype(np.uint8))


def box(im, cx, y, text, f, fill, color=WHITE, padx=26, pady=14):
    d = ImageDraw.Draw(im)
    tw = d.textlength(text, font=f)
    asc, desc = f.getmetrics()
    bh = asc + pady * 2 - 6
    x0 = int(cx - tw / 2 - padx)
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).rectangle((x0 + 6, y + 10, x0 + tw + 2 * padx + 6, y + bh + 10), fill=(0, 0, 0, 90))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(10)))
    d = ImageDraw.Draw(im)
    d.rectangle((x0, y, x0 + tw + 2 * padx, y + bh), fill=fill)
    d.text((cx, y + pady - 4), text, font=f, fill=color, anchor="mt")
    return y + bh


BOOK = os.path.join(HERE, "photos", "book_232470545.jpg")
# page quads in book-photo pixels: TL, TR, BR, BL
LEFT_Q = [(530, 92), (1222, 172), (1090, 1352), (380, 1272)]
RIGHT_Q = [(1214, 172), (1990, 250), (1910, 1420), (1082, 1344)]
SCALE = 0.56


def homog(src, dst):
    A = []
    for (x, y), (u, v) in zip(src, dst):
        A += [[x, y, 1, 0, 0, 0, -u * x, -u * y, -u], [0, 0, 0, x, y, 1, -v * x, -v * y, -v]]
    _, _, vt = np.linalg.svd(np.array(A, float))
    return vt[-1].reshape(3, 3) / vt[-1][-1]


def warp(src_im, quad, size):
    """Map src_im onto quad (TL,TR,BR,BL) in an image of `size`."""
    w, h = src_im.size
    Hm = homog(quad, [(0, 0), (w, 0), (w, h), (0, h)])        # dst->src for PIL
    return src_im.transform(size, Image.PERSPECTIVE, tuple(Hm.flatten()[:8]), Image.BICUBIC)


def _line(p0, p1):
    (x0, y0), (x1, y1) = p0, p1
    return lambda t: x0 + (x1 - x0) * (t - y0) / (y1 - y0)


def _edge_rows(paper, xs, top=True, ylim=(0, 10**6)):
    out = []
    for x in xs:
        col = np.where(paper[ylim[0]:ylim[1], x])[0]
        hit = [col[k] for k in range(len(col) - 8) if col[k + 8] - col[k] == 8]   # 9+ solid paper rows
        out.append(np.nan if not hit else (hit[0] if top else hit[-1]) + ylim[0])
    return np.array(out, float)


def printed_book():
    """Print the skyline on the real book's pages, following the real paper edges (curved top, curl at
    the gutter), keeping the paper's own light, shadow and grain; hands stay on top."""
    import cv2
    bk = Image.open(BOOK).convert("RGB")
    a = np.asarray(bk).astype(np.float32)
    h, w = a.shape[:2]
    mx, mn = a.max(2), a.min(2)
    paper = (mn > 125) & (mx - mn < 34)
    r, g, bl = a[..., 0], a[..., 1], a[..., 2]
    skin = (r - bl > 34) & (r > 105) & (g < 0.88 * r) & (mx - mn > 30)
    skin = cv2.morphologyEx(skin.astype(np.uint8), cv2.MORPH_OPEN, np.ones((5, 5), np.uint8))
    skin = cv2.morphologyEx(skin, cv2.MORPH_CLOSE, np.ones((21, 21), np.uint8))
    skin = cv2.dilate(skin, np.ones((5, 5), np.uint8))
    hand = cv2.GaussianBlur(skin.astype(np.float32), (0, 0), 1.6)

    gut = _line((1216, 176), (1083, 1342))                   # gutter x(y)
    lft = _line((641, 84), (470, 1250))                      # top page's left edge x(y)
    rgt = _line((1988, 262), (1903, 1420))                   # right page outer edge x(y)
    xs = np.arange(w)
    # top edge of the two pages (smooth, curls down into the gutter); left of x=660 the page stack
    # confuses detection, so the top page's edge is extended straight from its measured slope
    rng = np.arange(660, 1222); tl = _edge_rows(paper, rng, True, (60, 400))
    rng2 = np.arange(1222, 2000); tr = _edge_rows(paper, rng2, True, (150, 420))
    top = np.full(w, np.nan); top[rng] = tl; top[rng2] = tr
    k = np.polyfit(np.arange(660, 760), tl[:100], 1)
    top[:660] = np.polyval(k, xs[:660])
    ok = ~np.isnan(top)
    top = np.interp(xs, xs[ok], top[ok]).astype(np.float32)
    top[:1222] = cv2.GaussianBlur(top[:1222].reshape(1, -1), (0, 0), 6).ravel()
    top[1222:] = cv2.GaussianBlur(top[1222:].reshape(1, -1), (0, 0), 6).ravel()
    top += 2.5                                                # stay just inside the paper edge
    bot_l = lambda x: 1240 + (x - 480) * (1341 - 1240) / (1083 - 480)
    bot_r = lambda x: 1342 + (x - 1083) * (1418 - 1342) / (1905 - 1083)

    sky = grade(Image.open(PHOTO).convert("RGB"))
    spread = np.asarray(b.cover_fit_img(sky, 1600, 1080, (0.5, 0.45))).astype(np.float32)
    yy, xx = np.mgrid[0:h, 0:w].astype(np.float32)
    T = top[None, :].repeat(h, 0)
    G = gut(yy)
    # left page
    uL = (xx - lft(yy)) / (G - lft(yy)); vL = (yy - T) / (bot_l(xx) - T)
    # right page
    uR = (xx - G) / (rgt(yy) - G); vR = (yy - T) / (bot_r(xx) - T)
    left = xx < G
    u = np.where(left, uL * 0.5, 0.5 + uR * 0.5)
    v = np.where(left, vL, vR)
    valid = ((left & (uL >= 0) & (uL <= 1)) | (~left & (uR >= 0) & (uR <= 1))) & (v >= 0) & (v <= 1)
    mapx = np.clip(u, 0, 1) * 1599; mapy = np.clip(v, 0, 1) * 1079
    pr = cv2.remap(spread, mapx.astype(np.float32), mapy.astype(np.float32), cv2.INTER_CUBIC)
    # paper mask with the thumb's cast-shadow holes closed (the print darkens there via `shade`)
    onpaper = cv2.morphologyEx(paper.astype(np.uint8), cv2.MORPH_CLOSE, np.ones((41, 41), np.uint8))
    onpaper = cv2.dilate(onpaper, np.ones((5, 5), np.uint8)).astype(np.float32)
    # inside the page: print everywhere (shadows included); in a band along the page outline,
    # only where there is real paper, so ink never lands on the table
    interior = cv2.erode(valid.astype(np.uint8), np.ones((51, 51), np.uint8)).astype(bool)
    geo = valid & (interior | (onpaper > 0))
    alpha = cv2.GaussianBlur(geo.astype(np.float32), (0, 0), 0.9) * (1 - hand)

    lum = a.mean(2) / 240.0                                   # paper light: gutter shadow, curl, falloff
    shade = np.clip(lum, 0, 1.05)[..., None]
    grain = a.mean(2, keepdims=True) - cv2.GaussianBlur(a.mean(2), (0, 0), 1.5)[..., None]
    out = pr * shade * 0.95 + a * 0.05 + grain * 0.8          # ink sits in the paper, keeps its grain
    out = cv2.GaussianBlur(out, (0, 0), 0.5)
    res = a * (1 - alpha[..., None]) + out * alpha[..., None]
    return Image.fromarray(np.clip(res, 0, 255).astype(np.uint8))


def wood_band(bk, hgt):
    """Extend the same table upward: mirrored tiles of clean wood from the photo's right edge."""
    patch = bk.crop((1995, 0, 2413, hgt))
    tile = Image.new("RGB", (patch.width * 2, hgt))
    tile.paste(patch, (0, 0)); tile.paste(patch.transpose(Image.FLIP_LEFT_RIGHT), (patch.width, 0))
    band = Image.new("RGB", (bk.width, hgt))
    for x in range(0, bk.width, tile.width):
        band.paste(tile, (x, 0))
    return band


def main():
    bk = printed_book()
    TOPPAD = int(H / SCALE) - bk.height + 120                  # extra table rows above the book photo
    full = Image.new("RGB", (bk.width, bk.height + TOPPAD))
    full.paste(wood_band(bk, TOPPAD + 120), (0, 0))
    fade = Image.new("L", (bk.width, bk.height), 255)
    g = np.clip(np.arange(bk.height) / 90.0, 0, 1)[:, None] * np.ones((1, bk.width))
    full.paste(bk, (0, TOPPAD), Image.fromarray((g * 255).astype(np.uint8)))
    full = full.resize((int(full.width * SCALE), int(full.height * SCALE)), Image.LANCZOS)
    cx = int(((380 + 1990) / 2) * SCALE)
    y0 = full.height - H - int(40 * SCALE)
    im = full.crop((cx - W // 2, y0, cx + W // 2, y0 + H)).convert("RGBA")
    # warm, bright finish
    im = Image.fromarray(np.asarray(grade(im))).convert("RGBA")

    # logo, no card: all-white on the wood, soft shadow
    lg = Image.open(os.path.join(b.BRAND, "logo.png")).convert("RGBA")
    lg = lg.crop(lg.getbbox())
    lg = lg.resize((270, int(lg.height * 270 / lg.width)), Image.LANCZOS)
    wl = Image.new("RGBA", lg.size, (255, 255, 255, 255)); wl.putalpha(lg.getchannel("A"))
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    blk = Image.new("RGBA", lg.size, (0, 0, 0, 160)); blk.putalpha(lg.getchannel("A").point(lambda v: v * 0.6))
    sh.alpha_composite(blk, ((W - lg.width) // 2 + 2, 42)); im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(6)))
    im.alpha_composite(wl, ((W - lg.width) // 2, 38))

    y = 38 + lg.height + 22
    box(im, W // 2, y, "NYC", b.font(b.HEAVY, 36), INK, padx=18, pady=11)
    y += 76
    for ln in TITLE:
        box(im, W // 2, y, ln, b.font(b.HEAVY, 80), RED)
        y += 94
    box(im, W // 2, y + 8, SUB, b.font(b.HEAVY, 44), INK, padx=22, pady=12)
    im.convert("RGB").save(os.path.join(HERE, "S03_nyc_cover.jpg"), quality=93)


if __name__ == "__main__":
    main()
