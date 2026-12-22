"""S08 · Your first night in Seoul — static 1080x1350 (Sunset Weekly brand).
Client sheet: the London itinerary map becomes a phone insert with just two pins (station + hotel),
fictional address and no personal data; focus on a phone showing a walking route; blurred neon signs
behind it; headline above the screen, subheading below the headline.
Real photos (user OK'd Unsplash, client sheet allows it): Seoul neon street + a real hand holding a phone
(background removed with Adobe Photoshop API, a cut-out, not generated). The screen is a plain drawn map:
no app branding, fictional place names. Original logo, no card."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
for d in ("C02", "C07"):
    sys.path.insert(0, os.path.join(HERE, "..", d))
import make_c02 as b
import make_c07 as c7
from PIL import Image, ImageDraw, ImageFilter, ImageEnhance
import numpy as np

W, H = b.W, b.H
RED, AMBER, BLUSH, INK, WHITE = b.RED, b.AMBER, b.BLUSH, b.INK, (255, 255, 255)
P = lambda f: os.path.join(HERE, "photos", f)
stext = c7.shadow_text

HEAD1, HEAD_IN, HEAD2 = "YOUR FIRST NIGHT", "in", "SEOUL"
SUB = "Save the way back to your hotel"
# screen quad inside hand_cutout.png (1600x2000): TL, TR, BR, BL
QUAD = [(551, 536), (1005, 533), (1001, 1486), (555, 1487)]
SCALE, PX, PY = 0.86, None, 444                   # cut-out placement on the canvas


def background():
    im = b.cover_fit(P("neonsigns_nn_tgXPrM7A.jpg"), W, H, (0.5, 0.35))
    im = im.filter(ImageFilter.GaussianBlur(16))                               # neon signs out of focus
    a = np.asarray(im).astype(np.float32) / 255                                 # lift the night: bright, glowing neon
    a = 1 - (1 - a) ** 1.9
    im = Image.fromarray((np.clip(a, 0, 1) * 255).astype(np.uint8))
    im = ImageEnhance.Color(im).enhance(1.3)
    return im.convert("RGBA")


def screen(sw, sh):
    """Plain walking-route map: two pins only (station, hotel), fictional, no app branding."""
    s = 2
    W2, H2 = sw * s, sh * s
    m = Image.new("RGB", (W2, H2), (241, 237, 231))
    d = ImageDraw.Draw(m)
    # city blocks and a park
    for (x0, y0, x1, y1) in [(40, 260, 300, 520), (360, 240, 660, 470), (700, 260, 900, 600), (40, 600, 330, 900),
                             (400, 560, 640, 860), (40, 980, 300, 1280), (380, 940, 660, 1240), (720, 700, 900, 1160)]:
        d.rounded_rectangle((x0, y0, x1, y1), 16, fill=(230, 225, 218))
    d.rounded_rectangle((380, 940, 660, 1240), 16, fill=(214, 232, 205))
    # streets (white), one main road (amber-tinted)
    for pts, wdt in [([(0, 560), (W2, 520)], 34), ([(340, 0), (360, H2)], 30), ([(0, 930), (W2, 900)], 30),
                     ([(680, 0), (700, H2)], 26), ([(0, 250), (W2, 225)], 22), ([(0, 1290), (W2, 1270)], 22)]:
        d.line(pts, fill=WHITE, width=wdt)
    d.line([(0, 560), (W2, 520)], fill=(255, 226, 170), width=34)
    # walking route: station (bottom-left) -> hotel (top-right), dotted red
    route = [(200, 1200), (355, 1190), (350, 915), (520, 905), (690, 900), (688, 700), (685, 540), (780, 535)]
    pts = []
    for (x0, y0), (x1, y1) in zip(route, route[1:]):
        n = max(1, int(np.hypot(x1 - x0, y1 - y0) // 34))
        pts += [(x0 + (x1 - x0) * t / n, y0 + (y1 - y0) * t / n) for t in range(n)]
    for x, y in pts:
        d.ellipse((x - 11, y - 11, x + 11, y + 11), fill=RED)

    def pin(x, y, col, glyph):
        r = 46
        d.ellipse((x - r, y - 2 * r - 30, x + r, y - 30), fill=col, outline=WHITE, width=8)
        d.polygon([(x - 30, y - 62), (x + 30, y - 62), (x, y)], fill=col)
        d.text((x, y - r - 30), glyph, font=b.font(b.HEAVY, 52), fill=WHITE, anchor="mm")

    def tag(x, y, text, anchor="lm"):
        f = b.font(b.HEAVY, 40)
        tw = d.textlength(text, font=f)
        x0 = x if anchor == "lm" else x - tw - 40
        d.rounded_rectangle((x0, y - 34, x0 + tw + 40, y + 34), 34, fill=WHITE, outline=(220, 214, 206), width=3)
        d.text((x0 + 20, y), text, font=f, fill=INK, anchor="lm")

    pin(200, 1200, INK, "S"); tag(260, 1150, "Station")
    pin(780, 535, RED, "H"); tag(720, 450, "Your hotel", anchor="rm")
    # top card: fictional address
    CY = 250                                                                      # card sits below the front pill
    d.rounded_rectangle((30, CY, W2 - 30, CY + 130), 30, fill=WHITE)
    d.ellipse((60, CY + 35, 120, CY + 95), fill=RED)
    d.text((90, CY + 66), "H", font=b.font(b.HEAVY, 36), fill=WHITE, anchor="mm")
    d.text((145, CY + 42), "Your hotel", font=b.font(b.HEAVY, 40), fill=INK)
    d.text((145, CY + 88), "12 Sample-gil, Jung-gu, Seoul", font=b.font(b.MONO, 30), fill=(110, 110, 110))
    # bottom sheet
    d.rounded_rectangle((0, H2 - 260, W2, H2 + 40), 40, fill=WHITE)
    d.rounded_rectangle((W2 / 2 - 60, H2 - 236, W2 / 2 + 60, H2 - 226), 5, fill=(210, 210, 210))
    d.ellipse((50, H2 - 190, 140, H2 - 100), fill=AMBER)
    d.line([(72, H2 - 146), (88, H2 - 130), (118, H2 - 162)], fill=WHITE, width=10)
    d.text((170, H2 - 196), "Walking route saved", font=b.font(b.HEAVY, 44), fill=INK)
    d.text((170, H2 - 136), "Station  >  Your hotel", font=b.font(b.MONO, 32), fill=(110, 110, 110))
    return m.resize((sw, sh), Image.LANCZOS)


def phone_in_hand():
    cut = Image.open(P("hand_cutout.png")).convert("RGBA")
    # neon spill on the hand: cool/magenta cast, a touch darker than the daylight original
    rgb = np.asarray(cut.convert("RGB")).astype(np.float32)
    rgb = rgb * np.array([0.92, 0.86, 1.0]) + np.array([10, 0, 18])
    cut_rgb = Image.fromarray(np.clip(rgb, 0, 255).astype(np.uint8))
    out = Image.merge("RGBA", (*cut_rgb.split(), cut.getchannel("A")))
    # new screen, warped onto the real phone's glass (rounded corners), notch kept from the photo
    xs, ys = [p[0] for p in QUAD], [p[1] for p in QUAD]
    bw, bh = max(xs) - min(xs), max(ys) - min(ys)
    scr = screen(bw, bh)
    # perspective: map output quad -> screen rectangle
    import numpy.linalg as la
    src = [(0, 0), (bw, 0), (bw, bh), (0, bh)]
    dst = [(x - min(xs), y - min(ys)) for x, y in QUAD]
    A, B = [], []
    for (x, y), (u, v) in zip(dst, src):
        A += [[x, y, 1, 0, 0, 0, -u * x, -u * y], [0, 0, 0, x, y, 1, -v * x, -v * y]]; B += [u, v]
    coef = la.solve(np.array(A, float), np.array(B, float))
    warped = scr.transform((bw, bh), Image.PERSPECTIVE, tuple(coef), Image.BICUBIC)
    mask = Image.new("L", (bw * 2, bh * 2), 0)
    ImageDraw.Draw(mask).polygon([(x * 2, y * 2) for x, y in dst], fill=255)
    mask = mask.resize((bw, bh), Image.LANCZOS)
    rr = Image.new("L", (bw * 2, bh * 2), 0)                                     # rounded screen corners
    ImageDraw.Draw(rr).rounded_rectangle((0, 0, bw * 2, bh * 2), 120, fill=255)
    mask = Image.fromarray(np.minimum(np.asarray(mask), np.asarray(rr.resize((bw, bh), Image.LANCZOS))))
    region = (min(xs), min(ys))
    orig = out.crop((region[0], region[1], region[0] + bw, region[1] + bh))
    out.paste(warped.convert("RGBA"), region, mask)
    # notch: redrawn in the phone's black at the photo's notch position (the camera-app icons are gone)
    ImageDraw.Draw(out).rounded_rectangle((region[0] + 104, region[1] - 24, region[0] + 349, region[1] + 36),
                                          20, fill=(14, 14, 16, 255))
    # faint glass reflection so the screen sits under real glass
    gl = Image.new("RGBA", (bw, bh), (0, 0, 0, 0))
    ImageDraw.Draw(gl).polygon([(0, 0), (bw * 0.55, 0), (bw * 0.15, bh), (0, bh)], fill=(255, 255, 255, 16))
    gm = Image.new("L", (bw, bh), 0); gm.paste(mask)
    gl.putalpha(Image.fromarray(np.minimum(np.asarray(gl.getchannel("A")), np.asarray(gm))))
    out.alpha_composite(gl, region)
    out = out.resize((int(out.width * SCALE), int(out.height * SCALE)), Image.LANCZOS)
    return out


def headline_back(im):
    """Back layer: logo, red box 'YOUR FIRST NIGHT', amber Playfair 'in' + giant white SEOUL.
    The phone is pasted after this, so its top edge tucks over the foot of SEOUL (text behind object)."""
    b.put_logo(im, width=300, y=26)
    cx = W // 2
    # red box row
    f1 = b.font(b.HEAVY, 70)
    d = ImageDraw.Draw(im)
    tw = d.textlength(HEAD1, font=f1)
    bx0, by0, bx1, by1 = cx - tw / 2 - 30, 140, cx + tw / 2 + 30, 232
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).rectangle((bx0 + 6, by0 + 12, bx1 + 6, by1 + 12), fill=(0, 0, 0, 120))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(12)))
    d = ImageDraw.Draw(im)
    d.rectangle((bx0, by0, bx1, by1), fill=RED)
    d.text((cx, (by0 + by1) / 2 + 2), HEAD1, font=f1, fill=WHITE, anchor="mm")
    # 'in' (amber italic) + SEOUL (giant caps), centred as one group
    fi, fs = b.font(b.SERIF, 118), b.font(b.HEAVY, 232)
    wi, ws, gap = d.textlength(HEAD_IN, font=fi), d.textlength(HEAD2, font=fs), 22
    x0 = cx - (wi + gap + ws) / 2
    base = 456                                                                   # baseline of SEOUL
    stext(im, (x0, base - 10), HEAD_IN, fi, fill=AMBER, anchor="ls", alpha=230, blur=12)
    stext(im, (x0 + wi + gap, base), HEAD2, fs, anchor="ls", alpha=200, blur=16)


def headline_front(im):
    """Front layer: subheading pill just below SEOUL, over the phone's top bezel."""
    cx = W // 2
    d = ImageDraw.Draw(im)
    f = b.font(b.INTER, 38)
    tw = d.textlength(SUB, font=f)
    y = 478
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).rounded_rectangle((cx - tw / 2 - 34, y + 10, cx + tw / 2 + 34, y + 76), 33, fill=(0, 0, 0, 140))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(12)))
    d = ImageDraw.Draw(im)
    d.rounded_rectangle((cx - tw / 2 - 34, y, cx + tw / 2 + 34, y + 66), 33, fill=AMBER)
    d.text((cx, y + 33), SUB, font=f, fill=INK, anchor="mm")


