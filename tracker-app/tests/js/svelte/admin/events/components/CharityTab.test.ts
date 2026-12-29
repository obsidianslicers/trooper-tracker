// @vitest-environment jsdom
import { render, screen } from '@testing-library/svelte';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', async () => {
    const { proxyState } = await import('../../../account/onboarding/proxy-state.svelte');

    return {
        router: { post: vi.fn() },
        page: { props: {} },
        useForm: (data: Record<string, unknown>) => proxyState({ ...data, errors: {}, processing: false }),
    };
});
vi.mock('ziggy-js', () => ({ route: (name: string) => `/${name}` }));

import CharityTab from '../../../../../../resources/svelte/pages/admin/events/components/CharityTab.svelte';
import type { EventShiftCharity } from '../../../../../../resources/svelte/pages/admin/events/models';

const shift = (id: number): EventShiftCharity => ({
    id,
    date: '2026-06-01',
    time: '10:00 AM - 2:00 PM',
    shift_hours: 4,
    charity_name: '',
    charity_hours: '',
    charity_direct_funds: '',
    charity_indirect_funds: '',
    charity_notes: '',
});

const DIRECT = 'Money donated because we appeared, or raised by our own fundraising: a donation for our appearance at a birthday party, a Blast-a-Trooper booth, or our own team at a charity walk.';
const INDIRECT = 'Money the event raised that it would most likely have raised without us, such as a charity walk where we only did photo ops.';

describe('CharityTab', () => {
    it('explains direct and indirect funds once, for every shift\'s inputs', () => {
        render(CharityTab, { event_id: 1, shifts: [shift(1), shift(2)] });

        expect(screen.getAllByText(DIRECT, { exact: false })).toHaveLength(1);
        expect(screen.getAllByText(INDIRECT, { exact: false })).toHaveLength(1);

        const inputs = [...screen.getAllByLabelText('Direct $'), ...screen.getAllByLabelText('Indirect $')];
        expect(inputs).toHaveLength(4);
        for (const input of inputs) {
            const help = document.getElementById(input.getAttribute('aria-describedby') ?? '');
            expect(help?.textContent).toContain(DIRECT);
            expect(help?.textContent).toContain(INDIRECT);
        }
    });

    it('leaves the explanation out until there is a shift to record', () => {
        render(CharityTab, { event_id: 1, shifts: [] });

        expect(screen.queryByText(DIRECT, { exact: false })).toBeNull();
        expect(screen.getByText('Add a shift to record charity numbers.')).toBeTruthy();
    });
});
