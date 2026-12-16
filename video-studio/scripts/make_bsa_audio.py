"""Synthesizes the BS Alliance group video soundtrack (music + SFX).

120 BPM => 1 beat = 15 frames at 30fps. Cue frames match src/bsa/BsaVideo.tsx.
Needs numpy + scipy. Usage:
  python3 scripts/make_bsa_audio.py out/bsa.wav
"""

import os
import sys
import wave

import numpy as np

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from synth import (  # noqa: E402
    BEAT,
    SR,
    bass_note,
    clap,
    f2s,
    glitch,
    hat,
    impact,
    kick,
    pad,
    pluck,
    riser,
    tick,
    whoosh,
)

TOTAL_FRAMES = 2490
LENGTH = TOTAL_FRAMES / 30
COMPANY_STARTS = [240 + i * 255 for i in range(8)]
OUTRO = 2280

mix = np.zeros(int(LENGTH * SR) + 3 * SR)
music = np.zeros_like(mix)
duck = np.ones_like(mix)


def put(sig, at, gain=1.0, buf=None):
    buf = mix if buf is None else buf
    s = int(at * SR)
    e = min(s + len(sig), len(buf))
    buf[s:e] += sig[: e - s] * gain


def sidechain(at):
    s = int(at * SR)
    n = int(0.22 * SR)
    curve = 1 - 0.6 * np.exp(-np.arange(n) / SR * 16)
    e = min(s + n, len(duck))
    duck[s:e] = np.minimum(duck[s:e], curve[: e - s])


# Chords: C - G - Am - F (one bar = 4 beats = 2s)
CHORDS = [
    (130.81, 164.81, 196.0),
    (98.0, 123.47, 146.83),
    (110.0, 130.81, 164.81),
    (87.31, 110.0, 130.81),
]
ROOTS = [65.41, 49.0, 55.0, 43.65]
DROP = f2s(120)
END = f2s(2460)

# Pads through the whole video.
t = 0.0
bar = 0
while t < LENGTH:
    put(pad(CHORDS[bar % 4], 2.1), t, 0.5, music)
    t += 2.0
    bar += 1

# Intro: ticking hats and word hits, riser into the logo drop.
for i in range(16):
    put(hat(), i * BEAT / 2, 0.15 + 0.3 * i / 16)
for w in (8, 23, 38, 53):
    put(kick(), f2s(w), 0.6)
    put(tick(), f2s(w), 0.55)
for w in (68, 98):
    put(impact(), f2s(w), 0.45)
put(riser(2.0), DROP - 2.0, 0.8)
put(whoosh(0.6, True), DROP - 0.6, 0.7)

# Groove from the drop to the final sting.
t = DROP
beat_i = 0
while t < END - 0.01:
    put(kick(), t, 0.85)
    sidechain(t)
    if beat_i % 2 == 1:
        put(clap(), t, 0.55)
    put(hat(), t + BEAT / 2, 0.4)
    put(hat(), t + BEAT / 4, 0.12)
    put(hat(), t + 3 * BEAT / 4, 0.12)
    if beat_i % 8 == 7:
        put(hat(True), t + BEAT / 2, 0.3)
    chord = (beat_i // 4) % 4
    for k in range(2):
        put(bass_note(ROOTS[chord] * (2 if k else 1), BEAT / 2), t + k * BEAT / 2, 0.5, music)
    arp = CHORDS[chord]
    for k in range(2):
        put(pluck(arp[(beat_i * 2 + k) % 3] * 4), t + k * BEAT / 2, 0.12, music)
    t += BEAT
    beat_i += 1

# Section hits.
put(impact(), DROP, 1.0)
for s in COMPANY_STARTS:
    # Shot 1: logo reveal.
    put(whoosh(0.5, True), f2s(s) - 0.45, 0.6)
    put(impact(), f2s(s), 0.7)
    put(glitch(), f2s(s + 22), 0.35)
    # Shot 2: whip-pan, then one hit per service (src/bsa/CompanySection.tsx).
    put(whoosh(0.3, True), f2s(s + 50) - 0.25, 0.55)
    for k in range(4):
        put(kick(), f2s(s + 50 + k * 15), 0.5)
        put(glitch(0.09), f2s(s + 50 + k * 15), 0.4)
        put(tick(), f2s(s + 50 + k * 15), 0.4)
    # Shot 3: whip back, ticks as tagline words rise.
    put(whoosh(0.3, False), f2s(s + 110) - 0.2, 0.5)
    for k in range(4):
        put(tick(), f2s(s + 116 + k * 4), 0.3)
    # Shot 4: lockup hit, contact pills.
    put(riser(0.7), f2s(s + 170) - 0.7, 0.45)
    put(impact(), f2s(s + 170), 0.55)
    put(tick(), f2s(s + 192), 0.4)
    put(tick(), f2s(s + 199), 0.4)

# Outro: title slams, logo row, group logo, final sting.
put(whoosh(0.5, True), f2s(OUTRO) - 0.45, 0.6)
put(impact(), f2s(OUTRO), 0.8)
put(tick(), f2s(OUTRO + 15), 0.6)
for i in range(8):
    put(tick(), f2s(OUTRO + 30 + i * 6), 0.5)
put(impact(), f2s(OUTRO + 90), 0.9)
put(impact(), END, 1.0)

out = mix + music * duck
cut = int(LENGTH * SR)
out = out[:cut]
fade_n = int(0.8 * SR)
out[-fade_n:] *= np.linspace(1, 0, fade_n)
out = np.tanh(out / (np.max(np.abs(out)) + 1e-9) * 1.4)
out = out / np.max(np.abs(out)) * 0.89

pcm = (np.stack([out, out], axis=1) * 32767).astype(np.int16)
with wave.open(sys.argv[1], "wb") as w:
    w.setnchannels(2)
    w.setsampwidth(2)
    w.setframerate(SR)
    w.writeframes(pcm.tobytes())
print("wrote", sys.argv[1])
