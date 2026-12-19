"""R03 · You wake up in another country — 23 s reel, 1080x1920 @30 fps (Sunset Weekly).
Client sheet (Reels tab):
  0–3  Amsterdam platform          "Bedtime in Amsterdam"   (hook: You wake up in another country)
  3–8  Cabin curtain closes        "Lights out"
  8–12 Black frame to morning coffee "Morning coffee"
  12–18 Prague street              "Hello, Prague"   (city name saved for the first Prague shot)
  18–23 Bed or seat poll           "Would you book a seat or a bed?"
  Audio: rail rhythm, brief silence, cup clink. Curtain wipe between stills (client reference idea).
Real footage/photos only (Adobe Stock free, isGenTech=false) — see credits.md. No dates shown
(sheet: confirm the overnight service for the dates shown). Logo without a white card."""
import os, sys, subprocess, wave
import numpy as np
import cv2
from PIL import Image, ImageDraw, ImageFont, ImageFilter

HERE = os.path.dirname(os.path.abspath(__file__))
SRC = os.path.join(HERE, "src")
BRAND = os.path.join(HERE, "..", "brand")
OUT = os.path.join(HERE, "out")
W, H, FPS, DUR, SR = 1080, 1920, 30, 23.0, 48000
HEAVY = "/usr/share/fonts/opentype/inter/InterDisplay-Black.otf"
SERIF = os.path.join(BRAND, "playfair-display-latin-600-italic.woff")
F = lambda p, s: ImageFont.truetype(p, s)
RED, AMBER, INK, WHITE = (233, 36, 0), (255, 168, 1), (23, 23, 23), (255, 255, 255)
MUSIC = "music_lofi_1536842602.wav"

# timeline (s)
T_CLOSE0, T_CLOSE1 = 6.3, 7.5        # cabin curtain closes
T_BLACK, T_COFFEE = 8.0, 9.1         # black frame, then fade up to coffee
T_CLINK = 9.75
T_WIPE0, T_MID, T_WIPE1 = 11.45, 12.0, 12.75   # curtain wipe coffee -> Prague
T_CUT2 = 15.1                        # second Prague shot
T_POLL = 18.0


def ease(t):
    t = min(max(t, 0.0), 1.0)
    return t * t * (3 - 2 * t)


def ease_out(t):
    t = min(max(t, 0.0), 1.0)
    return 1 - (1 - t) ** 3


# ---------------------------------------------------------------- footage
def video_frames(name, start, dur, h0=2000):
    path = os.path.join(SRC, name)
    p = subprocess.run(["ffprobe", "-v", "error", "-select_streams", "v:0", "-show_entries",
                        "stream=width,height", "-of", "csv=p=0", path], capture_output=True, text=True)
    sw, sh = map(int, p.stdout.strip().split(","))
    w0 = int(round(sw * h0 / sh / 2) * 2)
    cmd = ["ffmpeg", "-v", "error", "-ss", str(start), "-t", str(dur), "-i", path,
           "-vf", f"fps={FPS},scale={w0}:{h0}:flags=lanczos", "-f", "rawvideo", "-pix_fmt", "bgr24", "-"]
    raw = subprocess.run(cmd, capture_output=True).stdout
    n = len(raw) // (w0 * h0 * 3)
    return np.frombuffer(raw, np.uint8)[: n * w0 * h0 * 3].reshape(n, h0, w0, 3)


def window(img, cx, cy, zoom):
    ih, iw = img.shape[:2]
    ch = ih / zoom
    cw = ch * W / H
    if cw > iw:
        cw = iw; ch = cw * H / W
    x = min(max(cx * iw - cw / 2, 0), iw - cw)
    y = min(max(cy * ih - ch / 2, 0), ih - ch)
    M = np.float32([[W / cw, 0, -x * W / cw], [0, H / ch, -y * H / ch]])
    return cv2.warpAffine(img, M, (W, H), flags=cv2.INTER_LINEAR, borderMode=cv2.BORDER_REFLECT)


