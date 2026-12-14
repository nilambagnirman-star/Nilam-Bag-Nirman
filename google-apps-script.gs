/**
 * Google Apps Script — Nilam Bag Nirman Enquiries Logger
 *
 * Setup:
 * 1. Create a new Google Sheet (e.g. "Nilam Bag Nirman - Enquiries").
 * 2. Open Extensions -> Apps Script, paste this entire file, and Save.
 * 3. Click Deploy -> New deployment -> Select type: Web app.
 *    - Execute as: Me
 *    - Who has access: Anyone
 * 4. Authorize and copy the Web App URL.
 * 5. Add that URL as GOOGLE_SHEET_WEBHOOK_URL in Vercel Environment Variables
 *    (and/or in config.php if hosting on Hostinger).
 */

const SHEET_NAME = 'Enquiries';

const HEADERS = [
  'Timestamp',
  'Enquiry ID',
  'Full Name',
  'Company',
  'Business Email',
  'Mobile Number',
  'Product Category',
  'Product Name',
  'Required Quantity',
  'Expected Delivery',
  'Requirements',
  'Attachments',
  'Source',
];

function getOrCreateSheet_() {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  let sheet = ss.getSheetByName(SHEET_NAME);
  if (!sheet) {
    sheet = ss.insertSheet(SHEET_NAME);
  }
  if (sheet.getLastRow() === 0) {
    sheet.appendRow(HEADERS);
    const headerRange = sheet.getRange(1, 1, 1, HEADERS.length);
    headerRange.setFontWeight('bold');
    headerRange.setBackground('#111D30');
    headerRange.setFontColor('#FFFFFF');
    sheet.setFrozenRows(1);
  }
  return sheet;
}

function doPost(e) {
  try {
    const raw = (e && e.postData && e.postData.contents) ? e.postData.contents : '{}';
    const data = JSON.parse(raw);
    const sheet = getOrCreateSheet_();

    sheet.appendRow([
      data.timestamp || new Date().toLocaleString('en-IN', { timeZone: 'Asia/Kolkata' }),
      data.enquiry_id || '',
      data.name || '',
      data.company || '',
      data.email || '',
      data.mobile || '',
      data.category || '',
      data.product || 'Any / Not specified',
      data.quantity || '',
      data.expected_delivery || 'Not specified',
      data.requirements || '',
      data.attachments || 'None',
      data.source || '',
    ]);

    return ContentService
      .createTextOutput(JSON.stringify({ success: true }))
      .setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService
      .createTextOutput(JSON.stringify({ success: false, error: String(err) }))
      .setMimeType(ContentService.MimeType.JSON);
  }
}

function doGet() {
  return ContentService
    .createTextOutput(JSON.stringify({ status: 'ok', message: 'Nilam Bag Nirman Enquiries Webhook' }))
    .setMimeType(ContentService.MimeType.JSON);
}
