"""R04 · 7 days in Japan, one suitcase: 24 s reel, 1080x1920 @30 fps (Sunset Weekly).
Client sheet (Reels tab):
  0-3   Open case                       "7 days in Japan"        (hook in the first 3 s)
  3-8   Trainers -> Tokyo crossing      "Tokyo on foot"
  8-13  Light layer -> Kyoto lane       "Layers for Kyoto"
  13-18 Casual shirt -> Osaka food stall "Osaka after dark"
  18-24 Empty corner + question         "Leave room for souvenirs" / "What would you leave at home?"
  Audio: zip sound, three soft beats, market ambience. Three packing tips; one overhead packing
  session (one suitcase, one bedsheet, same light) intercut with three licensed city photos;
  each garment's colour matches its city (white shoes -> white zebra stripes, denim -> Kyoto's
  blue-grey tiles, red-brown belt/plaid -> red noren and lanterns).
Real footage/photos only (Adobe Stock free, isGenTech=false), see credits.md. Logo without a card.
Every cut sits on the music grid (75 BPM, beat 0.8 s)."""
import os, sys, subprocess, wave
import numpy as np
import cv2
from PIL import Image, ImageDraw, ImageFont, ImageFilter

HERE = os.path.dirname(os.path.abspath(__file__))
SRC = os.path.join(HERE, "src")
BRAND = os.path.join(HERE, "..", "brand")
OUT = os.path.join(HERE, "out")
W, H, FPS, DUR, SR = 1080, 1920, 30, 24.0, 48000
HEAVY = "/usr/share/fonts/opentype/inter/InterDisplay-Black.otf"
INTER = "/usr/share/fonts/opentype/inter/Inter-Medium.otf"
SERIF = os.path.join(BRAND, "playfair-display-latin-600-italic.woff")
F = lambda p, s: ImageFont.truetype(p, s)
RED, AMBER, INK, WHITE = (233, 36, 0), (255, 168, 1), (23, 23, 23), (255, 255, 255)
SAFE_L = 80                                   # text clear of IG UI: top 230, bottom 440, right 150
MUSIC = "music_lofistudy_526743709.wav"
BEAT = 0.8
B = lambda k: k * BEAT

# timeline (beats)
T_CASE, T_SHOES, T_TOKYO, T_DENIM, T_KYOTO = B(1), B(4), B(7), B(10), B(13)
T_SHIRT, T_TAKO, T_STALL, T_ROOM, T_ASK = B(16), B(18), B(20), B(23), B(27)
CUTS = [T_TOKYO, T_KYOTO, T_TAKO]             # garment -> city zoom-through transitions
SOFT = [T_TOKYO, T_KYOTO, T_TAKO]             # "three soft beats" land on the city reveals


def ease(t):
    t = min(max(t, 0.0), 1.0)
    return t * t * (3 - 2 * t)


def ease_out(t):
    t = min(max(t, 0.0), 1.0)
    return 1 - (1 - t) ** 3


# ---------------------------------------------------------------- footage
class Clip:
    """Streams one clip segment at 30 fps from ffmpeg (no whole-clip buffer, keeps memory low).
    clip[i] returns frame i; frames must be asked for in order (repeats are cached)."""
    def __init__(self, name, start, dur, reverse=False):
        path = os.path.join(SRC, name)
        p = subprocess.run(["ffprobe", "-v", "error", "-select_streams", "v:0", "-show_entries",
                            "stream=width,height", "-of", "csv=p=0", path], capture_output=True, text=True)
        self.w, self.h = map(int, p.stdout.strip().split(","))
        self.n = int(dur * FPS)
        self.args = ["ffmpeg", "-v", "error", "-ss", str(start), "-t", str(dur), "-i", path,
                     "-vf", f"fps={FPS}", "-f", "rawvideo", "-pix_fmt", "bgr24", "-"]
        self.reverse, self.proc, self.idx, self.cur, self.buf = reverse, None, -1, None, None

    def _read(self):
        b = self.proc.stdout.read(self.w * self.h * 3)
        return None if len(b) < self.w * self.h * 3 else np.frombuffer(b, np.uint8).reshape(self.h, self.w, 3)

    def __len__(self):
        return self.n

    def __getitem__(self, i):
        if self.reverse:                                   # short segment: buffer it once, play backwards
            if self.buf is None:
                self.proc = subprocess.Popen(self.args, stdout=subprocess.PIPE)
                fr = []
                while (f := self._read()) is not None:
                    fr.append(f)
                self.buf = fr[::-1]
            return self.buf[min(i, len(self.buf) - 1)]
        if self.proc is None:
            self.proc = subprocess.Popen(self.args, stdout=subprocess.PIPE)
        while self.idx < i:
            f = self._read()
            if f is None:
                break
            self.cur, self.idx = f, self.idx + 1
        return self.cur