def band(img, scale):
    """16:9 cabin footage kept whole (both curtains visible) in a centre band over a blurred fill."""
    ih, iw = img.shape[:2]
    bw = int(W * scale); bh = int(ih * bw / iw)
    fg = cv2.resize(img, (bw, bh), interpolation=cv2.INTER_AREA)
    x0 = (bw - W) // 2
    fg = fg[:, x0:x0 + W]
    bg = cv2.GaussianBlur(window(img, 0.5, 0.5, 1.0), (0, 0), 28)
    bg = (bg * 0.55).astype(np.uint8)
    y0 = (H - bh) // 2 - 40
    out = bg.copy()
    out[y0:y0 + bh] = fg
    return out


def still(name):
    return cv2.imread(os.path.join(SRC, name))


def _luts():
    """Warm-Clean grade: gentle S-curve, warm balance, skin-safe."""
    v = np.arange(256, dtype=np.float32) / 255
    sc = v + 0.30 * (v * v * (3 - 2 * v) - v)
    b = np.clip(sc - 0.020 * v, 0, 1)
    g = np.clip(sc + 0.004, 0, 1)
    r = np.clip(sc + 0.028 * v * (1 - v) * 4 * 0.5, 0, 1)
    return np.stack([b, g, r], 1)[None].__mul__(255).astype(np.uint8)


LUT = _luts()
yy, xx = np.mgrid[0:H, 0:W]
VIG = (1 - 0.26 * (((xx - W / 2) / (W / 2)) ** 2 + ((yy - H / 2) / (H / 2)) ** 2) / 2)[..., None].astype(np.float32)
_low = np.clip((yy - 900) / 800, 0, 1) ** 1.3
_top = np.clip((560 - yy) / 560, 0, 1) ** 1.4
SCRIM = ((1 - 0.50 * _low) * (1 - 0.45 * _top))[..., None].astype(np.float32)


def grade(fr, sat=1.15):
    f = cv2.LUT(fr, LUT)
    hsv = cv2.cvtColor(f, cv2.COLOR_BGR2HSV).astype(np.float32)
    hsv[..., 1] = np.clip(hsv[..., 1] * sat, 0, 255)
    f = cv2.cvtColor(hsv.astype(np.uint8), cv2.COLOR_HSV2BGR).astype(np.float32)
    return np.clip(f * VIG * SCRIM, 0, 255).astype(np.uint8)


# ---------------------------------------------------------------- curtain (drawn fabric, no footage)
def _curtain_panel(width):
    """One curtain panel W/2+60 wide: warm taupe fabric with soft vertical folds and a hem shadow."""
    pw = W // 2 + 60
    x = np.arange(pw, dtype=np.float32)
    folds = 0.5 + 0.5 * np.sin(x / pw * 2 * np.pi * 5.5) * 0.55 + 0.45 * np.sin(x / pw * 2 * np.pi * 13 + 1.3) * 0.25
    base = np.array([62, 92, 128], np.float32)        # BGR warm taupe (matches the cabin footage curtains)
    col = base[None, :] * (0.62 + 0.55 * folds[:, None])
    panel = np.repeat(col[None, :, :], H, axis=0)
    yv = np.linspace(0, 1, H, dtype=np.float32)[:, None, None]
    panel *= (1.05 - 0.22 * yv)                         # darker towards the floor
    return np.clip(panel, 0, 255).astype(np.uint8)


PANEL = _curtain_panel(W)


