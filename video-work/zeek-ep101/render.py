"""Render a 1080x1920 30fps vertical short from a 16:9 episode cut.
Usage: python3 render.py <job> [preview_seconds]   (job = teaser | clip)
"""
import json, math, subprocess, sys, os
import numpy as np, cv2
from PIL import Image, ImageDraw, ImageFont

HERE = os.path.dirname(os.path.abspath(__file__))
SRC = f"{HERE}/src/ep101.mp4"
W, H, FPS = 1080, 1920, 30
FONT_BLACK = "/usr/share/fonts/opentype/inter/InterDisplay-Black.otf"
FONT_BLACK_IT = "/usr/share/fonts/opentype/inter/InterDisplay-BlackItalic.otf"
YELLOW = (255, 199, 44)
PANEL_W, PANEL_H, PANEL_Y = 1080, 760, 560          # video panel
CAP_Y = 1400                                         # caption centre (above bottom UI zone)
END_SEC = 3.0
MUSIC_SRC = 260.0                                    # credits music used under end cards

JOBS = {
    "teaser": dict(
        start=0.0, end=20.88, label="EP 1 · PART 1",
        title=["WHY DOES OUR ROCKET", "LOOK… SURPRISED?"], title_kw={"SURPRISED?"},
        cuts=[7.5, 9.4, 15.42],
        frame=[(0, 4.2, .49, .49), (4.2, 5.2, .49, .30), (5.2, 7.5, .30, .30), (7.5, 9.4, .50, .50),
               (9.4, 10.0, .45, .45), (10.0, 10.4, .45, .52), (10.4, 15.42, .52, .52), (15.42, 99, .42, .42)],
        punches=[(11.92, 1.20), (18.04, 1.18)],
        keywords={"ROCKET", "SURPRISED?", "GONE", "HALF", "WRONG?", "THREE!", "CHECKLIST"},
        cta=["FULL EPISODE", "COMING OUT", "TOMORROW"], end_kw={"TOMORROW"},
        out="zeek-ep101-teaser.mp4"),
    "clip": dict(
        start=60.12, end=88.2, label="EP 1 · CLIP",
        title=["CAUGHT IT. WITH THE FACE.", "10/10 WOULD NOT REPEAT."], title_kw={"FACE.", "10/10"},
        cuts=[65.63, 76.13, 84.13],
        cap_high=[(70.9, 76.13)],
        frame=[(60.12, 65.63, .50, .50), (65.63, 67.5, .32, .32), (67.5, 69.0, .32, .50), (69.0, 70.6, .50, .50),
               (70.6, 71.1, .50, .58), (71.1, 76.13, .58, .58), (76.13, 84.13, .45, .45), (84.13, 99, .44, .44)],
        punches=[(71.10, 1.22), (82.38, 1.18)],
        keywords={"CAREFULLY", "CAUGHT", "FACE!", "10/10", "WIND", "STRONGER", "SIDEWAYS",
                  "LAWN", "DART", "APOLOGY"},
        cta=["WATCH THE FULL", "EPISODE ON", "YOUTUBE"], end_kw={"YOUTUBE"},
        out="zeek-ep101-clip.mp4"),
}


def ease(t):  # ease-in-out cubic
    t = min(max(t, 0.0), 1.0)
    return 4 * t ** 3 if t < 0.5 else 1 - (-2 * t + 2) ** 3 / 2


