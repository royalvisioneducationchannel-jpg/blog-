"""Tiny SVG helper for hand-placed diagrams (DFD, use case, sequence)."""
import math, html
GREEN='#123D2A'; GOLD='#9A7410'; INK='#1A2420'; LINE='#1E3A2F'; MIST='#E7EEE8'; CREAM='#FBF3DE'; GREY='#46524C'
class SVG:
    def __init__(s, w, h):
        s.w, s.h, s.el, s.nodes = w, h, [], {}
    def add(s, x): s.el.append(x)
    def text(s, x, y, t, size=15, color=INK, anchor='middle', weight='normal', halo=False, italic=False):
        lines = t.split('\n'); lh = size * 1.18; y0 = y - (len(lines) - 1) * lh / 2
        st = 'paint-order:stroke;stroke:#fff;stroke-width:5px;stroke-linejoin:round;' if halo else ''
        for i, l in enumerate(lines):
            s.add(f'<text x="{x:.1f}" y="{y0 + i*lh:.1f}" font-size="{size}" fill="{color}" text-anchor="{anchor}" dominant-baseline="central" font-weight="{weight}" font-style="{"italic" if italic else "normal"}" style="{st}">{html.escape(l)}</text>')
    # nodes ---------------------------------------------------------
    def process(s, k, x, y, label, r=86, fs=15):
        s.nodes[k] = ('c', x, y, r)
        s.add(f'<circle cx="{x}" cy="{y}" r="{r}" fill="{GREEN}"/>'); s.text(x, y, label, fs, '#fff')
    def entity(s, k, x, y, label, w=210, h=66, kind='ext', fs=16):
        s.nodes[k] = ('r', x, y, w/2, h/2)
        fill, col = (MIST, GREEN) if kind == 'ext' else (CREAM, GOLD)
        s.add(f'<rect x="{x-w/2}" y="{y-h/2}" width="{w}" height="{h}" fill="{fill}" stroke="{col}" stroke-width="2.4"/>'); s.text(x, y, label, fs)
    def store(s, k, x, y, sid, label, w=260, h=50, fs=15):
        s.nodes[k] = ('r', x, y, w/2, h/2)
        x0, y0 = x - w/2, y - h/2
        s.add(f'<rect x="{x0}" y="{y0}" width="{w}" height="{h}" fill="#fff" stroke="none"/>')
        s.add(f'<path d="M{x0+w} {y0} H{x0} V{y0+h} H{x0+w}" fill="none" stroke="{GREY}" stroke-width="2"/>')
        s.add(f'<line x1="{x0+60}" y1="{y0}" x2="{x0+60}" y2="{y0+h}" stroke="{GREY}" stroke-width="2"/>')
        s.text(x0 + 30, y, sid, fs-1, weight='bold'); s.text(x0 + 60 + (w-60)/2, y, label, fs)
    def edge_pt(s, k, tx, ty):
        n = s.nodes[k]
        if n[0] == 'c':
            _, x, y, r = n; d = math.hypot(tx-x, ty-y) or 1; return x + (tx-x)/d*r, y + (ty-y)/d*r
        _, x, y, hw, hh = n; dx, dy = tx-x, ty-y
        if dx == 0 and dy == 0: return x, y
        t = min(hw/abs(dx) if dx else 1e9, hh/abs(dy) if dy else 1e9); return x + dx*t, y + dy*t
    def center(s, k): n = s.nodes[k]; return n[1], n[2]
    def arrow(s, a, b, label='', off=0, lpos=0.5, ldx=0, ldy=0, via=None, size=13, dashed=False):
        size = getattr(s, 'lsize', size)
        ax, ay = s.center(a); bx, by = s.center(b)
        if via is None:
            dx, dy = bx-ax, by-ay; d = math.hypot(dx, dy); nx, ny = -dy/d*off, dx/d*off
            p1 = s.edge_pt(a, bx+nx, by+ny); p2 = s.edge_pt(b, ax+nx, ay+ny)
            p1 = (p1[0]+nx, p1[1]+ny); p2 = (p2[0]+nx, p2[1]+ny)
            path = f'M{p1[0]:.1f} {p1[1]:.1f} L{p2[0]:.1f} {p2[1]:.1f}'
            lx, ly = p1[0] + (p2[0]-p1[0])*lpos, p1[1] + (p2[1]-p1[1])*lpos
        else:
            cx, cy = via; p1 = s.edge_pt(a, cx, cy); p2 = s.edge_pt(b, cx, cy)
            path = f'M{p1[0]:.1f} {p1[1]:.1f} Q{cx} {cy} {p2[0]:.1f} {p2[1]:.1f}'
            t = lpos; lx = (1-t)**2*p1[0] + 2*(1-t)*t*cx + t*t*p2[0]; ly = (1-t)**2*p1[1] + 2*(1-t)*t*cy + t*t*p2[1]
        da = ' stroke-dasharray="8 6"' if dashed else ''
        s.add(f'<path d="{path}" fill="none" stroke="{LINE}" stroke-width="2"{da} marker-end="url(#ah)"/>')
        if label: s.text(lx + ldx, ly + ldy, label, size, GREY, halo=True)
    def render(s, title=''):
        defs = f'<defs><marker id="ah" viewBox="0 0 10 10" refX="9" refY="5" markerUnits="userSpaceOnUse" markerWidth="15" markerHeight="13" orient="auto-start-reverse"><path d="M0 0 L10 5 L0 10 z" fill="{LINE}"/></marker><marker id="open" viewBox="0 0 12 12" refX="11" refY="6" markerUnits="userSpaceOnUse" markerWidth="16" markerHeight="16" orient="auto"><path d="M1 1 L11 6 L1 11" fill="none" stroke="{LINE}" stroke-width="1.6"/></marker></defs>'
        body = '\n'.join(s.el)
        return f'<svg xmlns="http://www.w3.org/2000/svg" width="{s.w}" height="{s.h}" viewBox="0 0 {s.w} {s.h}" font-family="Helvetica, Arial, sans-serif"><rect width="100%" height="100%" fill="#fff"/>{defs}{body}</svg>'

