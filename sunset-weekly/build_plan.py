# Builds Sunset_Weekly_Jan2027_Content_Plan.xlsx from the client's January sheet.
import re, sys, datetime as dt, openpyxl
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.worksheet.datavalidation import DataValidation
from openpyxl.utils import get_column_letter as L

SRC, OUT = sys.argv[1], sys.argv[2]
src = openpyxl.load_workbook(SRC)
cal = src['Calendar']
rows = []
for r in range(6, 27):
    v = [cal.cell(r, c).value for c in range(2, 16)]
    rows.append(dict(id=v[0], date=v[1], fmt=v[2], dest=v[3], hook=v[4], ref=v[5], time=v[6]))
partners = {}
p = src['Partners']
for r in range(6, 27):
    i, art, adv, adv2 = (p.cell(r, c).value for c in range(2, 6))
    name = lambda v: re.findall(r'"([^"]*)"\)', v)[-1] if v and v.startswith('=HYPERLINK') else v
    partners[i] = name(adv) + (f" + {name(adv2)}" if adv2 else "")  # names only: advertiser links stay internal

# id: (why this format, main goal, what we make, photo search, check before posting)
D = {
'R01': ("A London to Brussels journey is movement, so it suits a reel and opens on motion as the brief asks.",
        "Reach (new UK followers)",
        "22 s reel from 5 stills with a slow push-in: St Pancras, train window, Grand Place, waffle, square at dusk. 4 short screen lines.",
        "st pancras station · train window countryside · grand place brussels · belgian waffle · grand place night",
        "1 Jan is a planned day off: schedule it in Meta Business Suite before 30 Dec."),
'S06': ("One either-or question works best on one strong photo. It invites a vote in the comments.",
        "Comments (vote)",
        "1 snowy Alpine cabin photo. CABIN / or / HOTEL stacked at left. Subheading below.",
        "alpine cabin snow · austria chalet winter · mountain hut snow",
        "Posts on the first Saturday of January, a peak UK holiday-booking weekend. Keep the partner in the caption only."),
'C02': ("A 7-step checklist is something people save and send. Carousels earn the most saves.",
        "Saves + shares",
        "Cover (Dubai skyline) + 6 tick-box slides, each with one small detail photo, + final prompt.",
        "dubai skyline · passport boarding pass · phone esim · airport taxi · hotel key card",
        "Keep the entry-rules line general (no visa claims). Two partners: label as Ad if paid."),
'S01': ("A single bright suitcase is one clear focal point. The 'who would you take' question drives tags.",
        "Comments + tags",
        "1 photo: colourful suitcase against white Santorini walls, blue sky left clear for the headline.",
        "santorini white walls · oia alley · suitcase travel colourful",
        "If no real photo shows a case in Santorini, use the lane alone. Do not fake a composite."),
'S09': ("The gig-poster idea is a single layout of three photos, so it stays one post and is easy to share.",
        "Shares + tags",
        "1 wide stage photo over 2 Glasgow street crops in a gig-poster layout. No artist names or dates.",
        "glasgow sandstone building · concert stage lights · glasgow street night",
        "Avoid recognisable performers or crowd faces in the stage shot."),
'R02': ("Three quick choices with one verb each make fast cuts, which suits a reel.",
        "Reach + comments (tags)",
        "30 s reel: launch close-up, 3 parks (one number + verb each), dinner, island overview + prompt.",
        "yas island abu dhabi · roller coaster · water park slide · abu dhabi waterfront dinner",
        "Use venue-approved media from Yas Island. Stock photos of branded parks and characters need clearance."),
'C04': ("A day-by-day weekend plan is a save-for-later guide, which suits a carousel.",
        "Saves",
        "Cover + 6 slides: coral day labels on canal, museum and Jordaan photos; ticket shape on the 2 travel slides.",
        "amsterdam canal · museumplein · jordaan amsterdam · stroopwafel · eurostar train",
        "Check the current Eurostar London to Amsterdam arrival and check-in details."),
'S04': ("One frame with the rice terraces is the message. A Monday 'out of office' line fits the first full working week.",
        "Shares (send to a friend)",
        "1 photo of rice terraces with a closed laptop and a phone in the foreground (or a small phone inset).",
        "tegallalang rice terrace · laptop rice terrace bali · ubud bali",
        "Phone screen must show a fictional route, not a real app screenshot."),
'C07': ("Ten tips do not fit one image. Two tips per card makes a clean 6-slide carousel.",
        "Saves",
        "Cover + 5 cards with 2 numbered tips each (numbers in yellow), one New York photo per card.",
        "new york street · nyc subway · times square broadway · new york yellow cab",
        "Two partners in one post. Label as Ad if paid."),
'S02': ("A window-seat postcard is one still moment, so a single image fits.",
        "Saves",
        "1 photo: Rhine vineyards and river bend framed by a train window; one line of type on the lower edge.",
        "rhine valley train window · middle rhine vineyard · rhine river castle",
        "Editorial post, no partner. Vines are bare in January; a summer photo is fine for inspiration."),
'R03': ("The 'wake up in another country' reveal needs time to play out: night, then morning.",
        "Reach",
        "23 s reel: platform, curtain closes, black frame to morning coffee, Prague street, bed-or-seat poll.",
        "amsterdam centraal night · sleeper train cabin · coffee on train · prague street morning",
        "Winter 2026–27 timetable has dropped nights and line works. Confirm the service on the operator site before posting."),
'S03': ("A magazine-cover treatment is one image built around one question.",
        "Comments",
        "1 skyline photo as a cover with a small NYC label; optional open photo-book mock-up.",
        "new york skyline · manhattan skyline sunset · open photo book",
        "Second New York piece in 5 days (after C07). Keep it photo-led, no tips."),
'C05': ("Four stops plus two practical slides is a route people save, which suits a carousel.",
        "Saves",
        "Cover + 6 slides with one numbered pin per photo; last 2 slides for piers and luggage.",
        "phuket old town · phi phi islands · railay beach · koh lanta sunset · thai ferry pier",
        "18 Jan is Blue Monday, a good day for a winter-sun post. Do not draw ferry routes unless confirmed."),
'S05': ("A three-item packing strip is quick to read on one image.",
        "Saves",
        "1 street-level photo with a yellow tram high in frame; packing strip of 3 items on the pavement.",
        "lisbon yellow tram · lisbon cobblestone street · cabin suitcase street",
        "Keep the packing strip to 3 items so the image stays simple."),
'S08': ("One phone screen and two pins is a single, simple idea, so it stays one image.",
        "Saves",
        "1 photo of a phone showing a walking route, neon signs blurred behind; headline above the screen.",
        "seoul neon street night · myeongdong night · hand holding phone map",
        "Map must be fictional with only 2 pins: no real address or personal data."),
'R04': ("Packing is a process, and process content works best as a short reel.",
        "Reach + saves",
        "24 s reel: overhead packing clip + 3 city photos (Tokyo, Kyoto, Osaka), garment colour matched to each city.",
        "packing suitcase top view (Pexels video) · shibuya crossing · kyoto gion lane · dotonbori night",
        "The brief asks for an overhead shoot; stock packing footage from Pexels keeps it simple if no shoot is possible."),
'C03': ("Seven separate cities means seven full photos, which suits a swipe format.",
        "Saves",
        "Cover + 7 full-frame city slides with the same station-sign label on each, + final prompt.",
        "brandenburg gate · hamburg harbour · viktualienmarkt munich · cologne cathedral · dresden · heidelberg old town · frankfurt skyline river",
        "Present the cities as separate choices, not one connected route. Editorial post."),
'S07': ("One resort postcard with clear water as negative space is a single-image idea.",
        "Comments",
        "1 photo: beach shoes beside a wooden boardwalk, turquoise water left clear for the headline.",
        "maldives boardwalk · maldives water villa jetty · beach sandals wooden deck",
        "C06 is also Maldives packing 6 days later. Keep S07 about shoes only. Do not show a rival shoe brand."),
'S10': ("A two-colour choice is a single question on one photo.",
        "Comments",
        "1 photo of a bright suitcase matched to Barcelona mosaic colours; tiny Spain outline with one pin.",
        "barcelona mosaic · park guell mosaic · colourful suitcase street",
        "Use two colours sampled from the photo; keep the rest of the design plain."),
'R05': ("A road trip is movement through three places, which suits a reel.",
        "Reach + saves",
        "26 s reel: keys, Christchurch, Lake Tekapo, Aoraki / Mount Cook, then hold the three stops with a simple line.",
        "car keys hand · christchurch street · lake tekapo · aoraki mount cook road",
        "January is summer in New Zealand, so bright footage is correct."),
'C06': ("Six packing choices plus the full bag make a checklist to save and share.",
        "Saves + shares",
        "Cover + 6 detail crops from one overhead flat lay + the complete bag, + final prompt.",
        "beach packing flat lay · swimsuit flat lay · maldives seaplane · suitcase open top view",
        "Focus on the island-transfer baggage limit so it differs from S07. Two partners: label as Ad if paid."),
}

