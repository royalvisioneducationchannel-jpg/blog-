"""Boarding Pass 2027: ~90 s reel, 1080x1920 @30 fps (Sunset Weekly). On-screen text + music only.
Script (Boarding_Pass_2027_reel_script.docx, 23 Dec 2026): 3 s hook, 12 places x 7 s, 3 s end.
Each place: 0.0 s ticket slides in (month, city, travel time) / 0.5-3.5 s one bullet every 0.7 s with a new
picture each time / 3.5-7.0 s all five bullets hold, then the ticket tears.
Pictures: real photos only (Pexels free licence, see credits.md). Music: AdobeStock_511566983
"Summer Journey Pop" time-stretched from 93.75 to 85.7 BPM so one beat = 0.7 s = one bullet.
Travel times are estimates from London (the script asks for them but gives none); marked with "≈"."""
import os, sys, subprocess, wave
from functools import lru_cache
import numpy as np
import cv2
from PIL import Image, ImageDraw, ImageFont, ImageFilter

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "R04"))
import render_r04 as r                       # window(), grade(), ease(), ease_out(), _shadowed(), make_logo()

PH = os.path.join(HERE, "photos")
SRC = os.path.join(HERE, "src")
OUT = os.path.join(HERE, "out")
W, H, FPS, SR = r.W, r.H, 30, 48000
HOOK, STEP, NC = 3.0, 7.0, 12
DUR = HOOK + STEP * NC + 3.0                 # 90 s
T_END = HOOK + STEP * NC
BEAT = 0.7

FD = "/usr/share/fonts/opentype/inter/"
HEAVY, BOLD = FD + "InterDisplay-Black.otf", FD + "Inter-Bold.otf"
SERIF = os.path.join(r.BRAND, "playfair-display-latin-600-italic.woff")
MONO = os.path.join(r.BRAND, "ibm-plex-mono-latin-500-normal.woff")
EMOJI = "/usr/share/fonts/truetype/noto/NotoColorEmoji.ttf"
F = lambda p, s: ImageFont.truetype(p, s)
RED, AMBER, INK, BLUSH, WHITE = (233, 36, 0), (255, 168, 1), (23, 23, 23), (255, 237, 233), (255, 255, 255)
GREY = (120, 112, 110)

