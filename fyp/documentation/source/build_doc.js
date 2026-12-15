// StudyPath FYP documentation: front matter + Chapters 1-4 (University of Education format)
const fs = require('fs'); const path = require('path');
const h = require('./h');
const { D, F, CW, DIR, r, ph, P, C, blank, lists } = h;
const { Document, Packer, Paragraph, TextRun, ImageRun, Header, Footer, PageNumber, AlignmentType, LevelFormat, SectionType,
  NumberFormat, VerticalAlign, TabStopType, BorderStyle, PageBreak } = D;

const TITLE = 'StudyPath: An AI Chatbot for Study Abroad Guidance, University Matching and IELTS Practice';
const OUT = 'StudyPath-FYP-Documentation-Ch1-4';
const pages = fs.existsSync(path.join(DIR, 'pages_doc.json')) ? JSON.parse(fs.readFileSync(path.join(DIR, 'pages_doc.json'))) : {};
const pg = (k) => (pages[k] !== undefined ? String(pages[k]) : '?');

// chapters first, so the table and figure lists are filled
const CH = [
  ['Gathering and Analyzing Information', 'Gathering & Analyzing Information', require('./ch1')()],
  ['Software Requirement Specification', 'Software Requirement Specification', require('./ch2')()],
  ['Analysis', 'Analysis', require('./ch3')()],
  ['Design', 'Design', require('./ch4')()],
];
const refsArr = require('./refs'); refsArr.splice(8, 0, refsArr.pop()); // Ricci after Radford (alphabetical)

const bold = (t, size = 24) => r(t, { bold: true, size });
const Cb = (t, size = 24, after = 0) => new Paragraph({ alignment: AlignmentType.CENTER, spacing: { after }, children: [bold(t, size)] });
const newPage = (children, o = {}) => new Paragraph({ pageBreakBefore: true, alignment: o.align || AlignmentType.CENTER, spacing: { after: o.after ?? 240 }, children });
const logo = (w, hh) => new Paragraph({ alignment: AlignmentType.CENTER, children: [new ImageRun({ type: 'png', data: fs.readFileSync(path.join(DIR, 'logo.png')), transformation: { width: w, height: hh } })] });

// ---------- Title page (no header, footer or number) ----------
const titlePage = [
  Cb(TITLE.toUpperCase(), 32), ...blank(3), logo(167, 181), ...blank(2),
  Cb('Session 2023 – 2027', 24, 120),
  Cb('Supervisor: Dr. Waseeq ul Islam, Lecturer', 24, 240),
  new Paragraph({ indent: { left: 1440 }, spacing: { after: 60 }, children: [bold('Project ID: '), ph('                    ')] }),
  new Paragraph({ indent: { left: 1440 }, spacing: { after: 60 }, children: [bold('Program: BSCS')] }),
  new Paragraph({ indent: { left: 1440 }, spacing: { after: 240 }, children: [bold('Shift: Morning')] }),
  Cb('Submitted By', 24, 120),
  ...[['Wasif Ali', 'BSF23005089'], ['Muhammad Saleem', 'BSF23005080']].map(([n, roll]) => new Paragraph({
    tabStops: [{ type: TabStopType.LEFT, position: 2200 }, { type: TabStopType.LEFT, position: 5200 }], spacing: { after: 60 },
    children: [r('\t' + n + '\t' + roll)] })),
  ...blank(2),
  Cb('DEPARTMENT OF INFORMATION SCIENCES', 28), Cb('UNIVERSITY OF EDUCATION, LAHORE', 28), Cb('FAISALABAD CAMPUS', 28, 240),
  Cb('December 2026', 24),
];

