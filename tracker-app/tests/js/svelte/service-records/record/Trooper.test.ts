// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { tick } from 'svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({ router: { post: vi.fn() }, page: { props: {} }, usePage: () => ({ props: {} }) }));
vi.mock('ziggy-js', () => ({ route: (name: string) => `/${name}` }));
vi.mock('bootstrap', () => ({
    Modal: class {
        show() {}
        hide() {}
        dispose() {}
    },
}));

import Trooper from '../../../../../resources/svelte/pages/service-records/Trooper.svelte';
import type { RecentShift, ServiceRecordPageData } from '../../../../../resources/svelte/pages/service-records/models/record-types';

const recent = (overrides: Partial<RecentShift> = {}): RecentShift => ({
    id: 1,
    event_name: 'Hospital visit',
    event_url: '/events/1',
    date: 'Jan 5, 2026',
    time: '10:00 AM - 12:00 PM',
    logo_url: '/logo.png',
    costume: 'TK Classic',
    is_handler: false,
    credited_to: ['501st Legion'],
    not_counted: null,
    same_day_repeat: null,
    ...overrides,
});

const props = (overrides: Partial<ServiceRecordPageData> = {}): ServiceRecordPageData => ({
    trooper: {
        id: 7,
        display_name: 'TK-421',
        rank_title: 'Recruit',
        rank_theme: 'secondary',
        is_departed: false,
        is_handler: false,
        is_self: true,
        edit_url: null,
        missing_credit_url: null,
    },
    summary: {
        total_shifts: '12',
        total_hours: '30',
        theme: 'Star Wars',
        clubs: [{ name: '501st Legion', troops: '12' }],
        rank: 3,
        direct_funds: '-',
        indirect_funds: '$1.2K',
        total_donated: null,
        donation_months: null,
        ribbon_racks: [
            { club: 'All clubs', ribbon: 'all-clubs', awards: [{ count: 1, milestone: 'First Troop', title: 'First Muster Citation' }] },
            {
                club: 'Rebel Legion',
                ribbon: 'rebel-legion',
                awards: [
                    { count: 1, milestone: 'First Troop', title: 'Vanguard Initiation Ribbon' },
                    { count: 10, milestone: '10 Troops', title: 'Outer Rim Relief Medal' },
                ],
            },
            {
                club: 'Monthly support',
                ribbon: 'supporter',
                awards: [{ count: 12, milestone: '12 Months', title: '1 Year Supporter' }],
            },
        ],
        milestones: [{ description: 'All Squads - Sector Sweep', icon: 'fa-network-wired' }],
        donor_image_url: null,
        donor_url: null,
    },
    upcoming_shifts: [],
    recent_shifts: [recent()],
    pending_shifts: [],
    awards: [{ id: 1, name: 'Trooper of the Year', date: 'Dec 1, 2025' }],
    organizations: [],
    costumes: [],
    tagged_uploads: [],
    donations: null,
    donations_total: null,
    record_slots: {},
    ...overrides,
});

const tab = (name: string) => screen.getByRole('tab', { name });

