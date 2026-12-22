// The trooper's side of events: finding a troop, signing up and changing that sign-up,
// bringing friends and guests, the mission brief, and saying whether they made it.
import { test, expect } from '@playwright/test';
import { personas, seeded } from './support/personas.js';
import { tinker } from './support/artisan.js';

test.use({ storageState: personas.trooper.storageState });

async function openEvent(page, name, list = '/events') {
    await page.goto(list);
    await page.getByRole('link', { name }).first().click();
    await expect(page.getByRole('heading', { name })).toBeVisible();
}

function shift(page) {
    return page.locator('[id^="shift-container-"]').first();
}

// The "Your sign-up" card at the top (the phone bar below it is hidden at this width)
function summary(page) {
    return page.locator('.my-signup-summary').filter({ visible: true });
}

async function collapseShift(page) {
    await shift(page).locator('.card-header').click();
    await expect(shift(page).locator('[id^="shift-card-"]')).toBeHidden();
}

// Each picker in a roster row saves as soon as it changes, and the shift redraws.
async function choose(page, row, label, option) {
    const response = page.waitForResponse((r) => r.url().includes('/events/update/') && r.request().method() === 'POST');
    await row.getByLabel(label, { exact: true }).selectOption(option);
    await response;
    await page.waitForLoadState('networkidle');
}

// The page's own confirmation box, in place of the browser's confirm()
async function confirmWith(page, button) {
    await page.locator('.modal.show').getByRole('button', { name: button, exact: true }).click();
}

test.describe('finding a troop', () => {
    test('the list, calendar and map show upcoming troops', async ({ page }) => {
        await page.goto('/events');
        await expect(page.getByRole('link', { name: seeded.signupEvent }).first()).toBeVisible();

        await page.goto('/events/calendar');
        await expect(page.getByText(seeded.signupEvent).first()).toBeAttached();

        // The map itself needs Google, which the test browser may not reach.
        const map = await page.goto('/events/map');
        expect(map?.status()).toBe(200);
    });

    test('the map has the same views menu and search as the other event views', async ({ page }) => {
        // The map itself needs Google, which the test browser may not reach.
        await page.goto('/events/map');
        const menu = page.getByRole('button', { name: 'Event views' }).filter({ visible: true });
        await expect(menu).toHaveAccessibleName('Map (Event views)');

        await page.getByRole('searchbox', { name: 'Search events' }).fill('no event is called this');
        await expect(page.getByText('0 events').filter({ visible: true })).toBeVisible();
    });

    test('near me lists the nearest troops first and shows roughly how far each is', async ({ page }) => {
        const [latitude, longitude] = tinker(`
            $event = App\\Models\\Event::where('name', '${seeded.signupEvent}')->firstOrFail();
            echo $event->latitude.','.$event->longitude;
        `).split(',').map(Number);
        await page.context().grantPermissions(['geolocation']);
        await page.context().setGeolocation({ latitude, longitude });

        await page.goto('/events');
        const card = page.locator('.event-card').filter({ hasText: seeded.signupEvent });
        await expect(card.locator('.event-distance')).toHaveCount(0);

        await page.getByRole('button', { name: 'Near me' }).click();

        await expect(page.getByRole('button', { name: 'Near me' })).toHaveAttribute('aria-pressed', 'true');
        await expect(card.locator('.event-distance')).toHaveText('~0 mi');
        await expect(page.getByRole('combobox', { name: 'How far to look' })).toHaveValue('0');
        await expect(page.locator('section h2').first()).toContainText('Within 25 mi');
        await expect(page.locator('section').first().locator('.event-card').filter({ hasText: seeded.signupEvent })).toBeVisible();

        // Still on when they come back
        await page.reload();
        await expect(card.locator('.event-distance')).toHaveText('~0 mi');

        await page.getByRole('button', { name: 'Clear Filters' }).click();
        await expect(page.getByRole('button', { name: 'Near me' })).toHaveAttribute('aria-pressed', 'false');
        await expect(page.getByRole('combobox', { name: 'How far to look' })).toHaveCount(0);
    });

    test('near me measures from a home postal code saved on the account', async ({ page }) => {
        tinker(`
            $event = App\\Models\\Event::where('name', '${seeded.signupEvent}')->firstOrFail();
            App\\Models\\PostalCode::updateOrCreate(
                ['country_code' => 'US', 'postal_code' => '33602'],
                ['latitude' => $event->latitude, 'longitude' => $event->longitude],
            );
        `);

        try {
            await page.goto('/account');
            await page.getByLabel('Home Postal Code (optional)').fill('33602');
            await page.getByRole('button', { name: 'Save' }).click();
            await expect(page.getByLabel('Home Postal Code (optional)')).toHaveValue('33602');

            await page.goto('/events');
            await page.getByRole('button', { name: 'Near me' }).click();

            await expect(page.getByRole('combobox', { name: 'Measure from' })).toHaveValue('home');
            const card = page.locator('.event-card').filter({ hasText: seeded.signupEvent });
            await expect(card.locator('.event-distance')).toHaveText('~0 mi');
        } finally {
            tinker(`App\\Models\\Trooper::where('email', '${personas.trooper.email}')
                ->update(['home_country_code' => null, 'home_postal_code' => null]);`);
        }
    });

    test('the views menu beside the search box switches between event views', async ({ page }) => {
        await page.goto('/events');
        const menu = page.getByRole('button', { name: 'Event views' }).filter({ visible: true });
        await expect(menu).toHaveAccessibleName('List (Event views)');

        await menu.click();
        await page.getByRole('link', { name: 'Calendar' }).filter({ visible: true }).click();
        await expect(page).toHaveURL(/\/events\/calendar$/);
        await expect(menu).toHaveAccessibleName('Calendar (Event views)');

        await menu.click();
        await page.getByRole('link', { name: 'Completed' }).filter({ visible: true }).click();
        await expect(page).toHaveURL(/\/events\/closed$/);
        await expect(menu).toHaveAccessibleName('Completed (Event views)');
    });

    test('completed troops are listed apart from open ones', async ({ page }) => {
        await page.goto('/events/closed');
        //  in the page, not the bell, which also lists it while it's waiting for "did you make it?"
        await expect(page.locator('#app').getByText(seeded.pastParade).first()).toBeVisible();

        await page.goto('/events');
        await expect(page.getByRole('link', { name: seeded.pastParade })).toHaveCount(0);
    });

    test("completed events' filter, finding nothing here, hands its text to the site search", async ({ page }) => {
        await page.goto('/events/closed');
        //  an open event: never in this list, so the filter empties it
        await page.getByRole('searchbox', { name: 'Search events' }).fill(seeded.signupEvent);

        await expect(page.getByText('None of the events listed here match.')).toBeVisible();
        await page.getByRole('link', { name: `Search all events for “${seeded.signupEvent}”` }).click();

        await expect(page).toHaveURL(/\/search\/all\?/);
        await expect(page.getByRole('link', { name: seeded.signupEvent })).toBeVisible();
    });
});

