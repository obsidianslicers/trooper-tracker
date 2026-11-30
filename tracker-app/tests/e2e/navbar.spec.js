// The top menu fits the screen at every width: tablets get the phone's menu button, and on
// wider screens the search box and then the links give way before anything runs off the edge.
import { test, expect } from '@playwright/test';
import { personas } from './support/personas.js';

test.use({ storageState: personas.admin.storageState });

// How far the furthest link, button or search box in the navbar reaches past the screen's edge.
function navbarOverflow(page) {
    return page.evaluate(() => {
        const edge = document.documentElement.clientWidth;
        const controls = document.querySelectorAll('.navbar a, .navbar button, .navbar input');
        const right = Math.max(...[...controls].map((e) => e.getBoundingClientRect().right));

        return Math.max(0, Math.ceil(right - edge));
    });
}

for (const width of [768, 820, 900, 991]) {
    test(`at ${width}px the menu is behind the menu button`, async ({ page }) => {
        await page.setViewportSize({ width, height: 800 });
        await page.goto('/events');

        await expect(page.locator('.navbar-toggler')).toBeVisible();
        expect(await navbarOverflow(page)).toBe(0);

        await page.locator('.navbar-toggler').click();
        await expect(page.locator('#navbarNav').getByRole('link', { name: 'Help' })).toBeVisible();
        expect(await navbarOverflow(page)).toBe(0);
    });
}

for (const width of [992, 1024, 1280]) {
    test(`at ${width}px the menu is one row that fits`, async ({ page }) => {
        await page.setViewportSize({ width, height: 800 });
        await page.goto('/events');

        await expect(page.locator('.navbar-toggler')).toBeHidden();
        await expect(page.locator('.navbar').getByRole('link', { name: 'Help' })).toBeVisible();
        expect(await navbarOverflow(page)).toBe(0);
    });
}

test('longer labels and a plugin link still fit at the narrowest one-row width', async ({ page }) => {
    await page.setViewportSize({ width: 992, height: 800 });
    await page.goto('/events');

    // what a longer language and the forum plugin's link do to the menu
    await page.evaluate(() => {
        const links = document.querySelector('.navbar-links');
        const forum = document.createElement('li');
        forum.className = 'nav-item';
        forum.innerHTML = '<a class="nav-link" href="#">Forum</a>';
        links.insertBefore(forum, links.lastElementChild);

        links.querySelectorAll(':scope > li > a.nav-link').forEach((link) => {
            link.childNodes.forEach((node) => {
                if (node.nodeType === Node.TEXT_NODE && node.textContent.trim()) {
                    node.textContent = `${node.textContent.trim()} Verlängert`;
                }
            });
        });
    });

    expect(await navbarOverflow(page)).toBe(0);
});
