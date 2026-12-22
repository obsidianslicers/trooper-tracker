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
    HTMLCanvasElement.prototype.toDataURL = () => 'data:image/png;base64,card';
});

afterEach(() => vi.restoreAllMocks());

describe('StorySharer', () => {
    it("hands the image to the Troop Tracker app's share sheet inside the app", async () => {
        const app = { postMessage: vi.fn() };
        const share = vi.fn();
        const subject = new StorySharer({ navigator: { share, canShare: () => true }, app });

        expect((await subject.share(card)).outcome).toBe('shared');
        expect(JSON.parse(app.postMessage.mock.calls[0][0])).toEqual({
            image: 'data:image/png;base64,card', filename: 'wrapped-2026.png', title: '2026 Wrapped',
        });
        expect(share).not.toHaveBeenCalled();
    });

    it('finds the app channel on the page', async () => {
        const app = { postMessage: vi.fn() };
        (window as unknown as { TroopTrackerShare?: unknown }).TroopTrackerShare = app;

        try {
            expect((await new StorySharer({ navigator: {} }).share(card)).outcome).toBe('shared');
            expect(app.postMessage).toHaveBeenCalled();
        } finally {
            delete (window as unknown as { TroopTrackerShare?: unknown }).TroopTrackerShare;
        }
    });

    it('hands the image to the share sheet where the phone takes files', async () => {
        const share = vi.fn(async () => undefined);
        const subject = new StorySharer({ navigator: { share, canShare: () => true } });

        expect((await subject.share(card)).outcome).toBe('shared');

        const files = (share.mock.calls[0] as unknown as [ShareData])[0].files as File[];
        expect(files[0].name).toBe('wrapped-2026.png');
        expect(files[0].type).toBe('image/png');
        // With a title, iOS's Copy copies the title instead of the image.
        expect((share.mock.calls[0] as unknown as [ShareData])[0].title).toBeUndefined();
    });

    it('copies the image to the clipboard', async () => {
        const items: ClipboardItem[] = [];
        const write = vi.fn(async (written: ClipboardItem[]) => void items.push(...written));
        vi.stubGlobal('ClipboardItem', class {
            constructor(public readonly data: Record<string, Promise<Blob>>) {}
        });
        const subject = new StorySharer({ navigator: { clipboard: { write } as unknown as Clipboard } });

        expect(subject.canCopy).toBe(true);
        expect(await subject.copy(card)).toBe(true);

        const png = await (items[0] as unknown as { data: Record<string, Promise<Blob>> }).data['image/png'];
        expect(png.type).toBe('image/png');
        vi.unstubAllGlobals();
    });

    it('says when the image cannot be copied', async () => {
        vi.stubGlobal('ClipboardItem', class {});
        const write = vi.fn(async () => {
            throw new DOMException('denied', 'NotAllowedError');
        });

        expect(await new StorySharer({ navigator: { clipboard: { write } as unknown as Clipboard } }).copy(card)).toBe(false);
        vi.unstubAllGlobals();
        expect(new StorySharer({ navigator: {} }).canCopy).toBe(false);
    });

    it('says nothing when the trooper closes the share sheet', async () => {
        const share = vi.fn(async () => {
            throw new DOMException('closed', 'AbortError');
        });
        const subject = new StorySharer({ navigator: { share, canShare: () => true } });

        expect((await subject.share(card)).outcome).toBe('cancelled');
    });

    it('hands back the image to show where files cannot be shared, as in the app', async () => {
        const subject = new StorySharer({ navigator: {} });

        const { outcome, image } = await subject.share(card);
        expect(outcome).toBe('preview');
        expect(image?.type).toBe('image/png');
    });

    it('fails when the browser makes no image', async () => {
        HTMLCanvasElement.prototype.toBlob = (callback: BlobCallback) => callback(null);

        expect((await new StorySharer({ navigator: {} }).share(card)).outcome).toBe('failed');
    });

    it('falls back to the image when the share sheet takes no files', async () => {
        const share = vi.fn();
        const subject = new StorySharer({ navigator: { share, canShare: () => false } });

        expect((await subject.share(card)).outcome).toBe('preview');
        expect(share).not.toHaveBeenCalled();
    });

    it('fails without a canvas', async () => {
        HTMLCanvasElement.prototype.getContext = vi.fn(() => null) as never;

        expect((await new StorySharer({ navigator: {} }).share(card)).outcome).toBe('failed');
    });
});
