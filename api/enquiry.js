import nodemailer from 'nodemailer';

const MAX_FILES = 5;
const MAX_TOTAL_BYTES = 4 * 1024 * 1024; // 4 MB total (under Vercel 4.5 MB body limit)
const ALLOWED_EXT = /\.(jpe?g|png|webp|pdf)$/i;

function json(body, status = 200) {
  return new Response(JSON.stringify(body), {
    status,
    headers: {
      'Content-Type': 'application/json; charset=utf-8',
      'Cache-Control': 'no-store',
      'X-Content-Type-Options': 'nosniff',
    },
  });
}

function esc(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function buildEmailHtml(d, attachmentNames) {
  const rows = [
    ['Full Name', d.name],
    ['Company', d.company],
    ['Business Email', d.email],
    ['Mobile Number', d.mobile],
    ['Product Category', d.cat],
    ['Product Name', d.prod || 'Any / Not specified'],
    ['Required Quantity', `${d.qty} units`],
    ['Expected Delivery', d.date || 'Not specified'],
    ['Requirements', d.req || '—'],
    ['Attachments', attachmentNames.length ? attachmentNames.join(', ') : 'None'],
  ];

  const rowsHtml = rows
    .map(
      ([label, val]) => `
      <tr>
        <td style="padding:10px 14px;border-bottom:1px solid #e5e9f0;font-weight:600;color:#111D30;width:34%;vertical-align:top;">${esc(label)}</td>
        <td style="padding:10px 14px;border-bottom:1px solid #e5e9f0;color:#2c3a4f;white-space:pre-wrap;">${esc(val)}</td>
      </tr>`
    )
    .join('');

  return `<!DOCTYPE html>
<html>
<body style="margin:0;padding:24px;background:#f4f6f8;font-family:Arial,Helvetica,sans-serif;">
  <div style="max-width:620px;margin:0 auto;background:#ffffff;border-radius:10px;overflow:hidden;border:1px solid #e1e5ea;">
    <div style="background:#111D30;padding:22px 26px;border-bottom:4px solid #E99A48;">
      <div style="color:#ffffff;font-size:20px;font-weight:800;letter-spacing:0.5px;">NILAM <span style="color:#E99A48;">BAG</span> NIRMAN</div>
      <div style="color:#c8d0dd;font-size:13px;margin-top:4px;">New Bulk Order Enquiry from nilambags.in</div>
    </div>
    <div style="padding:22px 26px;">
      <table style="width:100%;border-collapse:collapse;font-size:14px;">${rowsHtml}</table>
      <p style="margin:20px 0 0;font-size:12px;color:#6b7482;">
        Reply directly to this email to respond to <strong>${esc(d.name)}</strong> (${esc(d.email)}).
      </p>
    </div>
  </div>
</body>
</html>`;
}

async function sendViaResend({ to, replyTo, subject, html, attachments }) {
  const from = process.env.MAIL_FROM || 'Nilam Bag Nirman <onboarding@resend.dev>';
  const payload = {
    from,
    to: [to],
    reply_to: replyTo,
    subject,
    html,
  };
  if (attachments.length) {
    payload.attachments = attachments.map((a) => ({
      filename: a.filename,
      content: a.content.toString('base64'),
    }));
  }

  const res = await fetch('https://api.resend.com/emails', {
    method: 'POST',
    headers: {
      Authorization: `Bearer ${process.env.RESEND_API_KEY}`,
      'Content-Type': 'application/json',
    },
    body: JSON.stringify(payload),
  });

  if (!res.ok) {
    const errText = await res.text();
    throw new Error(`Resend API error (${res.status}): ${errText}`);
  }
}

async function sendViaSmtp({ to, replyTo, subject, html, attachments }) {
  const host = process.env.SMTP_HOST || 'smtp.gmail.com';
  const port = Number(process.env.SMTP_PORT || 465);
  const secure = process.env.SMTP_SECURE ? process.env.SMTP_SECURE === 'true' || process.env.SMTP_SECURE === 'ssl' : port === 465;

  const transporter = nodemailer.createTransport({
    host,
    port,
    secure,
    auth: {
      user: process.env.SMTP_USER,
      pass: process.env.SMTP_PASS,
    },
  });

  const fromEmail = process.env.MAIL_FROM || process.env.SMTP_USER;
  const fromName = process.env.MAIL_FROM_NAME || 'Nilam Bag Nirman Website';

  await transporter.sendMail({
    from: `"${fromName}" <${fromEmail}>`,
    to,
    replyTo,
    subject,
    html,
    attachments: attachments.map((a) => ({
      filename: a.filename,
      content: a.content,
      contentType: a.contentType,
    })),
  });
}

const DEFAULT_SHEET_WEBHOOK_URL =
  'https://script.google.com/macros/s/AKfycbz_56GJpN4mbJqEqeivef1cWnT3ivzgIJ-bfVM_nSDvsARp8ZlbC_gBa9TBPgoFJOjx/exec';

async function sendToGoogleSheet(payload) {
  const webhookUrl = String(process.env.GOOGLE_SHEET_WEBHOOK_URL || DEFAULT_SHEET_WEBHOOK_URL).trim();
  if (!webhookUrl) return false;

  const res = await fetch(webhookUrl, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
    signal: AbortSignal.timeout(8000),
  });

  if (!res.ok) {
    const errText = await res.text().catch(() => '');
    throw new Error(`Google Sheet webhook error (${res.status}): ${errText}`);
  }
  return true;
}

