"""Shared synth instruments and helpers for the promo soundtracks."""

import numpy as np
from scipy.signal import butter, fftconvolve, sosfilt, sosfilt_zi

SR = 44100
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




def pad(freqs, d):
    """Warm detuned saw chord with slow attack/release (corporate pad)."""
    n = int(d * SR)
    t = np.arange(n) / SR
    x = np.zeros(n)
    for f in freqs:
        for det in (-0.12, 0.0, 0.12):
            x += 2 * ((t * f * (1 + det / 100 * 3)) % 1) - 1
    x = filt(x / (len(freqs) * 3), "lowpass", 1600)
    a = np.minimum(t / 0.35, 1) * np.minimum((d - t) / 0.4, 1)
    return x * np.clip(a, 0, 1)


def pluck(freq, d=0.25):
    n = int(d * SR)
    t = np.arange(n) / SR
    x = np.sign(np.sin(2 * np.pi * freq * t)) * 0.5 + np.sin(2 * np.pi * freq * 2 * t) * 0.3
    return filt(x, "lowpass", 2400) * env_exp(n, 14)


def glitch(d=0.12):
    """Digital glitch: bit-crushed, stuttering noise burst."""
    n = int(d * SR)
    x = rng.uniform(-1, 1, n)
    hold = 40
    x = np.repeat(x[::hold], hold)[:n]
    gate = (np.floor(np.arange(n) / (SR * 0.018)) % 2 == 0).astype(float)
    tone = np.sign(np.sin(2 * np.pi * 1800 * np.arange(n) / SR)) * 0.4
    return (x * 0.6 + tone) * gate * env_exp(n, 18) * 0.7
