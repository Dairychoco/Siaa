// R88 Trading — Railway Verification & Automated Email/SMS Notification Service
// Supports:
//   - Email via Resend HTTPS API (RESEND_API_KEY) — recommended on Railway free tier
//   - Email via SMTP / Gmail App Password (SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS)
//   - SMS via Semaphore PH (SEMAPHORE_API_KEY, optional SEMAPHORE_SENDER)

const express = require('express');
const nodemailer = require('nodemailer');

const app = express();
app.use(express.json());

const PORT = process.env.PORT || 3000;
const API_SECRET = process.env.API_SECRET || 'r88-trading-secret-change-me';

function esc(v) {
  return String(v || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function requireSecret(req, res, next) {
  const auth = req.headers.authorization || '';
  if (auth !== `Bearer ${API_SECRET}`) {
    return res.status(401).json({ ok: false, error: 'Unauthorized' });
  }
  next();
}

function getMailer() {
  if (!process.env.SMTP_HOST || !process.env.SMTP_USER || !process.env.SMTP_PASS) {
    return null;
  }
  const port = Number(process.env.SMTP_PORT || 465);
  return nodemailer.createTransport({
    host: process.env.SMTP_HOST,
    port,
    secure: port === 465,
    auth: {
      user: process.env.SMTP_USER,
      pass: process.env.SMTP_PASS,
    },
  });
}

async function sendEmail({ to, subject, text, html }) {
  // 1) Resend HTTPS API (works reliably even on Railway free tier where SMTP ports may be blocked)
  if (process.env.RESEND_API_KEY) {
    const resp = await fetch('https://api.resend.com/emails', {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${process.env.RESEND_API_KEY}`,
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        from: process.env.MAIL_FROM || 'R88 Trading <onboarding@resend.dev>',
        to: [to],
        subject,
        text,
        html,
      }),
    });
    const body = await resp.text();
    if (!resp.ok) {
      throw new Error(`Resend HTTP ${resp.status}: ${body}`);
    }
    return { delivered: true, provider: 'resend' };
  }

  // 2) SMTP / Gmail App Password
  const mailer = getMailer();
  if (!mailer) {
    console.log('[EMAIL LOG - Configure RESEND_API_KEY or SMTP_* on Railway]', { to, subject });
    return { delivered: false, provider: 'not_configured' };
  }
  await mailer.sendMail({
    from: process.env.MAIL_FROM || `R88 Trading <${process.env.SMTP_USER}>`,
    to,
    subject,
    text,
    html,
  });
  return { delivered: true, provider: 'smtp' };
}

function normalizePhPhone(raw) {
  const d = String(raw || '').replace(/\D+/g, '');
  if (d.startsWith('09') && d.length === 11) return '63' + d.slice(1);
  if (d.startsWith('9') && d.length === 10) return '63' + d;
  return d;
}

async function sendSms({ to, message }) {
  const normalized = normalizePhPhone(to);
  const plusE164   = '+' + normalized;

  // 1) TextBee (FREE Android SMS Gateway — uses your own Android phone SIM)
  if (process.env.TEXTBEE_API_KEY && process.env.TEXTBEE_DEVICE_ID) {
    const resp = await fetch(
      `https://api.textbee.dev/api/v1/gateway/devices/${encodeURIComponent(process.env.TEXTBEE_DEVICE_ID)}/send-sms`,
      {
        method: 'POST',
        headers: {
          'x-api-key': process.env.TEXTBEE_API_KEY,
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          recipients: [plusE164],
          message,
        }),
      }
    );
    const data = await resp.text();
    if (!resp.ok) throw new Error(`TextBee HTTP ${resp.status}: ${data}`);
    return { delivered: true, provider: 'textbee' };
  }

  // 2) Semaphore PH
  if (process.env.SEMAPHORE_API_KEY) {
    const params = new URLSearchParams({
      apikey: process.env.SEMAPHORE_API_KEY,
      number: normalized,
      message,
    });
    if (process.env.SEMAPHORE_SENDER) {
      params.set('sendername', process.env.SEMAPHORE_SENDER);
    }
    const resp = await fetch('https://api.semaphore.co/api/v4/messages', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: params.toString(),
    });
    const data = await resp.text();
    if (!resp.ok) throw new Error(`Semaphore HTTP ${resp.status}: ${data}`);
    return { delivered: true, provider: 'semaphore' };
  }

  // 3) PhilSMS (PH SMS gateway)
  if (process.env.PHILSMS_API_TOKEN) {
    const resp = await fetch('https://app.philsms.com/api/v3/sms/send', {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${process.env.PHILSMS_API_TOKEN}`,
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
      body: JSON.stringify({
        recipient: normalized,
        sender_id: process.env.PHILSMS_SENDER || 'PhilSMS',
        type: 'plain',
        message,
      }),
    });
    const data = await resp.text();
    if (!resp.ok) throw new Error(`PhilSMS HTTP ${resp.status}: ${data}`);
    return { delivered: true, provider: 'philsms' };
  }

  // 4) IprogSMS (PH SMS gateway)
  if (process.env.IPROGSMS_API_TOKEN) {
    const resp = await fetch('https://sms.iprogtech.com/api/v1/sms_messages', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({
        api_token: process.env.IPROGSMS_API_TOKEN,
        phone_number: normalized,
        message,
      }),
    });
    const data = await resp.text();
    if (!resp.ok) throw new Error(`IprogSMS HTTP ${resp.status}: ${data}`);
    return { delivered: true, provider: 'iprogsms' };
  }

  console.log('[SMS LOG - Configure TEXTBEE_*, SEMAPHORE_API_KEY, PHILSMS_API_TOKEN, or IPROGSMS_API_TOKEN on Railway]', { to: normalized, message });
  return { delivered: false, provider: 'not_configured' };
}

function buildEmailShell({ kicker, title, bodyHtml, footerNote }) {
  return `<!doctype html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:24px 12px;background:#f4f3ef;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#171b1e;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e3e0d7;border-radius:6px;overflow:hidden;">
    <tr>
      <td style="background:#171b1e;border-bottom:4px solid #d6a34d;padding:22px 28px;">
        <div style="font-size:10px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#edc77f;margin-bottom:6px;">${esc(kicker)}</div>
        <div style="font-size:22px;font-weight:800;color:#ffffff;letter-spacing:-0.3px;">${esc(title)}</div>
      </td>
    </tr>
    <tr>
      <td style="padding:26px 28px;font-size:14px;line-height:1.65;color:#3f474d;">
        ${bodyHtml}
      </td>
    </tr>
    <tr>
      <td style="background:#faf9f6;border-top:1px solid #eceae4;padding:16px 28px;font-size:11px;line-height:1.6;color:#7a8288;">
        <strong style="color:#171b1e;">R88 Trading</strong> &middot; Roofing, Architectural Glass &amp; Aluminum Supply<br>
        ${esc(footerNote || 'This is an automated message from R88 Trading. Please do not share verification codes with anyone.')}
      </td>
    </tr>
  </table>
</body>
</html>`;
}

app.get('/health', (_req, res) => {
  res.json({
    ok: true,
    service: 'r88-trading-railway-notifier',
    emailConfigured: Boolean(process.env.RESEND_API_KEY || (process.env.SMTP_HOST && process.env.SMTP_USER && process.env.SMTP_PASS)),
    smsConfigured: Boolean(process.env.SEMAPHORE_API_KEY),
    time: new Date().toISOString(),
  });
});

app.post('/api/verify-code', requireSecret, async (req, res) => {
  try {
    const { channel, to, username, code, subject, message, timestamp } = req.body || {};
    if (!to || !code) return res.status(400).json({ ok: false, error: 'Missing to or code' });

    if (channel === 'sms') {
      const result = await sendSms({ to, message });
      return res.json({ ok: true, channel: 'sms', ...result });
    }

    const spacedCode = String(code).split('').join(' ');
    const bodyHtml = `
      <p style="margin:0 0 14px;">Hi <strong style="color:#171b1e;">${esc(username || 'there')}</strong>,</p>
      <p style="margin:0 0 18px;">Use the 6-digit verification code below to confirm your personal details update on R88 Trading:</p>
      <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 18px;">
        <tr>
          <td style="background:#171b1e;border:1px solid #d6a34d;border-radius:6px;padding:18px 16px;text-align:center;">
            <span style="font-family:'Courier New',monospace;font-size:30px;font-weight:800;letter-spacing:6px;color:#edc77f;">${esc(spacedCode)}</span>
          </td>
        </tr>
      </table>
      <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#faf9f6;border:1px solid #eceae4;border-radius:4px;">
        <tr>
          <td style="padding:12px 14px;font-size:12px;color:#555e65;">
            <div><strong>Expires in:</strong> 10 minutes</div>
            <div style="margin-top:4px;"><strong>Requested:</strong> ${esc(timestamp || '')}</div>
          </td>
        </tr>
      </table>
      <p style="margin:16px 0 0;font-size:12px;color:#7a8288;">If you did not request this code, you can safely ignore this email.</p>`;

    const html = buildEmailShell({
      kicker: 'R88 TRADING · ACCOUNT VERIFICATION',
      title: 'Verify Your Account Changes',
      bodyHtml,
    });

    const result = await sendEmail({
      to,
      subject: subject || `R88 Trading Verification Code: ${code}`,
      text: message,
      html,
    });
    res.json({ ok: true, channel: 'email', ...result });
  } catch (err) {
    res.status(500).json({ ok: false, error: err.message });
  }
});

app.post('/api/notify', requireSecret, async (req, res) => {
  try {
    const {
      event,
      channel,
      to,
      orderID,
      customer,
      status,
      summary,
      items,
      total,
      payment,
      address,
      trackerUrl,
      timestamp,
      subject,
      message,
    } = req.body || {};
    if (!to || !message) return res.status(400).json({ ok: false, error: 'Missing recipient or message' });

    if (channel === 'sms') {
      const result = await sendSms({ to, message });
      return res.json({ ok: true, channel: 'sms', ...result });
    }

    const isDone = String(status || '').toLowerCase() === 'completed';
    const badgeBg = isDone ? '#e7f6ed' : '#fbf2df';
    const badgeFg = isDone ? '#1f6e43' : '#8a621c';

    const itemList = Array.isArray(items) && items.length > 0 ? items : (summary ? [{ qty: 1, name: summary, sku: '', price: '' }] : []);
    const itemRows = itemList
      .map((it) => {
        if (typeof it === 'string') {
          return `<tr><td colspan="3" style="padding:8px 0;border-bottom:1px solid #efede7;font-size:13px;color:#171b1e;">${esc(it)}</td></tr>`;
        }
        return `<tr>
          <td style="padding:8px 8px 8px 0;border-bottom:1px solid #efede7;font-size:12px;font-weight:800;color:#171b1e;white-space:nowrap;vertical-align:top;">${esc(it.qty || 1)}&times;</td>
          <td style="padding:8px 8px 8px 0;border-bottom:1px solid #efede7;font-size:13px;color:#171b1e;vertical-align:top;">
            ${esc(it.name || '')}
            ${it.sku ? `<div style="font-size:11px;color:#7a8288;margin-top:2px;">SKU: ${esc(it.sku)}</div>` : ''}
          </td>
          <td align="right" style="padding:8px 0;border-bottom:1px solid #efede7;font-size:12px;font-weight:700;color:#4d555c;white-space:nowrap;vertical-align:top;">${esc(it.price || '')}</td>
        </tr>`;
      })
      .join('');

    const headline = event === 'status_updated'
      ? `Your order status has been updated to <strong style="color:#171b1e;">${esc(status)}</strong>.`
      : 'Thank you for your order! We have received your request and reserved your materials.';

    const bodyHtml = `
      <p style="margin:0 0 12px;">Hi <strong style="color:#171b1e;">${esc(customer || 'Customer')}</strong>,</p>
      <p style="margin:0 0 18px;">${headline}</p>

      <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#faf9f6;border:1px solid #eceae4;border-radius:5px;margin-bottom:18px;">
        <tr>
          <td style="padding:14px 16px;border-bottom:1px solid #eceae4;">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
              <tr>
                <td style="font-size:12px;color:#687178;">Order Reference<br><strong style="font-size:16px;color:#171b1e;">${esc(orderID || '')}</strong></td>
                <td align="right" valign="middle">
                  <span style="display:inline-block;padding:5px 10px;border-radius:3px;background:${badgeBg};color:${badgeFg};font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;">${esc(status || 'Order Received')}</span>
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <tr>
          <td style="padding:12px 16px;">
            <div style="font-size:10px;font-weight:700;letter-spacing:1.4px;text-transform:uppercase;color:#687178;margin-bottom:6px;">Order Items</div>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
              ${itemRows}
            </table>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top:12px;font-size:13px;">
              <tr>
                <td style="padding:3px 0;color:#687178;">Payment Method</td>
                <td align="right" style="padding:3px 0;font-weight:700;color:#171b1e;">${esc(payment || 'Cash on Delivery')}</td>
              </tr>
              <tr>
                <td style="padding:3px 0;color:#687178;">Total Amount</td>
                <td align="right" style="padding:3px 0;font-size:15px;font-weight:800;color:#171b1e;">${esc(total || 'Quote on review')}</td>
              </tr>
              ${address ? `<tr><td style="padding:3px 0;color:#687178;vertical-align:top;">Delivery Address</td><td align="right" style="padding:3px 0;color:#171b1e;">${esc(address)}</td></tr>` : ''}
              ${req.body && req.body.phone ? `<tr><td style="padding:3px 0;color:#687178;">Contact Number</td><td align="right" style="padding:3px 0;color:#171b1e;">${esc(req.body.phone)}</td></tr>` : ''}
              ${req.body && req.body.remarks ? `<tr><td style="padding:3px 0;color:#687178;vertical-align:top;">Order Notes</td><td align="right" style="padding:3px 0;color:#555e65;">${esc(req.body.remarks)}</td></tr>` : ''}
              <tr>
                <td style="padding:3px 0;color:#687178;">Timestamp</td>
                <td align="right" style="padding:3px 0;color:#555e65;">${esc(timestamp || '')}</td>
              </tr>
            </table>
          </td>
        </tr>
      </table>

      ${trackerUrl ? `
      <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
        <tr>
          <td align="center" style="padding:4px 0 8px;">
            <a href="${esc(trackerUrl)}" style="display:inline-block;padding:13px 26px;background:#d6a34d;color:#171b1e;font-size:13px;font-weight:800;text-decoration:none;border-radius:4px;">Track Your Order Live &rarr;</a>
          </td>
        </tr>
        <tr>
          <td align="center" style="font-size:11px;color:#7a8288;padding-top:6px;">
            Or open this link: <a href="${esc(trackerUrl)}" style="color:#a77a31;">${esc(trackerUrl)}</a>
          </td>
        </tr>
      </table>` : ''}`;

    const html = buildEmailShell({
      kicker: 'R88 TRADING · ORDER NOTIFICATION',
      title: event === 'status_updated' ? `Order ${orderID} — ${status}` : `Order Confirmed · ${orderID}`,
      bodyHtml,
      footerNote: 'Track your order status anytime using the live link above.',
    });

    const result = await sendEmail({
      to,
      subject: subject || `R88 Trading — ${orderID}`,
      text: message,
      html,
    });
    res.json({ ok: true, channel: 'email', ...result });
  } catch (err) {
    res.status(500).json({ ok: false, error: err.message });
  }
});

app.post('/api/inquiry', requireSecret, async (req, res) => {
  try {
    const {
      event,
      channel,
      to,
      ref,
      senderName,
      topic,
      inquiryMessage,
      status,
      timestamp,
      subject,
      message,
    } = req.body || {};
    if (!to || !message) return res.status(400).json({ ok: false, error: 'Missing recipient or message' });

    if (channel === 'sms') {
      const result = await sendSms({ to, message });
      return res.json({ ok: true, channel: 'sms', ...result });
    }

    const stLower = String(status || 'Received').toLowerCase();
    const isDone = stLower === 'accommodated';
    const badgeBg = isDone ? '#e7f6ed' : (stLower === 'read' ? '#e8f1fb' : '#fbf2df');
    const badgeFg = isDone ? '#1f6e43' : (stLower === 'read' ? '#1d4ed8' : '#8a621c');

    let intro = 'Thank you for reaching out to R88 Trading! We have received your inquiry and logged it for our team.';
    let title = `Inquiry Received · ${ref || ''}`;
    if (event === 'status_updated') {
      if (isDone) {
        intro = 'Great news! Our team has reviewed and <strong style="color:#1f6e43;">accommodated</strong> your inquiry.';
        title = `Inquiry Accommodated · ${ref || ''}`;
      } else if (stLower === 'read') {
        intro = 'Our team has <strong style="color:#171b1e;">received and read</strong> your inquiry and is preparing your response.';
        title = `Inquiry Read · ${ref || ''}`;
      } else {
        intro = `Your inquiry status is now <strong style="color:#171b1e;">${esc(status || 'Received')}</strong>.`;
        title = `Inquiry Update · ${ref || ''}`;
      }
    }

    const bodyHtml = `
      <p style="margin:0 0 12px;">Hi <strong style="color:#171b1e;">${esc(senderName || 'Valued Client')}</strong>,</p>
      <p style="margin:0 0 18px;">${intro}</p>
      <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#faf9f6;border:1px solid #eceae4;border-radius:5px;">
        <tr>
          <td style="padding:14px 16px;border-bottom:1px solid #eceae4;">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
              <tr>
                <td style="font-size:12px;color:#687178;">Inquiry Reference<br><strong style="font-size:16px;color:#171b1e;">${esc(ref || '')}</strong></td>
                <td align="right" valign="middle">
                  <span style="display:inline-block;padding:5px 10px;border-radius:3px;background:${badgeBg};color:${badgeFg};font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;">${esc(status || 'Received')}</span>
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <tr>
          <td style="padding:14px 16px;font-size:13px;line-height:1.6;">
            <div style="margin-bottom:8px;"><strong style="color:#687178;font-size:11px;text-transform:uppercase;letter-spacing:1px;">Topic</strong><br><strong style="color:#171b1e;">${esc(topic || 'General Inquiry')}</strong></div>
            <div style="margin-bottom:10px;"><strong style="color:#687178;font-size:11px;text-transform:uppercase;letter-spacing:1px;">Your Message</strong><br><span style="color:#3f474d;">${esc(inquiryMessage || '')}</span></div>
            <div style="font-size:12px;color:#687178;border-top:1px solid #efede7;padding-top:8px;"><strong>Timestamp:</strong> ${esc(timestamp || '')}</div>
          </td>
        </tr>
      </table>`;

    const html = buildEmailShell({
      kicker: 'R88 TRADING · CUSTOMER INQUIRY',
      title,
      bodyHtml,
      footerNote: 'You received this confirmation because you submitted an inquiry on R88 Trading.',
    });

    const result = await sendEmail({
      to,
      subject: subject || `[R88 Trading] Inquiry ${ref || ''} — ${status || 'Received'}`,
      text: message,
      html,
    });
    res.json({ ok: true, channel: 'email', ...result });
  } catch (err) {
    res.status(500).json({ ok: false, error: err.message });
  }
});

app.listen(PORT, () => {
  console.log(`R88 Trading Railway Notifier listening on port ${PORT}`);
});