export async function POST(request) {
  try {
    const contentType = request.headers.get('content-type') || '';
    let formData;
    if (contentType.includes('multipart/form-data') || contentType.includes('application/x-www-form-urlencoded')) {
      formData = await request.formData();
    } else if (contentType.includes('application/json')) {
      const obj = await request.json();
      formData = new FormData();
      for (const [k, v] of Object.entries(obj || {})) {
        if (v !== undefined && v !== null) formData.set(k, String(v));
      }
    } else {
      return json({ success: false, message: 'Unsupported content type.' }, 400);
    }

    // Honeypot check
    if (String(formData.get('website') || '').trim() !== '') {
      return json({ success: true, message: 'Thank you for your enquiry.' }, 200);
    }

    const getStr = (key, max) => String(formData.get(key) || '').trim().slice(0, max);
    const d = {
      name: getStr('name', 100),
      company: getStr('company', 150),
      email: getStr('email', 150),
      mobile: getStr('mobile', 25),
      cat: getStr('cat', 100),
      prod: getStr('prod', 150),
      qty: Number(formData.get('qty') || 0),
      date: getStr('date', 20),
      req: getStr('req', 3000),
    };

    if (d.name.length < 2) return json({ success: false, message: 'Please enter your full name.' }, 422);
    if (d.company.length < 2) return json({ success: false, message: 'Please enter your company name.' }, 422);
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(d.email)) return json({ success: false, message: 'Please enter a valid business email.' }, 422);
    if (!/^[+()\d][\d\s\-().+]{6,24}$/.test(d.mobile)) return json({ success: false, message: 'Please enter a valid mobile number.' }, 422);
    if (!d.cat) return json({ success: false, message: 'Please select a product category.' }, 422);
    if (!Number.isFinite(d.qty) || d.qty < 1 || d.qty > 10000000) return json({ success: false, message: 'Please enter a valid quantity.' }, 422);

    const rawFiles = [...formData.getAll('files[]'), ...formData.getAll('files')].filter(
      (f) => f && typeof f === 'object' && typeof f.arrayBuffer === 'function' && f.size > 0
    );

    if (rawFiles.length > MAX_FILES) {
      return json({ success: false, message: `You can upload up to ${MAX_FILES} files.` }, 422);
    }

    let totalBytes = 0;
    const attachments = [];
    for (const file of rawFiles) {
      const filename = String(file.name || 'attachment').replace(/[^a-zA-Z0-9._-]/g, '_');
      if (!ALLOWED_EXT.test(filename)) {
        return json({ success: false, message: 'Only JPG, PNG, WEBP, or PDF files are allowed.' }, 422);
      }
      totalBytes += file.size;
      if (totalBytes > MAX_TOTAL_BYTES) {
        return json({ success: false, message: 'Total attachment size must be 4 MB or smaller.' }, 413);
      }
      const buffer = Buffer.from(await file.arrayBuffer());
      attachments.push({
        filename,
        content: buffer,
        contentType: file.type || 'application/octet-stream',
      });
    }

    const to = process.env.MAIL_TO || 'nilambagnirman@gmail.com';
    const subject = `Bulk Quote Enquiry: ${d.cat} (${d.qty} units) — ${d.company}`;
    const attachmentNames = attachments.map((a) => a.filename);
    const html = buildEmailHtml(d, attachmentNames);

    const hasResend = Boolean(process.env.RESEND_API_KEY);
    const hasSmtp = Boolean(process.env.SMTP_USER && process.env.SMTP_PASS);
    const hasSheet = Boolean(String(process.env.GOOGLE_SHEET_WEBHOOK_URL || DEFAULT_SHEET_WEBHOOK_URL).trim());

    if (!hasResend && !hasSmtp && !hasSheet) {
      console.error('[enquiry] Neither email provider nor GOOGLE_SHEET_WEBHOOK_URL is configured in Vercel Environment Variables.');
      return json(
        {
          success: false,
          code: 'EMAIL_NOT_CONFIGURED',
          message: 'Email service is being configured. Please click "Send via WhatsApp" below or call +91 93410 70278.',
        },
        503
      );
    }

    const tasks = [];
    if (hasResend) {
      tasks.push(sendViaResend({ to, replyTo: d.email, subject, html, attachments }));
    } else if (hasSmtp) {
      tasks.push(sendViaSmtp({ to, replyTo: d.email, subject, html, attachments }));
    }
    if (hasSheet) {
      tasks.push(
        sendToGoogleSheet({
          timestamp: new Date().toLocaleString('en-IN', { timeZone: 'Asia/Kolkata' }),
          enquiry_id: `NBN-${Date.now()}`,
          name: d.name,
          company: d.company,
          email: d.email,
          mobile: d.mobile,
          category: d.cat,
          product: d.prod || 'Any / Not specified',
          quantity: d.qty,
          expected_delivery: d.date || 'Not specified',
          requirements: d.req || '',
          attachments: attachmentNames.length ? attachmentNames.join(', ') : 'None',
          source: 'vercel',
        })
      );
    }

    const results = await Promise.allSettled(tasks);
    const allFailed = results.every((r) => r.status === 'rejected');
    for (const r of results) {
      if (r.status === 'rejected') {
        console.error('[enquiry] Delivery target failed:', r.reason);
      }
    }
    if (allFailed) {
      throw results[0].reason;
    }

    return json({
      success: true,
      message: `Thank you, ${d.name}. Our sales team has received your enquiry and will reply to ${d.email} with a quotation.`,
    });
  } catch (err) {
    console.error('[enquiry] Failed to process enquiry:', err);
    return json(
      {
        success: false,
        message: 'Sorry, we could not send your enquiry right now. Please use WhatsApp or call +91 93410 70278.',
      },
      500
    );
  }
}

export async function GET() {
  return json({ success: false, message: 'Method not allowed. Use POST.' }, 405);
}
