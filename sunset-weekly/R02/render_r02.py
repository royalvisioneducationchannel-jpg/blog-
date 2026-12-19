"""R02 · Which Yas Island park would you pick? — 30 s reel, 1080x1920, 30 fps.

Client sheet (Reels tab): take only the three-choice structure of the reference (3 UK cards reel);
one number + one verb per park; cleared stills if ride footage is unavailable.
Shots: 0-3 launch close-up / 3-8 park 1 / 8-13 park 2 / 13-18 park 3 / 18-24 dinner / 24-30 island + prompt.
Screen text: Pick one park / 01 Race / 02 Step into a film / 03 Make a splash / Yas Island, Abu Dhabi
Final prompt: Tag your theme park partner.   Audio: three drum hits, splash, soft outro (synthesised here).
All footage: Adobe Stock free tier, real (not AI) — see credits.md.

usage: python3 render_r02.py [preview]   (preview = first 5 s)
"""
import os, sys, subprocess
import numpy as np
import cv2
from PIL import Image, ImageDraw, ImageFont

HERE = os.path.dirname(os.path.abspath(__file__))
SRC = os.path.join(HERE, "src")
BRAND = os.path.join(HERE, "..", "brand")
OUT = os.path.join(HERE, "out")
W, H, FPS, DUR = 1080, 1920, 30, 30.0
SR = 48000

HEAVY = "/usr/share/fonts/opentype/inter/InterDisplay-Black.otf"
SERIF = os.path.join(BRAND, "playfair-display-latin-600-italic.woff")
MONO = os.path.join(BRAND, "ibm-plex-mono-latin-500-normal.woff")
LEMON = os.path.join(BRAND, "LEMONMILK-Regular.ttf")
RED, AMBER, WHITE = (233, 36, 0), (255, 168, 1), (255, 255, 255)
F = lambda p, s: ImageFont.truetype(p, s)

# IG reel safe area: keep text out of top 230 px, bottom 440 px, right 150 px
SAFE_L, SAFE_R = 80, W - 150

HITS = [3.0, 8.0, 13.0]   # drum hits on each park
SPLASH = 16.1             # water entry in the slide clip


# ---------------------------------------------------------------- footage
def ease(t):
    t = min(max(t, 0.0), 1.0)
    return t * t * (3 - 2 * t)


def video_frames(name, start, dur, h0=2112):
    """Decode a clip segment at 30 fps, scaled to height h0 (BGR uint8 frames)."""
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
    """Crop a 9:16 window (centre cx,cy in 0..1, zoom >= 1) and resize to W x H."""
    ih, iw = img.shape[:2]
    ch = ih / zoom
    cw = ch * W / H
    if cw > iw:
        cw = iw; ch = cw * H / W
    x = min(max(cx * iw - cw / 2, 0), iw - cw)
    y = min(max(cy * ih - ch / 2, 0), ih - ch)
    M = np.float32([[W / cw, 0, -x * W / cw], [0, H / ch, -y * H / ch]])
    return cv2.warpAffine(img, M, (W, H), flags=cv2.INTER_LINEAR, borderMode=cv2.BORDER_REFLECT)


def still(name):
    return cv2.imread(os.path.join(SRC, name))


def grade(fr):
    """Warm-clean: slight warmth, saturation 1.1, contrast 1.06, soft vignette."""
    f = fr.astype(np.float32)
    f[..., 2] *= 1.035; f[..., 0] *= 0.975
    hsv = cv2.cvtColor(np.clip(f, 0, 255).astype(np.uint8), cv2.COLOR_BGR2HSV).astype(np.float32)
    hsv[..., 1] *= 1.10
    f = cv2.cvtColor(np.clip(hsv, 0, 255).astype(np.uint8), cv2.COLOR_HSV2BGR).astype(np.float32)
    f = (f - 128) * 1.06 + 128
    return np.clip(f * VIG, 0, 255).astype(np.uint8)