wb = openpyxl.Workbook()
F = 'Arial'
INK, ACC, SOFT, LINE = '1F2933', 'E8590C', 'FFF4E6', 'D9DEE3'
thin = Side(style='thin', color=LINE)
B = Border(top=thin, bottom=thin, left=thin, right=thin)
def title(ws, t, sub, span):
    ws['A1'] = t; ws['A1'].font = Font(name=F, size=16, bold=True, color=INK)
    ws['A2'] = sub; ws['A2'].font = Font(name=F, size=10, color='52606D')
    ws.merge_cells(f'A1:{L(span)}1'); ws.merge_cells(f'A2:{L(span)}2')
    ws.row_dimensions[2].height = 30; ws['A2'].alignment = Alignment(wrap_text=True, vertical='top')
def header(ws, row, names, widths):
    for i, (n, w) in enumerate(zip(names, widths), 1):
        c = ws.cell(row, i, n)
        c.font = Font(name=F, bold=True, color='FFFFFF', size=10)
        c.fill = PatternFill('solid', fgColor=INK)
        c.alignment = Alignment(wrap_text=True, vertical='center'); c.border = B
        ws.column_dimensions[L(i)].width = w
    ws.row_dimensions[row].height = 30
def body(c, **k):
    c.font = Font(name=F, size=10, **k); c.alignment = Alignment(wrap_text=True, vertical='top'); c.border = B

