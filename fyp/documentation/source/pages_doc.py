import subprocess, json, sys, re
pdf, out, keysf = sys.argv[1], sys.argv[2], sys.argv[3]
n = int([l for l in subprocess.run(['pdfinfo', pdf], capture_output=True, text=True).stdout.splitlines() if l.startswith('Pages')][0].split()[1])
P = []
for p in range(1, n + 1):
    t = subprocess.run(['pdftotext', '-f', str(p), '-l', str(p), '-layout', pdf, '-'], capture_output=True, text=True).stdout
    lines = [re.sub(r'\s+', ' ', l).strip() for l in t.splitlines() if l.strip()]
    num = ''
    for l in reversed(lines):
        m = re.match(r'University of Education (\S+)$', l)
        if m: num = m.group(1); break
    P.append((num, lines))
K = json.load(open(keysf))  # {"toc": [...], "caps": [...]}
res = {}
def find(test, start):
    for i in range(start, n):
        if any(test(l) for l in P[i][1]): return i
    return None
cur = 1
for e in K['toc']:
    if e.startswith('CHAPTER '): key = e.split(':')[0]; test = lambda l, k=key: l == k
    elif e in ('Acknowledgement', 'Abstract', 'List of Tables', 'List of Figures', 'References'): key = e.upper(); test = lambda l, k=key: l == k
    else: test = lambda l, k=e: l.startswith(k)
    i = find(test, cur)
    if i is None: print('MISSING', e); continue
    res[e] = P[i][0]; cur = i
ch1 = next(i for i in range(n) if 'CHAPTER 1' in P[i][1] and P[i][0] == '1')
cur = ch1
for c in K['caps']:
    k = re.sub(r'\s+', ' ', c)[:40]
    i = find(lambda l: l.startswith(k), cur)
    if i is None: print('MISSING', c); continue
    res[c] = P[i][0]
print(n, 'pages;', len(res), 'found'); json.dump(res, open(out, 'w'), indent=0)