// ---------- Front matter (roman numbers) ----------
const sigBlock = (name) => [
  new Paragraph({ spacing: { before: 360, after: 60 }, children: [r('Signature: _______________')] }),
  new Paragraph({ spacing: { after: 60 }, children: [r('Name: '), bold(name)] }),
  new Paragraph({ spacing: { after: 60 }, children: [r('Date: _______________')] }),
];
const twoCol = (a, b) => new Paragraph({ tabStops: [{ type: TabStopType.LEFT, position: 4600 }], spacing: { after: 60 }, children: [r(a), r('\t' + b)] });
const twoSig = () => [
  new Paragraph({ spacing: { before: 480 }, children: [] }),
  twoCol('Signature: _______________', 'Signature: _______________'),
  new Paragraph({ tabStops: [{ type: TabStopType.LEFT, position: 4600 }], spacing: { after: 60 }, children: [r('Name: '), bold('WASIF ALI'), r('\tName: '), bold('MUHAMMAD SALEEM')] }),
  twoCol('Date: _______________', 'Date: _______________'),
];
const fmHead = (t) => newPage([bold(t, 28)], { after: 360 });
const J = (t, o = {}) => P(t, { after: 200, ...o });

const front = [
  // inner title page (i)
  ...blank(3), Cb(TITLE, 28), ...blank(6), Cb('BS Computer Science 2023-2027', 28), ...blank(6),
  new Paragraph({ alignment: AlignmentType.CENTER, children: [r('A project submitted in partial fulfillment of the requirements for the award of the degree of BS in Computer Science')] }),
  ...blank(9),
  Cb('DEPARTMENT OF INFORMATION SCIENCES', 24), Cb('UNIVERSITY OF EDUCATION, TOWNSHIP, LAHORE.', 24), Cb('CAMPUS: FAISALABAD', 24, 120), Cb('December 2026', 24),
  // copyright (ii)
  new Paragraph({ pageBreakBefore: true, spacing: { before: 5200 }, alignment: AlignmentType.CENTER, children: [r('© Copyright 2026. All rights reserved.')] }),
  // approval (iii)
  fmHead('PROJECT APPROVAL AND ENDORSEMENT'),
  J('“I hereby declare that I have read this project documentation, and in my opinion this project is sufficient in terms of scope and quality for the award of the degree of BS in Computer Science.”'),
  new Paragraph({ spacing: { before: 720 }, children: [] }),
  twoCol('____________________', '____________________'),
  new Paragraph({ tabStops: [{ type: TabStopType.LEFT, position: 4600 }], spacing: { after: 60 }, children: [bold('Project Primary Supervisor'), bold('\tExternal Examiner')] }),
  twoCol('Name: Dr. Waseeq ul Islam', 'Name: ____________________'),
  twoCol('Designation: Lecturer', 'Designation: _______________'),
  twoCol('University of Education, Faisalabad Campus', 'University: ________________'),
  // declaration (iv)
  fmHead('DECLARATION'),
  J(`We declare that the project entitled “${TITLE}” is the result of our own research and development, except where due reference has been made. This project has not been accepted for any degree and is not concurrently submitted as a candidate for any other degree. If, at any time, this declaration is found to be incorrect, even after the award of the BS degree in Computer Science, the university reserves the right to withdraw our BS Computer Science degree.`),
  ...twoSig(),
  // plagiarism undertaking (v)
  fmHead('PLAGIARISM UNDERTAKING'),
  J(`We, the undersigned students, hereby declare that the project report entitled “${TITLE}”, submitted, is our own original work. We solemnly declare and undertake that:`),
  J('1) We have strictly adhered to the Higher Education Commission (HEC) and University of Education policies on Anti-Plagiarism and the ethical use of Artificial Intelligence (AI) tools, ensuring complete academic integrity and authenticity of our work.'),
  J('2) We understand that any violation of plagiarism policies or unauthorized use of AI tools may result in disciplinary action, including rejection of the project, academic penalties, or other measures as prescribed by the University of Education.'),
  J('3) If we are found guilty of any form of plagiarism in the above titled project, even after the award of the BS degree, the University reserves the right to withdraw or revoke our degree. Furthermore, the HEC and the University reserve the right to publish our names on their official websites as part of the record of students who have submitted plagiarized work.'),
  ...twoSig(),
  // acknowledgement (vi)
  fmHead('ACKNOWLEDGEMENT'),
  J('We sincerely acknowledge the cooperation and support provided by Dr. Waseeq ul Islam, Lecturer, Department of Information Sciences, University of Education, Faisalabad Campus, who has been a constant source of guidance throughout the course of this project. We would also like to express our gratitude to the team of Royal Vision Education, Faisalabad, for sharing their experience of student counselling and admissions, which helped us understand the real problems of students who want to study abroad.'),
  J('We are deeply thankful to our friends and families for their continuous motivation and silent support, which enabled us to work on this project.'),
  new Paragraph({ spacing: { before: 240, after: 60 }, children: [r('1. Wasif Ali')] }),
  new Paragraph({ spacing: { after: 60 }, children: [r('2. Muhammad Saleem')] }),
  // abstract (vii)
  fmHead('ABSTRACT'),
  J('Every year many Pakistani students want to study abroad, but the information they need is spread over university websites, prospectus PDFs and consultancy offices. Students do not know which universities accept their CGPA, whether IELTS is required, which scholarships they can get, whether their English is good enough, or which consultant to visit. Consultants answer the same questions again and again by hand.'),
  J('The aim of this project is to build StudyPath, a user-friendly AI chatbot that guides students from their first question to a suitable university, scholarship and consultant, and helps them practise for IELTS. The objectives are: a chat interface with sign up and login; collecting academic details in the chat; checking eligibility with our own rules; matching universities and courses as Best, Moderate or Low Match with reasons and missing requirements; finding scholarships and suggesting consultants; an AI voice-based IELTS speaking test and an AI writing check with estimated bands; and a knowledge base that keeps university information up to date from uploaded PDFs and a scheduled website check, with admin approval.'),
  J('StudyPath will be built as our own WordPress plugin with Elementor pages and a MySQL database, hosted on Hostinger. An AI language model writes explanations and scores answers, Whisper turns speech into text, and Brevo sends email reminders. We follow an Agile (Scrum) method in two-week sprints. This document covers the first four phases of the project: gathering and analysing information, the software requirement specification, the analysis (use cases and data flow diagrams) and the design (architecture, class diagram, ERD and sequence diagrams).'),
  J('The design keeps the results trustworthy: eligibility is decided by clear rules and not by the AI, and no new university data reaches students until an admin approves it. When the system is built, it will be tested with test cases, a comparison of AI band scores with an IELTS teacher, and a usability survey. The expected result is faster and clearer guidance for students and less repeated work for consultants. The main limitations are that IELTS bands are practice estimates only, not official scores, and that the AI-writing check is only a warning for review.'),
];

