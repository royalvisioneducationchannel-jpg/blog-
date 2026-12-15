import sys, math, html; sys.path.insert(0, '.')
from svgkit import SVG, GREEN, LINE, INK
exec(open('erd.py').read().split("def label")[0])  # reuse `tables`
s = SVG(1400, 1860)
W, HH, RH = 360, 46, 37
X = {'A': 40, 'B': 520, 'C': 1000}
Y = {1: 30, 2: 340, 3: 670, 4: 1000, 5: 1330, 6: 1600}
place = {'chat_messages': ('A', 1), 'users': ('B', 1), 'test_attempts': ('C', 1), 'student_profiles': ('B', 2), 'match_results': ('B', 3),
         'programs': ('A', 4), 'universities': ('B', 4), 'consultant_universities': ('C', 4), 'kb_documents': ('A', 5),
         'scholarships': ('B', 5), 'consultants': ('C', 5), 'kb_chunks': ('A', 6), 'update_log': ('B', 6)}
box = {}
for t, (c, r) in place.items():
    x, y = X[c], Y[r]; cols = tables[t]; h = HH + RH * len(cols)
    s.add(f'<rect x="{x}" y="{y}" width="{W}" height="{h}" fill="#fff" stroke="{GREEN}" stroke-width="2.4"/>')
    s.add(f'<rect x="{x}" y="{y}" width="{W}" height="{HH}" fill="{GREEN}"/>'); s.text(x + W/2, y + HH/2, t, 23, '#fff', weight='bold')
    for i, (cn, k) in enumerate(cols):
        yy = y + HH + RH * i
        if i: s.add(f'<line x1="{x}" y1="{yy}" x2="{x+W}" y2="{yy}" stroke="#D3DDD6" stroke-width="1.2"/>')
        s.add(f'<text x="{x+16}" y="{yy + RH/2}" font-size="21" fill="{INK}" dominant-baseline="central" font-weight="{"bold" if k=="PK" else "normal"}">{cn}</text>')
        if k: s.add(f'<text x="{x+W-16}" y="{yy + RH/2}" font-size="18" fill="{"#9A7410" if k=="PK" else "#1E5A3F"}" text-anchor="end" dominant-baseline="central" font-weight="bold">{k}</text>')
    box[t] = (x, y, W, h)
def rowy(t, col): x, y, w, h = box[t]; i = [c for c, _ in tables[t]].index(col); return y + HH + RH * i + RH/2
def sym(px, py, dx, dy, kind):
    # (px,py) end point on box edge, (dx,dy) unit vector pointing INTO the box
    nx, ny = -dy, dx; L = LINE
    def seg(a, b, c, d): s.add(f'<line x1="{a:.1f}" y1="{b:.1f}" x2="{c:.1f}" y2="{d:.1f}" stroke="{L}" stroke-width="2.2"/>')
    if kind == 'one':
        for dd in (10, 18): seg(px - dx*dd + nx*11, py - dy*dd + ny*11, px - dx*dd - nx*11, py - dy*dd - ny*11)
    else:
        bx, by = px - dx*20, py - dy*20
        seg(bx, by, px + nx*12, py + ny*12); seg(bx, by, px - nx*12, py - ny*12); seg(bx, by, px, py)
        s.add(f'<circle cx="{px - dx*30:.1f}" cy="{py - dy*30:.1f}" r="7" fill="#fff" stroke="{L}" stroke-width="2.2"/>')
def rel(pts, kind_end='many'):
    d = 'M' + ' L'.join(f'{x:.1f} {y:.1f}' for x, y in pts)
    s.add(f'<path d="{d}" fill="none" stroke="{LINE}" stroke-width="2.2"/>')
    (x0, y0), (x1, y1) = pts[0], pts[1]; L0 = math.hypot(x1-x0, y1-y0); sym(x0, y0, -(x1-x0)/L0, -(y1-y0)/L0, 'one')
    (xa, ya), (xb, yb) = pts[-2], pts[-1]; L1 = math.hypot(xb-xa, yb-ya); sym(xb, yb, (xb-xa)/L1, (yb-ya)/L1, kind_end)
bx = lambda t: box[t]
# users -> chat, tests, profiles
y = rowy('users', 'user_id'); rel([(X['B'], y), (X['A'] + W, rowy('chat_messages', 'user_id'))])
rel([(X['B'] + W, y), (X['C'], rowy('test_attempts', 'user_id'))])
x0, y0, w, h = bx('users'); rel([(x0 + W/2, y0 + h), (x0 + W/2, Y[2])], 'one')
x0, y0, w, h = bx('student_profiles'); rel([(x0 + W/2, y0 + h), (x0 + W/2, Y[3])])
# programs -> match_results (elbow)
ym = rowy('match_results', 'program_id'); xp = X['A'] + W/2
rel([(xp, Y[4]), (xp, ym), (X['B'], ym)])
# universities -> programs, consultant_universities, scholarships, kb_documents, update_log
yu = rowy('universities', 'university_id')
rel([(X['B'], yu), (X['A'] + W, rowy('programs', 'university_id'))])
rel([(X['B'] + W, yu), (X['C'], rowy('consultant_universities', 'university_id'))])
x0, y0, w, h = bx('universities'); rel([(x0 + W/2, y0 + h), (x0 + W/2, Y[5])])
yk = rowy('kb_documents', 'university_id'); rel([(X['B'], y0 + h - 30), (X['B'] - 60, y0 + h - 30), (X['B'] - 60, yk), (X['A'] + W, yk)])
yl = rowy('update_log', 'university_id'); rel([(X['B'] + W, y0 + h - 30), (X['B'] + W + 60, y0 + h - 30), (X['B'] + W + 60, yl), (X['B'] + W, yl)])
# consultants -> consultant_universities, kb_documents -> kb_chunks
x0, y0, w, h = bx('consultants'); c0 = bx('consultant_universities'); rel([(x0 + W/2, y0), (x0 + W/2, c0[1] + c0[3])])
x0, y0, w, h = bx('kb_documents'); rel([(x0 + W/2, y0 + h), (x0 + W/2, Y[6])])
open('../dia/erd.svg', 'w').write(s.render())