def _window(img, cx, cy, zoom, rot):
    ih, iw = img.shape[:2]
    ch = ih / zoom
    cw = ch * W / H
    if cw > iw:
        cw = iw; ch = cw * H / W
    x = min(max(cx * iw - cw / 2, 0), iw - cw)
    y = min(max(cy * ih - ch / 2, 0), ih - ch)
    M = np.float32([[W / cw, 0, -x * W / cw], [0, H / ch, -y * H / ch], [0, 0, 1]])
    if rot:
        M = np.vstack([cv2.getRotationMatrix2D((W / 2, H / 2), rot, 1.0), [0, 0, 1]]).astype(np.float32) @ M
    return cv2.warpAffine(img, M[:2], (W, H), flags=cv2.INTER_LINEAR, borderMode=cv2.BORDER_REFLECT)


def window(img, cx, cy, zoom, rot=0.0, blur=0.0):
    """9:16 window (centre cx,cy in 0..1, zoom >= 1), optional tilt and radial zoom blur."""
    if blur > 0.004:
        acc = np.zeros((H, W, 3), np.float32)
        for i in range(5):
            acc += _window(img, cx, cy, zoom * (1 + blur * i / 4), rot)
        return (acc / 5).astype(np.uint8)
    return _window(img, cx, cy, zoom, rot)


def still(name):
    return cv2.imread(os.path.join(SRC, name))


def _luts():
    """Warm-bright travel grade: gentle S-curve, lifted mids, warm highlights."""
    v = np.arange(256, dtype=np.float32) / 255
    sc = v + 0.30 * (v * v * (3 - 2 * v) - v)
    sc = sc ** 0.94
    b = np.clip(sc - 0.022 * v * v, 0, 1)
    g = np.clip(sc + 0.004, 0, 1)
    r = np.clip(sc + 0.030 * v * (1 - v) * 2, 0, 1)
    return np.stack([b, g, r], 1)[None].__mul__(255).astype(np.uint8)


LUT = _luts()
yy, xx = np.mgrid[0:H, 0:W]
VIG = (1 - 0.24 * (((xx - W / 2) / (W / 2)) ** 2 + ((yy - H / 2) / (H / 2)) ** 2) / 2)[..., None].astype(np.float32)
_low = np.clip((yy - 980) / 700, 0, 1) ** 1.3                # soft neutral scrim under the tip text
_top = np.clip((620 - yy) / 620, 0, 1) ** 1.5
SCRIM = ((1 - 0.50 * _low) * (1 - 0.40 * _top))[..., None].astype(np.float32)


def grade(fr, sat=1.12):
    f = cv2.LUT(fr, LUT)
    hsv = cv2.cvtColor(f, cv2.COLOR_BGR2HSV).astype(np.float32)
    s_ = hsv[..., 1] / 255
    hsv[..., 1] = np.clip(255 * s_ * (sat + 0.25 * (1 - s_)), 0, 255)
    f = cv2.cvtColor(hsv.astype(np.uint8), cv2.COLOR_HSV2BGR).astype(np.float32)
    return np.clip(f * VIG * SCRIM, 0, 255).astype(np.uint8)


