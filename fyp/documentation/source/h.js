// Shared helpers for the StudyPath documentation (University of Education format)
const fs = require('fs'); const path = require('path');
const D = require('docx');
const { Paragraph, TextRun, ImageRun, Table, TableRow, TableCell, AlignmentType, WidthType, ShadingType, BorderStyle,
  PageBreak, HeadingLevel, VerticalAlign, TabStopType } = D;
const DIR = __dirname; const F = 'Times New Roman';
const CW = 11906 - 2160 - 1440; // content width (DXA)
const r = (t, o = {}) => new TextRun({ text: t, font: F, size: o.size || 24, bold: o.bold, italics: o.italics, color: o.color, highlight: o.hl, underline: o.underline });
const ph = (t, o = {}) => r(t, { ...o, hl: 'yellow' });
const runs = (c, o) => (typeof c === 'string' ? [r(c, o)] : c);
const P = (c, o = {}) => new Paragraph({ alignment: o.align || AlignmentType.JUSTIFIED, spacing: { after: o.after ?? 160, before: o.before || 0, line: 240 }, keepNext: o.keepNext, pageBreakBefore: o.pbb, indent: o.indent, children: runs(c, o) });
const C = (c, o = {}) => P(c, { ...o, align: AlignmentType.CENTER });
const blank = (n = 1) => Array.from({ length: n }, () => new Paragraph({ spacing: { after: 0 }, children: [r('')] }));
const H1 = (t, o = {}) => new Paragraph({ heading: HeadingLevel.HEADING_1, keepNext: true, pageBreakBefore: o.pbb, spacing: { before: o.first ? 0 : 280, after: 160 }, children: [r(t, { bold: true, size: 28 })] });
const H2 = (t) => new Paragraph({ heading: HeadingLevel.HEADING_2, keepNext: true, spacing: { before: 200, after: 120 }, children: [r(t, { bold: true, size: 24 })] });
const B = (c, lvl = 0) => new Paragraph({ numbering: { reference: 'bul', level: lvl }, alignment: AlignmentType.JUSTIFIED, spacing: { after: 80 }, children: runs(c) });
const N = (c, ref = 'num') => new Paragraph({ numbering: { reference: ref, level: 0 }, alignment: AlignmentType.JUSTIFIED, spacing: { after: 80 }, children: runs(c) });
const brk = () => new Paragraph({ spacing: { after: 0, before: 0, line: 240 }, children: [new TextRun({ font: F, size: 2, text: '' }), new PageBreak()] });
const border = { style: BorderStyle.SINGLE, size: 4, color: '000000' };
const borders = { top: border, bottom: border, left: border, right: border };
function cellParas(v, o) {
  if (Array.isArray(v) && v.length && v[0] instanceof D.TextRun) return [new Paragraph({ alignment: o.align || AlignmentType.LEFT, spacing: { after: 40 }, children: v })];
  if (Array.isArray(v) && v.length && typeof v[0] === 'object' && v[0].para) return v.map((x) => x.para);
  const items = Array.isArray(v) && (v.length === 0 || typeof v[0] === 'string' || (v[0] && v[0].bullet)) ? v : [v];
  return items.map((it) => {
    if (it && it.bullet) return new Paragraph({ spacing: { after: 40 }, indent: { left: 280, hanging: 200 }, children: [r('• ' + it.bullet, { size: o.size || 22 })] });
    return new Paragraph({ alignment: o.align || AlignmentType.LEFT, spacing: { after: 40 }, children: typeof it === 'string' ? [r(it, { size: o.size || 22, bold: o.bold })] : [it] });
  });
}
function cell(v, w, o = {}) {
  return new TableCell({ borders, width: { size: w, type: WidthType.DXA }, verticalAlign: o.valign || VerticalAlign.TOP,
    shading: o.fill ? { fill: o.fill, type: ShadingType.CLEAR, color: 'auto' } : undefined,
    margins: { top: 60, bottom: 60, left: 100, right: 100 }, children: cellParas(v, o) });
}
function table(widths, head, rows, o = {}) {
  return new Table({ width: { size: widths.reduce((a, b) => a + b, 0), type: WidthType.DXA }, columnWidths: widths,
    rows: [new TableRow({ tableHeader: true, cantSplit: true, children: head.map((t, i) => cell(t, widths[i], { bold: true, fill: 'D9D9D9', size: 22, align: o.headAlign })) }),
      ...rows.map((row) => new TableRow({ cantSplit: o.split ? false : true, children: row.map((v, i) => cell(v, widths[i], { align: i > 0 ? o.align : undefined, size: o.size })) }))] });
}
// Format rule: table number ABOVE the table, tables/figures on their own pages, no text mixed in.
const lists = { tables: [], figures: [] };
function tableBlock(cap, tbl, o = {}) {
  lists.tables.push(cap);
  return [new Paragraph({ pageBreakBefore: !o.samePage, keepNext: true, alignment: AlignmentType.CENTER, spacing: { before: o.samePage ? 360 : 0, after: 120 }, children: [r(cap, { bold: true })] }), tbl, ...(o.noBreak ? [] : [brk()])];
}
function pngSize(file) { const b = fs.readFileSync(file); return [b.readUInt32BE(16), b.readUInt32BE(20)]; }
function figBlock(file, cap, o = {}) {
  lists.figures.push(cap);
  const [pw, phh] = pngSize(path.join(DIR, file)); const maxW = o.w || 550, maxH = o.h || 770;
  let w = maxW, h = Math.round(phh * w / pw); if (h > maxH) { h = maxH; w = Math.round(pw * h / phh); }
  return [new Paragraph({ pageBreakBefore: !o.samePage, keepNext: true, alignment: AlignmentType.CENTER, spacing: { before: o.samePage ? 360 : 0, after: 80 },
    children: [new ImageRun({ type: 'png', data: fs.readFileSync(path.join(DIR, file)), transformation: { width: w, height: h } })] }),
    new Paragraph({ alignment: AlignmentType.CENTER, spacing: { after: 120 }, children: [r(cap, { bold: true })] }), ...(o.noBreak ? [] : [brk()])];
}
// use case scenario block (sample format)
function useCase(u) {
  const line = (k, v) => P([r(k + ': ', { bold: true }), r(v)], { after: 80, align: AlignmentType.LEFT });
  const out = [H2(`${u.no} ${u.name}`), line('UC Number', u.no), line('UC Name', u.name), line('Functional Requirement No', u.fr),
    line('Primary Actors/Stakeholders', u.primary), line('Secondary Actors/Stakeholders', u.secondary), line('Description', u.desc),
    line('Preconditions', u.pre), P([r('Main Success Scenario (MSS):', { bold: true })], { after: 60, keepNext: true })];
  u.mss.forEach((m, i) => out.push(P(`${i + 1}. ${m}`, { after: 40, indent: { left: 720, hanging: 300 }, align: AlignmentType.LEFT })));
  out.push(P([r('Alternative Scenario:', { bold: true })], { before: 80, after: 60, keepNext: true }));
  u.alt.forEach((m, i) => out.push(P(`${i + 1}. ${m}`, { after: 40, indent: { left: 720, hanging: 300 }, align: AlignmentType.LEFT })));
  out.push(P([r('Post conditions:', { bold: true })], { before: 80, after: 60, keepNext: true }));
  u.post.forEach((m, i) => out.push(P(`${i + 1}. ${m}`, { after: 40, indent: { left: 720, hanging: 300 }, align: AlignmentType.LEFT })));
  return out;
}
module.exports = { D, F, CW, DIR, r, ph, P, C, blank, H1, H2, B, N, brk, cell, table, tableBlock, figBlock, useCase, lists, AlignmentType, TabStopType };
