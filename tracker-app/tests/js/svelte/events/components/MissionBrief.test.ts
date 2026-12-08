// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';

const { router } = vi.hoisted(() => ({ router: { post: vi.fn() } }));

vi.mock('@inertiajs/svelte', () => ({ router }));

import MissionBrief from '../../../../../resources/svelte/pages/events/components/display/MissionBrief.svelte';
import type { EventDetails } from '../../../../../resources/svelte/pages/events/models/display-types';

type Brief = NonNullable<EventDetails['mission_brief']>;

const brief = (overrides: Partial<Brief> = {}): Brief => ({
    html: '<p>Stage at the north gate.</p>',
    is_required: false,
    is_acknowledged: false,
    acknowledge_url: '/events/1/acknowledge',
    ...overrides,
});

/** jsdom lays nothing out, so the brief's height is set by hand: 0 fits, 500 doesn't. */
const briefHeight = (height: number) =>
    Object.defineProperty(HTMLElement.prototype, 'scrollHeight', { configurable: true, get: () => height });

describe('MissionBrief', () => {
    afterEach(() => {
        briefHeight(0);
        router.post.mockClear();
        vi.useRealTimers();
    });

    it('shows a short brief in full with nothing to press', () => {
        briefHeight(0);
        render(MissionBrief, { brief: brief() });

        expect(screen.getByText('Stage at the north gate.')).toBeTruthy();
        expect(screen.queryByRole('button')).toBeNull();
    });

    it('asks for acknowledgement of a required brief and sends it', async () => {
        briefHeight(0);
        render(MissionBrief, { brief: brief({ is_required: true }) });

        expect(screen.getByText(/You must review and acknowledge the mission brief/)).toBeTruthy();
        expect(screen.queryByText("(Click 'Decrypt mission brief')")).toBeNull();
        const button = screen.getByRole('button', { name: 'I have read and understand the mission brief' }) as HTMLButtonElement;

        await fireEvent.click(button);

        const [url, data, options] = router.post.mock.calls[0];
        expect([url, data]).toEqual(['/events/1/acknowledge', {}]);
        expect(options.only).toEqual(['event', 'shifts', 'my_sign_ups', 'tour', 'flash']);

        options.onStart();
        await vi.waitFor(() => expect(button.disabled).toBe(true));
        options.onFinish();
        await vi.waitFor(() => expect(button.disabled).toBe(false));
    });

    it('confirms an acknowledged brief', () => {
        briefHeight(0);
        render(MissionBrief, { brief: brief({ is_required: true, is_acknowledged: true }) });

        expect(screen.getByText(/You have acknowledged this mission brief/)).toBeTruthy();
        expect(screen.queryByRole('button')).toBeNull();
    });

    it('keeps a long brief encrypted until it is opened', async () => {
        briefHeight(500);
        render(MissionBrief, { brief: brief({ is_required: true }) });
        const decrypt = screen.getByRole('button', { name: 'Decrypt mission brief' });

        expect(decrypt.getAttribute('aria-expanded')).toBe('false');
        expect(screen.getByText("(Click 'Decrypt mission brief')")).toBeTruthy();
        expect(screen.queryByRole('button', { name: /I have read/ })).toBeNull();

        await fireEvent.click(decrypt);

        expect(screen.getByRole('button', { name: 'Close secure feed' }).getAttribute('aria-expanded')).toBe('true');
        expect(screen.getByRole('button', { name: /I have read/ })).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: 'Close secure feed' }));

        expect(screen.getByRole('button', { name: 'Decrypt mission brief' })).toBeTruthy();
    });

    it('measures again after the window is resized', async () => {
        vi.useFakeTimers();
        briefHeight(500);
        render(MissionBrief, { brief: brief() });
        expect(screen.getByRole('button', { name: 'Decrypt mission brief' })).toBeTruthy();

        briefHeight(0);
        window.dispatchEvent(new Event('resize'));
        window.dispatchEvent(new Event('resize'));
        await vi.advanceTimersByTimeAsync(200);

        expect(screen.queryByRole('button', { name: 'Decrypt mission brief' })).toBeNull();
    });
});
