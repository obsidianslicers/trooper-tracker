// Accessibility: axe finds nothing to fix (WCAG 2.2 A and AA, plus axe's best practices) on the
// pages each role reaches, at desktop width and, for the pages members use, at phone width. A rule
// that can't pass yet is turned off with a comment saying why, never left failing.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { personas, seeded } from './support/personas.js';
import {
    GUEST_PAGES,
    MEMBER_PAGES,
    MODERATOR_PAGES,
    ADMIN_ONLY_PAGES,
} from './support/page-lists.js';

const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'];
const PHONE = { width: 390, height: 844 };
const EVENT_TABS = ['overview', 'shifts', 'troopers', 'charity', 'uploads', 'mission-review'];

// One line per problem, naming the rule and the elements, so a failure reads on its own.
function describe(violation) {
    const targets = violation.nodes.map((node) => node.target.join(' ')).slice(0, 5);

    return `${violation.id} (${violation.impact}): ${violation.help} -> ${targets.join(', ')}`;
}

async function expectAccessible(page, label) {
    await page.waitForLoadState('networkidle');

    const result = await new AxeBuilder({ page }).withTags(TAGS).analyze();
    expect(result.violations.map(describe), `${label} accessibility`).toEqual([]);
}

async function expectPageAccessible(page, url) {
    const response = await page.goto(url);

    expect(response?.status(), `${url} status`).toBeLessThan(400);
    await expectAccessible(page, url);
}

function scanPages(urls) {
    for (const url of urls) {
        test(`${url} has no accessibility problems`, async ({ page }) => {
            await expectPageAccessible(page, url);
        });
    }
}

// The member's event page, reached the way a trooper reaches it.
function scanEventPage() {
    test('an event page has no accessibility problems', async ({ page }) => {
        await page.goto('/events');
        await page.getByRole('link', { name: seeded.signupEvent }).first().click();
        await expect(page.getByRole('heading', { name: seeded.signupEvent })).toBeVisible();
        await expectAccessible(page, 'event page');
    });
}

for (const [width, viewport] of [['desktop', undefined], ['phone', PHONE]]) {
    test.describe(`a guest at ${width} width`, () => {
        if (viewport) {
            test.use({ viewport });
        }

        scanPages(GUEST_PAGES);
    });

    test.describe(`a member at ${width} width`, () => {
        test.use({ storageState: personas.member.storageState, ...(viewport ? { viewport } : {}) });

        scanPages(MEMBER_PAGES);
        scanEventPage();
    });
}

test.describe('an administrator', () => {
    test.use({ storageState: personas.admin.storageState });

    scanPages([...MODERATOR_PAGES, ...ADMIN_ONLY_PAGES]);

    test('every tab of the Command Staff event page has no accessibility problems', async ({ page }) => {
        const name = seeded.signupEvent;

        await page.goto(`/admin/events?search_term=${encodeURIComponent(name)}`);
        const edit = await page.locator('tbody tr').filter({ hasText: name }).first()
            .locator('a[href$="/edit"]').getAttribute('href');

        for (const tab of EVENT_TABS) {
            await page.goto(`${edit}?tab=${tab}`);
            await expectAccessible(page, `event ${tab} tab`);
        }
    });
});
