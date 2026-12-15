// Costumes and the credit they earn: Command Staff create, rename and delete costumes; a
// moderator reviews costumes troopers added themselves and revokes one; and a do-not-trust
// trooper's troops wait for a moderator before they count.
import { test, expect } from '@playwright/test';
import { personas, seeded } from './support/personas.js';
import { signInAndLeaveLogin } from './support/auth.js';

function form(page) {
    return page.locator('main form, .main-content form').last();
}

function costumeRow(page, name) {
    return page.getByRole('row').filter({ hasText: name });
}

async function searchCostumes(page, name) {
    await page.goto(`/admin/costumes?search_term=${encodeURIComponent(name)}`);
}

// The row's Update and Delete links sit in a closed action menu.
async function openCostume(page, name, action) {
    await searchCostumes(page, name);
    await page.goto(await costumeRow(page, name).locator(`a[href$="/${action}"]`).getAttribute('href'));
}

async function ownerCostumes(page) {
    await page.goto(`/admin/troopers?search_term=${encodeURIComponent(seeded.costumeOwner)}`);
    const href = await page.getByRole('row').filter({ hasText: seeded.costumeOwner })
        .locator('a[href*="/admin/troopers/"]').last().getAttribute('href');
    await page.goto(`${href}?tab=costumes`);
}

test.describe('costume list', () => {
    test.use({ storageState: personas.admin.storageState });

    test('an administrator creates a costume and gives it to a club', async ({ page }) => {
        await page.goto('/admin/costumes');
        await page.getByRole('link', { name: /Costume/ }).filter({ has: page.locator('i') }).first().click();
        await expect(page).toHaveURL(/\/admin\/costumes\/create$/);

        await page.getByRole('button', { name: 'Create' }).click();
        await expect(form(page).getByText('The name field is required.')).toBeVisible();

        await page.getByLabel('Name').fill(seeded.newCostume);
        await page.getByRole('button', { name: 'Create' }).click();
        await expect(page).toHaveURL(/\/admin\/costumes\/\d+\/edit$/);

        await page.getByLabel('Rebel Legion').check();
        await page.getByRole('button', { name: 'Update' }).click();
        await expect(page).toHaveURL(/\/admin\/costumes$/);

        await searchCostumes(page, seeded.newCostume);
        await expect(costumeRow(page, seeded.newCostume)).toContainText('Rebel Legion');
    });

    test('an administrator renames a costume; the new name must be unused', async ({ page }) => {
        await openCostume(page, seeded.renamedCostume, 'edit');

        await page.getByLabel('Name').fill(seeded.keptCostume);
        await page.getByRole('button', { name: 'Update' }).click();
        const costume_form = page.locator('form').filter({ has: page.getByLabel('Name') });
        await expect(costume_form.getByText('The name has already been taken.')).toBeVisible();

        await page.getByLabel('Name').fill(`${seeded.renamedCostume} Mk II`);
        await page.getByRole('button', { name: 'Update' }).click();
        await expect(page).toHaveURL(/\/admin\/costumes$/);

        await searchCostumes(page, `${seeded.renamedCostume} Mk II`);
        await expect(costumeRow(page, `${seeded.renamedCostume} Mk II`)).toBeVisible();
    });

    test('deleting a costume warns that troopers will lose it', async ({ page }) => {
        await openCostume(page, seeded.doomedCostume, 'edit');
        await page.getByRole('button', { name: 'Delete' }).click();

        const confirm = page.getByRole('dialog');
        await expect(confirm.getByText('1 trooper costume will be removed from trooper profiles.')).toBeVisible();
        await confirm.getByRole('button', { name: 'Delete' }).click();
        await expect(page).toHaveURL(/\/admin\/costumes$/);

        await searchCostumes(page, seeded.doomedCostume);
        await expect(costumeRow(page, seeded.doomedCostume)).toHaveCount(0);
    });

    test('an administrator tags every costume of one character at once', async ({ page }) => {
        await searchCostumes(page, seeded.bountyHunterCostumes);
        await page.getByLabel('Tick every costume on this page').check();

        const bulk = page.getByRole('form', { name: 'Set the face character of the ticked costumes' });
        await expect(bulk).toContainText('Face character for the 2 ticked costumes');
        await bulk.getByPlaceholder('e.g. Darth Vader').fill('E2E Bounty Hunter');
        await bulk.getByRole('button', { name: 'Set' }).click();

        await expect(page.locator('.toast:visible').getByText('Set 2 costumes to E2E Bounty Hunter.')).toBeVisible();
        await expect(page.getByText('Face character: E2E Bounty Hunter')).toHaveCount(2);

        await page.goto('/admin/costumes');
        await page.getByLabel('Show costumes by face character').selectOption('E2E Bounty Hunter');
        await expect(page).toHaveURL(/face_character=E2E/);
        await expect(page.getByText('Face character: E2E Bounty Hunter')).toHaveCount(2);
        await expect(page.getByText('Face character: E2E Sith Lord')).toHaveCount(0);

        await openCostume(page, `${seeded.bountyHunterCostumes}: Classic`, 'edit');
        await expect(page.getByLabel('Face character (optional)')).toHaveValue('E2E Bounty Hunter');
    });
});

