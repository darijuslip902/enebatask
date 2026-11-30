// End-to-end browser test of the main business flow, using Playwright.
//
//   1. start the app (see README), then:
//   npm install --no-save playwright && npx playwright install chromium
//   BASE_URL=http://localhost:8000 node e2e/purchase-flow.mjs
//
// Screenshots are written to docs/screenshots/.
import { chromium } from 'playwright';
import assert from 'node:assert/strict';

const BASE = process.env.BASE_URL ?? 'http://localhost:8000';
const SHOTS = process.env.SCREENSHOT_DIR ?? 'docs/screenshots';
const email = `e2e-${Date.now()}@example.com`;

const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1400, height: 900 } });
const consoleErrors = [];
page.on('console', (m) => m.type() === 'error' && !m.text().includes('Failed to load resource') && consoleErrors.push(m.text()));
page.on('pageerror', (e) => consoleErrors.push(e.message));

const step = async (name, fn) => {
  await fn();
  console.log(`  ✔ ${name}`);
};
const cartCount = () => page.locator('.header__cart-count').textContent();

try {
  await step('1. homepage loads all four blocks from the API', async () => {
    await page.goto(BASE + '/');
    await page.waitForSelector('.hero__title');
    await page.waitForSelector('.block .product-card:not(.product-card--skeleton)');
    assert.equal(await page.locator('.block').count(), 3);
    for (const title of ['Deals of the week', 'Best sellers', 'Featured games']) {
      await page.locator('.block', { hasText: title }).locator('.product-card').first().waitFor();
    }
    await page.screenshot({ path: `${SHOTS}/01-homepage.png` });
  });

  await step('2. typo search "witcer" from the header shows suggestions and results', async () => {
    await page.fill('.search__input', 'witcer');
    await page.waitForSelector('.search__result');
    assert.match(await page.locator('.search__result').first().textContent(), /Witcher 3/);
    await page.screenshot({ path: `${SHOTS}/02-search-suggestions.png` });
    await page.press('.search__input', 'Enter');
    await page.waitForURL('**/search?q=witcer');
    await page.waitForSelector('.product-card:not(.product-card--skeleton)');
    assert.match(await page.locator('.product-card').first().textContent(), /Witcher 3/);
    await page.screenshot({ path: `${SHOTS}/03-search-results.png` });
  });

  await step('3. product page shows several seller offers', async () => {
    await page.locator('.product-card').first().click();
    await page.waitForSelector('.offer');
    assert.ok((await page.locator('.offer').count()) >= 3, 'expected 3+ offers');
    await page.screenshot({ path: `${SHOTS}/04-product-page.png`, fullPage: true });
  });

  let chosenSeller;
  await step('4. buyer picks a specific (not the cheapest) offer and adds it to the cart', async () => {
    const second = page.locator('.offer:not(.is-soldout)').nth(1);
    chosenSeller = (await second.locator('.offer__seller strong').textContent()).trim();
    await second.click();
    assert.match(await page.locator('.buy-box__label').textContent(), new RegExp(chosenSeller));
    await page.click('.buy-box .btn--outline'); // Add to cart
    await page.waitForSelector('.toast');
    assert.equal(await cartCount(), '1');
  });

  await step('5. cart remembers the chosen seller and survives a refresh', async () => {
    await page.click('.header__cart');
    await page.waitForURL('**/cart');
    await page.reload();
    await page.waitForSelector('.cart-line');
    assert.match(await page.locator('.cart-line__seller').textContent(), new RegExp(chosenSeller));
    await page.screenshot({ path: `${SHOTS}/05-cart.png` });
  });

  await step('6. checkout requires login -> register a new account -> back to checkout', async () => {
    await page.click('.summary .btn--primary');
    await page.waitForURL('**/login?redirect=%2Fcheckout');
    await page.click('.auth__switch a');
    await page.waitForURL('**/register?redirect=%2Fcheckout');
    await page.fill('input[autocomplete="name"]', 'E2E Buyer');
    await page.fill('input[type="email"]', email);
    await page.fill('input[autocomplete="new-password"]', 'password123');
    await page.screenshot({ path: `${SHOTS}/06-register.png` });
    await page.click('button[type="submit"]');
    await page.waitForURL('**/checkout');
    await page.waitForSelector('.demo-payment');
    await page.screenshot({ path: `${SHOTS}/07-checkout.png` });
  });

  await step('7. simulated payment creates an order and shows the activation key', async () => {
    await page.click('text=Complete Demo Purchase');
    await page.waitForURL(/\/order\/\d+$/);
    const key = await page.locator('.key code').first().textContent();
    assert.match(key, /^DEMO-[A-F0-9]{5}-[A-F0-9]{5}-[A-F0-9]{5}$/);
    assert.match(await page.locator('.order-item').first().textContent(), new RegExp(chosenSeller));
    assert.equal(await page.locator('.header__cart-count').count(), 0, 'cart should be empty after purchase');
    await page.screenshot({ path: `${SHOTS}/08-order-confirmation.png` });
  });

  await step('8. key is available in order history (copy button works)', async () => {
    await page.click('text=View all orders');
    await page.waitForURL('**/orders');
    await page.waitForSelector('.order-card');
    await page.locator('.key .btn').first().click();
    await page.waitForSelector('text=Copied');
    await page.screenshot({ path: `${SHOTS}/09-order-history.png` });
  });

  await step('9. logout protects order history again', async () => {
    await page.click('button[title="Sign out"]');
    await page.goto(BASE + '/orders');
    await page.waitForURL('**/login?redirect=%2Forders');
  });

  await step('10. store filters + sort live in the URL and survive a refresh', async () => {
    await page.goto(BASE + '/store?platform=Steam&region=Europe&sort=price_asc');
    await page.reload();
    await page.waitForSelector('.product-card:not(.product-card--skeleton)');
    const cards = await page.locator('.product-card').allTextContents();
    assert.ok(cards.length > 0 && cards.every((t) => t.includes('Steam') && t.includes('EUROPE')), 'filters not applied');
    assert.equal(await page.locator('.filters input[type="checkbox"]:checked').count(), 2);
    await page.screenshot({ path: `${SHOTS}/10-store-filters.png` });
  });

  await step('11. unknown pages show a 404 view; mobile layout renders', async () => {
    await page.goto(BASE + '/does-not-exist');
    await page.waitForSelector('text=Page not found');
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(BASE + '/');
    await page.waitForSelector('.block .product-card:not(.product-card--skeleton)');
    await page.screenshot({ path: `${SHOTS}/11-mobile-home.png` });
    await page.goto(BASE + '/product/elden-ring-steam-global');
    await page.waitForSelector('.offer');
    await page.screenshot({ path: `${SHOTS}/12-mobile-product.png`, fullPage: true });
  });

  assert.deepEqual(consoleErrors, [], 'browser console errors: ' + consoleErrors.join('\n'));
  console.log('\nEnd-to-end purchase flow passed.');
} catch (error) {
  await page.screenshot({ path: `${SHOTS}/failure.png`, fullPage: true }).catch(() => {});
  console.error('\nE2E FAILED:', error.message, '\nConsole errors:', consoleErrors);
  process.exitCode = 1;
} finally {
  await browser.close();
}
