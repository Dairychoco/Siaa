# R88 Trading — Railway Verification & Email/SMS Service

Deploy this folder on [Railway](https://railway.app) to power live OTP verification codes and automated Email/SMS order notifications.

## Quick Deploy on Railway
1. Create a new Railway project → **Deploy from GitHub repo** → select `Dairychoco/Siaa`.
2. In **Settings → Root Directory**, set: `SIAA_WEBSITE/railway-service`.
3. Add **Variables**:
   - `API_SECRET` = strong random secret (copy the same value into `R88_RAILWAY_API_SECRET` in `SIAA_WEBSITE/r88_notify_config.php`)
   - `SMTP_HOST` = `smtp.gmail.com`
   - `SMTP_PORT` = `465`
   - `SMTP_USER` = your Gmail address
   - `SMTP_PASS` = your 16-character Gmail App Password
   - `MAIL_FROM` = `R88 Trading <your@gmail.com>`
   - `SEMAPHORE_API_KEY` = (optional) your Semaphore PH API key for live SMS
4. Generate a public domain on Railway (e.g. `https://r88-notifier.up.railway.app`) and set `R88_RAILWAY_NOTIFY_URL` in `SIAA_WEBSITE/r88_notify_config.php`.