def main():
    im = background()
    top = Image.new("RGBA", im.size, (0, 0, 0, 0))                              # gentle shade behind headline
    g = Image.new("L", (1, H), 0)
    for y in range(H):
        g.putpixel((0, y), int(140 * max(0, 1 - y / 480) ** 1.2))
    top.putalpha(g.resize(im.size)); im.alpha_composite(top)
    headline_back(im)
    ph = phone_in_hand()
    phone_cx = int((QUAD[0][0] + QUAD[1][0]) / 2 * SCALE)
    phone_top = int(498 * SCALE)
    x, y = W // 2 - phone_cx, PY - phone_top
    sh = Image.new("RGBA", im.size, (0, 0, 0, 0))                                # soft shadow off the hand/phone
    blk = Image.new("RGBA", ph.size, (0, 0, 0, 0)); blk.putalpha(ph.getchannel("A").point(lambda v: v * 0.5))
    sh.paste(blk, (x + 14, y + 22), blk)
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(24)))
    lay = Image.new("RGBA", im.size, (0, 0, 0, 0)); lay.paste(ph, (x, y), ph)
    im.alpha_composite(lay)
    headline_front(im)
    im.convert("RGB").save(os.path.join(HERE, "S08_seoul.jpg"), quality=93)


if __name__ == "__main__":
    main()