describe('Trooper service record', () => {
    afterEach(() => localStorage.clear());

    it('shows the name, rank, summary and milestones', () => {
        render(Trooper, props());

        expect(screen.getByRole('heading', { level: 2 }).textContent).toContain('TK-421');
        expect(screen.getByText('// Recruit')).toBeTruthy();
        expect(screen.getByText('All Squads - Sector Sweep')).toBeTruthy();
        expect(screen.getByText('$1.2K')).toBeTruthy();
    });

    it('names the ribbon picked, and the one pointed at while it is', async () => {
        render(Trooper, props());
        expect(screen.getByText('First Muster Citation')).toBeTruthy();
        expect(screen.getByText('All clubs, First Troop')).toBeTruthy();

        await fireEvent.click(screen.getByRole('radio', { name: 'Outer Rim Relief Medal, 10 Troops' }));
        expect(screen.getByText('Outer Rim Relief Medal')).toBeTruthy();
        expect(screen.getByText('Rebel Legion, 10 Troops')).toBeTruthy();

        const other = screen.getByRole('radio', { name: 'Vanguard Initiation Ribbon, First Troop' }).closest('label')!;
        await fireEvent.pointerEnter(other);
        expect(screen.getByText('Vanguard Initiation Ribbon')).toBeTruthy();

        await fireEvent.pointerLeave(other);
        expect(screen.getByText('Outer Rim Relief Medal')).toBeTruthy();
    });

    it('shows support milestones as a rack of their own', async () => {
        render(Trooper, props());

        expect(document.querySelector('.ribbon-supporter')).toBeTruthy();
        await fireEvent.click(screen.getByRole('radio', { name: '1 Year Supporter, 12 Months' }));
        expect(screen.getByText('Monthly support, 12 Months')).toBeTruthy();
    });

    it('shows no racks for a trooper without troops', () => {
        render(Trooper, props({ summary: { ...props().summary, ribbon_racks: [], milestones: [] } }));

        expect(screen.queryByRole('radio')).toBeNull();
    });

    it('links the donor badge only when the garrison sets a donor page', () => {
        const summary = props().summary;
        const { unmount } = render(Trooper, props({ summary: { ...summary, donor_image_url: '/donor.png' } }));
        expect(screen.getByAltText('Active Donor').closest('a')).toBeNull();
        unmount();

        render(Trooper, props({ summary: { ...summary, donor_image_url: '/donor.png', donor_url: 'https://forum.example.com/upgrades' } }));
        expect(screen.getByAltText('Active Donor').closest('a')?.getAttribute('href')).toBe('https://forum.example.com/upgrades');
    });

    it('offers Edit and Fix Missing Credit only when the page sends their links', () => {
        const { unmount } = render(Trooper, props());
        expect(screen.queryByText('Edit')).toBeNull();
        unmount();

        render(Trooper, props({
            trooper: { ...props().trooper, edit_url: '/admin/troopers/7', missing_credit_url: '/fix' },
        }));
        expect(screen.getByText('Edit').closest('a')?.getAttribute('href')).toBe('/admin/troopers/7');
        expect(screen.getByText('Fix Missing Credit').closest('a')?.getAttribute('href')).toBe('/fix');
    });

    it('opens on Upcoming and moves between tabs', async () => {
        render(Trooper, props());

        expect(tab('Upcoming').getAttribute('aria-selected')).toBe('true');
        expect(screen.getByText('No Upcoming Shifts ... Yet!')).toBeTruthy();

        await fireEvent.click(tab('History'));
        expect(document.querySelector('#recent-shifts')?.textContent).toContain('Hospital visit');
        expect(screen.getByText('501st Legion', { selector: '.badge' })).toBeTruthy();

        await fireEvent.click(tab('Awards'));
        expect(screen.getByText('Trooper of the Year')).toBeTruthy();
    });

    it('shows a departed trooper in memoriam, on History, with no Upcoming tab', () => {
        render(Trooper, props({ trooper: { ...props().trooper, is_departed: true } }));

        expect(screen.getByText('"The Force will be with you, always."')).toBeTruthy();
        expect(screen.queryByRole('tab', { name: 'Upcoming' })).toBeNull();
        expect(tab('History').getAttribute('aria-selected')).toBe('true');
    });

    it('marks a past shift that added no troop', async () => {
        render(Trooper, props({
            recent_shifts: [recent({ not_counted: { label: 'Non-troop-credit', hint: 'Does not count.' } })],
        }));

        await fireEvent.click(tab('History'));

        expect(screen.getByText('Non-troop-credit').getAttribute('title')).toBe('Does not count.');
    });

    it('asks the trooper about shifts waiting for confirmation', async () => {
        render(Trooper, props({
            pending_shifts: [{ id: 3, event_name: 'Parade', event_url: '/events/3', date: 'Jan 1', time: '9 AM', made_it_url: '/made', missed_it_url: '/missed' }],
        }));

        await fireEvent.click(tab('History'));

        expect(screen.getByText('1 shift needs confirmation')).toBeTruthy();
        expect(screen.getByText('Made It').getAttribute('href')).toBe('/made');
        expect(screen.getByText('Missed It').getAttribute('href')).toBe('/missed');
    });

    it('has a Support tab with the donations only when support is on', async () => {
        const { unmount } = render(Trooper, props());
        expect(screen.queryByRole('tab', { name: 'Support' })).toBeNull();
        unmount();

        render(Trooper, props({ donations: [{ id: 1, date: 'Jan 1, 2026', amount: '10.00' }], donations_total: '10.00' }));
        await fireEvent.click(tab('Support'));

        expect(screen.getAllByText('$ 10.00')).toHaveLength(2);
    });

    it('shows a handler note instead of costumes', async () => {
        render(Trooper, props({ trooper: { ...props().trooper, is_handler: true } }));

        await fireEvent.click(tab('Costumes'));

        expect(screen.getByText(/Handlers don't typically have costumes/)).toBeTruthy();
    });

    it('shows a tagged photo large when clicked', async () => {
        render(Trooper, props({ tagged_uploads: [{ id: 1, small_url: '/small.jpg', large_url: '/large.jpg' }] }));

        await fireEvent.click(tab('Photos'));
        await fireEvent.click(document.querySelector('img[src="/small.jpg"]')!.closest('a')!);
        await tick();

        const shown = screen.getAllByAltText('Service record photo').map((img) => img.getAttribute('src'));
        expect(shown).toContain('/large.jpg');
    });

    it('puts plugin markup in its slots', () => {
        render(Trooper, props({ record_slots: { 'service-records.trooper.badges': '<span class="plugin-badge">Forum</span>' } }));

        expect(document.querySelector('[data-plugin-slot="service-records.trooper.badges"] .plugin-badge')).toBeTruthy();
    });
});
