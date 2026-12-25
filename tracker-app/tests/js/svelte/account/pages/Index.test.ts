// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { tick } from 'svelte';

const { page, post } = vi.hoisted(() => ({
    page: { props: {} as Record<string, any> },
    post: vi.fn(),
}));

vi.mock('@inertiajs/svelte', () => ({
    usePage: () => page,
    useForm: () => ({
        organization_id: null,
        identifier: null,
        post: vi.fn(),
        defaults: vi.fn(),
        processing: false,
        isDirty: false,
        errors: {},
    }),
    router: { post, delete: vi.fn() },
}));
vi.mock('ziggy-js', () => ({ route: (name: string) => `/${name}` }));

import Index from '../../../../../resources/svelte/pages/account/Index.svelte';

const person = { id: 1, legal_name: 'Ben Kenobi', display_name: 'Obi-Wan' };

const props = (overrides: Record<string, unknown> = {}) => ({
    trooper_id: 1,
    is_visitor: false,
    is_handler: false,
    needs_details_check: false,
    deletion_requested_at: null,
    visitor_expires_at: null,
    email: 'trooper@example.com',
    plugin_slots: {},
    details: {
        legal_name: 'Anakin Skywalker',
        display_name: 'Vader',
        phone: '',
        display_costume_id: null,
        theme: 'stormtrooper',
        display_costumes: [],
        theme_enums: [],
    },
    notifications: {
        notification_frequency: 'never',
        push_notifications_enabled: false,
        notification_frequency_enums: [],
        organization_notifications: [],
        trooper_notification_enums: [],
        administrative_notification_enums: [],
        notification_preferences: {},
    },
    memberships: {
        organizations: [],
        organization_options: [],
        organization_memberships: [],
        organization_requests: [],
    },
    credit_requests: [],
    costumes: [],
    friends: [],
    minors: [],
    ...overrides,
});

