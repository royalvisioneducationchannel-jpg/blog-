import sys, html; sys.path.insert(0, '.')
from svgkit import SVG, GREEN, LINE, INK, GREY
s = SVG(1420, 1610)
FS, LH, W = 20, 27, 330
boxes = {}
def cls(k, x, y, name, attrs, meths, abstract=False):
    h = 46 + LH * len(attrs) + 16 + LH * len(meths) + 14
    s.add(f'<rect x="{x}" y="{y}" width="{W}" height="{h}" fill="#fff" stroke="{GREEN}" stroke-width="2.4"/>')
    s.add(f'<rect x="{x}" y="{y}" width="{W}" height="46" fill="{GREEN}"/>')
    s.text(x + W/2, y + 23, name, 22, '#fff', weight='bold', italic=abstract)
    yy = y + 46 + 8
    for a in attrs: s.add(f'<text x="{x+14}" y="{yy + LH/2}" font-size="{FS}" fill="{INK}" dominant-baseline="central">{html.escape(a)}</text>'); yy += LH
    s.add(f'<line x1="{x}" y1="{yy+4}" x2="{x+W}" y2="{yy+4}" stroke="{GREEN}" stroke-width="1.6"/>'); yy += 12
    for m in meths: s.add(f'<text x="{x+14}" y="{yy + LH/2}" font-size="{FS}" fill="{INK}" dominant-baseline="central">{html.escape(m)}</text>'); yy += LH
    boxes[k] = (x, y, W, h); s.nodes[k] = ('r', x + W/2, y + h/2, W/2, h/2)
C1, C2, C3 = 70, 570, 1070
cls('User', C1, 30, 'User', ['- userId: int', '- name: string', '- email: string', '- role: string'], ['+ register()', '+ login()'])
cls('Prof', C2, 30, 'StudentProfile', ['- cgpa: float', '- degree: string', '- field: string', '- ieltsScore: float'], ['+ save()', '+ normalizeGrade(): float'])
cls('Chat', C3, 30, 'ChatController', ['- step: int', '- answers: array'], ['+ handleMessage()', '+ nextQuestion()', '+ showResults()'])
cls('Uni', C1, 420, 'University', ['- name: string', '- country: string', '- website: string'], ['+ getPrograms()'])
cls('Match', C2, 420, 'Matcher', ['- weights: array'], ['+ checkEligibility()', '+ score(): float', '+ matchLevel(): string', '+ missingNeeds(): array'])
cls('KB', C3, 420, 'KnowledgeBase', ['- documents: array'], ['+ uploadPDF()', '+ checkWebsite()', '+ search(): array'])
cls('Prog', C1, 780, 'Program', ['- title: string', '- minGrade: float', '- minIelts: float', '- fee: float'], ['+ requirements(): array'])
cls('Sch', C2, 820, 'Scholarship', ['- title: string', '- funding: string', '- deadline: date'], ['+ isEligible(): bool'])
cls('AI', C3, 800, 'AIClient', ['- model: string'], ['+ ask(): string', '+ transcribe(): string', '+ extract(): array'])
cls('Cons', C1, 1180, 'Consultant', ['- name: string', '- email: string', '- phone: string', '- countries: array'], ['+ suggest(): array'])
cls('Test', C2, 1180, 'IELTSTest', ['- band: float', '- feedback: string'], ['+ score(): float'], abstract=True)
cls('Spk', 900, 1420, 'SpeakingTest', ['- audio: file', '- transcript: string'], ['+ measureFluency()'])
cls('Wrt', 240, 1420, 'WritingCheck', ['- essay: string', '- wordCount: int'], ['+ aiWarning(): bool'])
def ln(x1, y1, x2, y2, label='', ldx=0, ldy=-16, dashed=False, end='ah', m1='', m2=''):
    da = ' stroke-dasharray="9 6"' if dashed else ''
    me = f' marker-end="url(#{end})"' if end else ''
    s.add(f'<path d="M{x1} {y1} L{x2} {y2}" stroke="{LINE}" stroke-width="2.2" fill="none"{da}{me}/>')
    if label: s.text((x1+x2)/2 + ldx, (y1+y2)/2 + ldy, label, 19, GREY, halo=True, italic=True)
    if m1: s.text(x1 + (14 if x2 >= x1 else -14), y1 - 14 if y1 == y2 else y1 + 16, m1, 19, INK)
    if m2: s.text(x2 + (-14 if x2 >= x1 else 14), y2 - 14 if y1 == y2 else y2 - 16, m2, 19, INK)
