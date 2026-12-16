"""Synthesizes the ZNS promo soundtrack (music + SFX) in sync with the video.

120 BPM => 1 beat = 0.5s = 15 frames at 30fps. Cue times below match
src/zns/ZnsPromo.tsx. Needs numpy + scipy. Usage:
  python3 scripts/make_zns_audio.py public/zns/soundtrack.wav
"""

import sys
import wave

import numpy as np
from scipy.signal import butter, fftconvolve, sosfilt, sosfilt_zi

SR = 44100
LENGTH = 30.0
BEAT = 0.5
FPS = 30
rng = np.random.default_rng(7)


def f2s(frame):
    return frame / FPS


def noise(dur):
    return rng.uniform(-1, 1, int(dur * SR))


def filt(x, kind, freq):
    sos = butter(4, freq, btype=kind, fs=SR, output="sos")
    return sosfilt(sos, x)


def sweep_filter(x, kind, f_start, f_end, chunk=512):
    """Band/low-pass whose cutoff glides exponentially (for whooshes/risers)."""
    out = np.zeros_like(x)
    n = len(x)
    zi = None
    for i in range(0, n, chunk):
        p = i / max(n - 1, 1)
        f = f_start * (f_end / f_start) ** p
        if kind == "bandpass":
            sos = butter(2, [f * 0.6, min(f * 1.6, SR / 2 - 100)], btype="bandpass", fs=SR, output="sos")
        else:
            sos = butter(2, min(f, SR / 2 - 100), btype=kind, fs=SR, output="sos")
        if zi is None:
            zi = sosfilt_zi(sos) * 0
        out[i : i + chunk], zi = sosfilt(sos, x[i : i + chunk], zi=zi)
    return out


def env_exp(n, decay):
    t = np.arange(n) / SR
    return np.exp(-t * decay)


def reverb(x, seconds=1.6, mix=0.35):
    ir = noise(seconds) * env_exp(int(seconds * SR), 4.0)
    ir = filt(ir, "lowpass", 6000)
    wet = fftconvolve(x, ir)[: len(x)]
    wet /= np.max(np.abs(wet)) + 1e-9
    return x * (1 - mix) + wet * mix * np.max(np.abs(x))


# ---- instruments ---------------------------------------------------------

def kick():
    n = int(0.45 * SR)
    t = np.arange(n) / SR
    freq = 45 + 115 * np.exp(-t * 32)
    body = np.sin(2 * np.pi * np.cumsum(freq) / SR) * env_exp(n, 7)
    click = filt(noise(0.45), "highpass", 3000) * env_exp(n, 220) * 0.4
    return np.tanh((body + click) * 1.6)


def clap():
    n = int(0.3 * SR)
    x = filt(noise(0.3), "bandpass", [900, 3200])
    e = np.zeros(n)
    for off in (0, 0.011, 0.022):
        s = int(off * SR)
        e[s:] += env_exp(n - s, 28 if off < 0.02 else 14)
    return x * e * 0.8


def hat(open_=False):
    d = 0.25 if open_ else 0.06
    n = int(d * SR)
    return filt(noise(d), "highpass", 7500) * env_exp(n, 12 if open_ else 70) * 0.35


def impact():
    d = 2.2
    n = int(d * SR)
    t = np.arange(n) / SR
    freq = 32 + 70 * np.exp(-t * 6)
    boom = np.sin(2 * np.pi * np.cumsum(freq) / SR) * env_exp(n, 2.2)
    crunch = filt(noise(d), "lowpass", 2500) * env_exp(n, 9) * 0.6
    crash = filt(noise(d), "highpass", 4500) * env_exp(n, 2.5) * 0.25
    return reverb(np.tanh((boom * 1.3 + crunch + crash) * 1.4), 1.8, 0.3)


def whoosh(d=0.45, up=True):
    x = noise(d)
    x = sweep_filter(x, "bandpass", 300 if up else 4000, 4000 if up else 300)
    n = len(x)
    t = np.linspace(0, 1, n)
    e = np.sin(np.pi * t) ** 2
    return x * e * 0.9


def riser(d):
    n = int(d * SR)
    t = np.arange(n) / SR
    tone_f = 180 * (2200 / 180) ** (t / d)
    tone = np.sign(np.sin(2 * np.pi * np.cumsum(tone_f) / SR)) * 0.08
    hiss = sweep_filter(noise(d), "bandpass", 400, 9000) * 0.7
    e = (t / d) ** 2.2
    return (tone + hiss) * e


