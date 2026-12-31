// The Star Wars 50th Anniversary plugin, through its Command Staff preview: the browser tests can't
// change the server's date, and the date itself is covered by the plugin's PHPUnit tests.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { personas } from './support/personas.js';
import { tinker } from './support/artisan.js';

const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'];
const SLUG = 'anniversary-50';
const BADGE = '50 years of Star Wars';

function badge(page) {
    return page.getByRole('navigation', { name: 'Main', exact: true }).getByTitle(BADGE);
}

async function expectAccessible(page, label) {
    await page.waitForLoadState('networkidle');
    const { violations } = await new AxeBuilder({ page }).withTags(TAGS).analyze();

    expect(
        violations.map(({ id, nodes }) => `${id}: ${nodes.map((node) => node.target.join(' ')).slice(0, 5)}`),
        label,
    ).toEqual([]);
}

test.describe('Star Wars 50th Anniversary', () => {
    test.beforeAll(() => {
        tinker(`$plugins = app(App\\Plugins\\PluginManager::class);
            $plugins->enable('${SLUG}');
            $plugins->updateSettings('${SLUG}', ['date' => '2027-05-25', 'preview' => true]);`);
    });

    test.afterAll(() => {
        tinker(`$plugins = app(App\\Plugins\\PluginManager::class);
            $plugins->updateSettings('${SLUG}', ['date' => '2027-05-25']);
            $plugins->disable('${SLUG}');`);
    });

    test.describe('command staff', () => {
        test.use({ storageState: personas.admin.storageState });

        test('the entrance ends on the page by itself, and plays once', async ({ page }) => {
            await page.goto('/events');
            await expect(page.getByRole('button', { name: 'Skip' })).toBeVisible();
            await expect(page.getByRole('button', { name: 'Skip' })).toBeHidden({ timeout: 25_000 });
            await expect(page.getByRole('heading', { name: 'Upcoming Events', level: 1 })).toBeVisible();
            await expect(badge(page)).toBeVisible();

            await page.goto('/service-records/leaderboard');
            await expect(badge(page)).toBeVisible();
            await expect(page.getByRole('button', { name: 'Skip' })).toBeHidden();
        });

        test('a click skips the entrance without following a link under it', async ({ page }) => {
            await page.goto('/events');
            await expect(page.getByRole('button', { name: 'Skip' })).toBeVisible();
            await page.mouse.click(60, 25);
            await expect(page.getByRole('button', { name: 'Skip' })).toBeHidden();
            await expect(page).toHaveURL(/\/events$/);
        });

        test('a trooper can have their own theme back', async ({ page }) => {
            await page.emulateMedia({ reducedMotion: 'reduce' });
            await page.goto('/events');
            await page.getByRole('button', { name: 'Use my own theme' }).click();
            await page.reload();
            await expect(badge(page)).toBeHidden();
            await page.getByRole('button', { name: 'Turn it back on' }).click();
            await expect(badge(page)).toBeVisible();
        });

        test('the badge leaves the menu on one row', async ({ page }) => {
            await page.emulateMedia({ reducedMotion: 'reduce' });

            for (const width of [992, 1280]) {
                await page.setViewportSize({ width, height: 800 });
                await page.goto('/events');
                await expect(badge(page)).toBeVisible();

                const [home, help] = await Promise.all([
                    page.getByRole('link', { name: 'Home' }).first().boundingBox(),
                    page.getByRole('link', { name: 'Help', exact: true }).first().boundingBox(),
                ]);
                expect(help.y, `${width}px`).toBeLessThan(home.y + home.height);
                expect(help.x + help.width, `${width}px`).toBeLessThanOrEqual(width);
            }
        });

        test('has no accessibility problems', async ({ page }) => {
            await page.emulateMedia({ reducedMotion: 'reduce' });

            for (const url of ['/events', '/service-records/leaderboard', '/account', '/faq']) {
                await page.goto(url);
                await expectAccessible(page, url);
            }
        });
    });

    test.describe('a member', () => {
        test.use({ storageState: personas.member.storageState });

        test('sees nothing before the day', async ({ page }) => {
            await page.goto('/events');
            await expect(page.getByRole('heading', { name: 'Upcoming Events', level: 1 })).toBeVisible();
            await expect(page.getByTitle(BADGE)).toHaveCount(0);
        });
    });
});
