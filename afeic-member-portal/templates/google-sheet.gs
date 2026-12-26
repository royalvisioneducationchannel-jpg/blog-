/**
 * AFEIC Member Portal: live Google Sheet.
 * Run "setup" once. After that the sheet updates itself every minute, and
 * choosing Approve or Reject in the Decision column updates the website.
 */
const API = '{{API}}';
const KEY = '{{KEY}}';

const TAB = 'Applications';
const COLUMNS = [
  ['Application ID', 'application', 110],
  ['Status', 'status', 95],
  ['Decision', null, 130],
  ['Reason (needed to reject)', 'reason', 220],
  ['Result', null, 230],
  ['Fee', 'fee', 130],
  ['What to check', 'check', 330],
  ['Receipt and photos', 'details', 135],
  ['Amount', 'amount', 90],
  ['Transaction ID', 'txn', 160],
  ['Paid on', 'paidOn', 100],
  ['Sent by', 'payer', 150],
  ['Full name', 'name', 170],
  ['Company', 'company', 190],
  ['City', 'city', 110],
  ['Mobile', 'mobile', 145],
  ['Email', 'email', 200],
  ['Membership ID', 'membership', 145],
  ['Tell the member', 'whatsapp', 135],
  ['Submitted', 'submitted', 160],
  ['Decided', 'decided', 160],
  ['Decided by', 'decidedBy', 180],
  ['Record', 'id', 70]
];
const col = name => COLUMNS.findIndex(c => c[0].indexOf(name) === 0) + 1;

function onOpen() {
  SpreadsheetApp.getUi().createMenu('AFEIC')
    .addItem('Get new applications now', 'pull')
    .addItem('Rebuild the whole list', 'rebuild')
    .addToUi();
}

function setup() {
  const book = SpreadsheetApp.getActive();
  book.setSpreadsheetTimeZone('Asia/Karachi');
  const sheet = book.getSheetByName(TAB) || book.insertSheet(TAB, 0);
  const width = COLUMNS.length;
  if (sheet.getMaxColumns() < width) sheet.insertColumnsAfter(sheet.getMaxColumns(), width - sheet.getMaxColumns());
  if (sheet.getMaxRows() < 3001) sheet.insertRowsAfter(sheet.getMaxRows(), 3001 - sheet.getMaxRows());
  const rows = sheet.getMaxRows() - 1;

  sheet.getRange(1, 1, 1, width).setValues([COLUMNS.map(c => c[0])])
    .setFontWeight('bold').setFontColor('#ffffff').setBackground('#10298a').setVerticalAlignment('middle');
  sheet.setRowHeight(1, 36);
  sheet.setFrozenRows(1);
  sheet.setFrozenColumns(3);
  COLUMNS.forEach((c, i) => sheet.setColumnWidth(i + 1, c[2]));
  rowStyle_(sheet, 2, rows);

  sheet.getProtections(SpreadsheetApp.ProtectionType.SHEET).forEach(p => p.remove());
  const lock = sheet.protect().setDescription('Filled by the website');
  lock.removeEditors(lock.getEditors());
  if (lock.canDomainEdit()) lock.setDomainEdit(false);
  areas_(sheet);

  guide_(book);
  ScriptApp.getProjectTriggers().forEach(t => ScriptApp.deleteTrigger(t));
  ScriptApp.newTrigger('onDecision').forSpreadsheet(book).onEdit().create();
  ScriptApp.newTrigger('pull').timeBased().everyMinutes(1).create();
  rebuild();
}

/** Look and choices of member rows. New rows on top would otherwise copy the heading. */
function rowStyle_(sheet, first, rows) {
  sheet.getRange(first, 1, rows, COLUMNS.length).setVerticalAlignment('middle').setWrap(true).setNumberFormat('@')
    .setFontWeight('normal').setFontColor('#000000').setBackground(null);
  sheet.getRange(first, col('Record'), rows, 1).setNumberFormat('0');
  sheet.getRange(first, col('Decision'), rows, 1).setBackground('#fff6cc').setDataValidation(
    SpreadsheetApp.newDataValidation().requireValueInList(['Approve', 'Reject', 'Back to pending'], true).setAllowInvalid(false).build());
  sheet.getRange(first, col('Reason'), rows, 1).setBackground('#fff6cc');
}