# ---------------------------------------------------------------- shots
def build():
    """(t0, t1, fn(local t) -> (img, cx, cy, zoom, rot))."""
    zp = Clip("zipping_356189121.mov", 1.0, 1.8, reverse=True)              # zip runs backwards = opening
    case = Clip("packed_1782523208.mov", 0.0, 2.5)                          # one overhead packing session
    case2 = Clip("packed_1782523208.mov", 2.4, 2.5)
    shoes = Clip("shoes_1782526958.mov", 0.0, 2.5)
    shirt = Clip("shirt_1782529466.mov", 0.0, 1.7)
    close = Clip("closing_395576410.mov", 4.6, 3.3)
    close2 = Clip("closing_395576410.mov", 7.8, 2.5)
    tokyo, kyoto = still("shibuya_294980533.jpg"), still("kyoto_258253933.jpg")
    tako, stall = still("osaka_takoyaki_289428765.jpg"), still("nightstall_745511350.jpg")
    fr = lambda clip, t, speed=1.0: clip[min(int(t * speed * FPS), len(clip) - 1)]

    return [
        (0.0, T_CASE, lambda t: (fr(zp, t, 2.2), 0.42, 0.5, 1.15 - 0.05 * ease(t / 0.8), 0.0)),
        (T_CASE, T_SHOES, lambda t: (fr(case, t), 0.5, 0.48, 1.00 + 0.06 * ease(t / 2.4), 0.0)),
        # push into the white shoes; the zoom-through lands on Shibuya's white stripes
        (T_SHOES, T_TOKYO, lambda t: (fr(shoes, t), 0.30, 0.66, 1.06 + 0.70 * ease(t / 2.4) ** 1.6, 0.0)),
        (T_TOKYO, T_DENIM, lambda t: (tokyo, 0.50, 0.62, 1.02 + 0.08 * ease(t / 2.4), 0.0)),
        # denim jacket (the light layer) -> Kyoto's blue-grey roofs
        (T_DENIM, T_KYOTO, lambda t: (fr(case2, t), 0.60, 0.46, 1.06 + 0.70 * ease(t / 2.4) ** 1.6, 0.0)),
        (T_KYOTO, T_SHIRT, lambda t: (kyoto, 0.47, 0.55, 1.10 - 0.08 * ease(t / 2.4), 0.0)),
        # plaid shirt + red-brown belt -> Osaka takoyaki, then the red noren after dark
        (T_SHIRT, T_TAKO, lambda t: (fr(shirt, t), 0.42, 0.55, 1.06 + 0.60 * ease(t / 1.6) ** 1.6, 0.0)),
        (T_TAKO, T_STALL, lambda t: (tako, 0.62, 0.62, 1.02 + 0.07 * ease(t / 1.6), 0.0)),
        (T_STALL, T_ROOM, lambda t: (stall, 0.47, 0.45, 1.12 - 0.07 * ease(t / 2.4), 0.0)),
        # the empty corner: the last space in the case, kept for souvenirs, then the lid closes
        (T_ROOM, T_ASK, lambda t: (fr(close, t), 0.66, 0.52, 1.0, 0.0)),
        (T_ASK, DUR + 0.1, lambda t: (fr(close2, t), 0.60, 0.52, 1.02 + 0.03 * ease(t / 2.4), 0.0)),
    ]


def camera_fx(t):
    """Zoom-through on the garment->city cuts (rush in with blur, land from 1.3x), small beat pulse."""
    zm, blur = 1.0, 0.0
    for c in CUTS:
        dt = t - c
        if -0.16 < dt < 0:
            k = 1 + dt / 0.16
            zm *= 1 + 0.30 * k * k; blur = max(blur, 0.10 * k)
        elif 0 <= dt < 0.32:
            k = 1 - dt / 0.32
            zm *= 1 + 0.28 * k ** 3; blur = max(blur, 0.08 * k ** 2)
    for c in (T_STALL,):                                   # punch-in jump into the night stall
        dt = t - c
        if 0 <= dt < 0.14:
            zm *= 1 + 0.10 * (1 - ease(dt / 0.14))
    return zm, blur


