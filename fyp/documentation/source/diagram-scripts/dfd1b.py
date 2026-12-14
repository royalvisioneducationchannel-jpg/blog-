import sys, math; sys.path.insert(0, '.')
from svgkit import SVG
s = SVG(1400, 980); s.lsize = 22
CX, CY, R = 640, 250, 175
s.process('P7', CX, CY, '7.0\nManage\nKnowledge Base', r=R, fs=27)
ex = lambda dy, side: CX + side * math.sqrt(R*R - dy*dy)
# left: external entities
for k, lab, dy, kind in [('AD', 'Admin', -120, 'ext'), ('WB', 'University\nWebsites', 10, 'svc'), ('AI', 'AI Services', 135, 'svc')]:
    s.entity(k, 150, CY + dy, lab, w=230, h=90, kind=kind, fs=25)
y = CY - 120; s.hl(265, y - 22, ex(-142, -1), 'PDFs, approve / reject', lpos=0.5); s.hl(ex(-98, -1), y + 22, 265, 'Pending changes', above=False)
y = CY + 10; s.hl(265, y, ex(10, -1), 'Page content')
y = CY + 135; s.hl(ex(113, -1), y - 22, 265, 'Text'); s.hl(265, y + 22, ex(157, -1), 'Requirements', above=False)
# right: data stores
for k, sid, lab, dy, fl in [('D6', 'D6', 'Knowledge Base', -150, 'Text parts'), ('D8', 'D8', 'Update Log', -75, 'Changes'),
                            ('D2', 'D2', 'Universities', 0, 'Approved data'), ('D3', 'D3', 'Scholarships', 75, 'Approved data'),
                            ('D4', 'D4', 'Consultants', 150, 'Approved data')]:
    s.store(k, 1170, CY + dy, sid, lab, w=360, h=56, fs=23)
    s.hl(ex(dy, 1), CY + dy, 990, fl, lpos=0.55)
# process 8
s.process('P8', 640, 790, '8.0\nSend Email\nReminders', r=125, fs=26)
s.store('D1', 170, 730, 'D1', 'Users', w=260, h=56, fs=23); s.hl(300, 730, ex2 := 640 - math.sqrt(125**2 - 60**2), 'Student emails')
s.store('D3b', 170, 850, 'D3', 'Scholarships', w=260, h=56, fs=23); s.hl(300, 850, 640 - math.sqrt(125**2 - 60**2), 'Deadlines', above=False)
s.entity('EM', 1170, 790, 'Email Service', w=320, h=86, kind='svc', fs=25); s.hl(765, 790, 1010, 'Reminder emails')
open('../dia/dfd1b.svg', 'w').write(s.render())
