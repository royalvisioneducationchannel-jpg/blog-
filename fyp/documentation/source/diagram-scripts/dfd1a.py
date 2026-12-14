import sys; sys.path.insert(0, '.')
from svgkit import SVG
s = SVG(1400, 2000); s.lsize = 22; s.tsize = 32
SX, AX, PX, R, SXs, SW = 200, 1210, 560, 110, 965, 300
s.tall('ST', 30, 50, 170, 1900, 'STUDENT')
s.tall('AI', AX, 420, 170, 1530, 'AI SERVICES (Language model, Whisper)', kind='svc')
rows = {1: 160, 2: 500, 3: 850, 4: 1180, 5: 1510, 6: 1840}
names = {1: '1.0\nManage Account\nand Profile', 2: '2.0\nChat and\nEligibility Check', 3: '3.0\nMatch\nUniversities and\nScholarships',
         4: '4.0\nSuggest\nConsultant', 5: '5.0\nIELTS Speaking\nTest', 6: '6.0\nIELTS Writing\nCheck'}
for i, y in rows.items(): s.process(f'P{i}', PX, y, names[i], r=R, fs=23)
L, Rt, SL = PX - R, PX + R, SXs - SW/2
st = lambda k, y, sid, lab: s.store(k, SXs, y, sid, lab, w=SW, h=58, fs=22)
y = rows[1]; s.hl(SX, y, L, 'Sign up,\nprofile details'); st('D1', y, 'D1', 'Users and Profiles'); s.hl(Rt, y, SL, 'Save\nprofile')
y = rows[2]; s.hl(SX, y - 26, L - 6, 'Message'); s.hl(L - 6, y + 26, SX, 'Reply', above=False)
s.hl(Rt - 10, y - 50, AX, 'Question', lpos=0.72); s.hl(AX, y - 12, Rt + 2, 'Answer', above=False, lpos=0.72)
st('D6', 330, 'D6', 'Knowledge Base'); s.line(SL, 340, PX + 74, y - 82, 'Facts', ldx=6, ldy=-20, lpos=0.4)
st('D7', y + 90, 'D7', 'Chat History'); s.line(PX + 82, y + 74, SL, y + 90, 'Save', ldy=22, lpos=0.5)
y = rows[3]; s.line(PX, rows[2] + R, PX, y - R, 'Eligible\nprofile', ldx=-70)
s.hl(L, y, SX, 'Matches,\nmissing needs', above=False)
st('D2', y - 95, 'D2', 'Universities'); s.line(SL, y - 95, Rt - 18, y - 52, 'Needs', ldy=-20, lpos=0.4)
st('D3', y, 'D3', 'Scholarships'); s.hl(SL, y, Rt, 'Funding', lpos=0.5)
st('D5', y + 95, 'D5', 'Results'); s.line(Rt - 18, y + 52, SL, y + 95, 'Save', ldy=22, lpos=0.6)
y = rows[4]; s.line(PX, rows[3] + R, PX, y - R, 'Chosen\nuniversities', ldx=-84)
s.hl(L, y, SX, 'Consultant\nsuggestion', above=False)
st('D4', y, 'D4', 'Consultants'); s.hl(SL, y, Rt, 'List')
y = rows[5]; s.hl(SX, y - 26, L - 6, 'Voice\nanswers'); s.hl(L - 6, y + 26, SX, 'Band,\nfeedback', above=False)
s.hl(Rt - 6, y - 26, AX, 'Audio', lpos=0.72); s.hl(AX, y + 26, Rt - 6, 'Text, scores', above=False, lpos=0.72)
st('D5b', y + 170, 'D5', 'Results'); s.line(PX + 70, y + 86, SL, y + 158, 'Save band', ldx=40, ldy=-10, lpos=0.45)
y = rows[6]; s.hl(SX, y - 26, L - 6, 'Essay'); s.hl(L - 6, y + 26, SX, 'Band,\nfeedback', above=False)
s.hl(Rt - 6, y - 26, AX, 'Essay', lpos=0.72); s.hl(AX, y + 26, Rt - 6, 'Scores', above=False, lpos=0.72)
s.line(PX + 70, y - 86, SL, rows[5] + 182, 'Save band', ldx=40, ldy=12, lpos=0.45)
open('../dia/dfd1a.svg', 'w').write(s.render())