def tick():
    n = int(0.12 * SR)
    t = np.arange(n) / SR
    body = np.sin(2 * np.pi * 180 * t) * env_exp(n, 40)
    snap = filt(noise(0.12), "bandpass", [1500, 6000]) * env_exp(n, 90) * 0.6
    return np.tanh((body + snap) * 1.5) * 0.7


def bass_note(freq, d):
    n = int(d * SR)
    t = np.arange(n) / SR
    saw = 2 * ((t * freq) % 1) - 1
    sub = np.sin(2 * np.pi * freq * t)
    x = filt(saw * 0.5 + sub, "lowpass", 380)
    a = np.minimum(t / 0.005, 1)
    return x * a * env_exp(n, 5)


def drone(d):
    n = int(d * SR)
    t = np.arange(n) / SR
    x = sum(2 * ((t * f) % 1) - 1 for f in (55.0, 55.4, 110.3))
    x = filt(x, "lowpass", 260) * (0.7 + 0.3 * np.sin(2 * np.pi * 0.5 * t))
    return x / 3


# ---- arrangement ----------------------------------------------------------

mix = np.zeros(int(LENGTH * SR) + SR)
duck = np.ones_like(mix)


def put(sig, at, gain=1.0):
    s = int(at * SR)
    e = min(s + len(sig), len(mix))
    mix[s:e] += sig[: e - s] * gain


def sidechain(at):
    s = int(at * SR)
    n = int(0.22 * SR)
    curve = 1 - 0.65 * np.exp(-np.arange(n) / SR * 16)
    e = min(s + n, len(duck))
    duck[s:e] = np.minimum(duck[s:e], curve[: e - s])


music = np.zeros_like(mix)


def put_music(sig, at, gain=1.0):
    s = int(at * SR)
    e = min(s + len(sig), len(music))
    music[s:e] += sig[: e - s] * gain


DROP = f2s(120)
END = 29.5

# Intro tension: drone, heartbeat kicks, ticking hats, riser into the drop.
put_music(drone(DROP + 0.5), 0, 0.5)
# Kinetic words (IntroHook) slam on these frames.
for w in (6, 22, 38, 54, 70):
    put(kick(), f2s(w), 0.7)
    put(tick(), f2s(w), 0.6)
for i in range(16, 32):
    put(hat(), i * BEAT / 4, 0.25 + 0.4 * (i / 32))
put(riser(2.2), DROP - 2.2, 0.9)
put(whoosh(0.6, True), DROP - 0.6, 0.8)

# Main groove from the drop until the end.
roots = [55.0, 43.65, 65.41, 49.0]  # A1 F1 C2 G1
t = DROP
beat_i = 0
while t < END - 0.01:
    put(kick(), t, 0.95)
    sidechain(t)
    if beat_i % 2 == 1:
        put(clap(), t, 0.7)
    put(hat(), t + BEAT / 2, 0.5)
    put(hat(), t + BEAT / 4, 0.18)
    put(hat(), t + 3 * BEAT / 4, 0.18)
    if beat_i % 8 == 7:
        put(hat(True), t + BEAT / 2, 0.35)
    root = roots[(beat_i // 4) % 4]
    for k in range(2):
        put_music(bass_note(root * (2 if k else 1), BEAT / 2), t + k * BEAT / 2, 0.55)
    t += BEAT
    beat_i += 1

# Big hits at section changes.
for frame in (120, 390, 570, 750):
    put(impact(), f2s(frame), 1.0)

# Services: a hard cut every 30 frames, each with a whoosh.
for frame in range(210, 391, 30):
    put(whoosh(0.35, frame % 60 == 0), f2s(frame) - 0.2, 0.55)

# Risers into the tier scenes and the end card.
for frame in (390, 570, 750):
    put(riser(1.0), f2s(frame) - 1.0, 0.45)

# Logo tiles slamming in (8 per tier, every 6 frames from scene start + 24).
for start in (390, 570):
    for i in range(8):
        put(tick(), f2s(start + 24 + i * 6), 0.6)

# Final sting.
put(impact(), END, 1.0)

out = mix + music * duck
fade_n = int(0.4 * SR)
cut = int(LENGTH * SR)
out = out[:cut]
out[-fade_n:] *= np.linspace(1, 0, fade_n)
out = np.tanh(out / (np.max(np.abs(out)) + 1e-9) * 1.4)
out = out / np.max(np.abs(out)) * 0.89

stereo = np.stack([out, out], axis=1)
pcm = (stereo * 32767).astype(np.int16)
with wave.open(sys.argv[1], "wb") as w:
    w.setnchannels(2)
    w.setsampwidth(2)
    w.setframerate(SR)
    w.writeframes(pcm.tobytes())
print("wrote", sys.argv[1])