test.describe('costume review', () => {
    test.use({ storageState: personas.moderator.storageState });

    test('a moderator approves one costume a trooper added and denies another', async ({ page }) => {
        await page.goto('/admin/troopers/costume-approvals');

        const pending = page.getByRole('row').filter({ hasText: seeded.pendingCostume });
        await expect(pending).toContainText(seeded.costumeOwner);
        await pending.getByRole('button', { name: 'Approve' }).click();

        await page.getByRole('row').filter({ hasText: seeded.refusedCostume })
            .getByRole('button', { name: 'Deny' }).click();

        await page.goto('/admin/troopers/costume-approvals');
        await expect(page.getByRole('row').filter({ hasText: seeded.pendingCostume })).toHaveCount(0);
        await expect(page.getByRole('row').filter({ hasText: seeded.refusedCostume })).toHaveCount(0);

        await ownerCostumes(page);
        await expect(page.getByRole('row').filter({ hasText: seeded.pendingCostume })
            .getByRole('button', { name: 'Revoke' })).toBeVisible();
        await expect(page.getByRole('row').filter({ hasText: seeded.refusedCostume })).toHaveCount(0);
    });

    test('a moderator revokes a costume, then undoes it', async ({ page }) => {
        await ownerCostumes(page);

        await page.getByRole('row').filter({ hasText: seeded.revokedCostume })
            .getByRole('button', { name: 'Revoke' }).click();
        await page.getByRole('dialog').getByRole('button', { name: 'Confirm' }).click();
        await expect(page.getByRole('row').filter({ hasText: seeded.revokedCostume })
            .getByRole('button', { name: 'Undo' })).toBeVisible();

        await page.getByRole('row').filter({ hasText: seeded.revokedCostume })
            .getByRole('button', { name: 'Undo' }).click();
        await page.getByRole('dialog').getByRole('button', { name: 'Confirm' }).click();
        await expect(page.getByRole('row').filter({ hasText: seeded.revokedCostume })
            .getByRole('button', { name: 'Revoke' })).toBeVisible();
    });
});

test.describe('troop verification', () => {
    async function reportAttendance(page, event) {
        await page.goto('/events/closed');
        await page.getByRole('link', { name: event }).first().click();
        await page.locator('[id^="shift-container-"]').first().getByRole('button', { name: 'Made It' }).click();
        await expect(page.getByText('A moderator will confirm this troop').first()).toBeVisible();
    }

    test('a do-not-trust trooper\'s troops wait for a moderator, who approves one and removes another', async ({ browser }) => {
        const trooper_context = await browser.newContext({ storageState: { cookies: [], origins: [] } });
        const trooper = await trooper_context.newPage();
        await signInAndLeaveLogin(trooper, seeded.untrustedTrooper.email);
        await reportAttendance(trooper, seeded.verifiedParade);
        await reportAttendance(trooper, seeded.disputedParade);

        const moderator_context = await browser.newContext({ storageState: personas.moderator.storageState });
        const moderator = await moderator_context.newPage();
        await moderator.goto('/admin/troopers/troop-verifications');

        const verified = moderator.getByRole('row').filter({ hasText: seeded.verifiedParade });
        await expect(verified).toContainText(seeded.untrustedTrooper.name);
        await expect(verified).toContainText(seeded.untrustedCostume);
        await verified.getByRole('button', { name: 'Approve' }).click();

        await moderator.getByRole('row').filter({ hasText: seeded.disputedParade })
            .getByRole('button', { name: 'Remove' }).click();

        await moderator.goto('/admin/troopers/troop-verifications');
        await expect(moderator.getByText('No troops are waiting for verification.')).toBeVisible();

        await trooper.goto('/events/closed');
        await trooper.getByRole('link', { name: seeded.verifiedParade }).first().click();
        //  approved: the row shows the answer as a filled Made It, while the grace period lasts
        await expect(trooper.locator('[id^="shift-container-"] .roster-row--mine').first()
            .getByRole('button', { name: 'Made It' })).toHaveAttribute('aria-pressed', 'true');

        await trooper_context.close();
        await moderator_context.close();
    });
});
