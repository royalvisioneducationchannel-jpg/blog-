"""R05 · Three stops on New Zealand's South Island: 26 s reel, 1080x1920 @30 fps (Sunset Weekly).
Client sheet (Reels tab):
  0-3   Keys in hand                "South Island by road"   (hook)
  3-7   Christchurch street         "Christchurch"
  7-13  Lake Tekapo shoreline       "Lake Tekapo"
  13-20 Aoraki mountain view        "Aoraki Mount Cook"
  20-26 Hold the three stops + prompt  "Save the stops" / "Save this drive for your next trip."
  Use a windscreen frame and three place labels; a simple line between names replaces a map
  animation. Passenger footage or stock stills. Audio: keys, soft guitar, wind over the lake.
Real footage/photos only (Adobe Stock free, isGenTech=false), see credits.md. Logo without a card.
Cuts sit on the guitar's beat grid (about 69 BPM, beat 0.87 s). Reuses R04's streaming decoder,
grade and type helpers."""
import os, sys, subprocess, wave
import numpy as np
import cv2
from PIL import Image, ImageDraw, ImageFilter

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "R04"))
import render_r04 as r                                     # Clip, window, grade, text_img, red_box, ...

SRC = os.path.join(HERE, "src")
OUT = os.path.join(HERE, "out")
r.SRC = SRC                                                # r.Clip / r.still / r.load read from this folder
W, H, FPS, DUR, SR = r.W, r.H, r.FPS, 26.0, r.SR
F, HEAVY, INTER, SERIF = r.F, r.HEAVY, r.INTER, r.SERIF
RED, AMBER, INK, WHITE = r.RED, r.AMBER, r.INK, r.WHITE
MONO = os.path.join(r.BRAND, "ibm-plex-mono-latin-500-normal.woff")
SAFE_L = r.SAFE_L
ease, ease_out, pop, place = r.ease, r.ease_out, r.pop, r.place

MUSIC, MUSIC_OFF = "music_guitar_676139767.wav", 0.44     # music beat at 0.83 s lands on reel beat 0.39 s
BEAT, PH = 0.87, 0.39
B = lambda k: PH + k * BEAT
T_CHC, T_TEK, T_CHURCH, T_COOK, T_PEAK, T_HOLD = B(3), B(8), B(11), B(15), B(19), B(23)
CUTS = [T_CHC, T_TEK, T_COOK]                              # stop changes: gentle zoom-through
STOPS = [("CHRISTCHURCH", ["CHRISTCHURCH"], T_CHC), ("LAKE TEKAPO", ["LAKE TEKAPO"], T_TEK),
         ("AORAKI MOUNT COOK", ["AORAKI", "MOUNT COOK"], T_COOK)]


# ---------------------------------------------------------------- windscreen frame
def windscreen_frame():
    """Inside-the-car frame: roof band, slanted A-pillars and a dashboard edge in ink, glass cut out
    with rounded top corners and a thin light edge. Pure shape, no fake props or dials."""
    s = 2
    m = Image.new("L", (W * s, H * s), 255)
    d = ImageDraw.Draw(m)
    top, bot, r_ = 196 * s, 1600 * s, 80 * s
    tl, tr = 76 * s, (W - 76) * s
    bl, br = -30 * s, (W + 30) * s
    pts = [(tl + r_, top), (tr - r_, top), (tr, top + r_), (br, bot), (bl, bot), (tl, top + r_)]
    d.polygon(pts, fill=0)
    d.ellipse((tl, top, tl + 2 * r_, top + 2 * r_), fill=0)
    d.ellipse((tr - 2 * r_, top, tr, top + 2 * r_), fill=0)
    d.rectangle((tl + r_, top, tr - r_, top + r_), fill=0)
    m = m.resize((W, H), Image.LANCZOS)
    a = np.asarray(m).astype(np.float32) / 255
    yy = np.arange(H)[:, None] / H
    shade = np.clip(0.78 + 0.22 * np.abs(yy - 0.5) * 2, 0, 1)      # interior a touch lighter near the glass
    rgb = np.zeros((H, W, 3), np.float32) + np.array(INK, np.float32) * 1.4 * shade[..., None]
    edge = np.asarray(m.filter(ImageFilter.FIND_EDGES).filter(ImageFilter.GaussianBlur(1.2))).astype(np.float32) / 255
    rgb = rgb + edge[..., None] * 90
    out = np.dstack([np.clip(rgb, 0, 255), np.clip(a * 255 + edge * 120, 0, 255)]).astype(np.uint8)
    # soft inner shadow on the glass edge
    sh = Image.fromarray((a * 255).astype(np.uint8)).filter(ImageFilter.GaussianBlur(26))
    sha = np.asarray(sh).astype(np.float32) / 255 * (1 - a) * 0.55
    full = Image.fromarray(out, "RGBA")
    inner = Image.new("RGBA", (W, H), (0, 0, 0, 0)); inner.putalpha(Image.fromarray((sha * 255).astype(np.uint8)))
    inner.alpha_composite(full)
    # tinted sun strip across the top of the glass (as on a real windscreen): keeps the stop names readable
    band = np.clip((430 - np.arange(H)) / 230, 0, 1)[:, None] * np.ones((1, W))
    tint = Image.new("RGBA", (W, H), INK + (0,))
    tint.putalpha(Image.fromarray((band * (1 - a) * 120).astype(np.uint8)))
    tint.alpha_composite(inner)
    return tint