yy, xx = np.mgrid[0:H, 0:W]
VIG = (1 - 0.28 * (((xx - W / 2) / (W / 2)) ** 2 + ((yy - H / 2) / (H / 2)) ** 2) / 2)[..., None].astype(np.float32)
# soft dark lower band so white type reads (neutral, no colour gradient)
_g = np.clip((yy - 700) / 900, 0, 1) ** 1.3
SHADE_LOW = (1 - 0.55 * _g)[..., None].astype(np.float32)
SHADE_LOW_STRONG = (1 - 0.82 * np.clip((yy - 640) / 700, 0, 1) ** 1.1)[..., None].astype(np.float32)
_t = np.clip((420 - yy) / 420, 0, 1) ** 1.5
SHADE_TOP = (1 - 0.35 * _t)[..., None].astype(np.float32)


def shade(fr, strong=False):
    """Bright film-set still (white clapperboard) needs a deeper scrim under the type."""
    return (fr.astype(np.float32) * (SHADE_LOW_STRONG if strong else SHADE_LOW) * SHADE_TOP).astype(np.uint8)


# ---------------------------------------------------------------- shots
def build_shots():
    shots = []  # (t0, t1, frame_fn(local_t) -> BGR)

    co = video_frames("coaster_1183133568.mov", 0.0, 3.2)
    shots.append((0.0, 3.0, lambda t: window(co[min(int(t * FPS), len(co) - 1)], 0.70, 0.45, 1.05 + 0.10 * ease(t / 3))))

    ri = video_frames("riders_267087945.mov", 2.4, 5.2)  # train crests the lift hill and drops
    shots.append((3.0, 8.0, lambda t: window(ri[min(int(t * FPS), len(ri) - 1)], 0.36 + 0.36 * ease(t / 5), 0.45,
                                             1.12 - 0.07 * ease(t / 5))))

    fs = still("filmset_948494807.jpg")
    shots.append((8.0, 13.0, lambda t: window(fs, 0.62, 0.55, 1.0 + 0.12 * ease(t / 5))))

    sl = video_frames("slide_581025450.mov", 0.4, 5.2)
    shots.append((13.0, 18.0, lambda t: window(sl[min(int(t * FPS), len(sl) - 1)], 0.5, 0.5, 1.04)))

    ym = still("yasmarina_431892860.jpg")
    shots.append((18.0, 24.0, lambda t: window(ym, 0.78 - 0.10 * ease(t / 6), 0.5, 1.12 - 0.08 * ease(t / 6))))

    ya = still("yasaerial_208259331.jpg")
    shots.append((24.0, 30.0, lambda t: window(ya, 0.18 + 0.30 * ease(t / 6), 0.55, 1.0)))
    return shots


