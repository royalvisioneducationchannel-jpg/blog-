import sys; sys.path.insert(0, '.')
from svgkit import SVG, GREEN, LINE, INK, MIST
s = SVG(1400, 1330)
MID = 680
def actor(x, y, name):
    c = GREEN
    s.add(f'<circle cx="{x}" cy="{y-80}" r="26" fill="#fff" stroke="{c}" stroke-width="4"/>')
    s.add(f'<path d="M{x} {y-54} V{y+20} M{x-50} {y-25} H{x+50} M{x} {y+20} L{x-38} {y+80} M{x} {y+20} L{x+38} {y+80}" stroke="{c}" stroke-width="4" fill="none"/>')
    s.text(x, y + 118, name, 28, INK, weight='bold')
def uc(x, y, label, w=300, h=96, fill='#fff'):
    s.add(f'<ellipse cx="{x}" cy="{y}" rx="{w/2}" ry="{h/2}" fill="{fill}" stroke="{GREEN}" stroke-width="2.6"/>')
    s.text(x, y, label, 22, INK)
    return (x, y, w/2, h/2)
def link(ax, ay, u, side):
    x, y, rx, ry = u
    s.add(f'<path d="M{ax} {ay} L{x + side*rx} {y}" stroke="{LINE}" stroke-width="2.2" fill="none"/>')
s.add(f'<rect x="265" y="30" width="870" height="1270" rx="18" fill="#FAFBF9" stroke="{GREEN}" stroke-width="3"/>')
s.text(700, 62, 'StudyPath System', 26, GREEN, weight='bold')
actor(110, MID, 'Student'); actor(1290, MID, 'Admin')
ys = [150, 280, 410, 540, 820, 950, 1080, 1210]
stu = ['Chat and enter\nmy details', 'Check eligibility', 'View university\nmatches', 'Find\nscholarships',
       'Get consultant\nsuggestion', 'Take IELTS\nspeaking test', 'Take IELTS\nwriting check', 'View and download\nmy results']
adm = ['Manage universities\nand programs', 'Manage\nscholarships', 'Manage\nconsultants', 'Upload\nuniversity PDFs',
       'Run website check', 'Approve or reject\nchanges', 'Manage IELTS\nquestions', 'View students\nand reports']
L = [uc(445, y, t) for y, t in zip(ys, stu)]
R = [uc(955, y, t) for y, t in zip(ys, adm)]
login = uc(700, MID, 'Sign up / Login', w=230, h=90, fill=MIST)
for u in L: link(140, MID - 40, u, -1)
for u in R: link(1260, MID - 40, u, 1)
s.add(f'<path d="M160 {MID-25} L{700-115} {MID}" stroke="{LINE}" stroke-width="2.2" fill="none"/>')
s.add(f'<path d="M1240 {MID-25} L{700+115} {MID}" stroke="{LINE}" stroke-width="2.2" fill="none"/>')
# include: matches includes eligibility
s.add(f'<path d="M445 {280+48} L445 {410-48}" stroke="{LINE}" stroke-width="2" stroke-dasharray="8 6" fill="none" marker-end="url(#open)" transform="rotate(180 445 {(280+410)/2})"/>')
s.text(530, (280+410)/2, '«include»', 19, '#46524C', italic=True)
open('../dia/usecase.svg', 'w').write(s.render())
