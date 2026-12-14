import sys; sys.path.insert(0, '.')
from svgkit import SVG, GREEN, LINE, INK, GREY, MIST, CREAM, GOLD
def seq(name, parts, msgs, W=1120):
    n = len(parts); step = W / n; xs = {p[0]: step * (i + 0.5) for i, p in enumerate(parts)}
    top, gap = 30, 84; y0 = top + 90 + 40
    H = y0 + gap * len(msgs) + 40
    s = SVG(W, H)
    for k, label, kind in parts:
        x = xs[k]; fill, col = {'actor': (MIST, GREEN), 'ext': (CREAM, GOLD)}.get(kind, ('#fff', GREEN))
        s.add(f'<line x1="{x}" y1="{top+80}" x2="{x}" y2="{H-20}" stroke="#9AA8A0" stroke-width="2" stroke-dasharray="8 7"/>')
        s.add(f'<rect x="{x-step/2+12}" y="{top}" width="{step-24}" height="80" rx="8" fill="{fill}" stroke="{col}" stroke-width="2.4"/>')
        s.text(x, top + 40, label, 22, INK, weight="bold")
    for i, (a, b, label, kind) in enumerate(msgs):
        y = y0 + gap * i; xa, xb = xs[a], xs[b]
        s.text(30, y - 4, str(i + 1), 20, '#9A7410', weight='bold', anchor='start')
        if a == b:
            s.add(f'<path d="M{xa} {y-12} H{xa+60} V{y+22} H{xa+4}" fill="none" stroke="{LINE}" stroke-width="2.2" marker-end="url(#ah)"/>')
            s.text(xa + 72, y + 4, label, 23, GREY, anchor="start", halo=True)
            continue
        da = ' stroke-dasharray="9 6"' if kind == 'ret' else ''
        d = 1 if xb > xa else -1
        s.add(f'<path d="M{xa} {y} H{xb - d*2}" fill="none" stroke="{LINE}" stroke-width="2.2"{da} marker-end="url(#ah)"/>')
        s.text((xa + xb) / 2, y - 16, label, 23, INK if kind != 'ret' else GREY, halo=True)
    open(f'../dia/{name}.svg', 'w').write(s.render())

seq('seq_match', [('ST', 'Student', 'actor'), ('UI', 'Chat Page', ''), ('CC', 'Chat\nController', ''), ('MA', 'Matcher', ''), ('DB', 'MySQL\nDatabase', ''), ('AI', 'AI Client', 'ext')], [
 ('ST', 'UI', 'Type CGPA, degree, IELTS', 'msg'), ('UI', 'CC', 'Send answers', 'msg'), ('CC', 'DB', 'Save profile', 'msg'),
 ('CC', 'MA', 'checkEligibility(profile)', 'msg'), ('MA', 'DB', 'Get programs', 'msg'), ('DB', 'MA', 'Programs and needs', 'ret'),
 ('MA', 'MA', 'Score and level', 'msg'), ('MA', 'CC', 'Matches, missing needs', 'ret'), ('CC', 'AI', 'Explain in simple words', 'msg'),
 ('AI', 'CC', 'Short explanation', 'ret'), ('CC', 'UI', 'Result cards', 'ret'), ('UI', 'ST', 'Best / Moderate / Low', 'ret')])
seq('seq_speak', [('ST', 'Student', 'actor'), ('UI', 'Chat Page', ''), ('SP', 'Speaking\nTest', ''), ('WH', 'Whisper', 'ext'), ('AI', 'AI Client', 'ext'), ('DB', 'MySQL\nDatabase', '')], [
 ('ST', 'UI', 'Start speaking test', 'msg'), ('UI', 'SP', 'start()', 'msg'), ('SP', 'UI', 'Question', 'ret'), ('UI', 'ST', 'Read question aloud', 'ret'),
 ('ST', 'UI', 'Speak answer (mic)', 'msg'), ('UI', 'SP', 'Upload audio', 'msg'), ('SP', 'WH', 'transcribe(audio)', 'msg'), ('WH', 'SP', 'Transcript', 'ret'),
 ('SP', 'SP', 'Measure speed, pauses', 'msg'), ('SP', 'AI', 'Score 4 criteria', 'msg'), ('AI', 'SP', 'Scores', 'ret'), ('SP', 'DB', 'Save band', 'msg'),
 ('SP', 'UI', 'Band and feedback', 'ret'), ('UI', 'ST', 'Show band (e.g. 6.5)', 'ret')])
seq('seq_kb', [('AD', 'Admin', 'actor'), ('AP', 'Admin Panel', ''), ('KB', 'Knowledge\nBase', ''), ('WB', 'University\nWebsite', 'ext'), ('AI', 'AI Client', 'ext'), ('DB', 'MySQL\nDatabase', '')], [
 ('AD', 'AP', 'Upload university PDF', 'msg'), ('AP', 'KB', 'uploadPDF(file)', 'msg'), ('KB', 'KB', 'Read text, split', 'msg'), ('KB', 'AI', 'Extract requirements', 'msg'),
 ('AI', 'KB', 'CGPA, IELTS, fee, deadline', 'ret'), ('KB', 'DB', 'Save as pending', 'msg'), ('KB', 'WB', 'Scheduled page check', 'msg'), ('WB', 'KB', 'Page content', 'ret'),
 ('KB', 'DB', 'Save change as pending', 'msg'), ('AP', 'AD', 'Show pending changes', 'ret'), ('AD', 'AP', 'Approve', 'msg'), ('AP', 'DB', 'Update university data', 'msg')])