// lists and table of contents (filled from pages_doc.json on the second build)
const dotLine = (text, page, indent = 0, b = false) => new Paragraph({ indent: { left: indent }, spacing: { after: 60 },
  tabStops: [{ type: TabStopType.RIGHT, position: CW, leader: 'dot' }], children: [r(text, { bold: b }), r('\t' + page, { bold: b })] });
const lot = [fmHead('LIST OF TABLES'), ...lists.tables.map((t) => dotLine(t, pg(t)))];
const lof = [fmHead('LIST OF FIGURES'), ...lists.figures.map((t) => dotLine(t, pg(t)))];
const tocEntries = [];
['Acknowledgement', 'Abstract', 'List of Tables', 'List of Figures'].forEach((t) => tocEntries.push([t, 0, false]));
CH.forEach(([name], i) => {
  tocEntries.push([`CHAPTER ${i + 1}: ${name}`, 0, true]);
  const src = fs.readFileSync(path.join(DIR, `ch${i + 1}.js`), 'utf8');
  for (const m of src.matchAll(/H1\('([^']+)'/g)) tocEntries.push([m[1], 360, false]);
});
tocEntries.push(['References', 0, true]);
const toc = [fmHead('TABLE OF CONTENTS'), ...tocEntries.map(([t, ind, b]) => dotLine(t, pg(t), ind, b))];

// ---------- header / footer ----------
const header = new Header({ children: [new Paragraph({ border: { bottom: { style: BorderStyle.SINGLE, size: 6, color: '000000', space: 4 } },
  children: [r('StudyPath', { size: 22 })] })] });
const footer = new Footer({ children: [new Paragraph({ border: { top: { style: BorderStyle.SINGLE, size: 6, color: '000000', space: 4 } },
  tabStops: [{ type: TabStopType.RIGHT, position: CW }], children: [r('University of Education', { size: 22 }), new TextRun({ font: F, size: 22, children: ['\t', PageNumber.CURRENT] })] })] });
const page = { size: { width: 11906, height: 16838 }, margin: { top: 1440, bottom: 1440, left: 2160, right: 1440, header: 708, footer: 708 } };

const chapterSections = [];
CH.forEach(([name, , body], i) => {
  chapterSections.push({ properties: { type: SectionType.NEXT_PAGE, verticalAlign: VerticalAlign.CENTER,
    page: { ...page, pageNumbers: i === 0 ? { start: 1, formatType: NumberFormat.DECIMAL } : { formatType: NumberFormat.DECIMAL } } },
    headers: { default: header }, footers: { default: footer },
    children: [Cb(`CHAPTER ${i + 1}`, 32, 240), Cb(name, 32)] });
  chapterSections.push({ properties: { type: SectionType.NEXT_PAGE, page: { ...page, pageNumbers: { formatType: NumberFormat.DECIMAL } } },
    headers: { default: header }, footers: { default: footer }, children: body });
});
const refsSection = { properties: { type: SectionType.NEXT_PAGE, page: { ...page, pageNumbers: { formatType: NumberFormat.DECIMAL } } },
  headers: { default: header }, footers: { default: footer },
  children: [new Paragraph({ alignment: AlignmentType.CENTER, spacing: { after: 360 }, children: [bold('REFERENCES', 32)] }),
    ...refsArr.map((runs) => new Paragraph({ numbering: { reference: 'refs', level: 0 }, alignment: AlignmentType.LEFT, spacing: { after: 60 }, children: runs }))] };

const numCfg = (ref, fmt = LevelFormat.DECIMAL, text = '%1.') => ({ reference: ref, levels: [{ level: 0, format: fmt, text, alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 720, hanging: 540 } } } }] });
const doc = new Document({
  creator: 'StudyPath FYP team', title: TITLE,
  styles: {
    default: { document: { run: { font: F, size: 24 } } },
    paragraphStyles: [
      { id: 'Heading1', name: 'Heading 1', basedOn: 'Normal', next: 'Normal', quickFormat: true, run: { font: F, size: 28, bold: true, color: '000000' }, paragraph: { keepNext: true, outlineLevel: 0 } },
      { id: 'Heading2', name: 'Heading 2', basedOn: 'Normal', next: 'Normal', quickFormat: true, run: { font: F, size: 24, bold: true, color: '000000' }, paragraph: { keepNext: true, outlineLevel: 1 } },
    ],
  },
  numbering: { config: [
    { reference: 'bul', levels: [{ level: 0, format: LevelFormat.BULLET, text: '•', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 540, hanging: 360 } } } }] },
    numCfg('num', LevelFormat.DECIMAL, 'O%1.'), numCfg('num2', LevelFormat.DECIMAL, 'RQ%1.'), numCfg('num3'), numCfg('num4'), numCfg('num5'), numCfg('refs', LevelFormat.DECIMAL, '[%1]'),
  ] },
  sections: [
    { properties: { page }, children: titlePage },
    { properties: { type: SectionType.NEXT_PAGE, page: { ...page, pageNumbers: { start: 1, formatType: NumberFormat.LOWER_ROMAN } } },
      headers: { default: header }, footers: { default: footer }, children: [...front, ...lot, ...lof, ...toc] },
    ...chapterSections, refsSection,
  ],
});
fs.writeFileSync(path.join(DIR, 'keys_doc.json'), JSON.stringify({ toc: tocEntries.map((e) => e[0]), caps: [...lists.tables, ...lists.figures] }));
Packer.toBuffer(doc).then((b) => { fs.writeFileSync(path.join(DIR, OUT + '.docx'), b); console.log('written', lists.tables.length, 'tables', lists.figures.length, 'figures', tocEntries.length, 'toc'); });
