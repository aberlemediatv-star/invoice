/**
 * Minimal Playwright harness for PHP collectors (stdin JSON → stdout JSON).
 * Install: npm install playwright && npx playwright install chromium
 */
import { chromium } from 'playwright';

const input = await new Promise((resolve, reject) => {
  let data = '';
  process.stdin.setEncoding('utf8');
  process.stdin.on('data', (chunk) => (data += chunk));
  process.stdin.on('end', () => resolve(data));
  process.stdin.on('error', reject);
});

let payload;
try {
  payload = JSON.parse(input || '{}');
} catch {
  console.log(JSON.stringify({ ok: false, error: 'invalid_json' }));
  process.exit(1);
}

const url = payload.url || 'about:blank';
const waitUntil = payload.waitUntil || 'domcontentloaded';
const timeout = Number(payload.timeout ?? 30000);

try {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();
  await page.goto(url, { waitUntil, timeout });
  const title = await page.title();
  const finalUrl = page.url();
  const content = await page.content();
  await browser.close();
  console.log(
    JSON.stringify({
      ok: true,
      title,
      htmlLength: content.length,
      url: finalUrl,
    }),
  );
} catch (e) {
  console.log(
    JSON.stringify({
      ok: false,
      error: e instanceof Error ? e.message : String(e),
    }),
  );
  process.exit(1);
}