# ---------- Overview ----------
ov = wb.active; ov.title = 'Overview'
title(ov, 'Sunset Weekly / January 2027 / Content plan and reasoning',
      'Built from the client sheet (Sunset_Weekly_January_2027.xlsx). 21 pieces: 10 static posts, 6 carousels, 5 reels. Plain text, real licensed photos, one idea per piece.', 6)
header(ov, 4, ['Format', 'Planned', 'Main job', 'When we use it', 'Slot', ''], [16, 10, 26, 58, 26, 4])
mix = [('Static', 'Comments and shares', 'One recognisable travel detail and one question. Lowest reach of the three formats, so it carries conversation, not discovery.', 'Weekday 12:30 or weekend 11:00 UK'),
       ('Carousel', 'Saves and shares', 'Checklists, routes and comparisons worth saving. Carousels lead on saves and engagement per person reached.', 'Sun 11:00 or Mon/Wed 18:30 UK'),
       ('Reel', 'Reach to new people', 'Ideas with movement: a journey, a reveal, packing. Reels reach the most non-followers.', 'Every Friday 18:30 UK')]
for i, (f, job, use, slot) in enumerate(mix, 5):
    vals = [f, f'=COUNTIF(Plan!$F$5:$F$25,A{i})', job, use, slot]
    for j, v in enumerate(vals, 1): body(ov.cell(i, j, v), bold=(j == 1))