def _point(s, k, x, y):
    s.nodes[k] = ('r', x, y, 0.001, 0.001)
SVG.point = _point
def _tall(s, k, x0, y0, w, h, label, kind='ext'):
    fill, col = (MIST, GREEN) if kind == 'ext' else (CREAM, GOLD)
    s.nodes[k] = ('r', x0 + w/2, y0 + h/2, w/2, h/2)
    s.add(f'<rect x="{x0}" y="{y0}" width="{w}" height="{h}" fill="{fill}" stroke="{col}" stroke-width="2.6"/>')
    cx, cy = x0 + w/2, y0 + h/2
    s.add(f'<text x="{cx}" y="{cy}" font-size="{getattr(s,'tsize',26)}" font-weight="bold" fill="{INK}" text-anchor="middle" dominant-baseline="central" transform="rotate(-90 {cx} {cy})">{label}</text>')
SVG.tall = _tall
def _h(s, x1, y, x2, label='', size=15, above=True, lpos=0.5):
    size = getattr(s, 'lsize', size); d = size*0.5 + 8
    s.add(f'<path d="M{x1} {y} L{x2} {y}" stroke="{LINE}" stroke-width="2.6" fill="none" marker-end="url(#ah)"/>')
    if label:
        n = label.count('\n'); s.text(x1 + (x2-x1)*lpos, y + (-(d + n*size*0.59) if above else (d + n*size*0.59)), label, size, GREY, halo=True)
SVG.hl = _h
def _line(s, x1, y1, x2, y2, label='', size=15, ldx=0, ldy=0, lpos=0.5):
    size = getattr(s, 'lsize', size)
    s.add(f'<path d="M{x1} {y1} L{x2} {y2}" stroke="{LINE}" stroke-width="2.6" fill="none" marker-end="url(#ah)"/>')
    if label: s.text(x1 + (x2-x1)*lpos + ldx, y1 + (y2-y1)*lpos + ldy, label, size, GREY, halo=True)
SVG.line = _line