test.describe('signing up', () => {
    test("the summary's Sign up opens a collapsed shift at its sign-up, ready to go", async ({ page }) => {
        await openEvent(page, seeded.signupEvent);
        await collapseShift(page);
        await expect(shift(page).getByRole('button', { name: 'Sign Up' })).toBeHidden();

        await summary(page).getByRole('link', { name: 'Sign up' }).click();

        //  not just the top of the shift: its sign-up choices are open, in view and focused
        await expect(shift(page).locator('.collapse-icon')).toHaveClass(/fa-minus/);
        const costume = shift(page).locator('.shift-signup-primary--form').getByLabel('Costume', { exact: true });
        await expect(costume).toBeFocused();
        await expect(costume).toBeInViewport();
    });

    test("on a phone, the bar's Sign up goes to the shift's sign-up too", async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await openEvent(page, seeded.signupEvent);

        await page.locator('.my-signup-bar').getByRole('link', { name: 'Sign up' }).click();

        const costume = shift(page).locator('.shift-signup-primary--form').getByLabel('Costume', { exact: true });
        await expect(costume).toBeFocused();
        await expect(costume).toBeInViewport();
    });

    test('a trooper signs up in a costume, brings a guest and a friend, then cancels', async ({ page }) => {
        await openEvent(page, seeded.signupEvent);
        await expect(page.getByText("You're not signed up for this event yet.")).toBeVisible();

        // Sign Up shows the choices; Confirm sends them, the costume with it.
        await shift(page).getByRole('button', { name: 'Sign Up' }).click();
        const form = shift(page).locator('.shift-signup .shift-signup-primary--form');
        await form.getByLabel('Costume', { exact: true }).selectOption({ label: seeded.trooperCostume });
        const confirm = form.getByRole('button', { name: 'Confirm' });
        await expect(confirm).toBeEnabled();
        const signedUp = page.waitForResponse((r) => r.url().includes('/events/signup/') && r.request().method() === 'POST');
        await confirm.click();
        await signedUp;
        await expect(shift(page).getByText('1 of 10 going')).toBeVisible();
        const myRow = shift(page).locator('.roster-row--mine');
        await expect(myRow).toContainText('Going');
        await expect(summary(page)).toContainText(seeded.trooperCostume);

        // "Change" in the summary opens the shift again when it was collapsed, and your row's Edit area.
        await collapseShift(page);
        await expect(myRow).toBeHidden();
        await summary(page).getByRole('link', { name: 'Change' }).click();
        await expect(myRow.getByLabel('Costume', { exact: true })).toBeVisible();

        // The backup costume waits behind its button; picking one saves and says so, and the Edit
        // area stays open after the shift is redrawn.
        await myRow.getByRole('button', { name: 'Add a backup costume' }).click();
        await choose(page, myRow, 'Backup costume (optional)', { label: seeded.trooperCostume });
        await expect(page.locator('.toast:visible').getByText('Saved.').first()).toBeVisible();
        await expect(myRow.getByLabel('Costume', { exact: true })).toBeVisible();

        // A guest, by name, in the same kind of box as Sign Up; their row gets an Edit button.
        await shift(page).getByRole('button', { name: 'Add a guest' }).click();
        await shift(page).getByPlaceholder("Guest's name").fill('E2E Guest Wookiee');
        await shift(page).locator('.shift-links .shift-signup-primary--form').getByRole('button', { name: 'Confirm' }).click();
        const guestRow = () => shift(page).locator('.roster-row[id^="roster-guest-"]');
        await expect(guestRow()).toContainText('E2E Guest Wookiee');
        await expect(guestRow().getByRole('button', { name: 'Edit' })).toBeVisible();

        // A friend from the tracker, the same way: pick them, then their costume (their only one is
        // preselected) and Confirm.
        await shift(page).getByRole('button', { name: 'Add a friend' }).click();
        const picker = page.locator('.modal.show');
        await picker.getByRole('textbox').fill('E2E Trooper Friend');
        await picker.getByRole('button', { name: new RegExp(seeded.friend.name) }).click();
        const friendForm = shift(page).locator('.friend-signup-step .shift-signup-primary--form');
        await expect(friendForm).toContainText(`Sign up ${seeded.friend.name}`);
        await expect(friendForm.getByLabel('Costume', { exact: true }).locator('option:checked')).toHaveText(seeded.friendCostume);
        const friendSignedUp = page.waitForResponse((r) => r.url().includes('/events/signup/') && r.request().method() === 'POST');
        await friendForm.getByRole('button', { name: 'Confirm' }).click();
        await friendSignedUp;
        // Going straight away, not waiting on a costume.
        await expect(shift(page).getByText('2 of 10 going')).toBeVisible();
        // Their row shows their costume; its pickers wait behind Edit, like yours.
        const friendRow = shift(page).locator('.roster-row').filter({ hasText: seeded.friend.name });
        await expect(friendRow.getByLabel('Costume', { exact: true })).toBeHidden();
        await friendRow.getByRole('button', { name: 'Edit' }).click();
        await expect(friendRow.getByLabel('Costume', { exact: true }).locator('option:checked')).toHaveText(seeded.friendCostume);

        // Cancelling the guest, from their Edit area, asks first.
        await guestRow().getByRole('button', { name: 'Edit' }).click();
        const guestCancelled = page.waitForResponse((r) => r.url().includes('/guest') && r.url().includes('/events/update/') && r.request().method() === 'POST');
        await guestRow().getByRole('button', { name: 'Cancel their sign-up' }).click();
        await confirmWith(page, 'Cancel their sign-up');
        await guestCancelled;
        await expect(guestRow().getByRole('button', { name: 'Sign up again' })).toBeVisible();

        // Backing out: a button in your Edit area that asks first, not an option in a dropdown.
        const response = page.waitForResponse((r) => r.url().includes('/events/update/') && r.request().method() === 'POST');
        await shift(page).locator('.roster-row--mine').getByRole('button', { name: 'Cancel my sign-up' }).click();
        await confirmWith(page, 'Cancel my sign-up');
        await response;
        await expect(shift(page).locator('.trooper-status-cancelled')).toContainText(personas.trooper.name);
        await expect(shift(page).locator('.trooper-status-cancelled').getByRole('button', { name: 'Sign up again' })).toBeVisible();
        await expect(shift(page).getByText('1 of 10 going')).toBeVisible();

        // Signing up again on an event with limits reinstates the sign-up at the back of the
        // line: going here, since the shift has room.
        const reinstated = page.waitForResponse((r) => r.url().includes('/events/update/') && r.request().method() === 'POST');
        await shift(page).locator('.trooper-status-cancelled').getByRole('button', { name: 'Sign up again' }).click();
        expect((await reinstated).request().postData()).toContain('reinstate');
        await expect(page.locator('.toast:visible').getByText('Signed up again.').first()).toBeVisible();
        await expect(shift(page).getByText('2 of 10 going')).toBeVisible();
        await expect(shift(page).locator('.roster-row--mine')).toContainText('Going');

        // Cancel once more, so the troops after this one find the trooper not going.
        const cancelledAgain = page.waitForResponse((r) => r.url().includes('/events/update/') && r.request().method() === 'POST');
        await shift(page).locator('.roster-row--mine').getByRole('button', { name: 'Cancel my sign-up' }).click();
        await confirmWith(page, 'Cancel my sign-up');
        await cancelledAgain;
        await expect(shift(page).locator('.trooper-status-cancelled')).toContainText(personas.trooper.name);
    });

    test('signing up over another troop at the same time asks first, and still signs up', async ({ page }) => {
        // Every seeded open troop is at the same time, so going to one overlaps the others. A copy
        // of the sign-up troop keeps the other tests' sign-ups out of this one.
        const overlapTroop = 'E2E Overlap Troop';
        const php = (body) => tinker(`
            $trooper = App\\Models\\Trooper::where('email', '${personas.trooper.email}')->firstOrFail();
            $shift = fn ($name) => App\\Models\\Event::where('name', $name)->firstOrFail()->event_shifts()->firstOrFail();
            ${body}
        `);
        const overlapTroopId = php(`
            if (!App\\Models\\Event::where('name', '${overlapTroop}')->exists()) {
                $source = App\\Models\\Event::where('name', '${seeded.signupEvent}')->firstOrFail();
                $copy = $source->replicate();
                $copy->name = '${overlapTroop}';
                $copy->save();
                $source->event_shifts()->firstOrFail()->replicate()->fill(['event_id' => $copy->id])->save();
                $source->event_organizations->each(fn ($o) => $o->replicate()->fill(['event_id' => $copy->id])->save());
            }
            App\\Models\\EventTrooper::where('trooper_id', $trooper->id)->where('event_shift_id', $shift('${overlapTroop}')->id)->delete();
            App\\Models\\EventTrooper::create(['event_shift_id' => $shift('${seeded.longBriefEvent}')->id, 'trooper_id' => $trooper->id, 'status' => 'going', 'signed_up_at' => now()]);
            echo $shift('${overlapTroop}')->event_id;
        `);

        try {
            await page.goto(`/events/details/${overlapTroopId}`);
            await expect(page.getByRole('heading', { name: overlapTroop })).toBeVisible();
            const modal = page.locator('.modal.show');

            // Sign Up asks first; Cancel leaves them off the shift.
            await shift(page).getByRole('button', { name: 'Sign Up', exact: true }).click();
            await expect(modal).toContainText(`You're already signed up for ${seeded.longBriefEvent} (`);
            await modal.getByRole('button', { name: 'Cancel', exact: true }).click();
            await expect(modal).toBeHidden();
            const form = shift(page).locator('.shift-signup .shift-signup-primary--form');
            await expect(form).toBeHidden();

            // "Sign up anyway" goes on to the choices, and Confirm doesn't ask again.
            await shift(page).getByRole('button', { name: 'Sign Up', exact: true }).click();
            await confirmWith(page, 'Sign up anyway');
            await form.getByLabel('Costume', { exact: true }).selectOption({ label: seeded.trooperCostume });
            const signedUp = page.waitForResponse((r) => r.url().includes('/events/signup/') && r.request().method() === 'POST');
            await form.getByRole('button', { name: 'Confirm' }).click();
            await signedUp;
            await expect(shift(page).locator('.roster-row--mine')).toContainText('Going');

            // Sign up again, after cancelling, asks the same.
            const cancelled = page.waitForResponse((r) => r.url().includes('/events/update/') && r.request().method() === 'POST');
            await shift(page).locator('.roster-row--mine').getByRole('button', { name: 'Edit' }).click();
            await shift(page).locator('.roster-row--mine').getByRole('button', { name: 'Cancel my sign-up' }).click();
            await confirmWith(page, 'Cancel my sign-up');
            await cancelled;
            const reinstated = page.waitForResponse((r) => r.url().includes('/events/update/') && r.request().method() === 'POST');
            await shift(page).locator('.trooper-status-cancelled').getByRole('button', { name: 'Sign up again' }).click();
            await expect(modal).toContainText(seeded.longBriefEvent);
            await confirmWith(page, 'Sign up anyway');
            await reinstated;
            await expect(shift(page).locator('.roster-row--mine')).toContainText('Going');
        } finally {
            // Going nowhere new, so later sign-ups in this database don't overlap these.
            php(`
                App\\Models\\EventTrooper::where('trooper_id', $trooper->id)->where('event_shift_id', $shift('${overlapTroop}')->id)->update(['status' => 'cancelled']);
                App\\Models\\EventTrooper::where('trooper_id', $trooper->id)->where('event_shift_id', $shift('${seeded.longBriefEvent}')->id)->delete();
            `);
        }
    });

    test('a troop with a required brief opens sign-up once it is acknowledged', async ({ page }) => {
        await openEvent(page, seeded.briefedEvent);

        await expect(page.getByText('Review and acknowledge the mission brief above to enable sign-ups.')).toBeVisible();
        await expect(shift(page).getByRole('button', { name: 'Sign Up' })).toHaveCount(0);

        // A short brief shows in full, with nothing to decrypt.
        await expect(page.getByText(seeded.missionBrief)).toBeVisible();
        await expect(page.getByRole('button', { name: 'Decrypt Mission Brief' })).toBeHidden();
        await expect(page.getByText("(Click 'Decrypt mission brief')")).toBeHidden();

        await page.getByRole('button', { name: 'I have read and understand the mission brief' }).click();

        await expect(page.getByText('You have acknowledged this mission brief.')).toBeVisible();
        await expect(shift(page).getByRole('button', { name: 'Sign Up' })).toBeVisible();
    });

    test('a long brief starts collapsed and says to decrypt it', async ({ page }) => {
        await openEvent(page, seeded.longBriefEvent);

        await expect(page.getByText("(Click 'Decrypt mission brief')")).toBeVisible();
        const acknowledge = page.getByRole('button', { name: 'I have read and understand the mission brief' });
        await expect(acknowledge).toBeHidden();

        await page.getByRole('button', { name: 'Decrypt Mission Brief' }).click();
        await expect(acknowledge).toBeVisible();
        await expect(page.getByText('step 10: check in')).toBeVisible();
    });

    test('signing up as a face character someone already has on the shift asks first', async ({ page }) => {
        await openEvent(page, seeded.faceCharacterEvent);

        await shift(page).getByRole('button', { name: 'Sign Up' }).click();
        const form = shift(page).locator('.shift-signup .shift-signup-primary--form');
        await form.getByLabel('Costume', { exact: true })
            .selectOption({ label: `${seeded.trooperCostume} (taken on this shift)` });
        await expect(form.getByRole('note')).toContainText(
            `${seeded.faceCharacterOwner} is already signed up as E2E Sith Lord on this shift.`,
        );

        await form.getByRole('button', { name: 'Confirm' }).click();
        const dialog = page.getByRole('dialog');
        await expect(dialog).toContainText('Face character taken');
        const signedUp = page.waitForResponse((r) => r.url().includes('/events/signup/') && r.request().method() === 'POST');
        await dialog.getByRole('button', { name: 'Sign up anyway' }).click();
        await signedUp;

        await expect(shift(page).locator('.roster-row--mine')).toContainText('Going');
    });
});