/** Rules that must cover every member row, also after rows were added on top. */
function areas_(sheet) {
  const rows = sheet.getMaxRows() - 1;
  const status = sheet.getRange(2, col('Status'), rows, 1);
  const check = sheet.getRange(2, col('What to check'), rows, 1);
  const rule = (text, back, front) => SpreadsheetApp.newConditionalFormatRule()
    .whenTextEqualTo(text).setBackground(back).setFontColor(front).setBold(true).setRanges([status]).build();
  sheet.setConditionalFormatRules([
    rule('Pending', '#ffd500', '#3d3000'), rule('Approved', '#0a7a3c', '#ffffff'), rule('Rejected', '#b3141b', '#ffffff'),
    SpreadsheetApp.newConditionalFormatRule().whenTextStartsWith('WARNING').setBackground('#ffdcdc').setFontColor('#8f0d13').setRanges([check]).build()
  ]);
  // Only Decision and Reason can be edited by the people you share the sheet with.
  sheet.getProtections(SpreadsheetApp.ProtectionType.SHEET)
    .forEach(p => p.setUnprotectedRanges([sheet.getRange(2, col('Decision'), rows, 2)]));
}

function guide_(book) {
  const sheet = book.getSheetByName('How to approve') || book.insertSheet('How to approve', 1);
  const lines = [
    ['How to approve a member'],
    ['1. Open the Applications tab and find a yellow "Pending" row. The newest member is on top.'],
    ['2. Read "What to check", then open the link under "Receipt and photos".'],
    ['3. New payment: find the same amount and transaction ID in the bank or wallet account. A screenshot alone is not proof.'],
    ['4. Says already paid: find the name or mobile number in your paid members record.'],
    ['5. Correct: choose Approve in the Decision column. The Membership ID and verified card are made at once.'],
    ['6. Not correct: write the reason first, then choose Reject. The member sees your reason and can send payment again.'],
    ['7. Press the link under "Tell the member" to send the result on WhatsApp.'],
    ['Everyone who can edit this sheet can approve members. Share it only with people you trust.']
  ];
  sheet.clear();
  sheet.getRange(1, 1, lines.length, 1).setValues(lines).setWrap(true).setFontSize(12);
  sheet.getRange(1, 1).setFontSize(18).setFontWeight('bold').setFontColor('#10298a');
  sheet.getRange(lines.length, 1).setFontWeight('bold');
  sheet.setColumnWidth(1, 760);
  sheet.getRange(1, 3, 4, 2).setValues([['Count', ''], ['Pending', 0], ['Approved', 0], ['Rejected', 0]]);
  sheet.getRange(1, 3).setFontWeight('bold');
}

function counts_(counts) {
  const sheet = SpreadsheetApp.getActive().getSheetByName('How to approve');
  if (sheet && counts) sheet.getRange(2, 4, 3, 1).setValues([[counts.pending], [counts.approved], [counts.rejected]]);
}

function call_(method, data) {
  const body = JSON.stringify(data);
  const time = String(Math.floor(Date.now() / 1000));
  const sign = Utilities.computeHmacSha256Signature(time + '.' + '/afeic/v1/sheet/' + method + '.' + body, KEY, Utilities.Charset.UTF_8)
    .map(b => ('0' + (b & 255).toString(16)).slice(-2)).join('');
  const options = {
    method: 'post', contentType: 'application/json', payload: body, muteHttpExceptions: true,
    headers: { 'X-AFEIC-Time': time, 'X-AFEIC-Sign': sign }
  };
  // Tries again when the connection drops. Sending the same decision twice changes nothing.
  let reply;
  for (let left = 3; !reply; left--) {
    try {
      reply = UrlFetchApp.fetch(API + method, options);
    } catch (err) {
      if (!left) throw new Error('The website could not be reached. Try again in a minute.');
      Utilities.sleep(1500);
    }
  }
  let json = {};
  try { json = JSON.parse(reply.getContentText()); } catch (e) {}
  if (reply.getResponseCode() !== 200) throw new Error(json.message || 'The website did not answer (' + reply.getResponseCode() + ').');
  return json;
}

/** Stops member text such as "=IMPORTXML()" from running as a formula. */
function safe_(value) {
  const text = String(value == null ? '' : value);
  return /^[=+\-@]/.test(text) ? "'" + text : text;
}

function link_(cell, url, label) {
  cell.setRichTextValue(SpreadsheetApp.newRichTextValue().setText(label).setLinkUrl(String(url)).build());
}

function writeRow_(sheet, line, row) {
  COLUMNS.forEach((c, i) => {
    if (!c[1]) return;
    const cell = sheet.getRange(line, i + 1);
    if (c[1] === 'details' || c[1] === 'whatsapp') {
      link_(cell, row[c[1]], c[1] === 'details' ? 'Open' : 'Send WhatsApp');
    } else {
      cell.setValue(safe_(row[c[1]]));
    }
  });
}