b = boxes
def R(k): x, y, w, h = b[k]; return x + w, y
def mid(k): x, y, w, h = b[k]; return x + w/2, y + h/2
# associations
ln(b['User'][0]+W, 110, b['Prof'][0], 110, 'has', end=None, m1='1', m2='1')
ln(b['Chat'][0], 110, b['Prof'][0]+W, 110, 'updates', dashed=True, end='open')
ln(C3 + W/2, b['Chat'][1]+b['Chat'][3], C3 + W/2, b['KB'][1], 'searches', ldx=58, ldy=0, dashed=True, end='open')
ln(C3 + 20, b['Chat'][1]+b['Chat'][3], C2 + W - 20, b['Match'][1], 'uses', ldx=-10, ldy=-6, dashed=True, end='open')
ln(C2 + W/2, b['Match'][1], C2 + W/2, b['Prof'][1]+b['Prof'][3], 'reads', ldx=40, ldy=0, dashed=True, end='open')
ln(C1 + W/2, b['Uni'][1]+b['Uni'][3], C1 + W/2, b['Prog'][1], 'offers', ldx=42, ldy=0, end=None, m1='1', m2='*')
ln(C2, b['Match'][1]+b['Match'][3]-30, C1 + W, b['Prog'][1]+40, 'compares', ldx=0, ldy=-14, dashed=True, end='open')
ln(C2 + W/2, b['Match'][1]+b['Match'][3], C2 + W/2, b['Sch'][1], 'finds', ldx=36, ldy=0, dashed=True, end='open')
ln(C3 + W/2, b['KB'][1]+b['KB'][3], C3 + W/2, b['AI'][1], 'extracts with', ldx=72, ldy=0, dashed=True, end='open')
ln(C2 + W, b['Test'][1]+40, C3 + W/2, b['AI'][1]+b['AI'][3], 'scores with', ldx=30, ldy=10, dashed=True, end='open')
# consultant works with university (route along left margin)
xL = 28; y1 = b['Cons'][1] + 40; y2 = b['Uni'][1] + 40
s.add(f'<path d="M{C1} {y1} H{xL} V{y2} H{C1}" stroke="{LINE}" stroke-width="2.2" fill="none"/>')
s.text(C1 - 16, y1 - 14, '*', 19, INK); s.text(C1 - 16, y2 - 14, '*', 19, INK)
s.add(f'<text x="{xL+20}" y="{(y1+y2)/2}" font-size="19" fill="{GREY}" font-style="italic" text-anchor="middle" dominant-baseline="central" transform="rotate(-90 {xL+20} {(y1+y2)/2})">works with</text>')
ln(C2, b['Match'][1]+b['Match'][3]-10, C1 + W, b['Cons'][1]+30, '', dashed=True, end='open')
s.text(500, 1110, 'suggests', 19, GREY, halo=True, italic=True)
# inheritance
tx, ty = C2 + W/2, b['Test'][1] + b['Test'][3]
for k in ('Spk', 'Wrt'):
    x, y, w, h = b[k]
    s.add(f'<path d="M{x + w/2} {y} V{y-30} H{tx} V{ty}" stroke="{LINE}" stroke-width="2.2" fill="none" marker-end="url(#tri)"/>')
svg = s.render().replace('</defs>', f'<marker id="tri" viewBox="0 0 20 20" refX="19" refY="10" markerUnits="userSpaceOnUse" markerWidth="24" markerHeight="24" orient="auto"><path d="M1 1 L19 10 L1 19 z" fill="#fff" stroke="{LINE}" stroke-width="2"/></marker></defs>')
open('../dia/classd.svg', 'w').write(svg)