# ---------------------------------------------------------------- type
def _shadowed(layer, blur=12, alpha=0.55, off=(0, 6)):
    sh = Image.new("RGBA", layer.size, (0, 0, 0, 0))
    sh.putalpha(layer.getchannel("A").point(lambda v: int(v * alpha)))
    sh = sh.filter(ImageFilter.GaussianBlur(blur))
    out = Image.new("RGBA", layer.size, (0, 0, 0, 0))
    out.alpha_composite(sh, off)
    out.alpha_composite(layer)
    return out


def text_img(text, font, fill=WHITE):
    d = ImageDraw.Draw(Image.new("RGBA", (1, 1)))
    x0, y0, x1, y1 = d.textbbox((0, 0), text, font=font)
    im = Image.new("RGBA", (x1 - x0 + 80, y1 - y0 + 80), (0, 0, 0, 0))
    ImageDraw.Draw(im).text((40 - x0, 40 - y0), text, font=font, fill=fill)
    return _shadowed(im)


def red_box(text, size=74):
    f = F(HEAVY, size)
    d = ImageDraw.Draw(Image.new("RGBA", (1, 1)))
    x0, y0, x1, y1 = d.textbbox((0, 0), text, font=f)
    im = Image.new("RGBA", (x1 - x0 + 64, y1 - y0 + 52), RED + (255,))
    ImageDraw.Draw(im).text((32 - x0, 26 - y0), text, font=f, fill=WHITE)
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
HOOK = [text_img("7 DAYS", F(HEAVY, 200)), text_img("IN JAPAN", F(HEAVY, 150)),
        text_img("one suitcase", F(SERIF, 110), AMBER)]
TIPS = [("01", "Tokyo on foot", T_SHOES, T_DENIM),
        ("02", "Layers for Kyoto", T_DENIM, T_SHIRT),
        ("03", "Osaka after dark", T_SHIRT, T_ROOM)]
TIP_IMG = {n: (text_img(n, F(HEAVY, 150), AMBER), red_box(s)) for n, s, _, _ in TIPS}
ROOM = red_box("Leave room for souvenirs", 66)


def ask_card():
    cw, chh = 880, 430
    card = Image.new("RGBA", (cw, chh), (0, 0, 0, 0))
    d = ImageDraw.Draw(card)
    d.rounded_rectangle((0, 0, cw - 1, chh - 1), 44, fill=(255, 255, 255, 250))
    d.rectangle((70, 70, 160, 80), fill=RED)
    fq = F(HEAVY, 76)
    d.text((70, 112), "What would you", font=fq, fill=INK)
    d.text((70, 200), "leave at home?", font=fq, fill=INK)
    d.text((70, 318), "Tell us in the comments", font=F(INTER, 40), fill=(110, 110, 110))
    return _shadowed(card, blur=22, alpha=0.5, off=(0, 12))


ASK = ask_card()


def pop(t, t0, dur=0.15):
    k = ease_out((t - t0) / dur)
    return 1.15 - 0.15 * k, min(1.0, max(0.0, (t - t0) / 0.08))


def place(ov, img, x, cy, scale=1.0, alpha=1.0, anchor="l"):
    if alpha <= 0:
        return
    if scale != 1.0:
        img = img.resize((max(1, int(img.width * scale)), max(1, int(img.height * scale))), Image.LANCZOS)
    if alpha < 1:
        img = img.copy(); img.putalpha(img.getchannel("A").point(lambda v: int(v * alpha)))
    left = x - 40 if anchor == "l" else x - img.width / 2
    ov.alpha_composite(img, (int(left), int(cy - img.height / 2)))