describe('Account Index', () => {
    beforeEach(() => {
        page.props = props();
        //  a picked tab scrolls into view in the tab bar; jsdom has no scrollTo
        Element.prototype.scrollTo = vi.fn() as typeof Element.prototype.scrollTo;
    });

    it('shows the standard account tabs', () => {
        render(Index);

        for (const name of ['Profile', 'Notifications', 'Costumes', 'Memberships', 'Delete Account']) {
            expect(screen.getAllByText(name).length).toBeGreaterThan(0);
        }
    });

    it('puts Credit Requests between Memberships and Delete Account, listing each request and its outcome', async () => {
        page.props = props({
            credit_requests: [
                { id: 2, event_name: 'Parade of Lights', troop_date: 'Sep 29, 2026', requested_on: 'Nov 27, 2026', status: 'denied', decided_on: 'Nov 28, 2026', url: '/events/troop-corrections/2' },
                { id: 1, event_name: 'Library Day', troop_date: 'Sep 1, 2026', requested_on: 'Nov 20, 2026', status: 'awaiting_coordinator', decided_on: null, url: '/events/troop-corrections/1' },
            ],
        });

        render(Index);

        const tabs = Array.from(document.querySelectorAll('.nav-link')).map((tab) => tab.textContent?.trim());
        expect(tabs.indexOf('Credit Requests')).toBe(tabs.indexOf('Memberships') + 1);
        expect(tabs.indexOf('Delete Account')).toBeGreaterThan(tabs.indexOf('Credit Requests'));

        await fireEvent.click(screen.getByRole('tab', { name: 'Credit Requests' }));

        expect(screen.getByRole('link', { name: 'Parade of Lights' }).getAttribute('href')).toBe('/events/troop-corrections/2');
        expect(screen.getByText('Denied')).toBeTruthy();
        expect(screen.getByText('Decided Nov 28, 2026')).toBeTruthy();
        expect(screen.getByText('Waiting for the event coordinator')).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Request Troop Credit' }).getAttribute('href')).toBe('/events.troop-correction-form');
    });

    it('moves along the tabs with the arrow keys and opens one with Enter', async () => {
        render(Index);
        const profile = screen.getByRole('tab', { name: 'Profile' });
        const notifications = screen.getByRole('tab', { name: 'Notifications' });
        const all = screen.getAllByRole('tab');
        expect(all.filter((tab) => tab.tabIndex === 0)).toEqual([profile]);

        profile.focus();
        await fireEvent.keyDown(profile, { key: 'ArrowRight' });
        expect(document.activeElement).toBe(notifications);
        expect(notifications.getAttribute('aria-selected')).toBe('false');

        await fireEvent.keyDown(notifications, { key: 'ArrowLeft' });
        await fireEvent.keyDown(profile, { key: 'ArrowLeft' });
        expect(document.activeElement).toBe(all[all.length - 1]);

        await fireEvent.keyDown(all[all.length - 1], { key: 'Home' });
        await fireEvent.keyDown(profile, { key: 'ArrowRight' });
        await fireEvent.click(notifications);
        expect(notifications.getAttribute('aria-selected')).toBe('true');
        expect(screen.getByRole('tabpanel').getAttribute('aria-labelledby')).toBe(notifications.id);
    });

    it('shows the Credit Requests tab before any request, with a way to ask', async () => {
        render(Index);

        await fireEvent.click(screen.getByRole('tab', { name: 'Credit Requests' }));

        expect(screen.getByText('No credit requests.')).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Request Troop Credit' })).toBeTruthy();
    });

    it('hides the costumes tab from handlers', () => {
        page.props = props({ is_handler: true });

        render(Index);

        expect(screen.queryByText('Costumes')).toBeNull();
    });

    it('only shows friends and cadet tabs when there are some', () => {
        const { unmount } = render(Index);
        expect(screen.queryByText('Friends')).toBeNull();
        expect(screen.queryByText('Cadets')).toBeNull();
        unmount();

        page.props = props({ friends: [person], minors: [person] });
        render(Index);

        expect(screen.getAllByText('Friends').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Cadets').length).toBeGreaterThan(0);
    });

    it('warns about a scheduled deletion instead of offering to delete', () => {
        page.props = props({ deletion_requested_at: '2026-01-01T12:00:00' });

        render(Index);

        expect(screen.getByText('Account deletion scheduled.')).toBeTruthy();
        expect(screen.getByText('Jan 31, 2026')).toBeTruthy();
        expect(screen.queryByText('Delete Account')).toBeNull();
    });

    it('asks an imported trooper to check their details until they confirm', async () => {
        page.props = props({ needs_details_check: true });
        post.mockImplementation((_url, _data, options) => options.onSuccess());

        render(Index);
        await fireEvent.click(screen.getByRole('button', { name: 'Looks right' }));

        expect(post).toHaveBeenCalledWith('/account.confirm-details', {}, expect.any(Object));
        expect(screen.queryByRole('heading', { name: 'Check your details' })).toBeNull();
    });

    it('hides the details check as soon as it is confirmed, and brings it back if saving fails', async () => {
        page.props = props({ needs_details_check: true });
        let finish = () => {};
        post.mockImplementation((_url, _data, options) => {
            finish = () => options.onFinish();
        });

        render(Index);
        await fireEvent.click(screen.getByRole('button', { name: 'Looks right' }));

        //  still waiting on the server, so the profile has already moved up
        expect(screen.queryByRole('heading', { name: 'Check your details' })).toBeNull();

        finish();
        await tick();

        expect(screen.getByRole('heading', { name: 'Check your details' })).toBeTruthy();
    });

    it('does not ask anyone else to check their details', () => {
        render(Index);

        expect(screen.queryByRole('heading', { name: 'Check your details' })).toBeNull();
    });

    it('tells expiring visitors when their access ends', () => {
        page.props = props({ is_visitor: true, visitor_expires_at: '2026-03-05T09:30:00' });

        render(Index);

        expect(screen.getByText(/Your visitor status expires/)).toBeTruthy();
    });
});
