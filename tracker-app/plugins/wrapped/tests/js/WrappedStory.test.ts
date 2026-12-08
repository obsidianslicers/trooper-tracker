// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { tick } from 'svelte';
import { beforeAll, describe, expect, it, vi } from 'vitest';
import WrappedStory from '../../resources/svelte/WrappedStory.svelte';
import { props } from './story';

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
    });

    it('ends with the holiday greeting from the team', async () => {
        render(WrappedStory, { ...props(), onclose: vi.fn() });

        await fireEvent.click(screen.getAllByRole('button', { name: /^Slide \d+ of 13$/ })[12]);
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

        await fireEvent.click(screen.getAllByRole('button', { name: /^Slide \d+ of 13$/ })[9]);
        await tick();

        expect(screen.getByText('Number one')).toBeTruthy();
    });

    it('gives everyone else their top percent', async () => {
        render(WrappedStory, { ...props(), onclose: vi.fn() });

        await fireEvent.click(screen.getAllByRole('button', { name: /^Slide \d+ of 13$/ })[9]);
        await tick();

        expect(screen.getByText('Top 5%')).toBeTruthy();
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

        await fireEvent.click(screen.getAllByRole('button', { name: /^Slide \d+ of 13$/ })[12]);
        await tick();
        expect(soundtrack.whoosh).toHaveBeenCalled();
        expect(soundtrack.chimes).toHaveBeenCalled();

        await fireEvent.click(screen.getByRole('button', { name: 'Sound off' }));
        expect(soundtrack.stop).toHaveBeenCalled();
    });
});
