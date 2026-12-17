// The Analytics plugin with PostHog and Clarity. Their SDKs are never loaded: the PostHog host
// is a made-up one and clarity.ms is blocked, so each service's stub keeps the calls the page
// queued for it, and the test reads them. Nothing is sent to either service.
import { test, expect } from '@playwright/test';
import { personas } from './support/personas.js';

const STORAGE_KEY = 'tracker-analytics-member';

function analyticsCard(page) {
    return page.getByRole('article', { name: 'Analytics', exact: true });
}

async function blockServices(page) {
    await page.route(/posthog\.e2e\.test|clarity\.ms/, (route) => route.abort());
}

// The calls queued for each service: PostHog's stub is an array of [method, ...args],
// Clarity's keeps arguments objects in clarity.q.
function queued(page) {
    return page.evaluate(() => ({
        posthog: Array.from(window.posthog || []).map((call) => Array.from(call)),
        posthogConfig: window.posthog?._i?.[0]?.[1] ?? null,
        clarity: (window.clarity?.q || []).map((call) => Array.from(call)),
        clarityMask: document.documentElement.getAttribute('data-clarity-mask'),
    }));
}

async function setAnalytics(page, action) {
    await page.goto('/admin/plugins');
    await analyticsCard(page).getByRole('button', { name: action }).click();

    const dialog = page.getByRole('dialog');
    if (await dialog.isVisible()) {
        await dialog.getByRole('button', { name: action }).click();
    }
}

test.describe('Analytics', () => {
    test.use({ storageState: personas.admin.storageState });

    test('identifies the signed-in trooper by id and role, and forgets them once signed out', async ({ page, browser }) => {
        await blockServices(page);
        await page.goto('/admin/plugins');
        await analyticsCard(page).getByRole('link', { name: 'Settings' }).click();
        await page.getByLabel('PostHog project token').fill('phc_e2e');
        await page.getByLabel('PostHog host').fill('https://posthog.e2e.test');
        await page.getByLabel('Clarity project ID').fill('e2eclarity');
        await page.getByRole('button', { name: 'Save' }).click();
        await setAnalytics(page, 'Enable');
        await expect(analyticsCard(page)).toContainText('Enabled');

        try {
            await page.goto('/admin/awards');
            let calls = await queued(page);

            expect(calls.posthogConfig.session_recording.maskTextSelector).toBe('*');
            expect(calls.posthogConfig.custom_personal_data_properties).toContain('search_term');
            expect(calls.clarityMask).toBe('true');
            expect(calls.posthog).toContainEqual(['register', { environment: expect.any(String) }]);

            const identify = calls.posthog.find(([method]) => method === 'identify');
            expect(identify[1]).toMatch(/^\d+$/);
            expect(identify[2]).toEqual({ role: expect.any(String) });
            expect(calls.clarity).toContainEqual(['identify', identify[1]]);
            expect(calls.clarity).toContainEqual(['set', 'role', identify[2].role]);
            //  no name or email anywhere in what was queued
            expect(JSON.stringify(calls)).not.toContain(personas.admin.email);
            expect(JSON.stringify(calls)).not.toContain(personas.admin.name);
            expect(await page.evaluate((key) => localStorage.getItem(key), STORAGE_KEY)).toBe(identify[1]);

            // A search is a Svelte page change with no page load: the trooper is identified again.
            const identified = calls.posthog.filter(([method]) => method === 'identify').length;
            await page.evaluate(() => { window.e2eSameDocument = true; });
            await page.getByRole('search', { name: 'Search awards' }).getByRole('textbox').fill('Veteran');
            await page.getByRole('search', { name: 'Search awards' }).getByRole('textbox').press('Enter');
            await expect(page).toHaveURL(/search_term=Veteran/);
            expect(await page.evaluate(() => window.e2eSameDocument)).toBe(true);
            await expect.poll(async () => (await queued(page)).posthog
                .filter(([method]) => method === 'identify').length).toBeGreaterThan(identified);

            // Signed out on the same browser: the last member is forgotten, once.
            const guest = await browser.newContext({ storageState: { cookies: [], origins: [] } });
            const guestPage = await guest.newPage();
            await blockServices(guestPage);
            await guestPage.goto('/login');
            await guestPage.evaluate((key) => localStorage.setItem(key, '42'), STORAGE_KEY);
            await guestPage.reload();
            calls = await queued(guestPage);
            expect(calls.posthog).toContainEqual(['reset']);
            expect(calls.posthog.find(([method]) => method === 'identify')).toBeUndefined();
            expect(await guestPage.evaluate((key) => localStorage.getItem(key), STORAGE_KEY)).toBeNull();

            await guestPage.reload();
            expect((await queued(guestPage)).posthog).not.toContainEqual(['reset']);
            await guest.close();
        } finally {
            await setAnalytics(page, 'Disable');
        }
    });
});
