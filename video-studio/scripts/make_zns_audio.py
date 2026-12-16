"""Synthesizes the ZNS promo soundtrack (music + SFX) in sync with the video.

120 BPM => 1 beat = 0.5s = 15 frames at 30fps. Cue times below match
src/zns/ZnsIntro.tsx. Needs numpy + scipy. Usage:
  python3 scripts/make_zns_audio.py public/zns/soundtrack.wav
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
    drone,
    f2s,
    hat,
    impact,
    kick,
    riser,
    tick,
    whoosh,
)

LENGTH = 30.0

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
