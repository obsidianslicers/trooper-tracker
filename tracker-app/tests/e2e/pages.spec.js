// Every page a role can reach opens without a server or script error, and pages above a
// role's rank are refused. Flows on these pages get their own specs.
import { test } from '@playwright/test';
import { personas } from './support/personas.js';
import { expectPageLoads, expectForbidden } from './support/pages.js';
import {
    MEMBER_PAGES,
    MODERATOR_PAGES,
    STAFF_PAGES,
    OWNER_ONLY_PAGES,
    ADMIN_ONLY_PAGES,
    EVENT_COORDINATOR_PAGES,
} from './support/page-lists.js';

test.describe('as a member', () => {
    test.use({ storageState: personas.member.storageState });

    for (const url of MEMBER_PAGES) {
        test(`opens ${url}`, async ({ page }) => {
            await expectPageLoads(page, url);
        });
    }

    test('is refused Command Staff pages', async ({ page }) => {
        for (const url of ['/admin', '/admin/troopers', '/admin/costumes']) {
            await expectForbidden(page, url);
        }
    });
});

// Handlers and visitors use the tracker like members; neither reaches Command Staff.
for (const key of ['handler', 'visitor']) {
    test.describe(`as a ${key}`, () => {
        test.use({ storageState: personas[key].storageState });

        for (const url of MEMBER_PAGES) {
            test(`opens ${url}`, async ({ page }) => {
                await expectPageLoads(page, url);
            });
        }

        test('is refused Command Staff pages', async ({ page }) => {
            for (const url of ['/admin', '/admin/troopers', '/admin/events']) {
                await expectForbidden(page, url);
            }
        });
    });
}

test.describe('as an event coordinator', () => {
    test.use({ storageState: personas.eventCoordinator.storageState });

    for (const url of [...MEMBER_PAGES, ...EVENT_COORDINATOR_PAGES]) {
        test(`opens ${url}`, async ({ page }) => {
            await expectPageLoads(page, url);
        });
    }

    test('is refused the rest of Command Staff', async ({ page }) => {
        for (const url of ['/admin', '/admin/troopers', '/admin/awards', '/admin/reports']) {
            await expectForbidden(page, url);
        }
    });
});

test.describe('as a moderator', () => {
    test.use({ storageState: personas.moderator.storageState });

    for (const url of MODERATOR_PAGES) {
        test(`opens ${url}`, async ({ page }) => {
            await expectPageLoads(page, url);
        });
    }

    test('is refused administrator-only pages', async ({ page }) => {
        for (const url of ADMIN_ONLY_PAGES) {
            await expectForbidden(page, url);
        }
    });
});

test.describe('as a Staff Officer', () => {
    test.use({ storageState: personas.staffOfficer.storageState });

    for (const url of [...MODERATOR_PAGES, ...STAFF_PAGES]) {
        test(`opens ${url}`, async ({ page }) => {
            await expectPageLoads(page, url);
        });
    }

    test('is refused the developer tools', async ({ page }) => {
        for (const url of OWNER_ONLY_PAGES) {
            await expectForbidden(page, url);
        }
    });
});

test.describe('as an administrator', () => {
    test.use({ storageState: personas.admin.storageState });

    for (const url of [...MODERATOR_PAGES, ...ADMIN_ONLY_PAGES]) {
        test(`opens ${url}`, async ({ page }) => {
            await expectPageLoads(page, url);
        });
    }
});