test.describe('around the event page', () => {
    test('a trooper watches and unwatches an event', async ({ page }) => {
        await openEvent(page, seeded.signupEvent);

        await page.getByRole('button', { name: 'Watch Event' }).click();
        await expect(page.locator('.toast:visible').getByText("You're watching this event.").first()).toBeVisible();
        await expect(page.getByRole('button', { name: 'Watching' })).toHaveAttribute('aria-pressed', 'true');

        await page.getByRole('button', { name: 'Watching' }).click();
        await expect(page.getByRole('button', { name: 'Watch Event' })).toHaveAttribute('aria-pressed', 'false');
    });

    test('the event downloads as a calendar file', async ({ page }) => {
        await openEvent(page, seeded.signupEvent);

        const url = page.url().replace(/\/$/, '') + '/calendar.ics';
        const response = await page.request.get(url);

        expect(response.status()).toBe(200);
        expect(response.headers()['content-type']).toContain('text/calendar');
        expect(await response.text()).toContain(seeded.signupEvent);
    });

    test('the roster download is for Command Staff only', async ({ page }) => {
        await openEvent(page, seeded.signupEvent);

        const response = await page.request.get(page.url().replace(/\/$/, '') + '/roster-csv');

        expect(response.status()).toBe(403);
    });

    test('a trooper uploads a photo to the mission review', async ({ page }) => {
        await openEvent(page, seeded.signupEvent);

        await page.locator('label[for="upload-type-troop"]').click();
        await page.locator('input.image-input').setInputFiles({
            name: 'e2e-photo.png',
            mimeType: 'image/png',
            buffer: PNG,
        });

        await expect(page.locator('#event-uploads img')).not.toHaveCount(0);
    });

    test('a photo added before the troop goes to the instructional uploads', async ({ page }) => {
        await openEvent(page, seeded.signupEvent);

        await expect(page.locator('#upload-type-instructional')).toBeChecked();
        await page.locator('input.image-input').setInputFiles({
            name: 'e2e-map.png',
            mimeType: 'image/png',
            buffer: PNG,
        });

        await expect(page.locator('#admin-event-uploads img')).not.toHaveCount(0);
    });

    test('on a phone, the upload choices sit side by side', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await openEvent(page, seeded.signupEvent);

        const instructional = await page.locator('label[for="upload-type-instructional"]').boundingBox();
        const troop = await page.locator('label[for="upload-type-troop"]').boundingBox();

        expect(Math.abs(troop.y - instructional.y)).toBeLessThan(2);
        expect(Math.abs(troop.height - instructional.height)).toBeLessThan(2);
        expect(Math.abs(troop.width - instructional.width)).toBeLessThan(2);
    });

    test("on a phone, the sign-up bar leaves the footer readable at the end of the page", async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await openEvent(page, seeded.signupEvent);

        // The page can still grow after the first scroll (images, lazy content), so keep
        // scrolling to the end until the footer clears the bar.
        await expect
            .poll(async () => {
                await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
                const footer = await page.getByText('Logged in as:').boundingBox();
                const bar = await page.locator('.my-signup-bar').boundingBox();

                return footer.y + footer.height <= bar.y;
            })
            .toBe(true);
    });
});

test.describe('after the troop', () => {
    test('a trooper says they made it, without leaving the event page', async ({ page }) => {
        await openEvent(page, seeded.pastParade, '/events/closed');
        const url = page.url();
        const mine = shift(page).locator('.roster-row--mine');

        await mine.getByRole('button', { name: 'Made It' }).click();

        //  the answer fills its button, a toast says so, and the page stays put
        await expect(mine.getByRole('button', { name: 'Made It' })).toHaveAttribute('aria-pressed', 'true');
        await expect(mine.getByRole('button', { name: 'Made It' })).toHaveClass(/btn-success/);
        await expect(mine.getByRole('button', { name: 'Missed It' })).toHaveAttribute('aria-pressed', 'false');
        await expect(page.locator('.toast').first()).toBeVisible();
        expect(page.url()).toBe(url);

        await openEvent(page, seeded.pastParade, '/events/closed');
        await expect(shift(page).locator('.roster-row--mine').getByRole('button', { name: 'Made It' }))
            .toHaveAttribute('aria-pressed', 'true');
    });
});

// A 1x1 transparent PNG.
const PNG = Buffer.from(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==',
    'base64',
);
