import { CARD_HEIGHT, CARD_WIDTH, drawShareCard, type ShareCard } from './ShareCard';

export type ShareOutcome = 'shared' | 'preview' | 'cancelled' | 'failed';

export interface ShareResult {
    outcome: ShareOutcome;
    /** The card as a data URL, for showing it when it can't go to a share sheet. */
    image?: string;
}

/** The Troop Tracker app's JavaScript channel to its share sheet, in app versions that have it. */
export interface AppShareChannel {
    postMessage(message: string): void;
}

export interface SharerDeps {
    navigator: Pick<Navigator, 'share' | 'canShare' | 'clipboard'> | Partial<Navigator>;
    app: AppShareChannel | null;
    document: Document;
    font: string;
}

/**
 * Turns a card into a PNG and hands it to the phone's share sheet (Instagram, Facebook and the
 * rest offer "Add to story" there). Inside the Troop Tracker app the app opens its own share
 * sheet. Where files can't be shared, as in older versions of the app, the card comes back as an image to show full screen: pressing and holding it saves
 * it, a screenshot works too, and a browser can download it.
 */
export class StorySharer {
    private readonly deps: SharerDeps;

    constructor(deps: Partial<SharerDeps> = {}) {
        this.deps = {
            navigator: deps.navigator ?? navigator,
            app: deps.app !== undefined ? deps.app : appChannel(),
            document: deps.document ?? document,
            font: deps.font ?? 'system-ui, sans-serif',
        };
    }

    async share(card: ShareCard): Promise<ShareResult> {
        const canvas = this.render(card);

        if (!canvas) {
            return { outcome: 'failed' };
        }

        if (this.deps.app) {
            const image = canvas.toDataURL('image/png');
            this.deps.app.postMessage(JSON.stringify({ image, filename: card.filename, title: card.title }));

            return { outcome: 'shared' };
        }

        const nav = this.deps.navigator;

        if (nav.share && nav.canShare) {
            const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, 'image/png'));
            const file = blob ? new File([blob], card.filename, { type: 'image/png' }) : null;

            if (file && nav.canShare({ files: [file] })) {
                try {
                    // Files only: with a title too, iOS's Copy copies the title instead of the image.
                    await nav.share({ files: [file] });

                    return { outcome: 'shared' };
                } catch (error) {
                    if ((error as DOMException)?.name === 'AbortError') {
                        return { outcome: 'cancelled' };
                    }
                }
            }
        }

        return { outcome: 'preview', image: canvas.toDataURL('image/png') };
    }

    /** Whether the image can go straight to the clipboard here. */
    get canCopy(): boolean {
        return typeof this.deps.navigator.clipboard?.write === 'function' && typeof ClipboardItem === 'function';
    }

    /**
     * Copies the card as an image, to paste into a story or a message. The image is handed over
     * as a promise so Safari still counts the copy as part of the tap.
     */
    async copy(card: ShareCard): Promise<boolean> {
        const canvas = this.render(card);

        if (!canvas || !this.canCopy) {
            return false;
        }

        const png = new Promise<Blob>((resolve, reject) =>
            canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('No image'))), 'image/png'),
        );

        try {
            await this.deps.navigator.clipboard!.write([new ClipboardItem({ 'image/png': png })]);

            return true;
        } catch {
            return false;
        }
    }

    private render(card: ShareCard): HTMLCanvasElement | null {
        const canvas = this.deps.document.createElement('canvas');
        canvas.width = CARD_WIDTH;
        canvas.height = CARD_HEIGHT;
        const ctx = canvas.getContext('2d');

        if (!ctx) {
            return null;
        }

        drawShareCard(ctx, card, this.deps.font);

        return canvas;
    }
}

function appChannel(): AppShareChannel | null {
    const channel = (window as unknown as { TroopTrackerShare?: Partial<AppShareChannel> }).TroopTrackerShare;

    return typeof channel?.postMessage === 'function' ? (channel as AppShareChannel) : null;
}
