"""R02 reel cover, 1080x1920: coaster frame from the reel (AdobeStock_1183133568), the hook
"Choose one park activity" in the reel's own type (Inter Display Black, white / amber / white),
the sheet title as a Playfair line, and the original logo (no card). Everything that matters sits inside
the middle 1080x1350, so the 4:5 profile-grid crop keeps it."""
import os, sys, subprocess
import numpy as np
import cv2
from PIL import Image, ImageDraw, ImageFilter

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)
import render_r02 as r

W, H = r.W, r.H
F, HEAVY, SERIF, MONO = r.F, r.HEAVY, r.SERIF, r.MONO
WHITE, AMBER = r.WHITE, r.AMBER


def frame(name, t):
    raw = subprocess.run(["ffmpeg", "-v", "error", "-ss", str(t), "-i", os.path.join(r.SRC, name), "-frames:v", "1",
                          "-f", "image2pipe", "-vcodec", "png", "-"], capture_output=True).stdout
    return cv2.imdecode(np.frombuffer(raw, np.uint8), cv2.IMREAD_COLOR)


def main():
    fr = frame("coaster_1183133568.mov", 0.4)
    h, w = fr.shape[:2]
    cw = int(h * W / H)
    x0 = int(w * 0.80) - cw // 2                     # the yellow loop
    fr = cv2.resize(fr[:, x0:x0 + cw], (W, H), interpolation=cv2.INTER_LANCZOS4)
    fr = r.grade(fr)
    yy = np.arange(H)[:, None]
    band = 1 - 0.42 * np.exp(-((yy - 1010) / 360.0) ** 2)                 # soft shade behind the type
    fr = (fr.astype(np.float32) * band[..., None]).clip(0, 255).astype(np.uint8)
    im = Image.fromarray(cv2.cvtColor(fr, cv2.COLOR_BGR2RGB)).convert("RGBA")

    im.alpha_composite(r.LOGO, ((W - r.LOGO.width) // 2, 330))
    txt = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(txt)
    fk = F(MONO, 34)
    k = "YAS ISLAND · ABU DHABI"
    d.text((W / 2, 690), k, font=fk, fill=WHITE, anchor="mm")
    kw = d.textlength(k, font=fk)
    d.rectangle((W / 2 - kw / 2 - 70, 686, W / 2 - kw / 2 - 26, 694), fill=r.RED)
    d.rectangle((W / 2 + kw / 2 + 26, 686, W / 2 + kw / 2 + 70, 694), fill=r.RED)
    y = 760
    for line, col in (("CHOOSE ONE", WHITE), ("PARK", AMBER), ("ACTIVITY", WHITE)):
        f = F(HEAVY, 140)
        d.text((W / 2, y), line, font=f, fill=col, anchor="mt")
        y += 158
    d.text((W / 2, y + 40), "Which Yas Island park would you pick?", font=F(SERIF, 54), fill=WHITE, anchor="mt")
    sh = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    sh.paste((0, 0, 0, 170), (0, 6), txt.getchannel("A"))
    im.alpha_composite(sh.filter(ImageFilter.GaussianBlur(14)))
    im.alpha_composite(txt)
    out = os.path.join(r.OUT, "R02_cover.jpg")
    im.convert("RGB").save(out, quality=93)
    im.convert("RGB").crop((0, 285, W, 285 + 1350)).resize((540, 675)).save(os.path.join(r.OUT, "R02_cover_grid_check.jpg"), quality=85)
    print("wrote", out)


if __name__ == "__main__":
    main()