body(ov.cell(8, 1, 'Total'), bold=True); body(ov.cell(8, 2, '=SUM(B5:B7)'), bold=True)
for j in range(3, 6): body(ov.cell(8, j))
notes = [
 ('Weekly rhythm', 'One reel every Friday evening. Carousels on Sunday mornings or Monday/Wednesday evenings. Static posts fill weekday lunchtimes and weekend mornings.'),
 ('Photos', 'Unsplash or Pexels only (Pexels for any video clip). One photo per static post. Keep the photographer credit in the Plan sheet before export.'),
 ('Design', 'Full-bleed photo, white headline over a shaded edge, small Sunset Weekly logo. One font family, no stickers, gradients or emoji on the image. See the Style tab.'),
 ('Size', 'Feed 1080 × 1350. The profile grid shows a 3:4 crop, so keep text and logo inside the centre 1012 × 1350 area. Reels 1080 × 1920.'),
 ('Deadlines', 'Start = 4 working days before posting, due = 2 working days before, skipping weekends and the days off below (same rule as the client sheet).'),
 ('Measure', 'Fill the Tracker tab 48 hours after each post. After two weeks, compare saves, shares and website visits by format and slot.'),
]
r = 10
for k, v in notes:
    body(ov.cell(r, 1, k), bold=True); body(ov.cell(r, 2, v)); ov.merge_cells(start_row=r, start_column=2, end_row=r, end_column=5)
    ov.row_dimensions[r].height = 32; r += 1
r += 1
body(ov.cell(r, 1, 'Days off'), bold=True)
hol = [dt.datetime(2026, 12, 25), dt.datetime(2026, 12, 28), dt.datetime(2027, 1, 1)]
for k, h in enumerate(hol):
    c = ov.cell(r + k, 3, h); body(c); c.number_format = 'ddd d mmm yyyy'
HOL = f'Overview!$C${r}:$C${r+2}'
ov.freeze_panes = 'A5'

# ---------- Plan ----------
pl = wb.create_sheet('Plan')
title(pl, 'Publishing plan with format reasoning',
      'One row per piece, in posting order. Pakistan time = UK time + 5 hours (UK is on GMT in January). Start and due dates are formulas.', 17)
cols = ['Week', 'ID', 'UK date', 'UK time', 'Pakistan time', 'Format', 'Destination', 'Headline / hook', 'Why this format',
        'Main goal', 'What we make (keep it simple)', 'Photo search (Unsplash / Pexels)', 'Client reference', 'Partner (internal)',
        'Check before posting', 'Start design', 'Design due']
header(pl, 4, cols, [8, 7, 13, 8, 15, 10, 16, 30, 38, 16, 44, 40, 22, 20, 44, 13, 13])
fill = {'Reel': 'FFE8CC', 'Carousel': 'E3F2FD', 'Static': 'F1F3F5'}
week_start = dt.datetime(2026, 12, 28)
for i, x in enumerate(rows, 5):
    d = D[x['id']]
    wk = (x['date'] - week_start).days // 7 + 1
    vals = [f'Week {wk}', x['id'], x['date'], x['time'], f'=C{i}+D{i}+TIME(5,0,0)', x['fmt'], x['dest'], x['hook'],
            d[0], d[1], d[2], d[3], x['ref'], partners[x['id']], d[4], f'=WORKDAY(C{i},-4,{HOL})', f'=WORKDAY(C{i},-2,{HOL})']
    for j, v in enumerate(vals, 1):
        c = pl.cell(i, j, v); body(c, bold=(j == 2))
        if j == 13: c.font = Font(name=F, size=10, color='1565C0', underline='single')
    pl.cell(i, 6).fill = PatternFill('solid', fgColor=fill[x['fmt']])
    pl.cell(i, 3).number_format = 'ddd d mmm'; pl.cell(i, 4).number_format = 'hh:mm'
    pl.cell(i, 5).number_format = 'ddd d mmm hh:mm'
    pl.cell(i, 16).number_format = pl.cell(i, 17).number_format = 'ddd d mmm'
    pl.row_dimensions[i].height = 78
