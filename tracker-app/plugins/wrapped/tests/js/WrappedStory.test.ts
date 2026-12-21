// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { tick } from 'svelte';
import { beforeAll, describe, expect, it, vi } from 'vitest';
import WrappedStory from '../../resources/svelte/WrappedStory.svelte';
import { props } from './story';

async function press(...keys: string[]): Promise<void> {
    for (const key of keys) {
        await fireEvent.keyDown(window, { key });
    }
}

beforeAll(() => {
    // jsdom has no canvas; the starfield just doesn't draw.
    HTMLCanvasElement.prototype.getContext = vi.fn(() => null) as never;
});

describe('WrappedStory', () => {
    it('opens on the crawl and moves on with the arrow keys', async () => {
        render(WrappedStory, { ...props(), onclose: vi.fn() });

        expect(screen.getByRole('dialog', { name: 'Your 2026 Wrapped' })).toBeTruthy();
        expect(screen.getByText('Not so long ago, in a garrison not so far away....')).toBeTruthy();

        await fireEvent.keyDown(window, { key: 'ArrowRight' });
        await tick();

        expect(screen.getByText('In 2026 you suited up for')).toBeTruthy();
        expect(screen.getByText('It began with New Year Parade on Jan 1, 2026.')).toBeTruthy();
        expect(screen.getByText('Slide 2 of 13')).toBeTruthy();

        await press('Home');
        await tick();
        expect(screen.getByText('Slide 1 of 13')).toBeTruthy();
    });

    it('ends with the holiday greeting from the team', async () => {
        render(WrappedStory, { ...props(), onclose: vi.fn() });

        await press('End');
        await tick();

        expect(screen.getByText('Happy holidays')).toBeTruthy();
        expect(screen.getByText('from the Troop Tracker team at Obsidian Slicers')).toBeTruthy();
        expect(screen.getByText('May the Force be with you in 2027.')).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: /Watch again/ }));
        await tick();
        expect(screen.getByText('Not so long ago, in a garrison not so far away....')).toBeTruthy();
    });

    it('closes with Escape or the close button', async () => {
        const onclose = vi.fn();
        render(WrappedStory, { ...props(), onclose });

        await fireEvent.keyDown(window, { key: 'Escape' });
        await fireEvent.click(screen.getByRole('button', { name: 'Close' }));

        expect(onclose).toHaveBeenCalledTimes(2);
    });

    it('pauses and plays', async () => {
        render(WrappedStory, { ...props(), onclose: vi.fn() });

        await fireEvent.click(screen.getByRole('button', { name: 'Pause' }));

        expect(screen.getByRole('button', { name: 'Play' })).toBeTruthy();
    });
});

describe('WrappedStory standing', () => {
    it('crowns the trooper who trooped most', async () => {
        render(WrappedStory, { ...props({ standing: { rank: 1, troopers: 40, top_percent: 3 } }), onclose: vi.fn() });

        await press('End', 'ArrowLeft', 'ArrowLeft', 'ArrowLeft');
        await tick();

        expect(screen.getByText('Number one')).toBeTruthy();
    });

    it('gives everyone else their top percent', async () => {
        render(WrappedStory, { ...props(), onclose: vi.fn() });

        await press('End', 'ArrowLeft', 'ArrowLeft', 'ArrowLeft');
        await tick();

        expect(screen.getByText('Top 5%')).toBeTruthy();
    });
});

describe('WrappedStory squad and sharing', () => {
    it('shows a wingmate photo when the club has one', async () => {
        const { container } = render(WrappedStory, { ...props(), onclose: vi.fn() });

        await press('Home', ...Array(7).fill('ArrowRight'));
        await tick();

        expect(screen.getByText('Jordan Lee')).toBeTruthy();
        const photos = container.querySelectorAll('.hologram img');
        expect(photos).toHaveLength(1);
        expect(photos[0].getAttribute('src')).toBe('https://example.test/jordan.jpg');
        expect(container.querySelectorAll('.hologram .fa-user-astronaut')).toHaveLength(1);
    });

    it('shares the story card from the last slides', async () => {
        const sharer = { share: vi.fn(async () => ({ outcome: 'shared' as const })) };
        render(WrappedStory, { ...props(), onclose: vi.fn(), sharer: sharer as never });

        await press('End');
        await tick();
        await fireEvent.click(screen.getByRole('button', { name: /Share to your story/ }));
        await tick();
        await tick();

        expect(sharer.share).toHaveBeenCalledWith(expect.objectContaining({ title: '2026 Wrapped' }));
        expect(screen.getByText('Shared. May the Force be with your followers.')).toBeTruthy();
    });

    it('shows the card to save where it cannot be shared, as in the app', async () => {
        const image = new Blob(['png'], { type: 'image/png' });
        URL.createObjectURL = vi.fn(() => 'blob:card');
        URL.revokeObjectURL = vi.fn();
        const sharer = { share: vi.fn(async () => ({ outcome: 'preview' as const, image })) };
        render(WrappedStory, { ...props(), onclose: vi.fn(), sharer: sharer as never });

        await press('End');
        await tick();
        await fireEvent.click(screen.getByRole('button', { name: /Share to your story/ }));
        await tick();
        await tick();

        expect(screen.getByRole('img', { name: '2026 Wrapped' }).getAttribute('src')).toBe('blob:card');
        expect(screen.getByRole('link', { name: /Download/ }).getAttribute('href')).toBe('blob:card');
        expect(screen.getByRole('link', { name: /Download/ }).getAttribute('download')).toBe('wrapped-2026.png');

        await fireEvent.click(screen.getByRole('button', { name: 'Done' }));
        expect(screen.queryByRole('img', { name: '2026 Wrapped' })).toBeNull();
        expect(URL.revokeObjectURL).toHaveBeenCalledWith('blob:card');
    });
});

describe('WrappedStory sound', () => {
    it('stays silent until sound is turned on, then whooshes on each jump and chimes at the end', async () => {
        const soundtrack = { start: vi.fn(), stop: vi.fn(), whoosh: vi.fn(), chimes: vi.fn() };
        render(WrappedStory, { ...props(), onclose: vi.fn(), soundtrack: soundtrack as never });

        await fireEvent.keyDown(window, { key: 'ArrowRight' });
        await tick();
        expect(soundtrack.whoosh).not.toHaveBeenCalled();

        await fireEvent.click(screen.getByRole('button', { name: 'Sound on' }));
        expect(soundtrack.start).toHaveBeenCalledWith(false);

        await press('End');
        await tick();
        expect(soundtrack.whoosh).toHaveBeenCalled();
        expect(soundtrack.chimes).toHaveBeenCalled();

        await fireEvent.click(screen.getByRole('button', { name: 'Sound off' }));
        expect(soundtrack.stop).toHaveBeenCalled();
    });

    it('says to tap for sound on the first slide until the sound button is used', async () => {
        const soundtrack = { start: vi.fn(), stop: vi.fn(), whoosh: vi.fn(), chimes: vi.fn() };
        render(WrappedStory, { ...props(), onclose: vi.fn(), soundtrack: soundtrack as never });

        expect(screen.getByText('Tap for sound')).toBeTruthy();

        await press('ArrowRight');
        await tick();
        expect(screen.queryByText('Tap for sound')).toBeNull();

        await press('Home');
        await tick();
        await fireEvent.click(screen.getByRole('button', { name: 'Sound on' }));
        await tick();
        expect(screen.queryByText('Tap for sound')).toBeNull();
    });
});
