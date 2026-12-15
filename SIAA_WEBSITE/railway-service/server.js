// R88 Trading — Railway Verification & Automated Email/SMS Notification Service
// Deploy this folder on Railway (Root Directory: SIAA_WEBSITE/railway-service)
// Environment variables on Railway:
//   API_SECRET       = shared secret matching R88_RAILWAY_API_SECRET in r88_notify_config.php
//   SMTP_HOST        = e.g. smtp.gmail.com
//   SMTP_PORT        = 465 (or 587)
//   SMTP_USER        = your-email@gmail.com
//   SMTP_PASS        = your Gmail App Password
//   MAIL_FROM        = "R88 Trading <your-email@gmail.com>"
//   SEMAPHORE_API_KEY= (optional) Semaphore PH SMS API key for Philippine mobile numbers
//   SEMAPHORE_SENDER = (optional) e.g. R88Trading

const express = require('express');
const nodemailer = require('nodemailer');

const app = express();
app.use(express.json());

const PORT = process.env.PORT || 3000;
const API_SECRET = process.env.API_SECRET || 'r88-trading-secret-change-me';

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
  const mailer = getMailer();
  if (!mailer) {
    console.log('[EMAIL LOG - SMTP not configured]', { to, subject, text });
    return { delivered: false, provider: 'logged_only' };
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

async function sendSms({ to, message }) {
  const key = process.env.SEMAPHORE_API_KEY || '';
  if (!key) {
    console.log('[SMS LOG - SEMAPHORE_API_KEY not configured]', { to, message });
    return { delivered: false, provider: 'logged_only' };
  }
  const params = new URLSearchParams({
    apikey: key,
    number: to,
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
  if (!resp.ok) {
    throw new Error(`Semaphore HTTP ${resp.status}: ${data}`);
  }
  return { delivered: true, provider: 'semaphore' };
}

app.get('/health', (_req, res) => {
  res.json({ ok: true, service: 'r88-trading-railway-notifier', time: new Date().toISOString() });
});

app.post('/api/verify-code', requireSecret, async (req, res) => {
  try {
    const { channel, to, username, code, subject, message, timestamp } = req.body || {};
    if (!to || !code) return res.status(400).json({ ok: false, error: 'Missing to or code' });

    if (channel === 'sms') {
      const result = await sendSms({ to, message });
      return res.json({ ok: true, channel: 'sms', ...result });
    }

    const html = `
      <div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;border:1px solid #e5e2da;border-top:4px solid #d6a34d;padding:24px;">
        <p style="font-size:11px;letter-spacing:2px;color:#a77a31;font-weight:700;margin:0 0 8px;">R88 TRADING SECURITY</p>
        <h2 style="margin:0 0 12px;color:#171b1e;">Verification Code</h2>
        <p style="color:#4d555c;font-size:14px;">Hi <strong>${username || 'there'}</strong>, use this 6-digit code to verify your personal details update:</p>
        <div style="margin:18px 0;padding:14px;background:#171b1e;color:#edc77f;font-size:28px;font-weight:800;letter-spacing:8px;text-align:center;border-radius:4px;">${code}</div>
        <p style="color:#687178;font-size:12px;">Expires in 10 minutes &middot; ${timestamp || ''}</p>
      </div>`;
    const result = await sendEmail({ to, subject: subject || `R88 Trading Verification Code: ${code}`, text: message, html });
    res.json({ ok: true, channel: 'email', ...result });
  } catch (err) {
    res.status(500).json({ ok: false, error: err.message });
  }
});

app.post('/api/notify', requireSecret, async (req, res) => {
  try {
    const { channel, to, orderID, customer, status, summary, total, payment, trackerUrl, timestamp, subject, message } = req.body || {};
    if (!to || !message) return res.status(400).json({ ok: false, error: 'Missing recipient or message' });

    if (channel === 'sms') {
      const result = await sendSms({ to, message });
      return res.json({ ok: true, channel: 'sms', ...result });
    }

    const html = `
      <div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;border:1px solid #e5e2da;border-top:4px solid #d6a34d;padding:24px;color:#171b1e;">
        <p style="font-size:11px;letter-spacing:2px;color:#a77a31;font-weight:700;margin:0 0 6px;">R88 TRADING ORDER UPDATE</p>
        <h2 style="margin:0 0 14px;">${orderID || 'Order'} &mdash; ${status || ''}</h2>
        <p style="font-size:14px;color:#4d555c;margin:0 0 14px;">Hi <strong>${customer || 'Customer'}</strong>,</p>
        <div style="background:#faf9f6;border:1px solid #eceae4;padding:14px;border-radius:4px;font-size:13px;line-height:1.6;">
          <div><strong>Items:</strong> ${summary || ''}</div>
          <div><strong>Total:</strong> ${total || ''} (${payment || ''})</div>
          <div><strong>Timestamp:</strong> ${timestamp || ''}</div>
        </div>
        ${trackerUrl ? `<p style="margin:20px 0 0;"><a href="${trackerUrl}" style="display:inline-block;padding:12px 20px;background:#d6a34d;color:#171b1e;font-weight:700;text-decoration:none;border-radius:3px;">Track Your Order Live &rarr;</a></p>` : ''}
      </div>`;
    const result = await sendEmail({ to, subject: subject || `R88 Trading — ${orderID}`, text: message, html });
    res.json({ ok: true, channel: 'email', ...result });
  } catch (err) {
    res.status(500).json({ ok: false, error: err.message });
  }
});

app.listen(PORT, () => {
  console.log(`R88 Trading Railway Notifier listening on port ${PORT}`);
});