pl.freeze_panes = 'C5'; pl.auto_filter.ref = 'A4:Q25'

# ---------- Work order ----------
off = {h.date() for h in hol}
def back(d, n):
    d = d.date()
    while n:
        d -= dt.timedelta(1)
        if d.weekday() < 5 and d not in off: n -= 1
    return d
order = sorted(rows, key=lambda x: (back(x['date'], 4), x['date']))
wo = wb.create_sheet('Work order')
title(wo, 'Work order: what to make first',
      'Sorted by design start date, so you can work through the list one by one. Update Status here; dates follow the Plan tab.', 9)
header(wo, 4, ['#', 'ID', 'Format', 'Destination', 'Start design', 'Design due', 'Posts on (UK)', 'Status', 'Notes'],
       [5, 7, 11, 22, 14, 14, 15, 18, 40])
dv = DataValidation(type='list', formula1='"Not started,In design,Sent for approval,Changes asked,Approved,Scheduled,Posted"', allow_blank=True)
wo.add_data_validation(dv)
for k, x in enumerate(order, 1):
    i = k + 4
    m = f'MATCH($B{i},Plan!$B$5:$B$25,0)'
    vals = [k, x['id'], f'=INDEX(Plan!$F$5:$F$25,{m})', f'=INDEX(Plan!$G$5:$G$25,{m})', f'=INDEX(Plan!$P$5:$P$25,{m})',
            f'=INDEX(Plan!$Q$5:$Q$25,{m})', f'=INDEX(Plan!$C$5:$C$25,{m})', 'Not started', '']
    for j, v in enumerate(vals, 1): body(wo.cell(i, j, v), bold=(j == 2))
    for j in (5, 6, 7): wo.cell(i, j).number_format = 'ddd d mmm'
    dv.add(wo.cell(i, 8))
body(wo.cell(5, 9, 'First batch (R01, S06, C02, S01) falls over Christmas. Start it in the week of 21 Dec.'))
wo.freeze_panes = 'C5'

# ---------- Checks ----------
ck = wb.create_sheet('Checks for client')
title(ck, 'Things we checked in the brief', 'Nothing here changes the plan without client approval. "Ask client" marks a decision for them.', 5)
header(ck, 4, ['#', 'Item', 'What we found', 'Suggested action', 'Ask client?'], [5, 14, 58, 58, 12])
checks = [
 ('R01', 'Posts on Fri 1 Jan, which is a planned day off.', 'Approve by 30 Dec and schedule it in advance in Meta Business Suite.', 'Yes'),
 ('Batch 1', 'R01, S06 and C02 all start Thu 24 Dec and are due Wed 30 Dec, across the Christmas days off.', 'Start these in the week of 21 Dec and send for approval before 24 Dec.', 'Yes'),
 ('S07 + C06', 'Two Maldives packing pieces six days apart (beach bag, then packing list), both with Crocs UK.', 'Keep S07 about shoes only and C06 about the island-transfer baggage limit, or move one to February.', 'Yes'),
 ('C07 + S03', 'Two New York pieces in five days.', 'C07 is practical tips, S03 is photo-led. Keep them clearly different.', 'No'),
 ('R03', 'European Sleeper winter 2026–27 timetable has dropped nights and line works near Dresden.', 'Confirm the Amsterdam to Prague service on the operator site before 13 Jan.', 'No'),
 ('R02', 'Ride and character footage of branded parks needs clearance; stock coverage is thin.', 'Ask Yas Island for approved media.', 'Yes'),
 ('R04, C06', 'The brief mentions an overhead packing shoot / flat lay, but the request is for stock photos only.', 'Use Pexels top-view packing clips and Unsplash flat lays unless a shoot is planned.', 'Yes'),
 ('Partners', 'Paid partner posts must be labelled as ads at the start (UK ASA). "Affiliate" alone is not enough.', 'For confirmed paid posts use the Paid partnership tag plus "Ad" at the start of the caption.', 'Yes'),
 ('Grid', 'The Instagram profile grid now shows a 3:4 crop of 4:5 posts.', 'Keep text and logo inside the centre 1012 × 1350 area of every 1080 × 1350 design.', 'No'),
 ('Photos', 'Some briefs describe very specific scenes (case in Santorini, laptop by rice terraces).', 'Use the closest real photo. No AI images or fake composites, in line with the client style.', 'No'),
]
for k, (a, b, c, d) in enumerate(checks, 1):
    i = k + 4
    for j, v in enumerate([k, a, b, c, d], 1): body(ck.cell(i, j, v), bold=(j == 2))
    ck.row_dimensions[i].height = 44

