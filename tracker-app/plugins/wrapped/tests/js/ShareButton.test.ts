// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { tick } from 'svelte';
import { describe, expect, it, vi } from 'vitest';
import ShareButton from '../../resources/svelte/components/ShareButton.svelte';
import { reelFor, reelLength, type Reel } from '../../resources/svelte/models/VideoReel';
import { WrappedStoryViewModel } from '../../resources/svelte/models/WrappedStoryViewModel.svelte';
import { props } from './story';

describe('ShareButton', () => {
    it('counts down while the video records and asks to keep the screen open', async () => {
        const vm = new WrappedStoryViewModel(props());
        let report: (share: number) => void = () => {};
        let finish: (video: null) => void = () => {};
        const videos = {
            type: 'video/mp4',
            make: vi.fn(
                (_reel: Reel, onprogress: (share: number) => void) =>
                    new Promise<null>((resolve) => {
                        report = onprogress;
                        finish = resolve;
                    }),
            ),
        };
        render(ShareButton, { vm, videos: videos as never });

        await fireEvent.click(screen.getByRole('button', { name: /Save as video/ }));

        // The squad photos load before recording starts.
        expect(screen.getByRole('button', { name: /Getting your photos/ })).toBeTruthy();
        expect(screen.getByText("Keep this screen open until it's done.")).toBeTruthy();

        report(0.5);
        await tick();

        const left = Math.ceil(reelLength(reelFor(vm)) / 2);
        const wait = `${left} seconds left. Keep this screen open until it's done.`;
        expect(screen.getByRole('button', { name: /Making your video/ })).toBeTruthy();
        expect(screen.getByText(wait)).toBeTruthy();
        expect(screen.getByRole('progressbar').getAttribute('aria-valuetext')).toBe(wait);

        finish(null);
        await tick();
        await tick();

        expect(screen.queryByRole('progressbar')).toBeNull();
        expect(screen.getByText('That video could not be made. Try sharing the image instead.')).toBeTruthy();
    });
});
