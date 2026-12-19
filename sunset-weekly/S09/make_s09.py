"""S09 · Glasgow static post, 1080x1350.
Client reference: Time Out London 'cosy pubs' post: warm full-bleed photo, headline in black on
yellow highlight boxes, small logo bottom-left. Sheet: gig poster = one wide stage shot over two
smaller street crops; no dates, no artist names. Real Adobe Stock photos only (credits.md)."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import Image, ImageDraw, ImageEnhance

P = lambda f: os.path.join(HERE, "photos", f)
BOLD = "/usr/share/fonts/opentype/inter/InterDisplay-Bold.otf"
G = 8                      # white gutter between photos
SPLIT = 830                # stage shot height

def warm(im, k=1.06):
    """Same light warm grade on all three photos so they sit together."""
    r, g, bl = im.split()
    im = Image.merge("RGB", (r.point(lambda v: min(255, v * k)), g, bl.point(lambda v: v * 0.96)))
    return ImageEnhance.Contrast(im).enhance(1.05)

im = Image.new("RGB", (b.W, b.H), (255, 255, 255))
im.paste(warm(b.cover_fit(P("stage_285346012.jpg"), b.W, SPLIT, (0.4, 0.45))), (0, 0))
cw = (b.W - G) // 2
ch = b.H - SPLIT - G
im.paste(warm(b.cover_fit(P("sandstone_359130391.jpg"), cw, ch, (0.5, 0.4))), (0, SPLIT + G))
im.paste(warm(b.cover_fit(P("night_86081542.jpg"), b.W - cw - G, ch, (0.5, 0.55))), (cw + G, SPLIT + G))
im = im.convert("RGBA")
d = ImageDraw.Draw(im)

def boxed(lines, f, y, fill, color, padx=22, pady=12, lh=None):
    """Time Out style: each line on its own tight highlight box, centred."""
    asc = f.getbbox("Hg")
    th = asc[3] - asc[1]
    lh = lh or th + 2 * pady
    for t in lines:
        w = d.textlength(t, font=f)
        x = (b.W - w) / 2
        d.rectangle((x - padx, y, x + w + padx, y + lh), fill=fill)
        d.text((x, y + (lh - th) / 2 - asc[1]), t, font=f, fill=color)
        y += lh
    return y

# headline over the dark crowd at the bottom of the stage shot
fh = b.font(BOLD, 92)
y = boxed(["Glasgow after", "the encore"], fh, SPLIT - 330, b.AMBER, (17, 17, 17))
boxed(["One gig and a whole weekend to explore"], b.font(BOLD, 36), y + 16, (17, 17, 17), (255, 255, 255), padx=18, pady=10)

# small logo bottom-left, like the reference
lg = Image.open(os.path.join(b.BRAND, "logo.png")).convert("RGBA")
lg = lg.crop(lg.getbbox()); lg = lg.resize((200, int(lg.height * 200 / lg.width)), Image.LANCZOS)
card = Image.new("RGBA", (lg.width + 28, lg.height + 20), (255, 255, 255, 255))
card.alpha_composite(lg, (14, 10))
im.alpha_composite(card, (30, b.H - 30 - card.height))
im.convert("RGB").save(os.path.join(HERE, "S09_glasgow.jpg"), quality=92)
