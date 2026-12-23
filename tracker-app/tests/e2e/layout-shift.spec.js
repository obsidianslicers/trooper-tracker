// Pages drawn by Svelte must not jump while they load: the footer used to sit under the empty
// page until Svelte mounted, then get pushed down the screen (desktop CLS 0.3 to 0.7).
import { test, expect } from '@playwright/test';
import { personas } from './support/personas.js';

test.use({ storageState: personas.trooper.storageState, viewport: { width: 1280, height: 800 } });

// Adds up the page's layout shifts the way Core Web Vitals does, leaving out shifts that follow
// a click or key press.
async function trackLayoutShift(page) {
    await page.addInitScript(() => {
        window.__layoutShift = 0;
        new PerformanceObserver((list) => {
            for (const entry of list.getEntries()) {
                if (!entry.hadRecentInput) {
                    window.__layoutShift += entry.value;
                }
            }
        }).observe({ type: 'layout-shift', buffered: true });
    });
}

async function layoutShiftAfterLoading(page, url) {
    await trackLayoutShift(page);
    await page.goto(url);
    await expect(page.locator('#app-loading')).toHaveCount(0);
    await page.waitForLoadState('networkidle');

    return page.evaluate(() => window.__layoutShift);
}

for (const url of ['/events', '/service-records/leaderboard', '/account']) {
    test(`${url} does not jump while it loads`, async ({ page }) => {
        expect(await layoutShiftAfterLoading(page, url)).toBeLessThan(0.1);
    });
}

// The theme font comes from Google after the page's CSS. Drawn in the fallback font, the account
// tabs wrapped onto two lines and jumped back up once the font arrived.
test('/account does not jump when the theme font is slow to arrive', async ({ page }) => {
    await page.route(/fonts\.(googleapis|gstatic)\.com/, async (route) => {
        await new Promise((resolve) => setTimeout(resolve, 400));
        await route.continue();
    });

    expect(await layoutShiftAfterLoading(page, '/account')).toBeLessThan(0.1);
});

test('the footer shows once the page is drawn', async ({ page }) => {
    await page.goto('/events');

    await expect(page.locator('footer')).toBeVisible();
});