# ---------------------------------------------------------------- type
def text_layer(t):
    """RGBA overlay for time t. Type never scales with the camera; pops 115->100 % in 150 ms."""
    L = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(L)

    def pop(t0):
        k = min(max((t - t0) / 0.15, 0), 1)
        return 1.15 - 0.15 * ease(k), ease(min(max((t - t0) / 0.10, 0), 1))

    def block(lines, t0, x, y, align="left"):
        """lines: [(text, font, colour)], drawn as one block that pops in at t0."""
        s, a = pop(t0)
        if a <= 0:
            return
        full = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        td = ImageDraw.Draw(full)
        yy_ = y
        for txt, f, col in lines:
            x0, y0, x1, y1 = td.textbbox((0, 0), txt, font=f)
            xx_ = (W - (x1 - x0)) / 2 - x0 if align == "center" else x - x0
            td.text((xx_, yy_ - y0), txt, font=f, fill=col + (255,))
            yy_ += (y1 - y0) + int(f.size * 0.16)
        if s != 1:  # scale about the block's anchor
            cx = W / 2 if align == "center" else x
            cy = (y + yy_) / 2
            full = full.transform((W, H), Image.AFFINE, (1 / s, 0, cx - cx / s, 0, 1 / s, cy - cy / s),
                                  resample=Image.BICUBIC)
        if a < 1:
            full.putalpha(full.getchannel("A").point(lambda v: int(v * a)))
        L.alpha_composite(full)

    # 3-choice progress (reference: numbered list) — top, under the IG header
    if 3.0 <= t < 18.0:
        k = 0 if t < 8 else 1 if t < 13 else 2
        bw, gap, y = 200, 16, 250
        x0 = (W - (3 * bw + 2 * gap)) / 2
        for i in range(3):
            d.rectangle((x0 + i * (bw + gap), y, x0 + i * (bw + gap) + bw, y + 6),
                        fill=(AMBER if i == k else (255, 255, 255)) + ((255,) if i <= k else (110,)))
        fm = F(MONO, 28)
        lab = f"0{k + 1} / 03"
        d.text(((W - d.textlength(lab, font=fm)) / 2, y + 24), lab, font=fm, fill=WHITE)

    if t < 3.0:  # hook
        block([("One day on Yas Island", F(SERIF, 72), WHITE),
               ("PICK ONE", F(HEAVY, 176), WHITE),
               ("PARK", F(HEAVY, 176), AMBER)], 0.15, 0, 980, align="center")
    for t0, t1, num, words in [(3.0, 8.0, "01", ["RACE"]),
                               (8.0, 13.0, "02", ["STEP INTO", "A FILM"]),
                               (13.0, 18.0, "03", ["MAKE A", "SPLASH"])]:
        if t0 <= t < t1:
            fsz = 190 if len(words) == 1 else 150
            block([(num, F(LEMON, 150), AMBER)] + [(w, F(HEAVY, fsz), WHITE) for w in words],
                  t0 + 0.05, SAFE_L, 1010 if len(words) == 1 else 960)
    if 24.0 <= t < 30.0:
        block([("Yas Island,", F(SERIF, 104), WHITE), ("Abu Dhabi", F(SERIF, 104), WHITE)], 24.1, 0, 860, align="center")
        if t >= 26.6:
            s, a = pop(26.6)
            fp = F(HEAVY, 64)
            lines = ["TAG YOUR THEME", "PARK PARTNER."]
            y = 1180
            for ln in lines:
                w = d.textlength(ln, font=fp)
                x = (W - w) / 2
                d.rectangle((x - 22, y - 8, x + w + 22, y + 76), fill=RED + (int(255 * a),))
                d.text((x, y - 4), ln, font=fp, fill=WHITE + (int(255 * a),))
                y += 92
    if t >= 24.0 or t < 3.0:  # logo on hook and end card only
        L.alpha_composite(LOGO, ((W - LOGO.width) // 2, 300 if t < 3 else 600))
    return L


def make_logo(width=300):
    lg = Image.open(os.path.join(BRAND, "logo.png")).convert("RGBA")
    lg = lg.crop(lg.getbbox())
    lg = lg.resize((width, int(lg.height * width / lg.width)), Image.LANCZOS)
    card = Image.new("RGBA", (lg.width + 40, lg.height + 28), (0, 0, 0, 0))
    ImageDraw.Draw(card).rounded_rectangle((0, 0, card.width - 1, card.height - 1), 14, fill=(255, 255, 255, 255))
    card.alpha_composite(lg, (20, 14))
    return card


LOGO = make_logo()


# ---------------------------------------------------------------- audio (original, synthesised)
def audio(dur):
    n = int(dur * SR)
    out = np.zeros(n, np.float32)
    rng = np.random.default_rng(7)

    def add(sig, t):
        i = int(t * SR)
        j = min(n, i + len(sig))
        if i < n:
            out[i:j] += sig[: j - i]

    def lowpass(x, a):
        y = np.empty_like(x); acc = 0.0
        for i, v in enumerate(x):
            acc += a * (v - acc); y[i] = acc
        return y

    # drum hit: pitched-down sine body + short noise transient
    tt = np.arange(int(0.6 * SR)) / SR
    f = 46 + 90 * np.exp(-tt * 22)
    body = np.sin(2 * np.pi * np.cumsum(f) / SR) * np.exp(-tt * 6.5)
    tom = 0.45 * np.sin(2 * np.pi * 150 * tt) * np.exp(-tt * 12)
    click = rng.standard_normal(len(tt)) * np.exp(-tt * 90) * 0.35
    drum = (body + tom + click).astype(np.float32) * 0.9
    for h in HITS:
        add(drum, h - 0.01)

    # splash: noise burst shaped like water entry, with a lighter spray tail
    ts = np.arange(int(1.4 * SR)) / SR
    env = np.minimum(ts / 0.03, 1) * np.exp(-ts * 3.2)
    nz = rng.standard_normal(len(ts)).astype(np.float32)
    sp = (nz - lowpass(nz, 0.08)) * 0.7 + lowpass(nz, 0.25) * 0.6
    add((sp * env * 0.55).astype(np.float32), SPLASH - 0.05)

    # soft outro pad (A major add9), fades in at the island shot, out at the end
    to = np.arange(int(6.2 * SR)) / SR
    pad = np.zeros_like(to)
    for fr, g in [(110, .5), (164.81, .35), (220, .35), (277.18, .25), (329.63, .25), (493.88, .12)]:
        pad += g * (np.sin(2 * np.pi * fr * to) + 0.3 * np.sin(2 * np.pi * fr * 1.003 * to))
    penv = np.minimum(to / 1.6, 1) * np.clip((6.2 - to) / 1.8, 0, 1)
    add((pad * penv * 0.16).astype(np.float32), 23.9)

    # very low room tone under everything so cuts are not dead silent
    out += (lowpass(rng.standard_normal(n).astype(np.float32), 0.02) * 0.02)
    return np.clip(out, -1, 1)


# ---------------------------------------------------------------- render
def main():
    preview = len(sys.argv) > 1 and sys.argv[1] == "preview"
    dur = 5.0 if preview else DUR
    os.makedirs(OUT, exist_ok=True)
    wav = os.path.join(OUT, "r02_audio.wav")
    a = audio(DUR)[: int(dur * SR)]
    import wave
    with wave.open(wav, "wb") as wf:
        wf.setnchannels(1); wf.setsampwidth(2); wf.setframerate(SR)
        wf.writeframes((a * 32767).astype(np.int16).tobytes())

    out = os.path.join(OUT, "R02_yas_island_preview5s.mp4" if preview else "R02_yas_island.mp4")
    enc = subprocess.Popen(["ffmpeg", "-v", "error", "-y", "-f", "rawvideo", "-pix_fmt", "bgr24", "-s", f"{W}x{H}",
                            "-r", str(FPS), "-i", "-", "-i", wav,
                            "-af", "highpass=f=30",
                            "-c:v", "libx264", "-preset", "medium", "-crf", "18", "-pix_fmt", "yuv420p",
                            "-c:a", "aac", "-b:a", "192k", "-ar", "48000", "-movflags", "+faststart", "-shortest", out],
                           stdin=subprocess.PIPE)
    shots = build_shots()
    for i in range(int(dur * FPS)):
        t = i / FPS
        for t0, t1, fn in shots:
            if t0 <= t < t1:
                fr = fn(t - t0)
                break
        fr = shade(grade(fr), strong=8.0 <= t < 13.0)
        ov = text_layer(t)
        o = np.array(ov).astype(np.float32)
        alpha = o[..., 3:4] / 255
        rgb = o[..., :3][..., ::-1]
        fr = (fr * (1 - alpha) + rgb * alpha).astype(np.uint8)
        enc.stdin.write(fr.tobytes())
    enc.stdin.close(); enc.wait()
    # loudness: compress the sparse SFX track, then one measured gain step to -14 LUFS, TP <= -1 dB
    chain = "highpass=f=30,acompressor=threshold=-24dB:ratio=6:attack=3:release=150:makeup=1"
    r = subprocess.run(["ffmpeg", "-hide_banner", "-i", wav, "-af", chain + ",ebur128", "-f", "null", "-"],
                       capture_output=True, text=True).stderr
    i_lufs = float([l for l in r.splitlines() if l.strip().startswith("I:")][-1].split()[1])
    tmp = out.replace(".mp4", "_tmp.mp4")
    subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", out, "-i", wav, "-map", "0:v", "-map", "1:a", "-c:v", "copy",
                    "-af", f"{chain},volume={-14 - i_lufs + 0.3:.2f}dB,alimiter=limit=0.70:attack=2:release=60:level=false",
                    "-c:a", "aac", "-b:a", "192k", "-ar", "48000", "-movflags", "+faststart", tmp], check=True)
    os.replace(tmp, out)
    print("wrote", out, "measured", i_lufs)


if __name__ == "__main__":
    main()