def text_img(lines, size, kw=frozenset(), font=FONT_BLACK, stroke=9, max_w=840, gap=1.08):
    """RGBA image of centred lines; keywords in yellow. Shrinks to fit max_w."""
    while True:
        f = ImageFont.truetype(font, size)
        widths = [f.getlength(l) + 2 * stroke for l in lines]
        if max(widths) <= max_w or size < 30:
            break
        size -= 4
    lh = int(size * gap)
    img = Image.new("RGBA", (int(max(widths)) + 8, lh * len(lines) + 2 * stroke + 8), (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    y = stroke + 4
    for l, lw in zip(lines, widths):
        x = (img.width - lw) / 2 + stroke
        for word in l.split(" "):
            col = YELLOW if word in kw or word.rstrip(",.") in kw else (255, 255, 255)
            d.text((x, y), word, font=f, fill=col, stroke_width=stroke, stroke_fill=(0, 0, 0))
            x += f.getlength(word + " ")
        y += lh
    return cv2.cvtColor(np.array(img), cv2.COLOR_RGBA2BGRA)


def label_img(text):
    f = ImageFont.truetype(FONT_BLACK, 38)
    tw = int(f.getlength(text))
    img = Image.new("RGBA", (tw + 48, 66), (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    d.rounded_rectangle((0, 0, img.width - 1, 65), radius=14, fill=YELLOW + (255,))
    d.text((24, 11), text, font=f, fill=(20, 20, 20))
    return cv2.cvtColor(np.array(img), cv2.COLOR_RGBA2BGRA)


def blend(dst, rgba, cx, cy, scale=1.0, alpha=1.0):
    if scale != 1.0:
        rgba = cv2.resize(rgba, None, fx=scale, fy=scale, interpolation=cv2.INTER_LINEAR)
    h, w = rgba.shape[:2]
    x0, y0 = int(cx - w / 2), int(cy - h / 2)
    xa, ya, xb, yb = max(x0, 0), max(y0, 0), min(x0 + w, W), min(y0 + h, H)
    if xa >= xb or ya >= yb:
        return
    src = rgba[ya - y0:yb - y0, xa - x0:xb - x0]
    a = src[:, :, 3:4].astype(np.float32) / 255 * alpha
    roi = dst[ya:yb, xa:xb].astype(np.float32)
    dst[ya:yb, xa:xb] = (src[:, :, :3] * a + roi * (1 - a)).astype(np.uint8)


def captions(job):
    words = []
    for s in json.load(open(f"{HERE}/transcript.json")):
        for a, b, t in s["w"]:
            if job["start"] <= a < job["end"]:
                words.append([a, b, t.upper()])
    # "TEN OUT OF TEN" -> "10/10"
    i = 0
    while i < len(words) - 3:
        if [w[2].strip(",.!") for w in words[i:i + 4]] == ["TEN", "OUT", "OF", "TEN"]:
            words[i:i + 4] = [[words[i][0], words[i + 3][1], "10/10"]]
        i += 1
    groups, cur = [], []
    for w in words:
        if cur and (len(cur) == 3 or w[0] - cur[-1][1] > 0.35):
            groups.append(cur); cur = []
        cur.append(w)
        if w[2][-1] in ".?!,":
            groups.append(cur); cur = []
    if cur:
        groups.append(cur)
    out = []
    for i, g in enumerate(groups):
        a = g[0][0]
        nxt = groups[i + 1][0][0] if i + 1 < len(groups) else 1e9
        b = min(nxt, g[-1][1] + 0.45)
        txt = " ".join(w[2].rstrip(",.") for w in g)
        out.append((a, b, text_img([txt], 92, job["keywords"])))
    return out


def zoom_at(t, job):
    """Camera zoom for source time t: slow push/pull per shot + punch-ins."""
    bounds = [job["start"]] + job["cuts"] + [job["end"]]
    for i in range(len(bounds) - 1):
        if bounds[i] <= t < bounds[i + 1] or i == len(bounds) - 2:
            p = ease((t - bounds[i]) / max(bounds[i + 1] - bounds[i], 0.01))
            z = 1.0 + 0.06 * (p if i % 2 == 0 else 1 - p)
            shot_end = bounds[i + 1]
            break
    rot = 0.0
    for pt, pz in job["punches"]:
        if pt <= t < shot_end and pt >= bounds[i]:
            k = ease((t - pt) / 0.12)
            z *= 1 + (pz - 1) * k
            rot = 0.8 * k
    return z, rot


def panel_mask():
    m = np.zeros((PANEL_H, PANEL_W), np.uint8)
    r = 28
    cv2.rectangle(m, (r, 0), (PANEL_W - r, PANEL_H), 255, -1)
    cv2.rectangle(m, (0, r), (PANEL_W, PANEL_H - r), 255, -1)
    for cx, cy in [(r, r), (PANEL_W - r, r), (r, PANEL_H - r), (PANEL_W - r, PANEL_H - r)]:
        cv2.circle(m, (cx, cy), r, 255, -1)
    return cv2.GaussianBlur(m, (3, 3), 0).astype(np.float32)[..., None] / 255


def background(frame):
    c = frame[:, 656:1264]                       # centre 9:16 slice of the 16:9 frame
    small = cv2.resize(c, (108, 192), interpolation=cv2.INTER_AREA)
    small = cv2.GaussianBlur(small, (0, 0), 6)
    bg = cv2.resize(small, (W, H), interpolation=cv2.INTER_LINEAR)
    return (bg.astype(np.float32) * 0.42).astype(np.uint8)


def compose(frame, t, job, caps, mask, hook_t):
    # full-screen 9:16 reframe: follow the speaker per shot, slow zoom + punch-ins
    z, rot = zoom_at(t, job)
    cx = 0.5
    for t0, t1, c0, c1 in job["frame"]:
        if t0 <= t < t1:
            cx = c0 + (c1 - c0) * ease((t - t0) / max(t1 - t0, 0.01))
            break
    half = 1080 * W / H / 2 / z                      # half crop width in source px
    cx = min(max(cx * 1920, half), 1920 - half)
    M = cv2.getRotationMatrix2D((cx, 540), rot, H / 1080 * z)
    M[0, 2] += W / 2 - cx
    M[1, 2] += H / 2 - 540
    out = cv2.warpAffine(frame, M, (W, H), flags=cv2.INTER_LINEAR, borderMode=cv2.BORDER_REFLECT)
    # captions: pop 115 -> 100 in 150ms; never zoom with camera
    for a, b, img in caps:
        if a <= t < b:
            p = (t - a) / 0.15
            cy = 470 if any(h0 <= t < h1 for h0, h1 in job.get("cap_high", [])) else CAP_Y
            blend(out, img, W / 2, cy, 1.15 - 0.15 * ease(p) if p < 1 else 1.0)
            break
    return out


def end_card(job, last):
    base = background(last)
    art = cv2.imread(f"{HERE}/frames/credits.png")[:, 0:880]
    art = cv2.resize(art, (int(880 * 0.62), int(1080 * 0.62)))
    ah, aw = art.shape[:2]
    lum = cv2.cvtColor(art, cv2.COLOR_BGR2GRAY).astype(np.float32)
    am = np.clip((lum - 12) / 30, 0, 1)[..., None]   # credits art sits on black: key it out
    am = cv2.GaussianBlur(am, (5, 5), 0)[..., None] if am.ndim == 2 else cv2.GaussianBlur(am, (5, 5), 0)
    if am.ndim == 2:
        am = am[..., None]
    logo1 = text_img(["Adventures with"], 54, font=FONT_BLACK_IT, stroke=0, max_w=900)
    logo2 = text_img(["ZEEK"], 150, kw={"ZEEK"}, font=FONT_BLACK_IT, stroke=6, max_w=900)
    cta = text_img(job["cta"], 104, job["end_kw"], max_w=860)
    sub = text_img(["Adventures with Zeek on YouTube"], 40, stroke=0, font=FONT_BLACK, max_w=900)
    frames = []
    n = int(END_SEC * FPS)
    for i in range(n):
        t = i / FPS
        f = base.copy()
        k = ease(t / 0.3)
        y0 = 1500 - ah + int(40 * (1 - ease(t / 0.4)))   # art rises in
        x0 = (W - aw) // 2
        roi = f[y0:y0 + ah, x0:x0 + aw].astype(np.float32)
        a = am * min(t / 0.25, 1)
        f[y0:y0 + ah, x0:x0 + aw] = (art * a + roi * (1 - a)).astype(np.uint8)
        blend(f, logo1, W / 2, 300, alpha=k)
        blend(f, logo2, W / 2, 400, alpha=k)
        sc = 1.15 - 0.15 * ease((t - 0.1) / 0.15) if t < 0.25 else 1.0
        blend(f, cta, W / 2, 640, sc, ease((t - 0.1) / 0.15))
        blend(f, sub, W / 2, 1560, alpha=ease((t - 0.3) / 0.3))
        fade = min(1.0, (END_SEC - t) / 0.35)
        frames.append((f * max(fade, 0)).astype(np.uint8) if fade < 1 else f)
    return frames


def main():
    name = sys.argv[1]
    preview = float(sys.argv[2]) if len(sys.argv) > 2 else None
    job = JOBS[name]
    caps = captions(job)
    mask = panel_mask()
    dur = job["end"] - job["start"]
    seg = min(dur, preview) if preview else dur
    total = seg if preview else dur + END_SEC
    os.makedirs(f"{HERE}/out", exist_ok=True)
    out = f"{HERE}/out/" + (job["out"].replace(".mp4", "-preview5s.mp4") if preview else job["out"])
    # audio: episode cut (+ credits music under end card), highpass, comp, -14 LUFS
    afl = (f"[0:a]atrim={job['start']}:{job['start'] + seg},asetpts=PTS-STARTPTS,afade=t=out:st={seg - 0.25}:d=0.25[v];")
    if preview:
        afl += "[v]anull[mix];"
    else:
        afl += (f"[1:a]atrim=0:{END_SEC},asetpts=PTS-STARTPTS,volume=0.8,afade=t=in:d=0.3,"
                f"afade=t=out:st={END_SEC - 0.6}:d=0.6[m];[v][m]concat=n=2:v=0:a=1[mix];")
    afl += "[mix]highpass=f=80,acompressor=threshold=-18dB:ratio=3:attack=10:release=150,loudnorm=I=-14:TP=-1.5:LRA=9[a]"
    wav = f"{HERE}/out/{name}.wav"
    subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", SRC, "-ss", str(MUSIC_SRC), "-i", SRC,
                    "-filter_complex", afl, "-map", "[a]", "-ar", "48000", wav], check=True)
    dec = subprocess.Popen(["ffmpeg", "-v", "error", "-ss", str(job["start"]), "-i", SRC, "-t", str(seg),
                            "-vf", f"fps={FPS}", "-f", "rawvideo", "-pix_fmt", "bgr24", "-"], stdout=subprocess.PIPE)
    enc = subprocess.Popen(["ffmpeg", "-v", "error", "-y", "-f", "rawvideo", "-pix_fmt", "bgr24", "-s", f"{W}x{H}",
                            "-r", str(FPS), "-i", "-", "-i", wav, "-map", "0:v", "-map", "1:a",
                            "-c:v", "libx264", "-preset", "medium", "-crf", "18", "-pix_fmt", "yuv420p",
                            "-c:a", "aac", "-b:a", "192k", "-shortest", "-movflags", "+faststart", out],
                           stdin=subprocess.PIPE)
    fsz = 1920 * 1080 * 3
    i, last = 0, None
    while True:
        buf = dec.stdout.read(fsz)
        if len(buf) < fsz:
            break
        frame = np.frombuffer(buf, np.uint8).reshape(1080, 1920, 3)
        t = job["start"] + i / FPS
        enc.stdin.write(compose(frame, t, job, caps, mask, i / FPS).tobytes())
        last, i = frame, i + 1
    if not preview:
        for f in end_card(job, last):
            enc.stdin.write(f.tobytes())
    enc.stdin.close(); enc.wait(); dec.wait()
    print(out, f"{total:.1f}s")


if __name__ == "__main__":
    main()
