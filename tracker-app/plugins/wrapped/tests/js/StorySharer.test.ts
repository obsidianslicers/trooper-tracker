// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { StorySharer } from '../../resources/svelte/models/StorySharer';
import { shareCardFor } from '../../resources/svelte/models/ShareCard';
import { WrappedStoryViewModel } from '../../resources/svelte/models/WrappedStoryViewModel.svelte';
import { props } from './story';

const card = shareCardFor(new WrappedStoryViewModel(props()));

beforeEach(() => {
    const ctx = new Proxy({ measureText: () => ({ width: 10 }) } as Record<string, unknown>, {
        get: (target, key) => target[key as string] ?? (() => ({ addColorStop: vi.fn() })),
        set: () => true,
    });
    HTMLCanvasElement.prototype.getContext = vi.fn(() => ctx) as never;
    HTMLCanvasElement.prototype.toBlob = function (callback: BlobCallback) {
        callback(new Blob(['png'], { type: 'image/png' }));
    };
    URL.createObjectURL = vi.fn(() => 'blob:card');
    URL.revokeObjectURL = vi.fn();
});

afterEach(() => vi.restoreAllMocks());

describe('StorySharer', () => {
    it('hands the image to the share sheet where the phone takes files', async () => {
        const share = vi.fn(async () => undefined);
        const subject = new StorySharer({ navigator: { share, canShare: () => true } });

        expect(await subject.share(card)).toBe('shared');

        const files = (share.mock.calls[0] as unknown as [ShareData])[0].files as File[];
        expect(files[0].name).toBe('wrapped-2026.png');
        expect(files[0].type).toBe('image/png');
    });

    it('says nothing when the trooper closes the share sheet', async () => {
        const share = vi.fn(async () => {
            throw new DOMException('closed', 'AbortError');
        });
        const subject = new StorySharer({ navigator: { share, canShare: () => true } });

        expect(await subject.share(card)).toBe('cancelled');
    });

    it('downloads the image where files cannot be shared', async () => {
        const click = vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(() => undefined);
        const subject = new StorySharer({ navigator: {} });

        expect(await subject.share(card)).toBe('saved');
        expect(click).toHaveBeenCalled();
    });

    it('fails without a canvas', async () => {
        HTMLCanvasElement.prototype.getContext = vi.fn(() => null) as never;

        expect(await new StorySharer({ navigator: {} }).share(card)).toBe('failed');
    });
});
