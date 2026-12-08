import { Score, STEP } from './Score';
import { envelope, hyperspace } from './SynthVoices';

/** How far ahead the score is scheduled, and how often the scheduler wakes. */
const LOOKAHEAD = 0.3;
const TICK_MS = 80;
/** How long the opening jump to lightspeed lasts before the beat drops. */
const INTRO_JUMP = 1.6;

/**
 * The story's sound, made in the browser with the Web Audio API so no audio files ship: an
 * original, driving sci-fi score (see Score), a roar of hyperspace for every slide change and
 * sleigh-bell chimes for the holiday greeting. When the garrison sets its own music, that plays
 * instead of the score. Nothing plays until the trooper turns sound on, as browsers only allow
 * sound after a tap anyway.
 */
export class Soundtrack {
    private context: AudioContext | null = null;
    private master: GainNode | null = null;
    private echo: DelayNode | null = null;
    private score: Score | null = null;
    private timer: ReturnType<typeof setInterval> | undefined;
    private music: HTMLAudioElement | null = null;

    constructor(
        private readonly music_url: string | null,
        private readonly create: () => AudioContext | null = makeContext,
        private readonly createAudio: (url: string) => HTMLAudioElement = (url) => new Audio(url),
    ) {}

    get is_playing(): boolean {
        return this.context !== null;
    }

    /** Turns sound on, opening with a jump to lightspeed and the fanfare at the story's start. */
    start(at_start: boolean): void {
        this.context = this.create();

        if (!this.context) {
            return;
        }

        this.master = mixBus(this.context);

        if (this.music_url) {
            this.music = this.createAudio(this.music_url);
            this.music.loop = true;
            this.music.volume = 0.6;
            void this.music.play().catch(() => {});

            return;
        }

        this.startScore(at_start);
    }

    stop(): void {
        clearInterval(this.timer);
        this.timer = undefined;
        this.music?.pause();
        this.music = null;
        this.score = null;
        void this.context?.close().catch(() => {});
        this.context = null;
        this.master = null;
        this.echo = null;
    }

    /** The roar of a jump to lightspeed as the stars stretch. */
    whoosh(): void {
        const { context, master } = this;

        if (context && master) {
            hyperspace(context, master, context.currentTime, 0.8);
        }
    }

    /** Sleigh-bell chimes for the holiday greeting. */
    chimes(): void {
        const { context, master } = this;

        if (!context || !master || this.music) {
            return;
        }

        [1046.5, 1318.5, 1568.0, 2093.0, 1568.0, 2093.0].forEach((frequency, index) => {
            const start = context.currentTime + 0.4 + index * 0.18;
            const bell = context.createOscillator();
            bell.type = 'sine';
            bell.frequency.value = frequency;
            const gain = envelope(context, start, 0.18, 0.005, 1.2);
            bell.connect(gain).connect(master);
            bell.start(start);
            bell.stop(start + 1.3);
        });
    }

    private startScore(at_start: boolean): void {
        const context = this.context!;
        const master = this.master!;
        let begins = context.currentTime + 0.05;

        if (at_start) {
            hyperspace(context, master, begins, INTRO_JUMP);
            begins += INTRO_JUMP * 0.68;
        }

        this.echo = echoInto(context, master);
        this.score = new Score(context, master, this.echo, begins, at_start);
        const tick = (): void => this.score?.scheduleUntil(context.currentTime + LOOKAHEAD);
        tick();
        this.timer = setInterval(tick, TICK_MS);
    }
}

function makeContext(): AudioContext | null {
    const Context = window.AudioContext
        ?? (window as unknown as { webkitAudioContext?: typeof AudioContext }).webkitAudioContext;

    return Context ? new Context() : null;
}

/** Everything goes through a compressor, so the loud moments punch without clipping. */
function mixBus(context: BaseAudioContext): GainNode {
    const master = context.createGain();
    master.gain.value = 0.55;
    const glue = context.createDynamicsCompressor();
    glue.threshold.value = -14;
    glue.ratio.value = 4;
    master.connect(glue).connect(context.destination);

    return master;
}

/** A dotted-eighth echo for the arpeggios, so they ripple across the stars. */
function echoInto(context: BaseAudioContext, out: AudioNode): DelayNode {
    const input = context.createDelay(1);
    input.delayTime.value = 0;
    const delay = context.createDelay(1);
    delay.delayTime.value = STEP * 3;
    const feedback = context.createGain();
    feedback.gain.value = 0.35;
    input.connect(out);
    input.connect(delay).connect(feedback).connect(delay);
    feedback.connect(out);

    return input;
}