# month, city, flag, code, travel time (estimate from London), five bullets (emoji, text: script word for word)
PLACES = [
    ("JAN", "Cape Town", "🇿🇦", "CPT", "≈ 11h 45m", [
        ("🎉", "Minstrel street parade, 2 Jan"), ("📍", "Rainbow houses of Bo-Kaap"),
        ("🐧", "Meet the penguins at Boulders Beach"), ("🍴", "Gatsby: a giant chip-stuffed sandwich"),
        ("💡", "Take the cable car up Table Mountain")]),
    ("FEB", "Rio de Janeiro", "🇧🇷", "GIG", "≈ 11h 50m", [
        ("🎉", "Carnival, 5–9 Feb"), ("📍", "Hilltop Santa Teresa"), ("💃", "Join a free street party (bloco)"),
        ("🍴", "Feijoada: black bean and pork stew"), ("💡", "Selarón Steps at 6am, no crowds")]),
    ("MAR", "Dublin", "🇮🇪", "DUB", "≈ 1h 20m", [
        ("🎉", "St Patrick’s Festival, 13–17 March"), ("📍", "Howth cliffs, 30 min by train"),
        ("🎻", "Live trad music at The Cobblestone"), ("🍴", "Seafood chowder and brown bread"),
        ("💡", "The big parade is on the 17th")]),
    ("APR", "Bangkok", "🇹🇭", "BKK", "≈ 11h 30m", [
        ("🎉", "Songkran water fight, 13–15 April"), ("📍", "Silom Road or Khao San Road"),
        ("🛕", "Start the morning at Wat Pho"), ("🍴", "Mango sticky rice"), ("💡", "Buy a waterproof phone pouch")]),
    ("MAY", "Gloucester", "🇬🇧", "GLO", "≈ 2h by train", [
        ("🎉", "Cheese rolling race, 31 May"), ("📍", "Super-steep Cooper’s Hill"),
        ("🏰", "Walk the cathedral’s film-famous cloisters"), ("🍴", "Double Gloucester cheese"),
        ("💡", "Races start around noon. Come early")]),
    ("JUN", "Lisbon", "🇵🇹", "LIS", "≈ 2h 40m", [
        ("🎉", "Santo António street party, 12 June"), ("📍", "The lanes of Alfama"),
        ("🌅", "Sunset at Miradouro da Graça"), ("🍴", "Grilled sardines and cherry ginjinha"),
        ("💡", "Day trip: Sintra, 45 min by train")]),
    ("JUL", "Tromsø", "🇳🇴", "TOS", "≈ 3h 30m", [
        ("🎉", "Midnight sun until about 22 July"), ("📍", "Mount Storsteinen by cable car"),
        ("🛶", "Go kayaking at midnight"), ("🍴", "Arctic king crab"), ("💡", "Climb the 1,200 Sherpa steps, ride down")]),
    ("AUG", "Buñol and Valencia", "🇪🇸", "VLC", "≈ 2h 20m", [
        ("🎉", "La Tomatina tomato fight, 25 Aug"), ("📍", "Futuristic City of Arts and Sciences"),
        ("🚤", "Boat trip on Albufera lake"), ("🍴", "Paella in El Palmar, then iced horchata"),
        ("💡", "You need a ticket. Book early")]),
    ("SEP", "Munich", "🇩🇪", "MUC", "≈ 1h 50m", [
        ("🎉", "Oktoberfest, 18 Sept–3 Oct"), ("📍", "Viktualienmarkt food stalls"),
        ("🏄", "Watch surfers ride a river in the city"), ("🍴", "Hendl: crispy roast half-chicken"),
        ("💡", "Entry is free. Arrive before 11am")]),
    ("OCT", "Jaipur", "🇮🇳", "JAI", "≈ 11h · 1 stop", [
        ("🎉", "Diwali, 29 Oct"), ("📍", "Glowing Johari Bazaar and Hawa Mahal"),
        ("🏰", "Amber Fort early in the morning"), ("🍴", "Pyaaz kachori and a thick lassi"),
        ("💡", "See the whole city lit from Nahargarh Fort")]),
    ("NOV", "Mexico City", "🇲🇽", "MEX", "≈ 11h 45m", [
        ("🎉", "Day of the Dead, 1–2 Nov"), ("📍", "Giant altar in the Zócalo"),
        ("🕯️", "Candlelit cemetery night in Mixquic"), ("🍴", "Pan de muerto and hot chocolate"),
        ("💡", "Come days early for the big parade")]),
    ("DEC", "Sydney", "🇦🇺", "SYD", "≈ 22h · 1 stop", [
        ("🎉", "Harbour fireworks, 31 Dec"), ("📍", "Christmas Day on Bondi Beach"),
        ("🥾", "Bondi to Coogee cliff walk, 6 km"), ("🍴", "Prawns at the new Sydney Fish Market"),
        ("💡", "Many fireworks spots are free")]),
]

# five pictures per place (one per bullet), plus hook and end: filled from photos/ (see credits.md)
from photos_bp27 import PICS                 # {"CPT": [(file, cx, cy), x5], "HOOK": [...], "END": [...]}

# ---------------------------------------------------------------- timing
BUL = [0.5 + k * BEAT for k in range(5)]     # bullet pops (place time)
TEAR = 6.1                                   # stub rips on a beat, card leaves by 7.0


