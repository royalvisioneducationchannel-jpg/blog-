#!/usr/bin/env bash
# Usage: encode.sh <frames_dir> <out.mp4> [fps]
# Encodes f0000.png... frames to a film-grain-friendly MP4 and writes a 6-frame contact sheet for QA.
set -euo pipefail
FRAMES="$1"; OUT="$2"; FPS="${3:-24}"
ffmpeg -y -loglevel error -framerate "$FPS" -i "$FRAMES/f%04d.png" \
  -c:v libx264 -preset slow -crf 14 -tune grain -pix_fmt yuv420p -movflags +faststart "$OUT"
N=$(ls "$FRAMES" | wc -l)
SEL=""; for k in 0 1 2 3 4 5; do n=$(( k * (N - 1) / 5 )); SEL="${SEL:+$SEL+}eq(n\,$n)"; done
ffmpeg -y -loglevel error -i "$OUT" -vf "select='$SEL',scale=640:-1,tile=3x2" -frames:v 1 -update 1 "${OUT%.*}_contact.png"
echo "Wrote $OUT and ${OUT%.*}_contact.png"
