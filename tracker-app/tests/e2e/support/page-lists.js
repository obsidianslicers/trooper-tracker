// The pages each role can reach, shared by pages.spec.js (they open) and a11y.spec.js (axe finds
// no serious problems on them). A new page goes in the list of the lowest role that reaches it.

export const GUEST_PAGES = ['/login', '/signup', '/faq'];

export const MEMBER_PAGES = [
    '/',
    '/faq',
    '/events',
    '/events/calendar',
    '/events/closed',
    '/events/cancelled',
    '/account',
    '/account/notices',
    '/service-records/leaderboard',
    '/service-records/awards',
    '/service-records/achievements',
    '/service-records/command-staff',
    '/service-records/photo-gallery',
];

export const MODERATOR_PAGES = [
    '/admin',
    '/admin/troopers',
    '/admin/troopers/approvals',
    '/admin/troopers/permissions/create',
    '/admin/troopers/recruit',
    '/admin/events',
    '/admin/events/create',
    '/admin/awards',
    '/admin/awards/create',
    '/admin/notices',
    '/admin/notices/create',
    '/admin/organizations',
    '/admin/reports',
    '/admin/service-records/missing-credits',
];

// Staff Officers and system owners.
export const STAFF_PAGES = [
    '/admin/troopers/permissions/approvals',
    '/admin/costumes',
    '/admin/costumes/create',
    '/admin/faq',
    '/admin/event-types',
    '/admin/event-types/create',
];

// System owners only: the developer tools.
export const OWNER_ONLY_PAGES = [
    '/admin/system-check',
    '/admin/troopers/merge',
    '/admin/costumes/merge',
    '/admin/plugins',
];

export const ADMIN_ONLY_PAGES = [...STAFF_PAGES, ...OWNER_ONLY_PAGES];

// Event coordinators only reach the Command Staff event pages.
export const EVENT_COORDINATOR_PAGES = ['/admin/events', '/admin/events/create'];
