// بيضرب backend/send_reminders.php بمتصفح حقيقي عشان تحدي الـ JavaScript
// بتاع الاستضافة يتنفذ والـ PHP يشتغل فعلاً.
// المفتاح بييجي من secret اسمه MEDITRUST_CRON_KEY، ومابيتطبعش في أي لوج.

import { existsSync } from 'node:fs';
import puppeteer from 'puppeteer-core';

const ENDPOINT = 'https://meditrust.great-site.net/backend/send_reminders.php';
const key = process.env.CRON_KEY || '';

if (key.trim() === '') {
  console.error('MEDITRUST_CRON_KEY is empty: add the secret in Settings > Secrets and variables > Actions.');
  process.exit(1);
}

const chromeCandidates = [
  process.env.CHROME_PATH,
  '/usr/bin/google-chrome',
  '/usr/bin/google-chrome-stable',
  '/usr/bin/chromium-browser',
  '/usr/bin/chromium',
].filter(Boolean);
const executablePath = chromeCandidates.find((p) => existsSync(p));

if (!executablePath) {
  console.error('No Chrome found on this runner. Looked in: ' + chromeCandidates.join(', '));
  process.exit(1);
}

const url = ENDPOINT + '?key=' + encodeURIComponent(key);
const browser = await puppeteer.launch({
  executablePath,
  headless: true,
  args: ['--no-sandbox', '--disable-dev-shm-usage'],
});

try {
  const page = await browser.newPage();
  await page.setUserAgent(
    'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36'
  );

  await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 45000 });

  // التحدي بيعمل reload لوحده، فبنستنى لحد ما الصفحة تبقى رد الـ endpoint نفسه
  const deadline = Date.now() + 40000;
  let lastBody = '';

  while (Date.now() < deadline) {
    lastBody = await page.evaluate(() => (document.body ? document.body.innerText : ''));
    try {
      const parsed = JSON.parse(lastBody.trim());
      if (parsed && typeof parsed === 'object' && 'ok' in parsed) {
        console.log('Endpoint answered with its own JSON:');
        console.log(JSON.stringify(parsed, null, 2));
        await browser.close();
        process.exit(parsed.ok ? 0 : 1);
      }
    } catch {
      // لسه صفحة التحدي أو الصفحة بتتحمل
    }
    await new Promise((resolve) => setTimeout(resolve, 700));
  }

  console.error('The endpoint never returned its JSON within 40 seconds.');
  console.error('Last page body (first 300 chars): ' + lastBody.slice(0, 300).replace(/\s+/g, ' '));
  await browser.close();
  process.exit(1);
} catch (error) {
  console.error('Pinger failed: ' + (error && error.message ? error.message : String(error)));
  await browser.close();
  process.exit(1);
}
