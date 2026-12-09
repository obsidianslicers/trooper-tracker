import { CARD_HEIGHT, CARD_WIDTH, TIMELINE } from './ShareCard';
import type { AppShareChannel } from './StorySharer';
import { droid, hyperspace, ignite, saber } from './SynthVoices';
import { cardStart, drawReelFrame, loadReelPhotos, reelLength, sceneStarts, type Reel } from './VideoReel';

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
    createAudio: () => AudioContext | null;
    loadPhoto?: (url: string) => Promise<CanvasImageSource>;
}

// MP4 first: iPhones save it to Photos and every app takes it. Chrome on Android records WebM.
const TYPES = [
    'video/mp4;codecs=avc1,mp4a.40.2',
    'video/mp4;codecs=avc1',
    'video/mp4',
    'video/webm;codecs=vp9',
    'video/webm',
];
const FPS = 30;

/**
 * Records the story's highlights and then the share card (a Reel) as a video with sound
 * effects, in real time, from a canvas on the page.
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
            createAudio: deps.createAudio ?? makeAudio,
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
        const audio = this.addSound(stream, reel);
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
        void audio?.close().catch(() => {});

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

    /** The story's own effects, timed to the picture: a jump into each scene, then the sabers. */
    private addSound(stream: MediaStream, reel: Reel): AudioContext | null {
        const context = this.deps.createAudio();

        if (!context) {
            return null;
        }

        try {
            const out = context.createMediaStreamDestination();
            const gain = context.createGain();
            gain.gain.value = 0.45;
            gain.connect(out);
            const at = context.currentTime + 0.05;
            const card = at + cardStart(reel);
            hyperspace(context, gain, at, 1.2);
            sceneStarts(reel)
                .slice(1, -1)
                .filter((start) => at + start !== card)
                .forEach((start) => saber(context, gain, at + start));
            hyperspace(context, gain, card, 1.2);
            ignite(context, gain, card + TIMELINE.ignite);
            saber(context, gain, card + TIMELINE.clash);
            droid(context, gain, card + TIMELINE.tagline);
            out.stream.getAudioTracks().forEach((track) => stream.addTrack(track));

            return context;
        } catch {
            void context.close().catch(() => {});

            return null;
        }
    }
}

function makeAudio(): AudioContext | null {
    const Context =
        window.AudioContext ?? (window as unknown as { webkitAudioContext?: typeof AudioContext }).webkitAudioContext;

    return Context ? new Context() : null;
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
