// Troop credit requests: a trooper who trooped a completed event without signing up finds it
// and asks for credit; the event coordinator confirms or denies, and moderators decide the
// rest. Each test owns one of the seeded troops the E2E Credit Seeker never signed up for.
import { test, expect } from '@playwright/test';
import { personas, seeded } from './support/personas.js';
import { signInAndLeaveLogin } from './support/auth.js';
import { tinker } from './support/artisan.js';

const PHOTOS = 'https://example.com/e2e/troop-photos';

async function asSeeker(browser) {
    const context = await browser.newContext({ storageState: { cookies: [], origins: [] } });
    const page = await context.newPage();
    await signInAndLeaveLogin(page, seeded.creditSeeker.email);

    return { context, page };
}

async function as(browser, persona) {
    const context = await browser.newContext({ storageState: persona.storageState });

    return { context, page: await context.newPage() };
}

function isoDaysAgo(days) {
    const date = new Date();
    date.setDate(date.getDate() - days);

    return date.toISOString().slice(0, 10);
}

function result(page, name) {
    return page.locator('.list-group-item').filter({ hasText: name });
}

async function search(page, text) {
    await page.getByLabel('Or search by title or venue').fill(text);
    await page.getByRole('button', { name: 'Find', exact: true }).click();
}

async function askForCredit(page, details) {
    await page.getByLabel('Costume').selectOption({ label: seeded.seekerCostume });
    await page.getByLabel('Mention any details about the event that prove you attended.').fill(details);
    await page.getByRole('button', { name: 'Request credit' }).click();
}

// The coordinator's notification, opened from the bell.
async function openRequestFromBell(page, event) {
    await page.goto('/events');
    await page.locator('.navbar').getByRole('button', { name: 'Notifications', exact: true }).click();
    await page.locator('.notifications-menu').getByRole('button', { name: new RegExp(event) }).click();
    await expect(page).toHaveURL(/\/events\/troop-corrections\/\d+$/);
}

async function openCreditRequests(page) {
    await page.goto('/events');
    await page.getByRole('button', { name: 'Service Records' }).click();
    await page.getByRole('link', { name: 'My Service', exact: true }).click();
    await page.getByRole('tab', { name: 'Credit Requests' }).click();
}

function creditRequest(page, event) {
    return page.getByRole('row').filter({ hasText: event });
}

function verification(page, event) {
    return page.getByRole('row').filter({ hasText: event });
}

test('a trooper finds a troop by its date, and the event coordinator confirms it', async ({ browser }) => {
    const troop = seeded.confirmedTroop;
    const seeker = await asSeeker(browser);

    await seeker.page.getByRole('button', { name: 'Service Records' }).click();
    await seeker.page.getByRole('link', { name: 'Request Troop Credit' }).click();
    await expect(seeker.page).toHaveURL(/\/events\/request-credit$/);

    await seeker.page.getByLabel('When was the troop?').fill(isoDaysAgo(troop.daysAgo));
    await seeker.page.getByRole('button', { name: 'Find', exact: true }).click();
    await expect(result(seeker.page, troop.name)).toContainText(troop.venue);
    await result(seeker.page, troop.name).click();

    await expect(seeker.page.getByRole('button', { name: 'Pick a different event' })).toBeVisible();
    await askForCredit(seeker.page, `Trooped the front entrance with the E2E squad. Photos: ${PHOTOS}`);

    await expect(seeker.page).toHaveURL(/\/events\/details\/\d+$/);
    await expect(seeker.page.getByText('Request sent. The event coordinator will confirm it').first()).toBeVisible();

    const coordinator = await as(browser, personas.eventCoordinator);
    await openRequestFromBell(coordinator.page, troop.name);
    await expect(coordinator.page.getByText(`${seeded.creditSeeker.name} says they trooped this event`)).toBeVisible();
    await expect(coordinator.page.getByText(seeded.seekerCostume)).toBeVisible();
    //  a link in the details can be opened from the review page
    await expect(coordinator.page.getByRole('link', { name: PHOTOS })).toHaveAttribute('href', PHOTOS);

    await coordinator.page.getByRole('button', { name: 'Yes, confirm' }).click();
    await expect(coordinator.page.getByText('Thanks. The troop now counts for them.').first()).toBeVisible();

    await openCreditRequests(seeker.page);
    await expect(creditRequest(seeker.page, troop.name)).toContainText('Approved');

    //  credited now, so the lookup won't take a second request
    await seeker.page.goto('/events/request-credit');
    await search(seeker.page, troop.name);
    await expect(result(seeker.page, troop.name)).toBeDisabled();
    await expect(result(seeker.page, troop.name)).toContainText('You already have credit or a request waiting');

    await seeker.context.close();
    await coordinator.context.close();
});

