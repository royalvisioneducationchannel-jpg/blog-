tables = {
 'users': [('user_id', 'PK'), ('name', ''), ('email', ''), ('password', ''), ('role', '')],
 'student_profiles': [('profile_id', 'PK'), ('user_id', 'FK'), ('cgpa', ''), ('degree', ''), ('field', ''), ('ielts_score', '')],
 'chat_messages': [('message_id', 'PK'), ('user_id', 'FK'), ('sender', ''), ('text', ''), ('created_at', '')],
 'test_attempts': [('attempt_id', 'PK'), ('user_id', 'FK'), ('test_type', ''), ('band', ''), ('feedback', ''), ('ai_warning', '')],
 'match_results': [('match_id', 'PK'), ('profile_id', 'FK'), ('program_id', 'FK'), ('score', ''), ('level', ''), ('missing', '')],
 'universities': [('university_id', 'PK'), ('name', ''), ('country', ''), ('website', '')],
 'programs': [('program_id', 'PK'), ('university_id', 'FK'), ('title', ''), ('min_grade', ''), ('min_ielts', ''), ('fee', '')],
 'scholarships': [('scholarship_id', 'PK'), ('university_id', 'FK'), ('title', ''), ('funding', ''), ('deadline', '')],
 'consultants': [('consultant_id', 'PK'), ('name', ''), ('email', ''), ('phone', ''), ('country', '')],
 'consultant_universities': [('consultant_id', 'FK'), ('university_id', 'FK')],
 'kb_documents': [('doc_id', 'PK'), ('university_id', 'FK'), ('source', ''), ('status', '')],
 'kb_chunks': [('chunk_id', 'PK'), ('doc_id', 'FK'), ('text', '')],
 'update_log': [('log_id', 'PK'), ('university_id', 'FK'), ('field', ''), ('new_value', ''), ('status', '')],
}
def label(name, cols):
    r = [f'<tr><td bgcolor="#123D2A" colspan="2"><font color="white" point-size="17"><b>{name}</b></font></td></tr>']
    for c, k in cols:
        kc = {'PK': '#9A7410', 'FK': '#1E5A3F'}.get(k, '#46524C')
        r.append(f'<tr><td port="{c}" align="left" bgcolor="white"><font point-size="15">{c}</font></td><td bgcolor="white" width="34">{f'<font point-size="13" color="{kc}"><b>{k}</b></font>' if k else ' '}</td></tr>')
    return '<<table border="0" cellborder="1" cellspacing="0" cellpadding="5" color="#123D2A">' + ''.join(r) + '</table>>'
rels = [  # (parent, pk, child, fk, many?)
 ('users', 'user_id', 'student_profiles', 'user_id', False),
 ('users', 'user_id', 'chat_messages', 'user_id', True),
 ('users', 'user_id', 'test_attempts', 'user_id', True),
 ('student_profiles', 'profile_id', 'match_results', 'profile_id', True),
 ('programs', 'program_id', 'match_results', 'program_id', True),
 ('universities', 'university_id', 'programs', 'university_id', True),
 ('universities', 'university_id', 'scholarships', 'university_id', True),
 ('universities', 'university_id', 'consultant_universities', 'university_id', True),
 ('consultants', 'consultant_id', 'consultant_universities', 'consultant_id', True),
 ('universities', 'university_id', 'kb_documents', 'university_id', True),
 ('kb_documents', 'doc_id', 'kb_chunks', 'doc_id', True),
 ('universities', 'university_id', 'update_log', 'university_id', True),
]
out = ['digraph ERD {', 'graph [rankdir=LR, splines=true, nodesep=0.35, ranksep=1.0, pad=0.25, dpi=220, fontname="Helvetica"];',
       'node [shape=plaintext, fontname="Helvetica"]; edge [color="#1E3A2F", penwidth=1.6, arrowsize=1.1, dir=both];']
for t, cols in tables.items(): out.append(f'{t} [label={label(t, cols)}];')
for p, pk, c, fk, many in rels:
    out.append(f'{p}:{pk} -> {c}:{fk} [arrowtail=teetee, arrowhead={"crowodot" if many else "teetee"}];')
out.append('{rank=same; users; universities; consultants;}')
out.append('}')
open('../dia/erd.dot', 'w').write('\n'.join(out))