FRAME = windscreen_frame()


# ---------------------------------------------------------------- shots
def build():
    keys = r.Clip("keys_219244312.mov", 1.2, 4.0)
    tek = r.Clip("tekapo_294141185.mov", 2.0, 3.0)
    church = r.Clip("tekapochurch_619262806.mov", 1.0, 3.0)
    cook = r.Clip("roadcook_288146006.mov", 0.0, 4.0)
    chc, peak = r.still("christchurch_355589915.jpg"), r.still("aoraki_349222192.jpg")
    fr = lambda c, t, sp=1.0: c[min(int(t * sp * FPS), len(c) - 1)]
    return [
        (0.0, T_CHC, lambda t: (fr(keys, t, 1.25), 0.42, 0.55, 1.04 + 0.05 * ease(t / 3), 0.0)),
        (T_CHC, T_TEK, lambda t: (chc, 0.64 - 0.04 * ease(t / 4.3), 0.50, 1.02 + 0.07 * ease(t / 4.3), 0.0)),
        (T_TEK, T_CHURCH, lambda t: (fr(tek, t), 0.50, 0.55, 1.02 + 0.04 * ease(t / 2.6), 0.0)),
        (T_CHURCH, T_COOK, lambda t: (fr(church, t, 0.85), 0.42, 0.50, 1.04 + 0.04 * ease(t / 3.5), 0.0)),
        (T_COOK, T_PEAK, lambda t: (fr(cook, t, 0.9), 0.60, 0.48, 1.02 + 0.06 * ease(t / 3.5), 0.0)),
        (T_PEAK, DUR + 0.1, lambda t: (peak, 0.56, 0.45, 1.04 + 0.08 * ease(t / 7.0), 0.0)),
    ]


def camera_fx(t):
    zm, blur = 1.0, 0.0
    for c in CUTS:
        dt = t - c
        if -0.16 < dt < 0:
            k = 1 + dt / 0.16
            zm *= 1 + 0.18 * k * k; blur = max(blur, 0.06 * k)
        elif 0 <= dt < 0.36:
            k = 1 - dt / 0.36
            zm *= 1 + 0.16 * k ** 3; blur = max(blur, 0.05 * k ** 2)
    return zm, blur


# ---------------------------------------------------------------- type
LOGO = r.LOGO
def plain_text(text, font, fill):
    d = ImageDraw.Draw(Image.new("RGBA", (1, 1)))
    x0, y0, x1, y1 = d.textbbox((0, 0), text, font=font)
    im = Image.new("RGBA", (x1 - x0 + 80, y1 - y0 + 80), (0, 0, 0, 0))
    ImageDraw.Draw(im).text((40 - x0, 40 - y0), text, font=font, fill=fill)
    return im


HOOK = [r.red_box("SOUTH ISLAND", 104), plain_text("by road", F(SERIF, 124), INK)]
LABELS = {n: [r.red_box(p, 92) for p in parts] for n, parts, _ in STOPS}


def route_row(ov, t, active, y=322):
    """The three stop names with a simple line between them (fills as the drive goes on)."""
    d = ImageDraw.Draw(ov)
    xs = [210, 520, 800]
    fm = F(MONO, 27)
    names = ["CHRISTCHURCH", "LAKE TEKAPO", "AORAKI MOUNT COOK"]
    d.line((xs[0], y, xs[-1], y), fill=(255, 255, 255, 110), width=4)
    if active > 0:
        prog = min(1.0, active)                              # 0..2 along the line
        x_end = np.interp(prog, [0, 1, 2], xs)
        d.line((xs[0], y, x_end, y), fill=WHITE + (255,), width=5)
    for i, (x, nm) in enumerate(zip(xs, names)):
        on = i <= active
        cur = abs(i - active) < 0.01
        rr = 15 if cur else 11
        d.ellipse((x - rr, y - rr, x + rr, y + rr), fill=(RED if cur else WHITE if on else INK) + (255,),
                  outline=WHITE + (255,), width=4)
        tw = d.textlength(nm, font=fm)
        sh = Image.new("RGBA", ov.size, (0, 0, 0, 0))
        ImageDraw.Draw(sh).text((x - tw / 2 + 1, y + 31), nm, font=fm, fill=(0, 0, 0, 200))
        ov.alpha_composite(sh.filter(ImageFilter.GaussianBlur(4)))
        d = ImageDraw.Draw(ov)
        d.text((x - tw / 2, y + 28), nm, font=fm, fill=(WHITE if on else (220, 220, 220)) + ((255,) if on else (170,)))


