"""S01 · Greece static post, 1080x1350 — reuses the C02 brand helpers."""
import os, sys
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "C02"))
import make_c02 as b
from PIL import ImageDraw

im = b.shade(b.cover_fit(os.path.join(HERE, "photos", "thira_333973283.jpg"), b.W, b.H, (0.5, 0.6)),
             top=0.18, bottom=0.48, strength=0.8).convert("RGBA")
im.alpha_composite(b.logo_chip(250), (80, 60))
d = ImageDraw.Draw(im)
ft, fs = b.font(b.LEMON, 80), b.font(b.INTER, 40)
lines = ["YOUR NEXT CHAPTER", "STARTS IN GREECE"]
y = b.H - 110 - 54 - 52 - len(lines) * 90
b.tag(d, 80, y - 80, "DESTINATIONS")
for l in lines:
    d.text((80, y), l, font=ft, fill=(255, 255, 255)); y += 90
d.rectangle((80, y + 14, 200, y + 22), fill=b.AMBER)
d.text((80, y + 52), "Santorini, summer 2027", font=fs, fill=(255, 255, 255))
im.convert("RGB").save(os.path.join(HERE, "S01_greece.jpg"), quality=92)
