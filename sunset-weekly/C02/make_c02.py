"""C02 · Dubai departure checklist — 8-slide carousel, 1080x1350 (Sunset Weekly brand)."""
import os
from PIL import Image, ImageDraw, ImageFont, ImageFilter, ImageOps
import numpy as np

HERE = os.path.dirname(os.path.abspath(__file__))
BRAND = os.path.join(HERE, "..", "brand")
W, H = 1080, 1350
RED, AMBER, BLUSH, INK, MUTED = (233, 36, 0), (255, 168, 1), (255, 237, 233), (23, 23, 23), (107, 107, 107)
LEMON = os.path.join(BRAND, "LEMONMILK-Regular.ttf")
INTER = "/usr/share/fonts/opentype/inter/Inter-Medium.otf"
TOTAL = 8

STEPS = [
    ("01_passport_552554566.jpg", "PASSPORT READY", "Check the expiry date and the current UAE entry rules for your passport."),
    ("02_checkin_348884536.jpg", "CHECKED IN ONLINE", "Boarding pass saved in your wallet, plus a screenshot just in case."),
    ("03_esim_365836255.jpg", "DATA SORTED", "Install your eSIM before take-off, so you land already online."),
    ("04_bag_314986849.jpg", "BAGS WEIGHED", "Weigh your cases at home against your airline's allowance."),
    ("05_taxi_456864344.jpg", "TRANSFER PLANNED", "Know how you're getting from the airport to your hotel."),
    ("06_hotel_208868211.jpg", "HOTEL CONFIRMED", "Booking and hotel address saved offline on your phone."),
]


def font(path, size):
    return ImageFont.truetype(path, size)


def logo(width):
    """Brand logo with its white background keyed out."""
    im = Image.open(os.path.join(BRAND, "logo.png")).convert("RGBA")
    a = np.array(im).astype(np.int16)
    white = (a[..., 0] > 235) & (a[..., 1] > 235) & (a[..., 2] > 235)
    a[..., 3] = np.where(white, 0, a[..., 3])
    im = Image.fromarray(a.astype(np.uint8))
    im = im.crop(im.getbbox())
    return im.resize((width, int(im.height * width / im.width)), Image.LANCZOS)


def logo_chip(width):
    """Logo on a small white rounded card, for use over photos."""
    lg = logo(width - 36)
    chip = Image.new("RGBA", (width, lg.height + 28), (0, 0, 0, 0))
    ImageDraw.Draw(chip).rounded_rectangle((0, 0, chip.width - 1, chip.height - 1), 14, fill=(255, 255, 255, 240))
    chip.alpha_composite(lg, (18, 14))
    return chip


def cover_fit(path, w, h, focus=(0.5, 0.5)):
    im = Image.open(path).convert("RGB")
    return ImageOps.fit(im, (w, h), Image.LANCZOS, centering=focus)


def shade(im, top=0.0, bottom=0.55, strength=0.78):
    """Soft dark edge at the bottom (and optional top) so white text reads; no colour gradient."""
    w, h = im.size
    y = np.linspace(0, 1, h)[:, None]
    a = np.clip((y - (1 - bottom)) / bottom, 0, 1) ** 1.6 * strength
    if top:
        a = np.maximum(a, np.clip((top - y) / top, 0, 1) ** 1.6 * 0.45)
    arr = np.array(im).astype(np.float32) * (1 - a[..., None])
    return Image.fromarray(arr.astype(np.uint8))


def wrap(draw, text, f, max_w):
    lines, cur = [], ""
    for word in text.split():
        t = (cur + " " + word).strip()
        if draw.textlength(t, font=f) <= max_w:
            cur = t
        else:
            lines.append(cur); cur = word
    return lines + [cur]


def tag(d, x, y, text):
    f = font(INTER, 28)
    w = d.textlength(text, font=f)
    d.rectangle((x, y, x + w + 36, y + 50), fill=RED)
    d.text((x + 18, y + 9), text, font=f, fill=(255, 255, 255))


def page_no(d, n, color):
    f = font(INTER, 30)
    t = f"{n}/{TOTAL}"
    d.text((W - 80 - d.textlength(t, font=f), 78), t, font=f, fill=color)