def curtain(fr, closed):
    """closed 0..1: both panels slide in from the sides; a dark edge shadow sells the overlap."""
    if closed <= 0:
        return fr
    out = fr.copy()
    pw = PANEL.shape[1]
    reach = int((W // 2 + 30) * closed)                 # how far each panel has travelled
    if reach <= 0:
        return out
    left = PANEL[:, pw - reach:pw]
    right = PANEL[:, :reach][:, ::-1]
    out[:, :reach] = left
    out[:, W - reach:] = right
    for k in range(28):                                  # shadow cast onto the scene beside each panel
        g = 0.55 + 0.45 * k / 28
        for xi in (reach + k, W - reach - 1 - k):
            if reach <= xi < W - reach:
                out[:, xi] = (out[:, xi].astype(np.float32) * g).astype(np.uint8)
    return out


# ---------------------------------------------------------------- shots
def build():
    ams = still("centraalnight_439258248.jpg")
    cabin = video_frames("trainride_312088510.mov", 2.0, 6.0)
    coffee = video_frames("coffee_447863980.mov", 1.0, 4.0)
    arch = still("malastrana_289320115.jpg")
    walk = still("backpacker_644270874.jpg")

    def frame(t):
        if t < 3.0:                                                    # Amsterdam Centraal, slow push-in
            k = t / 3.0
            return grade(window(ams, 0.50, 0.55, 1.00 + 0.07 * ease(k)))
        if t < T_BLACK:                                                # cabin; lights dim, curtain closes
            i = min(int((t - 3.0) * FPS), len(cabin) - 1)
            fr = grade(band(cabin[i], 1.18 + 0.06 * (t - 3.0) / 5))
            dim = 1 - 0.35 * ease((t - 4.6) / 1.4)                     # "lights out"
            fr = (fr * dim).astype(np.uint8)
            return curtain(fr, ease_out((t - T_CLOSE0) / (T_CLOSE1 - T_CLOSE0)) if t >= T_CLOSE0 else 0)
        if t < T_COFFEE:                                               # black frame (brief silence)
            return np.zeros((H, W, 3), np.uint8)
        if t < T_MID:                                                  # morning coffee, fades up; curtain wipe out
            i = min(int((t - T_COFFEE) * FPS), len(coffee) - 1)
            fr = grade(window(coffee[i], 0.64, 0.55, 1.05 + 0.04 * (t - T_COFFEE) / 3), sat=1.05)
            fr = np.clip(fr.astype(np.float32) * np.array([0.90, 0.99, 1.10]) + np.array([0, 4, 14]), 0, 255).astype(np.uint8)
            fade = ease((t - T_COFFEE) / 0.7)
            fr = (fr * fade).astype(np.uint8)
            return curtain(fr, ease((t - T_WIPE0) / (T_MID - T_WIPE0)) if t >= T_WIPE0 else 0)
        if t < T_CUT2:                                                 # Prague arch, curtain opens on the city
            k = (t - T_MID) / (T_CUT2 - T_MID)
            fr = grade(window(arch, 0.30, 0.52, 1.06 + 0.10 * ease(k)), sat=1.12)
            op = ease_out((t - T_MID) / (T_WIPE1 - T_MID))
            return curtain(fr, 1 - op)
        if t < T_POLL:                                                 # Prague cobbled street
            k = (t - T_CUT2) / (T_POLL - T_CUT2)
            return grade(window(walk, 0.56, 0.50, 1.10 - 0.08 * ease(k)), sat=1.12)
        k = (t - T_POLL) / (DUR - T_POLL)                              # poll over a soft Prague backdrop
        fr = grade(window(walk, 0.56, 0.50, 1.02 + 0.04 * k), sat=1.12)
        return (cv2.GaussianBlur(fr, (0, 0), 7) * 0.72).astype(np.uint8)
    return frame


# ---------------------------------------------------------------- type
def _shadowed(layer, blur=12, alpha=0.55, off=(0, 6)):
    sh = Image.new("RGBA", layer.size, (0, 0, 0, 0))
    sh.putalpha(layer.getchannel("A").point(lambda v: int(v * alpha)))
    sh = sh.filter(ImageFilter.GaussianBlur(blur))
    out = Image.new("RGBA", layer.size, (0, 0, 0, 0))
    out.alpha_composite(sh, off)
    out.alpha_composite(layer)
    return out


def text_block(lines, font, fill=WHITE):
    d = ImageDraw.Draw(Image.new("RGBA", (1, 1)))
    lh = int(font.size * 1.08)
    wmax = max(d.textlength(l, font=font) for l in lines)
    im = Image.new("RGBA", (int(wmax) + 80, lh * len(lines) + 80), (0, 0, 0, 0))
    dd = ImageDraw.Draw(im)
    for i, l in enumerate(lines):
        dd.text((im.width // 2, 40 + i * lh), l, font=font, fill=fill, anchor="ma")
    return _shadowed(im)


def red_box(text, size=64):
    f = F(HEAVY, size)
    d = ImageDraw.Draw(Image.new("RGBA", (1, 1)))
    tw = int(d.textlength(text, font=f))
    im = Image.new("RGBA", (tw + 64, size + 44), (0, 0, 0, 0))
    dd = ImageDraw.Draw(im)
    dd.rectangle((0, 0, im.width - 1, im.height - 1), fill=RED + (255,))
    dd.text((im.width // 2, im.height // 2 + 2), text, font=f, fill=WHITE, anchor="mm")
    pad = Image.new("RGBA", (im.width + 60, im.height + 60), (0, 0, 0, 0))
    pad.alpha_composite(im, (30, 30))
    return _shadowed(pad, blur=14, alpha=0.45)


def make_logo(width=330):
    lg = Image.open(os.path.join(BRAND, "logo.png")).convert("RGBA")
    lg = lg.crop(lg.getbbox())
    lg = lg.resize((width, int(lg.height * width / lg.width)), Image.LANCZOS)
    pad = 30
    out = Image.new("RGBA", (lg.width + 2 * pad, lg.height + 2 * pad), (0, 0, 0, 0))
    sh = Image.new("RGBA", out.size, (0, 0, 0, 0))
    sh.paste((0, 0, 0, 170), (pad, pad + 3), lg.getchannel("A"))
    out.alpha_composite(sh.filter(ImageFilter.GaussianBlur(9)))
    out.alpha_composite(lg, (pad, pad))
    return out


LOGO = make_logo()
HOOK = text_block(["You wake up", "in another country"], F(HEAVY, 104))
TXT = {
    "bed": red_box("Bedtime in Amsterdam"),
    "lights": red_box("Lights out"),
    "coffee": red_box("Morning coffee"),
}
HELLO = text_block(["Hello,"], F(SERIF, 120))
PRAGUE = text_block(["PRAGUE"], F(HEAVY, 210), fill=AMBER)


def poll_card():
    cw = 860
    card = Image.new("RGBA", (cw, 560), (0, 0, 0, 0))
    d = ImageDraw.Draw(card)
    d.rounded_rectangle((0, 0, cw - 1, 559), 44, fill=(255, 255, 255, 250))
    fq = F(HEAVY, 62)
    d.text((cw // 2, 64), "Would you book", font=fq, fill=INK, anchor="ma")
    d.text((cw // 2, 138), "a seat or a bed?", font=fq, fill=INK, anchor="ma")
    for i, (lab, col) in enumerate((("A SEAT", RED), ("A BED", AMBER))):
        y = 262 + i * 132
        d.rounded_rectangle((50, y, cw - 50, y + 104), 52, fill=(244, 240, 238), outline=col, width=5)
        d.ellipse((84, y + 30, 128, y + 74), outline=col, width=5)
        d.text((158, y + 52), lab, font=F(HEAVY, 46), fill=INK, anchor="lm")
    return _shadowed(card, blur=22, alpha=0.5, off=(0, 12))


POLL = poll_card()


def pop(t, t0, dur=0.15):
    """Caption pop 115% -> 100% in 150 ms with a quick fade in."""
    k = ease_out((t - t0) / dur)
    return 1.15 - 0.15 * k, min(1, (t - t0) / 0.08)


def place(ov, img, cx, cy, scale=1.0, alpha=1.0):
    if scale != 1.0:
        img = img.resize((max(1, int(img.width * scale)), max(1, int(img.height * scale))), Image.LANCZOS)
    if alpha < 1:
        a = img.getchannel("A").point(lambda v: int(v * alpha))
        img = img.copy(); img.putalpha(a)
    ov.alpha_composite(img, (int(cx - img.width / 2), int(cy - img.height / 2)))


def overlay(t):
    ov = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    if t < 3.0 or t >= T_POLL:
        place(ov, LOGO, W // 2, 300 if t < 3.0 else 330)
    if t < 3.0:                                                         # hook + first screen text
        s, a = pop(t, 0.05)
        place(ov, HOOK, W // 2 - 20, 560, s, a)
        if t >= 1.1:
            s, a = pop(t, 1.1)
            place(ov, TXT["bed"], W // 2 - 20, 1300, s, a)
    elif t < T_BLACK:
        if 3.25 <= t < T_CLOSE0 + 0.4:
            s, a = pop(t, 3.25)
            fade = 1 - ease((t - T_CLOSE0) / 0.4)
            place(ov, TXT["lights"], W // 2 - 20, 1420, s, a * fade)
    elif T_COFFEE + 0.35 <= t < T_WIPE0 + 0.2:
        s, a = pop(t, T_COFFEE + 0.35)
        place(ov, TXT["coffee"], W // 2 - 20, 1300, s, a * (1 - ease((t - T_WIPE0) / 0.2)))
    elif T_MID + 0.35 <= t < T_POLL:                                     # city name only now (sheet)
        s, a = pop(t, T_MID + 0.35)
        place(ov, HELLO, W // 2 - 20, 1120, s, a)
        s2, a2 = pop(t, T_MID + 0.55)
        place(ov, PRAGUE, W // 2 - 20, 1290, s2, a2)
    if t >= T_POLL + 0.15:
        k = ease_out((t - T_POLL - 0.15) / 0.35)
        place(ov, POLL, W // 2 - 20, 1000 + int(60 * (1 - k)), 1.0, min(1, k * 1.4))
    return ov


# ---------------------------------------------------------------- audio
def audio(dur):
    n = int(dur * SR)
    t = np.arange(n) / SR
    rng = np.random.default_rng(11)

    def lowpass(x, a):
        y = np.empty_like(x); acc = 0.0
        for i, v in enumerate(x):
            acc += a * (v - acc); y[i] = acc
        return y

    raw = subprocess.run(["ffmpeg", "-v", "error", "-t", str(dur), "-i", os.path.join(SRC, MUSIC),
                          "-ac", "2", "-ar", str(SR), "-f", "f32le", "-"], capture_output=True).stdout
    mus = np.frombuffer(raw, np.float32).reshape(-1, 2)[:n].copy()
    mus = np.pad(mus, ((0, n - len(mus)), (0, 0)))
    mus /= max(np.abs(mus).max(), 1e-6)
    env = np.where(t < T_BLACK, 0.30, 0.0)                              # music low under the rail
    env = env * np.clip((T_BLACK - t) / 0.9, 0, 1)                      # ...and out into the silence
    env = env + 0.58 * np.clip((t - (T_CLINK + 0.25)) / 1.2, 0, 1)      # back in after the cup clink
    env *= np.minimum(t / 0.2, 1) * np.clip((dur - t) / 2.0, 0, 1) ** 1.4
    mus *= env[:, None]

    sfx = np.zeros(n, np.float32)

    def add(sig, at, g=1.0):
        i = int(at * SR); j = min(n, i + len(sig))
        if 0 <= i < n:
            sfx[i:j] += sig[: j - i] * g

    # rail rhythm: low rumble + paired wheel clacks every 0.92 s, fading as the curtain closes
    nz = rng.standard_normal(int(T_BLACK * SR)).astype(np.float32)
    rumble = lowpass(nz, 0.004) * 9.0
    rail_env = np.clip((T_BLACK - 0.2 - t[: len(rumble)]) / 1.4, 0, 1) * np.minimum(t[: len(rumble)] / 0.3, 1)
    sfx[: len(rumble)] += rumble * 0.28 * rail_env
    tc = np.arange(int(0.09 * SR)) / SR
    cl = rng.standard_normal(len(tc)).astype(np.float32)
    clack = ((cl - lowpass(cl, 0.25)) * 0.6 + np.sin(2 * np.pi * 95 * tc) * 0.9) * np.exp(-tc * 55)
    k = 0.15
    while k < T_BLACK - 0.4:
        g = 0.55 * float(np.clip((T_BLACK - 0.2 - k) / 1.4, 0, 1))
        add(clack, k, g); add(clack, k + 0.13, g * 0.8)
        k += 0.92
    # soft fabric swish on each curtain move
    tw = np.arange(int(0.7 * SR)) / SR
    nz = rng.standard_normal(len(tw)).astype(np.float32)
    swish = lowpass(nz, 0.06) * 2.2 * np.sin(np.pi * np.clip(tw / 0.7, 0, 1)) ** 2
    add(swish, T_CLOSE0 - 0.05, 0.35); add(swish, T_WIPE0 - 0.05, 0.30); add(swish, T_MID, 0.30)
    # cup clink: inharmonic partials, sharp attack
    tk = np.arange(int(0.9 * SR)) / SR
    clink = sum(a * np.sin(2 * np.pi * f * tk) * np.exp(-tk * d) for f, a, d in
                ((2140, 0.6, 7), (3420, 0.45, 10), (5230, 0.3, 14), (7390, 0.15, 18))).astype(np.float32)
    clink *= np.minimum(tk / 0.002, 1)
    add(clink, T_CLINK, 0.42)
    return np.clip(mus + sfx[:, None], -1, 1)


# ---------------------------------------------------------------- render
def main():
    preview = len(sys.argv) > 1 and sys.argv[1] == "preview"
    dur = 5.0 if preview else DUR
    os.makedirs(OUT, exist_ok=True)
    wav = os.path.join(OUT, "r03_audio.wav")
    a = audio(dur)
    with wave.open(wav, "wb") as wf:
        wf.setnchannels(2); wf.setsampwidth(2); wf.setframerate(SR)
        wf.writeframes((a * 32767).astype(np.int16).tobytes())
    out = os.path.join(OUT, "R03_preview5s.mp4" if preview else "R03_night_train_prague.mp4")
    enc = subprocess.Popen(["ffmpeg", "-v", "error", "-y", "-f", "rawvideo", "-pix_fmt", "bgr24", "-s", f"{W}x{H}",
                            "-r", str(FPS), "-i", "-", "-c:v", "libx264", "-preset", "medium", "-crf", "18",
                            "-pix_fmt", "yuv420p", "-an", out + ".v.mp4"], stdin=subprocess.PIPE)
    frame = build()
    for i in range(int(dur * FPS)):
        t = i / FPS
        fr = frame(t)
        o = np.array(overlay(t)).astype(np.float32)
        al = o[..., 3:4] / 255
        fr = (fr * (1 - al) + o[..., :3][..., ::-1] * al).astype(np.uint8)
        enc.stdin.write(fr.tobytes())
    enc.stdin.close(); enc.wait()
    chain = "highpass=f=30,acompressor=threshold=-20dB:ratio=3:attack=5:release=120:makeup=1"
    r = subprocess.run(["ffmpeg", "-hide_banner", "-i", wav, "-af", chain + ",ebur128", "-f", "null", "-"],
                       capture_output=True, text=True).stderr
    i_lufs = float([l for l in r.splitlines() if l.strip().startswith("I:")][-1].split()[1])
    subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", out + ".v.mp4", "-i", wav, "-map", "0:v", "-map", "1:a",
                    "-c:v", "copy", "-af",
                    f"{chain},volume={-14 - i_lufs + 0.3:.2f}dB,alimiter=limit=0.84:attack=2:release=60:level=false",
                    "-c:a", "aac", "-b:a", "192k", "-ar", "48000", "-movflags", "+faststart", "-shortest", out],
                   check=True)
    os.remove(out + ".v.mp4")
    print("wrote", out, "measured", i_lufs)


if __name__ == "__main__":
    main()