# ---------- Research ----------
rs = wb.create_sheet('Research')
title(rs, 'Research behind the plan', 'Vendor studies differ in method, so treat numbers as direction, not promises. The Tracker tab tests them on this account.', 4)
header(rs, 4, ['Finding', 'What it means for this plan', 'Source', ''], [58, 58, 34, 2])
res = [
 ('Reels reach about 2.25x more people than single images and 1.36x more than carousels (Buffer, 2026).', 'Reels carry discovery: one every Friday.', 'Buffer: best content format 2026', 'https://buffer.com/resources/data-best-content-format-social-media/'),
 ('Carousels get more engagement per person reached than reels, and about 9x more saves than single images (Buffer, Metricool 2026).', 'Checklists, routes and itineraries go in carousels.', 'Metricool Instagram study 2026', 'https://metricool.com/press-release-instagram-study-2026/'),
 ('Single-image reach and engagement fell year on year (Metricool, Socialinsider).', 'Static posts each carry one question to earn comments.', 'Socialinsider 2026 benchmarks', 'https://www.socialinsider.io/blog/instagram-benchmarks/'),
 ('Sunshine Saturday (first Saturdays of January) is the UK\'s busiest holiday-booking day; agents say the 2nd and 3rd Saturdays are also peaks.', 'January posts can lean into planning and booking. S06 lands on Sat 2 Jan.', 'ATOL: Sunshine Saturday 2026', 'https://www.atol.org/news-and-blogs/2026/01/03/sunshine-saturday-set-for-record-bookings-as-thousands-more-plan-to-jet-off-on-holiday/'),
 ('No single best UK posting time; sources point to weekday evenings and late mornings.', 'Keep the client\'s test slots (11:00, 12:30, 18:30) and review after two weeks.', 'Sprout Social: best times UK', 'https://sproutsocial.com/insights/best-times-to-post-on-social-media-uk/'),
 ('The profile grid previews at 3:4; 1080 × 1350 still uploads normally.', 'Centre-safe text area on every design.', 'Buffer: Instagram image sizes', 'https://buffer.com/resources/instagram-image-size/'),
 ('UK ASA: ads, including affiliate links, need a clear label such as "Ad" up front.', 'Applies once a partner campaign is confirmed.', 'ASA influencer guide', 'https://www.asa.org.uk/resource/influencers-guide.html'),
 ('European Sleeper winter timetable: some dropped nights and line works; bookings open to 18 Mar 2027.', 'Confirm before R03 goes live.', 'European Sleeper timetable', 'https://www.europeansleeper.eu/en/timetable'),
]
for k, (a, b, t, u) in enumerate(res, 5):
    body(rs.cell(k, 1, a)); body(rs.cell(k, 2, b))
    c = rs.cell(k, 3, f'=HYPERLINK("{u}","{t}")'); body(c); c.font = Font(name=F, size=10, color='1565C0', underline='single')
    rs.row_dimensions[k].height = 44

