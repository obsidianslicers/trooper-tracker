import { CARD_HEIGHT, CARD_WIDTH, drawShareCard, type ShareCard } from './ShareCard';

export type ShareOutcome = 'shared' | 'saved' | 'cancelled' | 'failed';

export interface SharerDeps {
    navigator: Pick<Navigator, 'share' | 'canShare'> | Partial<Navigator>;
    document: Document;
    font: string;
}

/**
 * Turns a card into a PNG and hands it to the phone's share sheet (Instagram, Facebook and the
 * rest offer "Add to story" there). Where files can't be shared, the image is downloaded.
 */
export class StorySharer {
    private readonly deps: SharerDeps;

    constructor(deps: Partial<SharerDeps> = {}) {
        this.deps = {
            navigator: deps.navigator ?? navigator,
            document: deps.document ?? document,
            font: deps.font ?? 'system-ui, sans-serif',
        };
    }

    async share(card: ShareCard): Promise<ShareOutcome> {
        let file: File;

        try {
            file = new File([await this.render(card)], card.filename, { type: 'image/png' });
        } catch {
            return 'failed';
        }

        const nav = this.deps.navigator;

        if (nav.share && nav.canShare?.({ files: [file] })) {
            try {
                await nav.share({ files: [file], title: card.title });

                return 'shared';
            } catch (error) {
                if ((error as DOMException)?.name === 'AbortError') {
                    return 'cancelled';
                }
            }
        }

        return this.download(file);
    }

    private render(card: ShareCard): Promise<Blob> {
        const canvas = this.deps.document.createElement('canvas');
        canvas.width = CARD_WIDTH;
        canvas.height = CARD_HEIGHT;
        const ctx = canvas.getContext('2d');

        if (!ctx) {
            return Promise.reject(new Error('No canvas'));
        }

        drawShareCard(ctx, card, this.deps.font);

        return new Promise((resolve, reject) => {
            canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('No image'))), 'image/png');
        });
    }

    private download(file: File): ShareOutcome {
        const url = URL.createObjectURL(file);
        const link = this.deps.document.createElement('a');
        link.href = url;
        link.download = file.name;
        this.deps.document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);

        return 'saved';
    }
}
