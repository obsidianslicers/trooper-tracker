import theme from '../../audio/galactic-fanfare.mp3?url';
import { droid, envelope, hyperspace, ignite, saber } from './SynthVoices';

/**
 * The story's sound: the Galactic Fanfare theme (or the garrison's own music, when it sets one)
 * on a loop, with effects made in the browser by the Web Audio API: a lightsaber igniting and a
 * jump to lightspeed at the start, a saber swing for every slide change, and a droid's chirps
 * with sleigh-bell chimes for the holiday greeting. Nothing loads or plays until the trooper
 * turns sound on, as browsers only allow sound after a tap anyway.
 */
export class Soundtrack {
    private context: AudioContext | null = null;
    private effects: GainNode | null = null;
    private music: HTMLAudioElement | null = null;
    private playing = false;

    constructor(
        private readonly music_url: string | null,
        private readonly create: () => AudioContext | null = makeContext,
        private readonly createAudio: (url: string) => HTMLAudioElement = (url) => new Audio(url),
    ) {}

    get is_playing(): boolean {
        return this.playing;
    }

    /** Turns sound on, igniting a saber and jumping to lightspeed at the story's start. */
    start(at_start: boolean): void {
        this.playing = true;
        this.music = this.createAudio(this.music_url || theme);
        this.music.loop = true;
        this.music.volume = 0.7;
        void this.music.play().catch(() => {});

        this.context = this.create();

        if (!this.context) {
            return;
        }

        this.effects = this.context.createGain();
        this.effects.gain.value = 0.45;
        this.effects.connect(this.context.destination);

        if (at_start) {
            const now = this.context.currentTime;
            ignite(this.context, this.effects, now + 0.05);
            hyperspace(this.context, this.effects, now + 0.6, 1.4);
        }
    }

    stop(): void {
        this.playing = false;
        this.music?.pause();
        this.music = null;
        void this.context?.close().catch(() => {});
        this.context = null;
        this.effects = null;
    }

    /** A lightsaber swing as the story jumps to the next slide. */
    whoosh(): void {
        const { context, effects } = this;

        if (context && effects) {
            saber(context, effects, context.currentTime);
        }
    }

    /** A happy droid and sleigh-bell chimes for the holiday greeting. */
    chimes(): void {
        const { context, effects } = this;

        if (!context || !effects) {
            return;
        }

        droid(context, effects, context.currentTime + 0.2);

        [1046.5, 1318.5, 1568.0, 2093.0, 1568.0, 2093.0].forEach((frequency, index) => {
            const start = context.currentTime + 1 + index * 0.18;
            const bell = context.createOscillator();
            bell.type = 'sine';
            bell.frequency.value = frequency;
            bell.connect(envelope(context, start, 0.18, 0.005, 1.2)).connect(effects);
            bell.start(start);
            bell.stop(start + 1.3);
        });
    }
}

function makeContext(): AudioContext | null {
    const Context = window.AudioContext
        ?? (window as unknown as { webkitAudioContext?: typeof AudioContext }).webkitAudioContext;

    return Context ? new Context() : null;
}