function lines_(sheet) {
  const last = sheet.getLastRow();
  const map = {};
  if (last > 1) sheet.getRange(2, col('Record'), last - 1, 1).getValues().forEach((v, i) => { if (v[0] !== '') map[String(v[0])] = i + 2; });
  return map;
}

function pull() {
  sync_(false);
}

/** all: the list was emptied, so rows are filled in and then sorted. */
function sync_(all) {
  const lock = LockService.getScriptLock();
  if (!lock.tryLock(20000)) return;
  try {
    const store = PropertiesService.getScriptProperties();
    let more = true;
    while (more) {
      const reply = call_('pull', { since: Number(store.getProperty('rev') || 0) });
      more = reply.more;
      if (!reply.rows.length) break;
      const sheet = SpreadsheetApp.getActive().getSheetByName(TAB);
      const lines = lines_(sheet);
      const fresh = reply.rows.filter(row => !lines[String(row.id)]).sort((a, b) => b.id - a.id);
      let first = 2;
      if (all) {
        first = Math.max(1, ...Object.values(lines)) + 1;
        const missing = first + fresh.length - 1 - sheet.getMaxRows();
        if (missing > 0) {
          sheet.insertRowsAfter(sheet.getMaxRows(), missing);
          rowStyle_(sheet, first, fresh.length);
          areas_(sheet);
        }
      } else if (fresh.length) {
        // Rows are inserted, not sorted: a decision somebody is typing stays with its own member.
        sheet.insertRowsBefore(2, fresh.length);
        rowStyle_(sheet, 2, fresh.length);
        areas_(sheet);
        Object.keys(lines).forEach(id => { lines[id] += fresh.length; });
      }
      fresh.forEach((row, i) => { lines[String(row.id)] = first + i; });
      reply.rows.forEach(row => writeRow_(sheet, lines[String(row.id)], row));
      counts_(reply.counts);
      SpreadsheetApp.flush();
      store.setProperty('rev', String(reply.rev));
    }
    if (all) {
      const sheet = SpreadsheetApp.getActive().getSheetByName(TAB);
      const last = sheet.getLastRow();
      if (last > 2) sheet.getRange(2, 1, last - 1, COLUMNS.length).sort({ column: col('Record'), ascending: false });
    }
  } finally {
    lock.releaseLock();
  }
}

function rebuild() {
  const sheet = SpreadsheetApp.getActive().getSheetByName(TAB);
  if (sheet.getLastRow() > 1) sheet.getRange(2, 1, sheet.getLastRow() - 1, COLUMNS.length).clearContent();
  PropertiesService.getScriptProperties().deleteProperty('rev');
  sync_(true);
}

/** Runs when somebody edits Decision or Reason. */
function onDecision(e) {
  const range = e && e.range;
  if (!range || range.getSheet().getName() !== TAB || range.getLastRow() < 2) return;
  if (range.getLastColumn() < col('Decision') || range.getColumn() > col('Reason')) return;
  const sheet = range.getSheet();
  // Members are remembered by their record, because a new row on top can move them while this waits.
  const top = Math.max(2, range.getRow());
  const ids = sheet.getRange(top, col('Record'), range.getLastRow() - top + 1, 1).getValues().map(v => String(v[0])).filter(id => id);
  const lock = LockService.getScriptLock();
  lock.waitLock(30000);
  try {
    const lines = lines_(sheet);
    let by = '';
    try { by = e.user ? e.user.getEmail() : ''; } catch (err) {}
    ids.forEach(id => { if (lines[id]) decideLine_(sheet, lines[id], by); });
  } finally {
    lock.releaseLock();
  }
}

function decideLine_(sheet, line, by) {
  // Record and decision are read from the same row, so a moved row can never approve someone else.
  const values = sheet.getRange(line, 1, 1, COLUMNS.length).getValues()[0];
  const decision = values[col('Decision') - 1];
  const reason = String(values[col('Reason') - 1]).trim();
  const id = values[col('Record') - 1];
  const result = sheet.getRange(line, col('Result'));
  if (!decision || !id) return;
  if (decision === 'Reject' && !reason) {
    result.setValue('Write the reason in the Reason column. It will then be sent.');
    return;
  }
  result.setValue('Saving...');
  SpreadsheetApp.flush();
  try {
    const reply = call_('decide', { id: Number(id), decision: decision, reason: reason, by: by });
    writeRow_(sheet, line, reply.row);
    sheet.getRange(line, col('Decision')).clearContent();
    result.setValue('Done: ' + reply.row.status + (reply.row.membership ? ', ' + reply.row.membership : ''));
    counts_(reply.counts);
  } catch (err) {
    result.setValue('Not saved: ' + err.message);
  }
}
