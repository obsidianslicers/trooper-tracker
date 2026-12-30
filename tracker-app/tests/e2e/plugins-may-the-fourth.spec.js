// The May the Fourth plugin, through its Command Staff previews: the browser tests can't change
// the server's date, and the dates themselves are covered by the plugin's PHPUnit tests.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { personas } from './support/personas.js';
import { tinker } from './support/artisan.js';

const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'];
const SLUG = 'may-the-fourth';

function preview(day) {
    tinker(`app(App\\Plugins\\PluginManager::class)->updateSettings('${SLUG}', ['preview_${day}' => true]);`);
}

async function expectAccessible(page, label) {
    await page.waitForLoadState('networkidle');
    const { violations } = await new AxeBuilder({ page }).withTags(TAGS).analyze();

    expect(
        violations.map(({ id, nodes }) => `${id}: ${nodes.map((node) => node.target.join(' ')).slice(0, 5)}`),
        label,
    ).toEqual([]);
}

test.describe('May the Fourth', () => {
    test.beforeAll(() => {
        tinker(`app(App\\Plugins\\PluginManager::class)->enable('${SLUG}');`);
    });

    test.afterAll(() => {
        tinker(`$plugins = app(App\\Plugins\\PluginManager::class);
            $plugins->updateSettings('${SLUG}', []);
            $plugins->disable('${SLUG}');`);
    });

    test.describe('command staff', () => {
        test.use({ storageState: personas.admin.storageState });

        test('the entrance plays once, and a trooper can have their own theme back', async ({ page }) => {
            preview('fourth');
            await page.goto('/events');
            await expect(page.getByText('May the Fourth be with you')).toBeVisible();
            await page.getByRole('button', { name: 'Skip' }).click();
            await expect(page.getByRole('heading', { name: 'Upcoming Events', level: 1 })).toBeVisible();

            await page.goto('/service-records/leaderboard');
            await expect(page.getByRole('button', { name: 'Skip' })).toBeHidden();
            await page.getByRole('button', { name: 'Use my own theme' }).click();
            await page.reload();
            await expect(page.getByRole('button', { name: 'Turn it back on' })).toBeVisible();
            await expect(page.getByRole('button', { name: 'Use my own theme' })).toBeHidden();
        });

        test('the Empire seizes the site on the fifth', async ({ page }) => {
            preview('fifth');
            await page.goto('/events');
            await expect(page.getByText('The Empire has seized this site')).toBeVisible();
            await expect(page.getByRole('button', { name: 'Skip' })).toBeHidden();
            await expect(page.getByRole('heading', { name: 'Upcoming Events', level: 1 })).toBeVisible();
        });

        for (const day of ['fourth', 'fifth']) {
            test(`the ${day} has no accessibility problems`, async ({ page }) => {
                preview(day);
                await page.emulateMedia({ reducedMotion: 'reduce' });

                for (const url of ['/events', '/service-records/leaderboard', '/account', '/faq']) {
                    await page.goto(url);
                    await expectAccessible(page, `${day} ${url}`);
                }
            });
        }
    });

    test.describe('a member', () => {
        test.use({ storageState: personas.member.storageState });

        test('sees nothing before the day', async ({ page }) => {
            preview('fifth');
            await page.goto('/events');
            await expect(page.getByRole('heading', { name: 'Upcoming Events', level: 1 })).toBeVisible();
            await expect(page.getByText('The Empire has seized this site')).toHaveCount(0);
        });
    });
});
