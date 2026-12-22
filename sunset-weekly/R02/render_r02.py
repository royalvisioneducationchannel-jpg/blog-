"""R02 · Which Yas Island park would you pick? — 30 s reel, 1080x1920, 30 fps.

Client sheet (Reels tab): take only the three-choice structure of the reference (3 UK cards reel);
one number + one verb per park; cleared stills if ride footage is unavailable.
Shots: 0-3 launch close-up / 3-8 park 1 / 8-13 park 2 / 13-18 park 3 / 18-24 dinner / 24-30 island + prompt.
Screen text: Choose one park activity (user change 2026-12-22, was "Pick one park") / 01 Race / 02 Step into a film / 03 Make a splash / Yas Island, Abu Dhabi
Final prompt: Tag your theme park partner.
v2 (user: "bg music, zoom effects, colour grading"): licensed music bed (Adobe Stock 449233627, 126 BPM),
every cut / punch-in / text pop lands on a beat; zoom-through transitions with whoosh; drop flash;
Bright-Pop teal-orange grade. Drum hits on each park + splash kept on top of the music; music fade = soft outro.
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

MUSIC = "music_party_449233627.wav"
MUSIC_OFF = 12.33          # track time at reel 0 -> the drop (track 15.279 s) lands at reel 2.949 s
BEAT = 0.4759              # 126 BPM, measured (librosa beat_track)
DROP = 2.949
PRE = [0.093, 0.580, 1.045, 1.530, 2.043, 2.530]   # beats before the drop (reel time)


def B(k):
    """Reel time of beat k after the drop (beat 0 = drop)."""
    return DROP + k * BEAT


HITS = [B(0), B(10), B(20)]          # drum hit on each park
SPLASH = B(27)                        # water entry lands on a beat
CUTS = [B(0), B(10), B(20), B(30), B(42)]          # zoom-through transitions
PUNCH = [B(5), B(15)]                                # punch-in jump cuts (same shot, 1.2x + tilt)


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


def window(img, cx, cy, zoom, rot=0.0, blur=0.0):
    """9:16 window (centre cx,cy in 0..1, zoom >= 1) -> W x H, optional tilt (deg) and radial zoom blur."""
    if blur > 0.004:
        acc = np.zeros((H, W, 3), np.float32)
        for i in range(5):
            acc += _window(img, cx, cy, zoom * (1 + blur * i / 4), rot)
        return (acc / 5).astype(np.uint8)
    return _window(img, cx, cy, zoom, rot).astype(np.uint8)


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
    out = cv2.warpAffine(img, M[:2], (W, H), flags=cv2.INTER_LINEAR, borderMode=cv2.BORDER_REFLECT)
    return out


def still(name):
    return cv2.imread(os.path.join(SRC, name))


def _grade_luts():
    """Bright-Pop teal/orange: teal-cool shadows, warm highlights, gentle S-curve (per-channel LUTs)."""
    v = np.arange(256, dtype=np.float32) / 255
    sc = v + 0.38 * (v * v * (3 - 2 * v) - v)              # S-curve, contrast ~1.12
    ws, wh = (1 - v) ** 2, v ** 2
    b = np.clip(sc + 0.050 * ws - 0.012 * wh, 0, 1)
    g = np.clip(sc + 0.008 * ws + 0.012 * wh, 0, 1)
    r = np.clip(sc - 0.030 * ws + 0.030 * wh, 0, 1)
    return np.stack([b, g, r], 1)[None].__mul__(255).astype(np.uint8)


LUT = _grade_luts()


def grade(fr):
    """Bright-Pop look: LUT tone + vibrance (low-saturation pixels lifted most) + soft vignette."""
    f = cv2.LUT(fr, LUT)
    hsv = cv2.cvtColor(f, cv2.COLOR_BGR2HSV).astype(np.float32)
    s_ = hsv[..., 1] / 255
    hsv[..., 1] = np.clip(255 * s_ * (1.12 + 0.35 * (1 - s_)), 0, 255)
    f = cv2.cvtColor(hsv.astype(np.uint8), cv2.COLOR_HSV2BGR).astype(np.float32)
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
def lerp(xs, ys, x):
    return float(np.interp(x, xs, ys))


def build_shots():
    """Each shot: (t0, t1, fn(local_t) -> (img, cx, cy, zoom, rot)). Boundaries sit on beats."""
    shots = []
    co = video_frames("coaster_1183133568.mov", 0.0, 4.3)

    def hook(t):  # speed ramp: real speed through the build, 2x through the break into the drop
        ct = t if t < 1.9 else 1.9 + 2.0 * (t - 1.9)
        return co[min(int(ct * FPS), len(co) - 1)], 0.70, 0.45, 1.05 + 0.10 * ease(t / DROP), 0.0
    shots.append((0.0, B(0), hook))

    ri = video_frames("riders_267087945.mov", 1.8, 5.0)   # train crests the lift hill and drops
    TX, CXS, CYS = [0, 1, 2, 3, 4, 5, 6], [0.31, 0.41, 0.46, 0.56, 0.66, 0.75, 0.84], [.25, .3, .38, .45, .6, .72, .8]

    def race(t, z0, z1, rot):
        ct = (t + 0.2)
        i = min(int(ct * FPS), len(ri) - 1)
        return ri[i], lerp(TX, CXS, ct + 1.8 - 2), lerp(TX, CYS, ct + 1.8 - 2), z0 + (z1 - z0) * ease(t / 2.4), rot
    shots.append((B(0), B(5), lambda t: race(t, 1.06, 1.12, 0.0)))
    shots.append((B(5), B(10), lambda t: race(t + 5 * BEAT, 1.24, 1.30, -0.8)))

    fs = still("filmset_948494807.jpg")
    shots.append((B(10), B(15), lambda t: (fs, 0.62, 0.55, 1.0 + 0.08 * ease(t / 2.4), 0.0)))
    shots.append((B(15), B(20), lambda t: (fs, 0.74, 0.38, 1.26 + 0.05 * ease(t / 2.4), 0.8)))

    sl = video_frames("slide_581025450.mov", 0.0, 5.2)
    sl_off = 3.5 - (SPLASH - B(20))          # water entry (clip 3.5 s) lands on beat 27

    def splash(t):
        i = min(int((t + sl_off) * FPS), len(sl) - 1)
        k = t - (SPLASH - B(20))
        z = 1.04 + (0.20 * np.exp(-max(k, 0) / 0.5) if k >= 0 else 0.0)   # punch on the splash, eases back
        return sl[i], 0.5, 0.5, z, (0.7 if 0 <= k < 0.5 else 0.0)
    shots.append((B(20), B(30), splash))

    ym = still("yasmarina_431892860.jpg")
    shots.append((B(30), B(36), lambda t: (ym, 0.84 - 0.06 * ease(t / 2.9), 0.5, 1.04 + 0.06 * ease(t / 2.9), 0.0)))
    shots.append((B(36), B(42), lambda t: (ym, 0.80, 0.52, 1.24 + 0.05 * ease(t / 2.9), -0.6)))

    ya = still("yasaerial_208259331.jpg")
    shots.append((B(42), DUR + 0.1, lambda t: (ya, 0.18 + 0.30 * ease(t / 7), 0.55, 1.12 - 0.12 * ease(t / 7), 0.0)))
    return shots


def camera_fx(t):
    """Global camera modifiers on beats: (zoom multiplier, radial blur, extra tilt, white flash)."""
    zm, blur, rot, flash = 1.0, 0.0, 0.0, 0.0
    for c in CUTS:
        dt = t - c
        if -0.14 < dt < 0:                       # outgoing: rush in with blur (4 frames)
            k = 1 + dt / 0.14
            zm *= 1 + 0.32 * k * k; blur = max(blur, 0.10 * k)
        elif 0 <= dt < 0.30:                     # incoming: land from 1.3x, settle (ease-out)
            k = 1 - dt / 0.30
            zm *= 1 + 0.30 * k ** 3; blur = max(blur, 0.08 * k ** 2)
    for c in PUNCH:                              # punch-in lands over 120 ms
        dt = t - c
        if 0 <= dt < 0.12:
            zm *= 1 - 0.12 * (1 - ease(dt / 0.12))
    if B(0) <= t < B(42):                        # small pulse on every second beat
        k = (t - B(0)) / BEAT
        dt = (k - 2 * np.floor(k / 2)) * BEAT
        if dt < 0.18:
            zm *= 1 + 0.022 * (1 - dt / 0.18) ** 2
    dt = t - B(0)
    if 0 <= dt < 0.10:
        flash = 0.45 * (1 - dt / 0.10)
    return zm, blur, rot, flash


# ---------------------------------------------------------------- type
def text_layer(t):
    """RGBA overlay for time t. Type never scales with the camera; pops 115->100 % in 150 ms."""
    L = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(L)

    def pop(t0):
        k = min(max((t - t0) / 0.15, 0), 1)
        return 1.15 - 0.15 * ease(k), ease(min(max((t - t0) / 0.10, 0), 1))

    def block(lines, x, y, align="left"):
        """lines: [(text, font, colour, t0)] stacked from y; each line pops in on its own beat."""
        yy_ = y
        for txt, f, col, t0 in lines:
            x0, y0, x1, y1 = d.textbbox((0, 0), txt, font=f)
            lh = (y1 - y0) + int(f.size * 0.16)
            s_, a = pop(t0)
            if a > 0:
                pad = 12
                im = Image.new("RGBA", (x1 - x0 + 2 * pad, y1 - y0 + 2 * pad), (0, 0, 0, 0))
                ImageDraw.Draw(im).text((pad - x0, pad - y0), txt, font=f, fill=col + (255,))
                if s_ != 1:
                    im = im.resize((max(1, int(im.width * s_)), max(1, int(im.height * s_))), Image.BICUBIC)
                if a < 1:
                    im.putalpha(im.getchannel("A").point(lambda v: int(v * a)))
                cxw = (W / 2) if align == "center" else (x + (x1 - x0) / 2)
                cyw = yy_ + (y1 - y0) / 2
                L.alpha_composite(im, (int(cxw - im.width / 2), int(cyw - im.height / 2)))
            yy_ += lh

    # 3-choice progress (reference: numbered list) — top, under the IG header
    if B(0) <= t < B(30):
        k = 0 if t < B(10) else 1 if t < B(20) else 2
        bw, gap, y = 200, 16, 250
        x0 = (W - (3 * bw + 2 * gap)) / 2
        for i in range(3):
            d.rectangle((x0 + i * (bw + gap), y, x0 + i * (bw + gap) + bw, y + 6),
                        fill=(AMBER if i == k else (255, 255, 255)) + ((255,) if i <= k else (110,)))
        fm = F(MONO, 28)
        lab = f"0{k + 1} / 03"
        d.text(((W - d.textlength(lab, font=fm)) / 2, y + 24), lab, font=fm, fill=WHITE)

    if t < B(0):  # hook: one line per beat of the build
        block([("CHOOSE ONE", F(HEAVY, 128), WHITE, PRE[0]),
               ("PARK", F(HEAVY, 128), AMBER, PRE[2]),
               ("ACTIVITY", F(HEAVY, 128), WHITE, PRE[3])], 0, 940, align="center")
    for k0, num, words in [(0, "01", ["RACE"]), (10, "02", ["STEP INTO", "A FILM"]), (20, "03", ["MAKE A", "SPLASH"])]:
        if B(k0) <= t < B(k0 + 10):
            fsz = 190 if len(words) == 1 else 150
            block([(num, F(LEMON, 150), AMBER, B(k0) + 0.02)] +
                  [(w, F(HEAVY, fsz), WHITE, B(k0 + 1 + i)) for i, w in enumerate(words)],
                  SAFE_L, 1010 if len(words) == 1 else 960)
    if t >= B(42):
        block([("Yas Island,", F(SERIF, 104), WHITE, B(42) + 0.25), ("Abu Dhabi", F(SERIF, 104), WHITE, B(43))],
              0, 860, align="center")
        if t >= B(46):
            s, a = pop(B(46))
            fp = F(HEAVY, 64)
            lines = ["TAG YOUR THEME", "PARK PARTNER."]
            y = 1180
            for ln in lines:
                w = d.textlength(ln, font=fp)
                x = (W - w) / 2
                d.rectangle((x - 22, y - 8, x + w + 22, y + 76), fill=RED + (int(255 * a),))
                d.text((x, y - 4), ln, font=fp, fill=WHITE + (int(255 * a),))
                y += 92
        if t >= B(52):  # page CTA
            s, a = pop(B(52))
            fp = F(HEAVY, 58)
            ln = "FOLLOW @SUNSET_WEEKLY"
            w = d.textlength(ln, font=fp)
            x, y = (W - w) / 2, 1390
            d.rounded_rectangle((x - 30, y - 14, x + w + 30, y + 72), 36, fill=AMBER + (int(255 * a),))
            d.text((x, y - 4), ln, font=fp, fill=(23, 23, 23, int(255 * a)))
    if t >= B(42) or t < B(0):  # logo on hook and end card only
        L.alpha_composite(LOGO, ((W - LOGO.width) // 2, 300 if t < B(0) else 600))
    return L


def make_logo(width=360):
    """Logo straight on the footage (no white card), with a soft dark shadow so it reads."""
    from PIL import ImageFilter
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


# ---------------------------------------------------------------- audio
def audio(dur):
    """Stereo mix: licensed music bed (ducked on hits) + synthesised drum hits, splash and whooshes."""
    n = int(dur * SR)
    raw = subprocess.run(["ffmpeg", "-v", "error", "-ss", str(MUSIC_OFF), "-t", str(dur), "-i", os.path.join(SRC, MUSIC),
                          "-ac", "2", "-ar", str(SR), "-f", "f32le", "-"], capture_output=True).stdout
    mus = np.frombuffer(raw, np.float32).reshape(-1, 2)[:n].copy()
    mus = np.pad(mus, ((0, n - len(mus)), (0, 0)))
    mus /= max(np.abs(mus).max(), 1e-6)
    t = np.arange(n) / SR
    env = np.minimum(t / 0.15, 1) * np.clip((dur - t) / 2.4, 0, 1) ** 1.5      # soft outro fade
    for h in HITS + [SPLASH]:
        env *= 1 - 0.40 * np.exp(-np.clip(t - h, 0, None) / 0.14) * (t >= h - 0.01)
    mus *= (0.62 * env)[:, None]

    sfx = np.zeros(n, np.float32)
    rng = np.random.default_rng(7)

    def add(sig, at):
        i = int(at * SR); j = min(n, i + len(sig))
        if 0 <= i < n:
            sfx[i:j] += sig[: j - i]

    def lowpass(x, a):
        y = np.empty_like(x); acc = 0.0
        for i, v in enumerate(x):
            acc += a * (v - acc); y[i] = acc
        return y

    tt = np.arange(int(0.6 * SR)) / SR                     # drum hit
    f = 46 + 90 * np.exp(-tt * 22)
    drum = (np.sin(2 * np.pi * np.cumsum(f) / SR) * np.exp(-tt * 6.5) + 0.45 * np.sin(2 * np.pi * 150 * tt) * np.exp(-tt * 12)
            + rng.standard_normal(len(tt)) * np.exp(-tt * 90) * 0.35).astype(np.float32)
    for h in HITS:
        add(drum * 0.75, h - 0.01)

    ts = np.arange(int(1.4 * SR)) / SR                     # splash
    nz = rng.standard_normal(len(ts)).astype(np.float32)
    sp = (nz - lowpass(nz, 0.08)) * 0.7 + lowpass(nz, 0.25) * 0.6
    add((sp * np.minimum(ts / 0.03, 1) * np.exp(-ts * 3.2) * 0.5).astype(np.float32), SPLASH - 0.05)

    tw = np.arange(int(0.42 * SR)) / SR                    # whoosh: band-swept noise peaking on the cut
    nz = rng.standard_normal(len(tw)).astype(np.float32)
    wenv = np.sin(np.pi * np.clip(tw / 0.42, 0, 1)) ** 2
    wh = (lowpass(nz, 0.05) * 1.6 + (nz - lowpass(nz, 0.3)) * 0.25) * wenv
    for c in CUTS[1:] + PUNCH:
        add((wh * (0.30 if c in PUNCH else 0.45)).astype(np.float32), c - 0.30)

    out = mus + sfx[:, None]
    return np.clip(out, -1, 1)


# ---------------------------------------------------------------- render
def main():
    preview = len(sys.argv) > 1 and sys.argv[1] == "preview"
    dur = 5.0 if preview else DUR
    os.makedirs(OUT, exist_ok=True)
    wav = os.path.join(OUT, "r02_audio.wav")
    a = audio(dur)
    import wave
    with wave.open(wav, "wb") as wf:
        wf.setnchannels(2); wf.setsampwidth(2); wf.setframerate(SR)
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
                img, cx, cy, z, rot = fn(t - t0)
                break
        zm, blur, rot2, flash = camera_fx(t)
        fr = shade(grade(window(img, cx, cy, z * zm, rot + rot2, blur)), strong=B(10) <= t < B(20))
        if flash > 0:
            fr = (fr * (1 - flash) + 255 * flash).astype(np.uint8)
        ov = text_layer(t)
        o = np.array(ov).astype(np.float32)
        alpha = o[..., 3:4] / 255
        rgb = o[..., :3][..., ::-1]
        fr = (fr * (1 - alpha) + rgb * alpha).astype(np.uint8)
        enc.stdin.write(fr.tobytes())
    enc.stdin.close(); enc.wait()
    # loudness: compress the sparse SFX track, then one measured gain step to -14 LUFS, TP <= -1 dB
    chain = "highpass=f=30,acompressor=threshold=-20dB:ratio=3:attack=5:release=120:makeup=1"
    r = subprocess.run(["ffmpeg", "-hide_banner", "-i", wav, "-af", chain + ",ebur128", "-f", "null", "-"],
                       capture_output=True, text=True).stderr
    i_lufs = float([l for l in r.splitlines() if l.strip().startswith("I:")][-1].split()[1])
    tmp = out.replace(".mp4", "_tmp.mp4")
    subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", out, "-i", wav, "-map", "0:v", "-map", "1:a", "-c:v", "copy",
                    "-af", f"{chain},volume={-14 - i_lufs + 0.3:.2f}dB,alimiter=limit=0.82:attack=2:release=60:level=false",
                    "-c:a", "aac", "-b:a", "192k", "-ar", "48000", "-movflags", "+faststart", tmp], check=True)
    os.replace(tmp, out)
    print("wrote", out, "measured", i_lufs)


if __name__ == "__main__":
    main()
