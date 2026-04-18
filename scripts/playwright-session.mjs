/**
 * Multi-step Playwright session runner.
 *
 * stdin: JSON with { steps: [...] }
 * stdout: JSON with results array.
 *
 * Each step: { action, ... }
 *   - goto: { action: "goto", url, waitUntil? }
 *   - fill: { action: "fill", selector, value }
 *   - click: { action: "click", selector }
 *   - wait: { action: "wait", selector?, ms? }
 *   - pdf_links: { action: "pdf_links", selector? }         → extract href of <a> matching selector or [href$=".pdf"]
 *   - download: { action: "download", url }                  → download binary, return base64
 *   - html: { action: "html" }                               → return current page HTML
 *   - screenshot: { action: "screenshot" }                   → return base64 PNG (debug)
 *   - eval: { action: "eval", expression }                   → evaluate JS, return result
 *
 * Install: npm install playwright && npx playwright install chromium
 */
import { chromium } from 'playwright';
import { readFileSync } from 'fs';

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

const steps = payload.steps || [];
const timeout = Number(payload.timeout ?? 30000);
const headless = payload.headless !== false;

let browser;
try {
  browser = await chromium.launch({ headless });
  const context = await browser.newContext({
    acceptDownloads: true,
    userAgent:
      'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
  });
  const page = await context.newPage();
  page.setDefaultTimeout(timeout);

  const results = [];

  for (const step of steps) {
    try {
      switch (step.action) {
        case 'goto':
          await page.goto(step.url, {
            waitUntil: step.waitUntil || 'domcontentloaded',
            timeout,
          });
          results.push({ ok: true, url: page.url() });
          break;

        case 'fill':
          await page.fill(step.selector, step.value);
          results.push({ ok: true });
          break;

        case 'click':
          await page.click(step.selector);
          if (step.waitNavigation) {
            await page.waitForLoadState('domcontentloaded');
          }
          results.push({ ok: true, url: page.url() });
          break;

        case 'wait':
          if (step.selector) {
            await page.waitForSelector(step.selector, {
              timeout: step.ms || timeout,
            });
          } else if (step.ms) {
            await new Promise((r) => setTimeout(r, step.ms));
          }
          results.push({ ok: true });
          break;

        case 'pdf_links': {
          const sel = step.selector || 'a[href$=".pdf"], a[href*="/pdf"], a[href*="invoice"]';
          const links = await page.$$eval(sel, (els) =>
            els.map((a) => ({
              href: a.href,
              text: a.textContent?.trim() || '',
            })),
          );
          results.push({ ok: true, links });
          break;
        }

        case 'download': {
          const resp = await page.request.get(step.url);
          const buf = await resp.body();
          results.push({
            ok: true,
            base64: buf.toString('base64'),
            size: buf.length,
            contentType: resp.headers()['content-type'] || '',
          });
          break;
        }

        case 'html': {
          const content = await page.content();
          results.push({ ok: true, html: content, length: content.length });
          break;
        }

        case 'screenshot': {
          const buf = await page.screenshot({ fullPage: true });
          results.push({ ok: true, base64: buf.toString('base64') });
          break;
        }

        case 'eval': {
          const val = await page.evaluate(step.expression);
          results.push({ ok: true, value: val });
          break;
        }

        default:
          results.push({ ok: false, error: `unknown action: ${step.action}` });
      }
    } catch (e) {
      results.push({
        ok: false,
        action: step.action,
        error: e instanceof Error ? e.message : String(e),
      });
      if (step.stopOnError !== false) break;
    }
  }

  await browser.close();
  console.log(JSON.stringify({ ok: true, results }));
} catch (e) {
  if (browser) await browser.close().catch(() => {});
  console.log(
    JSON.stringify({
      ok: false,
      error: e instanceof Error ? e.message : String(e),
    }),
  );
  process.exit(1);
}