# ---------- Style ----------
st = wb.create_sheet('Style')
title(st, 'Simple style rules (client: plain text, real photos)', 'Use the approved brand kit for final colours and the logo.', 2)
header(st, 4, ['Rule', 'Detail'], [26, 90])
rules = [
 ('Photo first', 'One real travel photo fills the frame. Unsplash or Pexels, location confirmed, credit kept. No AI images.'),
 ('Text on image', 'Headline up to about 8 words, white, on a shaded edge of the photo. Subheading smaller, below it. Questions go in the caption.'),
 ('Typography', 'One clean sans-serif family in two weights. No outlines, glows, stickers, emoji or busy gradients.'),
 ('Logo', 'Small Sunset Weekly logo in the same corner on every piece.'),
 ('Carousels', 'Headline on slide 1, slide number in one corner, same layout on every slide, final prompt under the last tip.'),
 ('Reels', 'Hook on screen in the first 3 seconds, one short line per shot, licensed music, hold the last shot long enough to read. Keep text away from the bottom and right edges where Instagram buttons sit.'),
 ('Safe area', 'Feed 1080 × 1350: keep text inside the centre 1012 × 1350. Check the grid preview before posting.'),
 ('Captions', 'Use the client caption and hashtags from their sheet. Add "Ad" at the start only for confirmed paid partner posts.'),
]
for k, (a, b) in enumerate(rules, 5):
    body(st.cell(k, 1, a), bold=True); body(st.cell(k, 2, b)); st.row_dimensions[k].height = 34

# ---------- Tracker ----------
tr = wb.create_sheet('Tracker')
title(tr, 'Results tracker', 'Enter numbers from Instagram Insights 48 hours after posting. Blue cells are inputs; rates are formulas.', 12)
header(tr, 4, ['ID', 'Format', 'Posted (UK)', 'Reach', 'Likes', 'Comments', 'Shares', 'Saves', 'Website taps', 'Engagement / reach', 'Saves / reach', 'Shares / reach'],
       [7, 11, 14, 10, 9, 11, 9, 9, 13, 18, 14, 14])
for k, x in enumerate(rows, 5):
    m = f'MATCH($A{k},Plan!$B$5:$B$25,0)'
    vals = [x['id'], f'=INDEX(Plan!$F$5:$F$25,{m})', f'=INDEX(Plan!$C$5:$C$25,{m})', None, None, None, None, None, None,
            f'=IF(D{k}>0,(E{k}+F{k}+G{k}+H{k})/D{k},"")', f'=IF(D{k}>0,H{k}/D{k},"")', f'=IF(D{k}>0,G{k}/D{k},"")']
    for j, v in enumerate(vals, 1):
        c = tr.cell(k, j, v); body(c, bold=(j == 1))
        if 4 <= j <= 9: c.font = Font(name=F, size=10, color='0000FF'); c.number_format = '#,##0'
        if j >= 10: c.number_format = '0.0%'
    tr.cell(k, 3).number_format = 'ddd d mmm'
r = 28
body(tr.cell(r - 1, 1, 'Average by format'), bold=True)
for k, f in enumerate(['Static', 'Carousel', 'Reel']):
    i = r + k
    body(tr.cell(i, 2, f), bold=True)
    body(tr.cell(i, 3, 'Avg reach'))
    c = tr.cell(i, 4, f'=IFERROR(AVERAGEIFS($D$5:$D$25,$B$5:$B$25,B{i},$D$5:$D$25,">0"),"")'); body(c); c.number_format = '#,##0'
    for j, col in zip((10, 11, 12), ('J', 'K', 'L')):
        c = tr.cell(i, j, f'=IFERROR(AVERAGEIFS(${col}$5:${col}$25,$B$5:$B$25,B{i},$D$5:$D$25,">0"),"")'); body(c); c.number_format = '0.0%'
tr.freeze_panes = 'B5'

for ws in wb:
    ws.sheet_view.showGridLines = False
wb.save(OUT)
print('saved', OUT)