def overlay(t):
    ov = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    if t < T_SHOES:                                            # hook, one line per half beat
        place(ov, LOGO, W // 2, 330, anchor="c")
        for img, t0, y in zip(HOOK, (0.05, 0.45, 0.85), (1060, 1225, 1355)):
            if t >= t0:
                s, a = pop(t, t0)
                place(ov, img, SAFE_L, y, s, a)
    for n, label, t0, t1 in TIPS:                              # number lands first, label on the next beat
        if t0 <= t < t1:
            num, box = TIP_IMG[n]
            fade = 1 - ease((t - (t1 - 0.12)) / 0.12)
            s, a = pop(t, t0 + 0.02)
            place(ov, num, SAFE_L, 1150, s, a * fade)
            if t >= t0 + BEAT / 2:
                s, a = pop(t, t0 + BEAT / 2)
                place(ov, box, SAFE_L - 30, 1310, s, a * fade)
    if T_ROOM <= t < T_ASK:
        fade = 1 - ease((t - (T_ASK - 0.15)) / 0.15)
        s, a = pop(t, T_ROOM + 0.05)
        place(ov, ROOM, SAFE_L - 30, 1310, s, a * fade)
    if t >= T_ASK:
        k = ease_out((t - T_ASK - 0.1) / 0.35)
        place(ov, LOGO, W // 2, 520, 1.0, min(1, k * 1.4), anchor="c")
        place(ov, ASK, W // 2 - 20, 980 + int(60 * (1 - k)), 1.0, min(1, k * 1.4), anchor="c")
    return ov


# ---------------------------------------------------------------- audio
def load(name, dur, start=0.0):
    n = int(dur * SR)
    raw = subprocess.run(["ffmpeg", "-v", "error", "-ss", str(start), "-t", str(dur), "-i", os.path.join(SRC, name),
                          "-ac", "2", "-ar", str(SR), "-f", "f32le", "-"], capture_output=True).stdout
    a = np.frombuffer(raw, np.float32).reshape(-1, 2)[:n].copy()
    return np.pad(a, ((0, n - len(a)), (0, 0)))


def audio(dur):
    n = int(dur * SR)
    t = np.arange(n) / SR
    mus = load(MUSIC, dur)
    mus /= max(np.abs(mus).max(), 1e-6)
    env = np.minimum(t / 0.25, 1) * np.clip((dur - t) / 2.2, 0, 1) ** 1.4
    env *= 1 - 0.35 * np.clip(1 - np.abs(t - 0.35) / 0.6, 0, 1)                # make room for the zip
    mus *= (0.55 * env)[:, None]

    sfx = np.zeros((n, 2), np.float32)

    def add(sig, at, g=1.0):
        i = int(at * SR); j = min(n, i + len(sig))
        if 0 <= i < n:
            sfx[i:j] += sig[: j - i] * g

    zp = load("zip_2261413115.wav", 1.2, 0.7)                                   # real zip (licensed)
    add(zp / max(np.abs(zp).max(), 1e-6), 0.0, 0.55)
    # "three soft beats": a soft felt kick under each city reveal
    tk = np.arange(int(0.7 * SR)) / SR
    f = 52 + 60 * np.exp(-tk * 26)
    kick = (np.sin(2 * np.pi * np.cumsum(f) / SR) * np.exp(-tk * 7) * np.minimum(tk / 0.004, 1)).astype(np.float32)
    for s in SOFT:
        add(np.stack([kick, kick], 1), s - 0.005, 0.42)
    # whoosh into each zoom-through
    rng = np.random.default_rng(4)
    tw = np.arange(int(0.40 * SR)) / SR
    nz = rng.standard_normal(len(tw)).astype(np.float32)
    k_ = np.exp(-2 * np.pi * 900 / SR)
    lp = np.empty_like(nz); acc = 0.0
    for i, v in enumerate(nz):
        acc = (1 - k_) * v + k_ * acc; lp[i] = acc
    wh = (lp * 3.0 * np.sin(np.pi * np.clip(tw / 0.40, 0, 1)) ** 2).astype(np.float32)
    for c in CUTS:
        add(np.stack([wh, wh], 1), c - 0.30, 0.22)
    # market ambience under the Osaka section, low and soft-filtered so it reads as a crowd murmur
    amb = load("foodstall_2261411084.wav", T_ROOM - T_TAKO + 0.6, 12.0)
    amb = amb / max(np.abs(amb).max(), 1e-6)
    ta = np.arange(len(amb)) / SR
    amb *= (np.minimum(ta / 0.35, 1) * np.clip((len(amb) / SR - ta) / 0.5, 0, 1))[:, None]
    add(amb, T_TAKO - 0.1, 0.16)
    return np.clip(mus + sfx, -1, 1)


# ---------------------------------------------------------------- render
def main():
    preview = len(sys.argv) > 1 and sys.argv[1] == "preview"
    dur = 6.0 if preview else DUR
    os.makedirs(OUT, exist_ok=True)
    wav = os.path.join(OUT, "r04_audio.wav")
    a = audio(dur)
    with wave.open(wav, "wb") as wf:
        wf.setnchannels(2); wf.setsampwidth(2); wf.setframerate(SR)
        wf.writeframes((a * 32767).astype(np.int16).tobytes())
    out = os.path.join(OUT, "R04_preview.mp4" if preview else "R04_japan_one_suitcase.mp4")
    enc = subprocess.Popen(["ffmpeg", "-v", "error", "-y", "-f", "rawvideo", "-pix_fmt", "bgr24", "-s", f"{W}x{H}",
                            "-r", str(FPS), "-i", "-", "-c:v", "libx264", "-preset", "medium", "-crf", "18",
                            "-pix_fmt", "yuv420p", "-an", out + ".v.mp4"], stdin=subprocess.PIPE)
    shots = build()
    for i in range(int(dur * FPS)):
        t = i / FPS
        t0, t1, fn = next(s for s in shots if s[0] <= t < s[1])
        img, cx, cy, z, rot = fn(t - t0)
        zm, blur = camera_fx(t)
        fr = grade(window(img, cx, cy, z * zm, rot, blur))
        if t >= T_ASK:                                                         # soft backdrop under the card
            k = ease((t - T_ASK) / 0.4)
            fr = (cv2.GaussianBlur(fr, (0, 0), 1 + 7 * k) * (1 - 0.25 * k)).astype(np.uint8)
        o = np.array(overlay(t)).astype(np.float32)
        al = o[..., 3:4] / 255
        fr = (fr * (1 - al) + o[..., :3][..., ::-1] * al).astype(np.uint8)
        enc.stdin.write(fr.tobytes())
    enc.stdin.close(); enc.wait()
    # loudness: pre-compress, normalise to -14 LUFS, limit to about -1.5 dBFS true peak
    chain = "highpass=f=30,acompressor=threshold=-20dB:ratio=3:attack=5:release=120:makeup=1"
    r = subprocess.run(["ffmpeg", "-hide_banner", "-i", wav, "-af", chain + ",ebur128", "-f", "null", "-"],
                       capture_output=True, text=True).stderr
    i_lufs = float([l for l in r.splitlines() if l.strip().startswith("I:")][-1].split()[1])
    subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", out + ".v.mp4", "-i", wav, "-map", "0:v", "-map", "1:a",
                    "-c:v", "copy", "-af",
                    f"{chain},volume={-14 - i_lufs + 0.8:.2f}dB,alimiter=limit=0.76:attack=1:release=60:level=false",
                    "-c:a", "aac", "-b:a", "192k", "-ar", "48000", "-movflags", "+faststart", "-shortest", out],
                   check=True)
    os.remove(out + ".v.mp4")
    print("wrote", out, "measured", i_lufs)


if __name__ == "__main__":
    main()
