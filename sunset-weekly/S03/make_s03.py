"""S03 · Which New York photo makes the cover? — static post, 1080x1350 (Sunset Weekly brand).
Client sheet: magazine-cover treatment (client reference: Time Out 'Best museums' — photo top, stacked
red title boxes, black sub box, clean white lower panel); duplicate one skyline photo in a book
mock-up; small NYC label above the title; keep the book spine visible.
Real photo only (Adobe Stock free, isGenTech=false); the photo book is drawn. Logo without a white card."""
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


def photo_book(src):
    """Open photo book seen from above, a touch tilted: red hardcover, page block edges, the same skyline
    printed across the spread with gutter shading; the rounded spine shows at the bottom of the gutter."""
    pw, ph = 900, 330                                      # printed spread
    spread = grade(b.cover_fit_img(src, pw, ph, (0.5, 0.42))).convert("RGBA")
    a = np.asarray(spread).astype(np.float32)
    x = np.linspace(-1, 1, pw)[None, :, None]
    gut = 1 - 0.42 * np.exp(-(x / 0.05) ** 2) - 0.10 * np.exp(-(x / 0.22) ** 2)   # gutter fold shadow
    curl = 1 + 0.05 * (np.abs(x) - 0.5)                                            # pages lift to the edges
    a[..., :3] = np.clip(a[..., :3] * gut * curl, 0, 255)
    spread = Image.fromarray(a.astype(np.uint8))
    m = 34                                                    # white page margin (printed photo book)
    bw, bh = pw + 2 * m, ph + 2 * m
    cov = 18                                                  # hardcover overhang
    book = Image.new("RGBA", (bw + 2 * cov, bh + 2 * cov + 26), (0, 0, 0, 0))
    d = ImageDraw.Draw(book)
    d.rounded_rectangle((0, 8, book.width - 1, bh + 2 * cov + 6), 14, fill=(176, 28, 6))     # cover (brand red, darker)
    cx = book.width // 2
    d.rounded_rectangle((cx - 26, bh + 2 * cov - 10, cx + 26, bh + 2 * cov + 24), 16, fill=(150, 22, 4))  # spine
    d.line((cx, bh + 2 * cov - 6, cx, bh + 2 * cov + 20), fill=(110, 14, 2), width=3)
    for k in range(6):                                        # page block edges under the top sheet
        d.rounded_rectangle((cov - 2 + k, cov + 6 + k, cov + bw + 2 - k, cov + bh + 8 - k), 6,
                            fill=(236 - 6 * k, 232 - 6 * k, 226 - 6 * k))
    pages = Image.new("RGBA", (bw, bh), (251, 250, 247, 255))
    pa = np.asarray(pages).astype(np.float32)
    xx = np.linspace(-1, 1, bw)[None, :, None]
    pa[..., :3] *= 1 - 0.20 * np.exp(-(xx / 0.04) ** 2)        # gutter on the white margin too
    pages = Image.fromarray(pa.astype(np.uint8))
    pages.alpha_composite(spread, (m, m))
    book.alpha_composite(pages, (cov, cov))
    return book


def main():
    src = Image.open(PHOTO).convert("RGB")
    im = Image.new("RGBA", (W, H), (255, 255, 255, 255))
    top = grade(b.cover_fit_img(src, W, BAND, (0.5, 0.36))).convert("RGBA")
    im.alpha_composite(top)
    # lower panel: clean warm white, like the reference's list panel
    ImageDraw.Draw(im).rectangle((0, BAND, W, H), fill=(250, 247, 243))
    # title stack (reference: stacked red boxes, black box for the second line)
    cx = W // 2
    y = 70
    y = box(im, cx, y, "NYC", b.font(b.HEAVY, 34), INK, padx=18, pady=10) + 18     # small label above the title
    ft = b.font(b.HEAVY, 92)
    for ln in TITLE:
        y = box(im, cx, y, ln, ft, RED) + 6
    box(im, cx, y + 10, SUB, b.font(b.HEAVY, 52), INK, padx=24, pady=12)
    # the same skyline in a photo book, resting on the panel
    bk = photo_book(src).rotate(2.2, resample=Image.BICUBIC, expand=True)
    bx, by = (W - bk.width) // 2, BAND + 20
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    sh.paste((0, 0, 0, 120), (bx + 8, by + 22), bk.getchannel("A"))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(18)))
    im.alpha_composite(bk, (bx, by))
    # logo bottom, no white card
    lg = Image.open(os.path.join(b.BRAND, "logo.png")).convert("RGBA")
    lg = lg.crop(lg.getbbox())
    lw = 250
    lg = lg.resize((lw, int(lg.height * lw / lg.width)), Image.LANCZOS)
    im.alpha_composite(lg, ((W - lw) // 2, H - lg.height - 34))
    im.convert("RGB").save(os.path.join(HERE, "S03_nyc_cover.jpg"), quality=92)


if __name__ == "__main__":
    main()
