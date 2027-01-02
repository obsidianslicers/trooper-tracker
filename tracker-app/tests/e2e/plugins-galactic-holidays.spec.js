// The Galactic Holidays plugin, through its System Owner previews: the browser tests can't change
// the server's date, and the dates themselves are covered by the plugin's PHPUnit tests.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { personas } from './support/personas.js';
import { tinker } from './support/artisan.js';

const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'];
const SLUG = 'galactic-holidays';
const DAYS = ['april_fools', 'legion', 'fourth', 'fifth', 'anniversary', 'life_day'];

// Turns every other preview off. April Fools' words stay as the page wrote them unless asked for.
function preview(day, words = false) {
    const previews = DAYS.map((other) => `'${other}_preview' => ${other === day}`).join(', ');

    tinker(`app(App\\Plugins\\PluginManager::class)->updateSettings('${SLUG}', [
        ${previews}, 'april_fools_missions' => true, 'april_fools_words' => ${words}]);`);
}

function heading(page, name = 'Upcoming Events') {
    return page.getByRole('heading', { name, level: 1 });
}

function badge(page) {
    return page.getByRole('navigation', { name: 'Main', exact: true }).getByTitle('50 years of Star Wars');
}

async function expectAccessible(page, label) {
    await page.waitForLoadState('networkidle');
    const { violations } = await new AxeBuilder({ page }).withTags(TAGS).analyze();

    expect(
        violations.map(({ id, nodes }) => `${id}: ${nodes.map((node) => node.target.join(' ')).slice(0, 5)}`),
        label,
    ).toEqual([]);
}

test.describe('Galactic Holidays', () => {
    test.beforeAll(() => {
        tinker(`app(App\\Plugins\\PluginManager::class)->enable('${SLUG}');`);
    });

    test.afterAll(() => {
        tinker(`$plugins = app(App\\Plugins\\PluginManager::class);
            $plugins->record('${SLUG}')?->forceFill(['settings' => []])->save();
            $plugins->disable('${SLUG}');`);
    });

    test.describe('a System Owner', () => {
        test.use({ storageState: personas.admin.storageState });

        test('finds each holiday\'s settings in its own section', async ({ page }) => {
            await page.goto(`/admin/plugins/${SLUG}/settings`);

            const april = page.getByRole('group', { name: 'April Fools\' Day' });
            await expect(april.getByLabel('Starship words')).toBeVisible();
            await expect(april.getByLabel('Date')).toHaveValue('04-01');

            const anniversary = page.getByRole('group', { name: 'Star Wars 50th anniversary' });
            await expect(anniversary.getByLabel('Date')).toHaveValue('2027-05-25');
            await expect(page.getByRole('group', { name: 'Life Day (November 17)' }).getByLabel('Preview'))
                .toBeVisible();
        });

        test('the entrance plays once, and a trooper can have their own theme back', async ({ page }) => {
            preview('fourth');
            await page.goto('/events');
            await expect(page.getByText('May the Fourth be with you')).toBeVisible();
            await page.getByRole('button', { name: 'Skip' }).click();
            await expect(heading(page)).toBeVisible();

            await page.goto('/service-records/leaderboard');
            await expect(page.getByRole('button', { name: 'Skip' })).toBeHidden();
            await page.getByRole('button', { name: 'Use my own theme' }).click();
            await page.reload();
            await expect(page.getByRole('button', { name: 'Turn it back on' })).toBeVisible();
            await expect(page.getByRole('button', { name: 'Use my own theme' })).toBeHidden();
        });

        for (const day of DAYS) {
            test(`the ${day} entrance ends on the page by itself`, async ({ page }) => {
                preview(day);
                await page.goto('/events');
                await expect(page.getByRole('button', { name: 'Skip' })).toBeVisible();
                await expect(page.getByRole('button', { name: 'Skip' })).toBeHidden({ timeout: 25_000 });
                await expect(heading(page)).toBeVisible();
            });

            test(`${day} has no accessibility problems`, async ({ page }) => {
                preview(day);
                await page.emulateMedia({ reducedMotion: 'reduce' });

                for (const url of ['/events', '/service-records/leaderboard', '/account', '/faq']) {
                    await page.goto(url);
                    await expectAccessible(page, `${day} ${url}`);
                }
            });
        }

        test('a click skips the entrance without following a link under it', async ({ page }) => {
            preview('anniversary');
            await page.goto('/events');
            await expect(page.getByRole('button', { name: 'Skip' })).toBeVisible();
            await page.mouse.click(60, 25);
            await expect(page.getByRole('button', { name: 'Skip' })).toBeHidden();
            await expect(page).toHaveURL(/\/events$/);
        });

        test('the Empire seizes the site on the fifth', async ({ page }) => {
            preview('fifth');
            await page.goto('/events');
            await expect(page.getByText('The Empire has seized this site')).toBeVisible();
            await expect(heading(page)).toBeVisible();
        });

        test('April Fools\' swaps words, and one button puts everything back', async ({ page }) => {
            preview('april_fools', true);
            await page.emulateMedia({ reducedMotion: 'reduce' });
            await page.goto('/events');
            await expect(heading(page, 'Upcoming Away Missions')).toBeVisible();
            await expect(page.getByText('Priority away missions')).toBeVisible();

            await page.getByRole('button', { name: 'Back to a galaxy far, far away' }).click();
            await expect(heading(page)).toBeVisible();
            await expect(page.getByText('Priority away missions')).toBeHidden();
        });

        test('the anniversary badge leaves the menu on one row', async ({ page }) => {
            preview('anniversary');
            await page.emulateMedia({ reducedMotion: 'reduce' });

            for (const width of [992, 1280]) {
                await page.setViewportSize({ width, height: 800 });
                await page.goto('/events');
                await expect(badge(page)).toHaveText('1977–2027');

                const [home, help] = await Promise.all([
                    page.getByRole('link', { name: 'Home' }).first().boundingBox(),
                    page.getByRole('link', { name: 'Help', exact: true }).first().boundingBox(),
                ]);
                expect(help.y, `${width}px`).toBeLessThan(home.y + home.height);
                expect(help.x + help.width, `${width}px`).toBeLessThanOrEqual(width);
            }
        });
    });

    for (const persona of ['moderator', 'member']) {
        test.describe(`a ${persona}`, () => {
            test.use({ storageState: personas[persona].storageState });

            test('sees nothing before the day, even with a preview on', async ({ page }) => {
                preview('fifth');
                await page.goto('/events');
                await expect(heading(page)).toBeVisible();
                await expect(page.getByText('The Empire has seized this site')).toHaveCount(0);
            });
        });
    }
});