def hold_list(ov, t):
    """20-26: the three stops held as a list joined by one line, then the prompt."""
    k0 = T_HOLD
    x, y0, gap = 150, 640, 150
    d = ImageDraw.Draw(ov)
    grow = ease_out((t - k0) / 0.6)
    d.line((x, y0, x, y0 + 2 * gap * grow), fill=WHITE + (255,), width=6)
    for i, (nm, _, _) in enumerate(STOPS):
        ti = k0 + i * BEAT / 2
        if t < ti:
            continue
        s, a = pop(t, ti)
        d = ImageDraw.Draw(ov)
        yy = y0 + i * gap
        d.ellipse((x - 18, yy - 18, x + 18, yy + 18), fill=RED + (int(255 * a),), outline=WHITE + (int(255 * a),), width=5)
        place(ov, r.text_img(nm.title().replace("Mount", "Mount"), F(HEAVY, 70)), x + 50, yy, s, a)
    if t >= k0 + 2 * BEAT:
        s, a = pop(t, k0 + 2 * BEAT)
        place(ov, r.red_box("SAVE THE STOPS", 80), x - 40, y0 + 3 * gap - 10, s, a)
    if t >= k0 + 4 * BEAT:
        k = ease_out((t - k0 - 4 * BEAT) / 0.35)
        place(ov, PROMPT, W // 2 - 20, 1330 + int(40 * (1 - k)), 1.0, min(1, k * 1.4), anchor="c")


def prompt_card():
    cw, chh = 860, 250
    card = Image.new("RGBA", (cw, chh), (0, 0, 0, 0))
    d = ImageDraw.Draw(card)
    d.rounded_rectangle((0, 0, cw - 1, chh - 1), 40, fill=(255, 255, 255, 250))
    d.rectangle((60, 54, 150, 64), fill=RED)
    fq = F(HEAVY, 60)
    d.text((60, 92), "Save this drive for", font=fq, fill=INK)
    d.text((60, 160), "your next trip.", font=fq, fill=INK)
    return r._shadowed(card, blur=22, alpha=0.5, off=(0, 12))


PROMPT = prompt_card()


def overlay(t):
    ov = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    if t < T_CHC:
        place(ov, LOGO, W // 2, 330, anchor="c")
        for img, t0, y, x in zip(HOOK, (PH, PH + BEAT), (1150, 1300), (SAFE_L - 30, SAFE_L)):
            if t >= t0:
                s, a = pop(t, t0)
                place(ov, img, x, y, s, a)
        return ov
    # windscreen frame slides in as we "get in", then stays
    k = ease_out((t - T_CHC) / 0.45)
    fr = FRAME if k >= 1 else FRAME.resize((int(W * (1 + 0.25 * (1 - k))), int(H * (1 + 0.25 * (1 - k)))), Image.BILINEAR)
    if k < 1:
        fr = fr.crop(((fr.width - W) // 2, (fr.height - H) // 2, (fr.width - W) // 2 + W, (fr.height - H) // 2 + H))
        fr.putalpha(fr.getchannel("A").point(lambda v: int(v * min(1, k * 1.5))))
    ov.alpha_composite(fr)
    if t < T_HOLD:
        active = 0 if t < T_TEK else 1 if t < T_COOK else 2
        route_row(ov, t, active)
        nm, _, t0 = STOPS[active]
        t1 = [T_TEK, T_COOK, T_HOLD][active]
        fade = 1 - ease((t - (t1 - 0.15)) / 0.15)
        for j, img in enumerate(LABELS[nm]):
            tj = t0 + 0.05 + j * BEAT / 2
            if t >= tj:
                s, a = pop(t, tj)
                place(ov, img, SAFE_L - 30, 1300 - (len(LABELS[nm]) - 1 - j) * 128, s, a * fade)
    else:
        place(ov, LOGO, W // 2, 460, 1.0, min(1, ease_out((t - T_HOLD) / 0.4)), anchor="c")
        hold_list(ov, t)
    return ov


# ---------------------------------------------------------------- audio
def audio(dur):
    n = int(dur * SR)
    t = np.arange(n) / SR
    mus = r.load(MUSIC, dur, MUSIC_OFF)
    mus /= max(np.abs(mus).max(), 1e-6)
    env = np.minimum(t / 0.6, 1) * np.clip((dur - t) / 2.6, 0, 1) ** 1.4
    env *= 1 - 0.30 * np.clip(1 - np.abs(t - 0.5) / 0.7, 0, 1)                  # room for the keys
    mus *= (0.60 * env)[:, None]
    sfx = np.zeros((n, 2), np.float32)

    def add(sig, at, g=1.0):
        i = int(at * SR); j = min(n, i + len(sig))
        if 0 <= i < n:
            sfx[i:j] += sig[: j - i] * g

    ky = r.load("keys_1925634538.wav", 0.5)
    ky /= max(np.abs(ky).max(), 1e-6)
    add(ky, 0.12, 0.5)
    add(ky[::-1].copy() * np.linspace(0, 1, len(ky))[:, None], 1.15, 0.25)          # second soft rattle
    wd = r.load("wind_2261413370.wav", T_COOK - T_TEK + 1.0, 20.0)                  # wind over the lake
    wd /= max(np.abs(wd).max(), 1e-6)
    tw = np.arange(len(wd)) / SR
    wd *= (np.minimum(tw / 0.8, 1) * np.clip((len(wd) / SR - tw) / 0.9, 0, 1))[:, None]
    add(wd, T_TEK - 0.4, 0.22)
    return np.clip(mus + sfx, -1, 1)


# ---------------------------------------------------------------- render
def main():
    preview = len(sys.argv) > 1 and sys.argv[1] == "preview"
    dur = 8.0 if preview else DUR
    os.makedirs(OUT, exist_ok=True)
    wav = os.path.join(OUT, "r05_audio.wav")
    a = audio(dur)
    with wave.open(wav, "wb") as wf:
        wf.setnchannels(2); wf.setsampwidth(2); wf.setframerate(SR)
        wf.writeframes((a * 32767).astype(np.int16).tobytes())
    out = os.path.join(OUT, "R05_preview.mp4" if preview else "R05_south_island_three_stops.mp4")
    enc = subprocess.Popen(["ffmpeg", "-v", "error", "-y", "-f", "rawvideo", "-pix_fmt", "bgr24", "-s", f"{W}x{H}",
                            "-r", str(FPS), "-i", "-", "-c:v", "libx264", "-preset", "medium", "-crf", "18",
                            "-pix_fmt", "yuv420p", "-an", out + ".v.mp4"], stdin=subprocess.PIPE)
    shots = build()
    for i in range(int(dur * FPS)):
        t = i / FPS
        t0, t1, fn = next(s for s in shots if s[0] <= t < s[1])
        img, cx, cy, z, rot = fn(t - t0)
        zm, blur = camera_fx(t)
        fr = r.grade(r.window(img, cx, cy, z * zm, rot, blur))
        if t >= T_HOLD:
            k = ease((t - T_HOLD) / 0.5)
            fr = (cv2.GaussianBlur(fr, (0, 0), 1 + 9 * k) * (1 - 0.30 * k)).astype(np.uint8)
        o = np.array(overlay(t)).astype(np.float32)
        al = o[..., 3:4] / 255
        fr = (fr * (1 - al) + o[..., :3][..., ::-1] * al).astype(np.uint8)
        enc.stdin.write(fr.tobytes())
    enc.stdin.close(); enc.wait()
    chain = "highpass=f=30,acompressor=threshold=-20dB:ratio=3:attack=5:release=120:makeup=1"
    rr = subprocess.run(["ffmpeg", "-hide_banner", "-i", wav, "-af", chain + ",ebur128", "-f", "null", "-"],
                        capture_output=True, text=True).stderr
    i_lufs = float([l for l in rr.splitlines() if l.strip().startswith("I:")][-1].split()[1])
    subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", out + ".v.mp4", "-i", wav, "-map", "0:v", "-map", "1:a",
                    "-c:v", "copy", "-af",
                    f"{chain},volume={-14 - i_lufs:.2f}dB,alimiter=limit=0.76:attack=1:release=60:level=false",
                    "-c:a", "aac", "-b:a", "192k", "-ar", "48000", "-movflags", "+faststart", "-shortest", out],
                   check=True)
    os.remove(out + ".v.mp4")
    print("wrote", out, "measured", i_lufs)


if __name__ == "__main__":
    main()