def place_at(t):
    if t < HOOK:
        return "HOOK", t
    if t >= T_END:
        return "END", t - T_END
    n = int((t - HOOK) // STEP)
    return n, t - HOOK - n * STEP


# ---------------------------------------------------------------- pictures
@lru_cache(maxsize=10)
def load(name):
    im = cv2.imread(os.path.join(PH, name))
    h, w = im.shape[:2]
    if h > 2400:
        im = cv2.resize(im, (int(w * 2400 / h), 2400), interpolation=cv2.INTER_AREA)
    return im


def background(t):
    p, lt = place_at(t)
    if p == "HOOK":
        pics, starts = PICS["HOOK"], [0.0]
    elif p == "END":
        pics, starts = PICS["END"], [0.0]
    else:
        pics, starts = PICS[PLACES[p][3]], [0.0] + BUL[1:]
    k = max(i for i, s in enumerate(starts) if lt >= s)
    name, cx, cy = pics[min(k, len(pics) - 1)]
    seg_t = lt - starts[k]
    seg_len = (starts[k + 1] if k + 1 < len(starts) else (3.0 if p in ("HOOK", "END") else STEP)) - starts[k]
    drift = 1.05 + 0.07 * r.ease(seg_t / max(seg_len, 0.1))
    punch = 1 + 0.10 * (1 - r.ease_out(seg_t / 0.28)) if (seg_t < 0.28 and (k > 0 or p not in ("HOOK",))) else 1.0
    fr = r.window(load(name), cx, cy, drift * punch, 0.0, 0.03 * (1 - r.ease_out(seg_t / 0.2)) if seg_t < 0.2 else 0.0)
    fr = r.grade(fr)
    if p in ("HOOK", "END"):                 # pale smoke / bright window: deepen so the type reads
        fr = (fr.astype(np.float32) * 0.62).astype(np.uint8)
    return fr


# ---------------------------------------------------------------- type helpers
def emoji_img(e, size):
    f = F(EMOJI, 109)
    im = Image.new("RGBA", (180, 150), (0, 0, 0, 0))
    ImageDraw.Draw(im).text((10, 10), e, font=f, embedded_color=True)
    im = im.crop(im.getbbox())
    return im.resize((int(im.width * size / im.height), size), Image.LANCZOS)


def text_w(d, s, f):
    return d.textlength(s, font=f)


def shadowed(layer, blur=16, alpha=0.45, off=(0, 10)):
    return r._shadowed(layer, blur=blur, alpha=alpha, off=off)


TW, TH, TX, TY = 870, 380, 60, 236           # ticket (right edge 930: clear of the IG buttons)
STUB = 230


def ticket(place):
    mon, city, flag, code, travel, _ = place
    idx = [p[0] for p in PLACES].index(mon) + 1
    im = Image.new("RGBA", (TW, TH), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)
    main_w = TW - STUB
    d.rounded_rectangle((0, 0, TW - 1, TH - 1), 30, fill=WHITE + (255,))
    d.rounded_rectangle((0, 0, TW - 1, 70), 30, fill=RED + (255,))
    d.rectangle((0, 40, TW - 1, 70), fill=RED + (255,))
    fm = F(MONO, 27)
    d.text((32, 22), "BOARDING PASS", font=fm, fill=WHITE)
    d.text((main_w - 28, 22), "2027", font=fm, fill=WHITE, anchor="ra")
    d.text((main_w + STUB / 2, 22), f"{idx:02d} / 12", font=fm, fill=WHITE, anchor="ma")
    # perforation between main part and stub, with notches
    for y in range(86, TH - 14, 22):
        d.line((main_w, y, main_w, y + 11), fill=(200, 190, 188), width=3)
    for cy in (0, TH):
        d.ellipse((main_w - 18, cy - 18, main_w + 18, cy + 18), fill=(0, 0, 0, 0))
    # codes
    fc = F(HEAVY, 100)
    d.text((32, 96), "LON", font=fc, fill=INK)
    lw = text_w(d, "LON", fc)
    d.text((main_w - 32, 96), code, font=fc, fill=INK, anchor="ra")
    cw = text_w(d, code, fc)
    pl = emoji_img("✈️", 54)
    mid = (32 + lw + (main_w - 32 - cw)) / 2
    d.line((32 + lw + 18, 152, main_w - 32 - cw - 18, 152), fill=(210, 200, 198), width=3)
    im.alpha_composite(pl, (int(mid - pl.width / 2), 152 - pl.height // 2))
    fl = F(MONO, 21)
    d.text((34, 212), "LONDON", font=fl, fill=GREY)
    d.text((main_w - 32, 212), city.upper() if len(city) < 16 else code, font=fl, fill=GREY, anchor="ra")
    # city + flag
    fs = F(SERIF, 56 if len(city) < 14 else 48)
    d.text((30, 252), city, font=fs, fill=RED)
    sw = text_w(d, city, fs)
    fg = emoji_img(flag, 44)
    im.alpha_composite(fg, (int(30 + sw + 16), 268))
    d.text((34, 334), "TRAVEL TIME", font=fl, fill=GREY)
    d.text((34 + text_w(d, "TRAVEL TIME", fl) + 18, 326), travel, font=F(BOLD, 32), fill=INK)
    # stub: month
    d.text((main_w + STUB / 2, 104), "MONTH", font=fl, fill=GREY, anchor="ma")
    d.text((main_w + STUB / 2, 138), mon, font=F(HEAVY, 104), fill=RED, anchor="ma")
    bw = STUB - 70
    for i in range(14):                      # barcode-style rule (decorative strip of the stub)
        x = main_w + 35 + i * bw / 14
        d.rectangle((x, 290, x + (4 if i % 3 else 8), 340), fill=INK)
    return im


def pill(emoji, text):
    f = F(BOLD, 40)
    d = ImageDraw.Draw(Image.new("RGBA", (1, 1)))
    maxw = TW - 120
    words, lines, cur = text.split(), [], ""
    for w_ in words:
        t2 = (cur + " " + w_).strip()
        if text_w(d, t2, f) <= maxw:
            cur = t2
        else:
            lines.append(cur); cur = w_
    lines.append(cur)
    lh = 52
    h = 34 + lh * len(lines)
    w = int(min(TW, 116 + max(text_w(d, l, f) for l in lines) + 30))
    im = Image.new("RGBA", (w, h), (0, 0, 0, 0))
    dd = ImageDraw.Draw(im)
    dd.rounded_rectangle((0, 0, w - 1, h - 1), 28, fill=(255, 255, 255, 246))
    em = emoji_img(emoji, 50)
    if em.width > 56:                        # wide emoji (boat, kayak): fit the 56 px slot
        em = em.resize((56, max(1, int(em.height * 56 / em.width))), Image.LANCZOS)
    im.alpha_composite(em, (28 + (56 - em.width) // 2, (h - em.height) // 2))
    y = 17
    for l in lines:
        dd.text((96, y + 2), l, font=f, fill=INK); y += lh
    return shadowed(im, blur=14, alpha=0.35, off=(0, 8))


LOGO = r.make_logo(300)
TICKETS = [ticket(p) for p in PLACES]
TICKET_SH = [shadowed(tk, blur=22, alpha=0.45, off=(0, 14)) for tk in TICKETS]
PILLS = [[pill(e, s) for e, s in p[5]] for p in PLACES]


def big(text, font, fill):
    d = ImageDraw.Draw(Image.new("RGBA", (1, 1)))
    x0, y0, x1, y1 = d.textbbox((0, 0), text, font=font)
    im = Image.new("RGBA", (x1 - x0 + 80, y1 - y0 + 80), (0, 0, 0, 0))
    ImageDraw.Draw(im).text((40 - x0, 40 - y0), text, font=font, fill=fill)
    return shadowed(im, blur=14, alpha=0.6, off=(0, 6))


def with_emoji(text, emoji, font, fill, esize):
    t = big(text, font, fill)
    e = emoji_img(emoji, esize)
    im = Image.new("RGBA", (t.width + e.width + 10, max(t.height, e.height + 40)), (0, 0, 0, 0))
    im.alpha_composite(t, (0, (im.height - t.height) // 2))
    im.alpha_composite(e, (t.width - 30, (im.height - e.height) // 2 - 2))
    return im


HOOK_TXT = [big("People will throw", F(HEAVY, 92), WHITE), big("tomatoes at you.", F(HEAVY, 92), WHITE),
            big("And you’ll book", F(SERIF, 96), AMBER), with_emoji("a flight for it.", "🍅", F(SERIF, 96), AMBER, 84)]
END_TXT = [big("12 flights.", F(HEAVY, 128), WHITE), big("1 suitcase.", F(HEAVY, 128), AMBER),
           with_emoji("Which one are you boarding?", "🎫", F(SERIF, 58), WHITE, 58)]


def handle_box():
    f = F(HEAVY, 60)
    d = ImageDraw.Draw(Image.new("RGBA", (1, 1)))
    w = int(text_w(d, "@sunset_weekly", f)) + 64
    im = Image.new("RGBA", (w, 100), (0, 0, 0, 0))
    dd = ImageDraw.Draw(im)
    dd.rectangle((0, 0, w, 100), fill=RED + (255,))
    dd.text((32, 50), "@sunset_weekly", font=f, fill=WHITE, anchor="lm")
    return shadowed(im)


HANDLE = handle_box()


def pop(t, t0, dur=0.18):
    k = r.ease_out((t - t0) / dur)
    return 0.86 + 0.14 * k, min(1.0, k * 1.3)


def put(ov, img, x, y, s=1.0, a=1.0, anchor="l", rot=0.0):
    if s != 1.0:
        img = img.resize((max(1, int(img.width * s)), max(1, int(img.height * s))), Image.BICUBIC)
    if rot:
        img = img.rotate(rot, Image.BICUBIC, expand=True)
    if a < 1.0:
        img = img.copy(); img.putalpha(img.getchannel("A").point(lambda v: int(v * max(a, 0))))
    xx = int(x - img.width / 2) if anchor == "c" else int(x)
    ov.alpha_composite(img, (xx, int(y - img.height / 2)))


def overlay(t):
    ov = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    p, lt = place_at(t)
    if p == "HOOK":
        put(ov, LOGO, W // 2, 300, anchor="c")
        for img, t0, y in zip(HOOK_TXT, (0.1, 0.1 + BEAT, 1.4, 1.4 + BEAT), (800, 900, 1070, 1180)):
            if lt >= t0:
                s, a = pop(lt, t0)
                put(ov, img, W // 2, y, s, a, anchor="c")
        return ov
    if p == "END":
        put(ov, LOGO, W // 2, 330, 1.0, min(1, lt / 0.3), anchor="c")
        for img, t0, y in zip(END_TXT, (0.0, 0.5, 1.2), (760, 900, 1060)):
            if lt >= t0:
                s, a = pop(lt, t0)
                put(ov, img, W // 2, y, s, a, anchor="c")
        if lt >= 1.9:
            s, a = pop(lt, 1.9)
            put(ov, HANDLE, W // 2, 1220, s, a, anchor="c")
        return ov
    # ticket: slides in from the right, holds, then the stub rips off and the card leaves
    k_in = r.ease_out(lt / 0.45)
    x = TX + (1 - k_in) * 1000
    out_k = r.ease(max(0.0, (lt - TEAR - 0.25) / 0.55))
    x -= out_k * 1200
    tk, sh = TICKETS[p], TICKET_SH[p]
    main_w = TW - STUB
    if lt < TEAR:
        put(ov, sh, x - (sh.width - TW) / 2, TY + TH / 2 + 7)
    else:
        rk = r.ease_out((lt - TEAR) / 0.5)
        main = sh.crop((0, 0, (sh.width - TW) // 2 + main_w, sh.height))
        put(ov, main, x - (sh.width - TW) / 2, TY + TH / 2 + 7)
        stub = tk.crop((main_w, 0, TW, TH))
        put(ov, stub, TX + main_w + 40 * rk, TY + TH / 2 + 260 * rk * rk, 1.0, 1 - rk, rot=-16 * rk)
    # bullets
    y = TY + TH + 46
    for i, (pl, t0) in enumerate(zip(PILLS[p], BUL)):
        if lt >= t0:
            s, a = pop(lt, t0)
            slide = (1 - r.ease_out((lt - t0) / 0.22)) * -40
            put(ov, pl, TX - 14 + slide - out_k * 1200 * (1 + 0.08 * i), y + pl.height / 2, s, a)
        y += pl.height - 6
    return ov


# ---------------------------------------------------------------- audio
MUSIC, STRETCH = "music_journey_511566983.wav", 0.64 / 0.70


def audio(dur):
    st = os.path.join(OUT, "music_stretched.wav")
    if not os.path.exists(st):
        subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", os.path.join(SRC, MUSIC), "-af", f"atempo={STRETCH:.5f}",
                        "-ar", str(SR), "-ac", "2", st], check=True)
    raw = subprocess.run(["ffmpeg", "-v", "error", "-i", st, "-f", "f32le", "-ac", "2", "-ar", str(SR), "-"],
                         capture_output=True).stdout
    x = np.frombuffer(raw, np.float32).reshape(-1, 2)
    off = int(MUSIC_OFF * SR)
    n = int(dur * SR)
    m = x[off:off + n].copy()
    if len(m) < n:
        m = np.vstack([m, np.zeros((n - len(m), 2), np.float32)])
    t = np.arange(n) / SR
    env = np.minimum(t / 0.4, 1) * np.clip((dur - t) / 2.2, 0, 1) ** 1.3
    return m * env[:, None]


MUSIC_OFF = float(os.environ.get("BP27_MUSIC_OFF", "13.41"))


def main():
    preview = len(sys.argv) > 1 and sys.argv[1] == "preview"
    dur = 10.0 if preview else DUR
    os.makedirs(OUT, exist_ok=True)
    wav = os.path.join(OUT, "bp27_audio.wav")
    a = audio(dur)
    a /= max(np.abs(a).max(), 1e-6)
    with wave.open(wav, "wb") as wf:
        wf.setnchannels(2); wf.setsampwidth(2); wf.setframerate(SR)
        wf.writeframes((a * 0.9 * 32767).astype(np.int16).tobytes())
    out = os.path.join(OUT, "BP27_preview.mp4" if preview else "Boarding_Pass_2027.mp4")
    enc = subprocess.Popen(["ffmpeg", "-v", "error", "-y", "-f", "rawvideo", "-pix_fmt", "bgr24", "-s", f"{W}x{H}",
                            "-r", str(FPS), "-i", "-", "-c:v", "libx264", "-preset", "medium", "-crf", "19",
                            "-pix_fmt", "yuv420p", "-an", out + ".v.mp4"], stdin=subprocess.PIPE)
    for i in range(int(dur * FPS)):
        t = i / FPS
        fr = background(t)
        o = np.array(overlay(t)).astype(np.float32)
        al = o[..., 3:4] / 255
        fr = (fr * (1 - al) + o[..., :3][..., ::-1] * al).astype(np.uint8)
        enc.stdin.write(fr.tobytes())
    enc.stdin.close(); enc.wait()
    chain = "highpass=f=30,acompressor=threshold=-20dB:ratio=2.5:attack=5:release=150:makeup=1"
    rr = subprocess.run(["ffmpeg", "-hide_banner", "-i", wav, "-af", chain + ",ebur128", "-f", "null", "-"],
                        capture_output=True, text=True).stderr
    i_lufs = float([l for l in rr.splitlines() if l.strip().startswith("I:")][-1].split()[1])
    subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", out + ".v.mp4", "-i", wav, "-map", "0:v", "-map", "1:a",
                    "-c:v", "copy", "-af",
                    f"{chain},volume={-14 - i_lufs:.2f}dB,alimiter=limit=0.70:attack=1:release=60:level=false",
                    "-c:a", "aac", "-b:a", "192k", "-ar", "48000", "-movflags", "+faststart", "-shortest", out],
                   check=True)
    os.remove(out + ".v.mp4")
    print("wrote", out, "measured", i_lufs)


if __name__ == "__main__":
    main()