test('a coordinator\'s no goes to a moderator, who makes the final call', async ({ browser }) => {
    const seeker = await asSeeker(browser);

    await seeker.page.goto('/events/request-credit');
    await search(seeker.page, 'Credit Disputed');
    await result(seeker.page, seeded.disputedTroop).click();
    await askForCredit(seeker.page, 'I was in the second wave of troopers by the stage.');
    await expect(seeker.page.getByText('Request sent. The event coordinator will confirm it').first()).toBeVisible();

    const coordinator = await as(browser, personas.eventCoordinator);
    await openRequestFromBell(coordinator.page, seeded.disputedTroop);
    await coordinator.page.getByRole('button', { name: 'No, deny' }).click();
    await expect(coordinator.page.getByText('Thanks. A moderator will take a look.').first()).toBeVisible();

    await openCreditRequests(seeker.page);
    await expect(creditRequest(seeker.page, seeded.disputedTroop)).toContainText('Waiting for a moderator');

    const moderator = await as(browser, personas.moderator);
    await moderator.page.goto('/admin/troopers/troop-verifications');
    const row = verification(moderator.page, seeded.disputedTroop);
    await expect(row).toContainText(seeded.creditSeeker.name);
    await expect(row).toContainText('Didn\'t sign up. Their details:');
    await expect(row).toContainText('second wave of troopers');
    await expect(row).toContainText('The event coordinator said they weren\'t there.');
    await row.getByRole('button', { name: 'Remove' }).click();
    await expect(verification(moderator.page, seeded.disputedTroop)).toHaveCount(0);

    await openCreditRequests(seeker.page);
    await expect(creditRequest(seeker.page, seeded.disputedTroop)).toContainText('Denied');

    await seeker.context.close();
    await coordinator.context.close();
    await moderator.context.close();
});

test('a troop with no coordinator goes straight to moderators, asked from its event page', async ({ browser }) => {
    const seeker = await asSeeker(browser);

    await seeker.page.goto('/events/closed');
    await expect(seeker.page.getByRole('link', { name: 'Missing a troop? Request credit' })).toHaveAttribute('href', /\/events\/request-credit$/);
    await seeker.page.getByRole('link', { name: seeded.unrunTroop }).first().click();
    await seeker.page.getByRole('link', { name: 'I was here, request credit' }).click();

    //  the event is already picked
    await expect(seeker.page).toHaveURL(/\/events\/request-credit\?.*event_id=\d+/);
    await expect(seeker.page.locator('.card').filter({ hasText: seeded.unrunTroop })).toBeVisible();

    //  too short to prove anything
    await askForCredit(seeker.page, 'Was there');
    await expect(seeker.page.locator('form').getByText(/at least 10 characters/)).toBeVisible();

    await askForCredit(seeker.page, 'Handed out stickers at the kids\' table all afternoon.');
    await expect(seeker.page.getByText('Request sent. A moderator will check it').first()).toBeVisible();

    const moderator = await as(browser, personas.moderator);
    await moderator.page.goto('/admin/troopers/troop-verifications');
    const row = verification(moderator.page, seeded.unrunTroop);
    await expect(row).toContainText('stickers at the kids\' table');
    await expect(row).not.toContainText('The event coordinator said they weren\'t there.');
    await row.getByRole('button', { name: 'Approve' }).click();
    await expect(verification(moderator.page, seeded.unrunTroop)).toHaveCount(0);

    await openCreditRequests(seeker.page);
    await expect(creditRequest(seeker.page, seeded.unrunTroop)).toContainText('Approved');

    //  command staff see someone else's requests, but only for a trooper who has some
    const seeker_id = tinker(`echo App\\Models\\Trooper::where('email', '${seeded.creditSeeker.email}')->value('id');`);
    await moderator.page.goto(`/service-records/trooper/${seeker_id}`);
    await moderator.page.getByRole('tab', { name: 'Credit Requests' }).click();
    await expect(creditRequest(moderator.page, seeded.unrunTroop)).toContainText('Approved');
    //  asking for another is only offered on your own record
    await expect(moderator.page.getByText('Trooped an event but never signed up for it? Ask for credit.')).toHaveCount(0);

    const veteran_id = tinker(`echo App\\Models\\Trooper::where('display_name', '${seeded.veteran}')->value('id');`);
    await moderator.page.goto(`/service-records/trooper/${veteran_id}`);
    await expect(moderator.page.getByRole('tab', { name: 'History' })).toBeVisible();
    await expect(moderator.page.getByRole('tab', { name: 'Credit Requests' })).toHaveCount(0);

    await seeker.context.close();
    await moderator.context.close();
});

test.describe('as a member', () => {
    test.use({ storageState: personas.member.storageState });

    test('the lookup says when nothing matches, and who to ask instead', async ({ page }) => {
        await page.goto('/events/request-credit');
        await search(page, 'E2E No Such Troop');

        await expect(page.getByText('No completed events match.')).toBeVisible();
        await expect(page.getByText('Can\'t find your troop? Contact command staff.')).toBeVisible();
    });

    test('another trooper\'s credit requests are not on their record', async ({ page }) => {
        const seeker_id = tinker(`echo App\\Models\\Trooper::where('email', '${seeded.creditSeeker.email}')->value('id');`);
        await page.goto(`/service-records/trooper/${seeker_id}`);

        await expect(page.getByRole('tab', { name: 'History' })).toBeVisible();
        await expect(page.getByRole('tab', { name: 'Credit Requests' })).toHaveCount(0);
    });
});

test.describe('as a trooper signed up for the troop', () => {
    test.use({ storageState: personas.trooper.storageState });

    test('the "I was here" card stays hidden while they can answer Made It themselves', async ({ page }) => {
        await page.goto('/events/closed');
        await page.getByRole('link', { name: seeded.pastParade }).first().click();

        await expect(page.locator('[id^="shift-container-"]').first().getByRole('button', { name: 'Made It' })).toBeVisible();
        await expect(page.getByRole('link', { name: 'I was here, request credit' })).toHaveCount(0);
    });
});