def photo_slide(n, photo, title, sub, focus=(0.5, 0.5), title_size=92, label="TRAVEL TIPS"):
    im = shade(cover_fit(os.path.join(HERE, "photos", photo), W, H, focus), top=0.22)
    im = im.convert("RGBA")
    im.alpha_composite(logo_chip(250), (80, 60))
    d = ImageDraw.Draw(im)
    page_no(d, n, (255, 255, 255))
    ft, fs = font(LEMON, title_size), font(INTER, 40)
    tl = wrap(d, title, ft, W - 160)
    sl = wrap(d, sub, fs, W - 160)
    y = H - 110 - len(sl) * 54 - 30 - len(tl) * int(title_size * 1.12)
    tag(d, 80, y - 80, label)
    for line in tl:
        d.text((80, y), line, font=ft, fill=(255, 255, 255)); y += int(title_size * 1.12)
    d.rectangle((80, y + 14, 200, y + 22), fill=AMBER)
    y += 52
    for line in sl:
        d.text((80, y), line, font=fs, fill=(255, 255, 255)); y += 54
    return im.convert("RGB")


def tick_slide(n, idx, photo, title, sub):
    im = Image.new("RGB", (W, H), (255, 255, 255))
    d = ImageDraw.Draw(im)
    lg = logo(230)
    im.paste(lg, (80, 70), lg)
    page_no(d, n, MUTED)
    d.line((80, 165, W - 80, 165), fill=INK, width=2)
    # detail photo, square like the site cards
    px, py, pw, ph = 80, 190, W - 160, 700
    ph_img = cover_fit(os.path.join(HERE, "photos", photo), pw, ph)
    m = Image.new("L", (pw, ph), 0)
    ImageDraw.Draw(m).rectangle((0, 0, pw - 1, ph - 1), fill=255)
    im.paste(ph_img, (px, py), m)
    d.rectangle((px, py, px + pw - 1, py + ph - 1), outline=INK, width=2)
    tag(d, px, py, "TRAVEL TIPS")
    # tick box + step label
    y = py + ph + 64
    bx = 80
    d.rectangle((bx, y, bx + 92, y + 92), fill=RED)
    d.line([(bx + 22, y + 48), (bx + 40, y + 66), (bx + 72, y + 28)], fill=(255, 255, 255), width=11, joint="curve")
    fl = font(INTER, 30)
    d.text((bx + 122, y + 4), f"STEP {idx} OF 6", font=fl, fill=RED)
    ft = font(LEMON, 58)
    d.text((bx + 122, y + 42), title, font=ft, fill=INK)
    fs = font(INTER, 38)
    yy = y + 140
    for line in wrap(d, sub, fs, W - 160):
        d.text((80, yy), line, font=fs, fill=INK); yy += 52
    d.line((80, H - 110, W - 80, H - 110), fill=INK, width=2)
    d.text((80, H - 88), "BY SUNSET WEEKLY", font=font(INTER, 26), fill=MUTED)
    return im


def main():
    out = os.path.join(HERE, "slides")
    os.makedirs(out, exist_ok=True)
    slides = [photo_slide(1, "00_cover_333020793.jpg", "DUBAI DEPARTURE CHECKLIST",
                          "6 things to tick off before you fly.", focus=(0.5, 0.35), title_size=96)]
    for i, (p, t, s) in enumerate(STEPS, 1):
        slides.append(tick_slide(i + 1, i, p, t, s))
    slides.append(photo_slide(8, "07_final_438456956.jpg", "SAVE THIS FOR YOUR TRIP",
                              "Send it to the friend you're flying with.", title_size=88))
    for i, s in enumerate(slides, 1):
        s.save(os.path.join(out, f"C02_{i:02d}.jpg"), quality=92)
    # preview strip
    thumbs = [s.resize((270, 338)) for s in slides]
    strip = Image.new("RGB", (270 * 4 + 30, 338 * 2 + 10), (255, 255, 255))
    for i, t in enumerate(thumbs):
        strip.paste(t, ((i % 4) * 280, (i // 4) * 348))
    strip.save(os.path.join(HERE, "C02_preview.jpg"), quality=88)


if __name__ == "__main__":
    main()
