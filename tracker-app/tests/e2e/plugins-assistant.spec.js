// The Ask plugin's drawer on a Blade page and a Svelte page. Claude's answer is faked in the
// browser, so no API key is needed and nothing is sent to Anthropic. Ask can only be enabled
// where its Composer package (anthropic-ai/sdk) is installed; elsewhere the test is skipped.
import { test, expect } from '@playwright/test';
import { personas } from './support/personas.js';

async function enableAsk(page) {
    await page.goto('/admin/plugins');
    await expect(askCard(page)).toBeVisible();
    // Without the package, Enable only queues Ask for the next deploy.
    test.skip(
        await askCard(page).getByText('are installed by the next deploy').isVisible(),
        'anthropic-ai/sdk is not installed, so Ask cannot be enabled',
    );

    await setAsk(page, 'Enable');
    await expect(askCard(page)).toContainText('Enabled');
}

function askCard(page) {
    return page.getByRole('article', { name: 'Ask (Help Assistant)', exact: true });
}

async function setAsk(page, action) {
    await page.goto('/admin/plugins');
    await askCard(page).getByRole('button', { name: action }).click();

    const dialog = page.getByRole('dialog');
    if (await dialog.isVisible()) {
        await dialog.getByRole('button', { name: action }).click();
    }
}

test.describe('Ask', () => {
    test.use({ storageState: personas.admin.storageState });

    test('answers a question and takes the member to the page', async ({ page }) => {
        await enableAsk(page);

        try {
            // The answer streams as server-sent events: pieces of text, then the final reply.
            const answer = 'Open My account and pick the Costumes tab.';
            const events = [
                ['delta', { text: 'Open My account ' }],
                ['delta', { text: 'and pick the Costumes tab.' }],
                ['done', { status: 'answered', answer, pages: [{ key: 'account', label: 'My account', url: '/account' }] }],
                ['update', '</stream>'],
            ];
            await page.route('**/plugins/assistant/ask', (route) => route.fulfill({
                contentType: 'text/event-stream',
                body: events
                    .map(([event, data]) => `event: ${event}\ndata: ${typeof data === 'string' ? data : JSON.stringify(data)}\n\n`)
                    .join(''),
            }));

            await page.goto('/faq');
            await page.locator('.navbar').getByRole('button', { name: 'Ask' }).click();
            const drawer = page.getByRole('dialog', { name: 'Ask' });
            await expect(drawer).toBeVisible();

            await drawer.getByLabel('Your question').fill('How do I add a costume?');
            await drawer.getByLabel('Your question').press('Enter');
            await expect(drawer.getByText('Open My account and pick the Costumes tab.')).toBeVisible();

            await drawer.getByRole('link', { name: 'Take me there: My account' }).click();
            await expect(page).toHaveURL(/\/account$/);

            // The account page is a Svelte page; the conversation is still there.
            await page.locator('.navbar').getByRole('button', { name: 'Ask' }).click();
            await expect(page.getByRole('dialog', { name: 'Ask' }).getByText('How do I add a costume?')).toBeVisible();
        } finally {
            await setAsk(page, 'Disable');
        }
    });

    test('the FAQ page offers Ask for questions it does not answer', async ({ page }) => {
        await enableAsk(page);

        try {
            await page.goto('/faq');
            await expect(page.getByText("Can't find your answer?")).toBeVisible();
            await page.locator('.assistant-faq-prompt').getByRole('button', { name: 'Ask a question' }).click();

            const drawer = page.getByRole('dialog', { name: 'Ask' });
            await expect(drawer).toBeVisible();
            await expect(drawer.getByLabel('Your question')).toBeFocused();
        } finally {
            await setAsk(page, 'Disable');
        }
    });
});
