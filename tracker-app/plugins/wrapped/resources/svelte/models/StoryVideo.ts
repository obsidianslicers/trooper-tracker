import { CARD_HEIGHT, CARD_WIDTH } from './ShareCard';
import type { AppShareChannel } from './StorySharer';
import { drawReelFrame, loadReelPhotos, reelLength, type Reel } from './VideoReel';

export interface StoryVideo {
    blob: Blob;
    filename: string;
    type: string;
}

/** What making a video needs from the browser, so tests can stand in for it. */
export interface VideoDeps {
    document: Document;
    font: string;
    /** Seconds since the recording started. */
    now: () => number;
    nextFrame: (callback: () => void) => void;
    createRecorder: (stream: MediaStream, type: string) => MediaRecorder;
    isTypeSupported: (type: string) => boolean;
    loadPhoto?: (url: string) => Promise<CanvasImageSource>;
}

// MP4 first: iPhones save it to Photos and every app takes it. Chrome on Android records WebM.
const TYPES = [
    'video/mp4;codecs=avc1',
    'video/mp4',
    'video/webm;codecs=vp9',
    'video/webm',
];
const FPS = 30;

/**
 * Records the story's highlights and then the share card (a Reel) as a silent video, in real
 * time, from a canvas on the page. The story's sound effects play only in the story itself.
 */
export class StoryVideoMaker {
    private readonly deps: VideoDeps;

    constructor(deps: Partial<VideoDeps> = {}) {
        this.deps = {
            document: deps.document ?? document,
            font: deps.font ?? 'system-ui, sans-serif',
            now: deps.now ?? (() => performance.now() / 1000),
            nextFrame: deps.nextFrame ?? ((callback) => requestAnimationFrame(() => callback())),
            createRecorder:
                deps.createRecorder ??
                ((stream, type) => new MediaRecorder(stream, { mimeType: type, videoBitsPerSecond: 6_000_000 })),
            isTypeSupported:
                deps.isTypeSupported ??
                ((type) => typeof MediaRecorder !== 'undefined' && MediaRecorder.isTypeSupported(type)),
            loadPhoto: deps.loadPhoto,
        };
    }

    /** The video type this browser can record, or null where it can't record one. */
    get type(): string | null {
        const canvas = this.deps.document.createElement('canvas') as HTMLCanvasElement & {
            captureStream?: unknown;
        };

        if (typeof canvas.captureStream !== 'function') {
            return null;
        }

        return TYPES.find((type) => this.deps.isTypeSupported(type)) ?? null;
    }

    async make(reel: Reel, onprogress: (share: number) => void = () => {}): Promise<StoryVideo | null> {
        const type = this.type;
        const canvas = this.deps.document.createElement('canvas');
        canvas.width = CARD_WIDTH;
        canvas.height = CARD_HEIGHT;
        const ctx = canvas.getContext('2d');

        if (!type || !ctx) {
            return null;
        }

        await loadReelPhotos(reel, this.deps.loadPhoto);
        drawReelFrame(ctx, reel, this.deps.font, 0);
        const stream = canvas.captureStream(FPS);
        const recorder = this.deps.createRecorder(stream, type);
        const chunks: Blob[] = [];
        recorder.ondataavailable = (event) => {
            if (event.data.size > 0) {
                chunks.push(event.data);
            }
        };
        const stopped = new Promise<void>((resolve) => (recorder.onstop = () => resolve()));

        recorder.start(250);
        await this.play(ctx, reel, onprogress);
        recorder.stop();
        await stopped;
        stream.getTracks().forEach((track) => track.stop());

        const base = type.split(';')[0];
        const extension = base === 'video/mp4' ? 'mp4' : 'webm';

        return {
            blob: new Blob(chunks, { type: base }),
            filename: reel.card.filename.replace(/\.png$/, `.${extension}`),
            type: base,
        };
    }

    /** Draws a frame each screen refresh until the video's length has played. */
    private play(ctx: CanvasRenderingContext2D, reel: Reel, onprogress: (share: number) => void): Promise<void> {
        const started = this.deps.now();
        const length = reelLength(reel);

        return new Promise((resolve) => {
            const frame = (): void => {
                const t = this.deps.now() - started;
                drawReelFrame(ctx, reel, this.deps.font, t);
                onprogress(Math.min(1, t / length));

                if (t >= length) {
                    resolve();
                } else {
                    this.deps.nextFrame(frame);
                }
            };

            frame();
        });
    }
}

/**
 * The Troop Tracker app's share channel, in app versions that take videos: they name it
 * TroopTrackerShareVideo as well. Older versions share images only.
 */
export function appVideoChannel(): AppShareChannel | null {
    const channel = (window as unknown as { TroopTrackerShareVideo?: Partial<AppShareChannel> }).TroopTrackerShareVideo;

    return typeof channel?.postMessage === 'function' ? (channel as AppShareChannel) : null;
}

/** Hands the video to the app, which opens the phone's share sheet with it. */
export async function sendVideoToApp(video: StoryVideo, channel: AppShareChannel, title: string): Promise<void> {
    const data = await new Promise<string>((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(String(reader.result));
        reader.onerror = () => reject(reader.error);
        reader.readAsDataURL(video.blob);
    });

    channel.postMessage(JSON.stringify({ video: data, filename: video.filename, title }));
}
