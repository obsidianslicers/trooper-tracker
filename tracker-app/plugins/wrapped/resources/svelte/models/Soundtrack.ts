/**
 * The story's sound, made in the browser with the Web Audio API so no audio files ship: an
 * original brass fanfare for the opening, a low hum of starship engines, a whoosh for every
 * hyperspace jump and sleigh-bell chimes for the holiday greeting. When the garrison sets its own
 * music, that plays instead of the fanfare and hum. Nothing plays until the trooper turns sound
 * on, as browsers only allow sound after a tap anyway.
 */
export class Soundtrack {
    private context: AudioContext | null = null;
    private master: GainNode | null = null;
    private hum: OscillatorNode[] = [];
    private music: HTMLAudioElement | null = null;

    constructor(
        private readonly music_url: string | null,
        private readonly create: () => AudioContext | null = makeContext,
        private readonly createAudio: (url: string) => HTMLAudioElement = (url) => new Audio(url),
    ) {}

    get is_playing(): boolean {
        return this.context !== null;
    }

    /** Turns sound on, opening with the fanfare when the story is at its start. */
    start(at_start: boolean): void {
        this.context = this.create();

        if (!this.context) {
            return;
        }

        this.master = this.context.createGain();
        this.master.gain.value = 1;
        this.master.connect(this.context.destination);

        if (this.music_url) {
            this.music = this.createAudio(this.music_url);
            this.music.loop = true;
            this.music.volume = 0.6;
            void this.music.play().catch(() => {});

            return;
        }

        this.startHum();

        if (at_start) {
            this.fanfare();
        }
    }

    stop(): void {
        this.music?.pause();
        this.music = null;
        this.hum = [];
        void this.context?.close().catch(() => {});
        this.context = null;
        this.master = null;
    }

    /** A rush of air as the stars stretch into hyperspace. */
    whoosh(): void {
        const { context, master } = this;

        if (!context || !master) {
            return;
        }

        const now = context.currentTime;
        const noise = context.createBufferSource();
        noise.buffer = noiseBuffer(context, 0.9);
        const band = context.createBiquadFilter();
        band.type = 'bandpass';
        band.Q.value = 1.2;
        band.frequency.setValueAtTime(250, now);
        band.frequency.exponentialRampToValueAtTime(3200, now + 0.55);
        const gain = envelope(context, now, 0.35, 0.08, 0.8);

        noise.connect(band).connect(gain).connect(master);
        noise.start(now);
        noise.stop(now + 0.9);
    }

    /** An original, heroic brass call: rising thirds and fifths, ending on a held chord. */
    fanfare(): void {
        const notes: Array<[number[], number, number]> = [
            // [frequencies], start, length in seconds
            [[261.63], 0.0, 0.35],
            [[329.63], 0.38, 0.35],
            [[392.0], 0.76, 0.7],
            [[440.0], 1.5, 0.3],
            [[392.0], 1.82, 0.3],
            [[329.63], 2.14, 0.6],
            [[349.23, 440.0], 2.85, 0.4],
            [[392.0, 493.88], 3.3, 0.4],
            [[261.63, 329.63, 392.0, 523.25], 3.8, 2.6],
        ];

        for (const [frequencies, start, length] of notes) {
            for (const frequency of frequencies) {
                this.brass(frequency, start, length);
            }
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

    private brass(frequency: number, start: number, length: number): void {
        const { context, master } = this;

        if (!context || !master) {
            return;
        }

        const at = context.currentTime + start;
        const filter = context.createBiquadFilter();
        filter.type = 'lowpass';
        filter.frequency.setValueAtTime(400, at);
        filter.frequency.linearRampToValueAtTime(2400, at + 0.08);
        filter.frequency.linearRampToValueAtTime(1400, at + length);
        const gain = envelope(context, at, 0.12, 0.04, length + 0.25);
        filter.connect(gain).connect(master);

        for (const detune of [-7, 7]) {
            const voice = context.createOscillator();
            voice.type = 'sawtooth';
            voice.frequency.value = frequency;
            voice.detune.value = detune;
            voice.connect(filter);
            voice.start(at);
            voice.stop(at + length + 0.3);
        }
    }

    private startHum(): void {
        const { context, master } = this;

        if (!context || !master) {
            return;
        }

        const gain = context.createGain();
        gain.gain.value = 0.05;
        gain.connect(master);
        this.hum = [65.41, 98.0].map((frequency) => {
            const tone = context.createOscillator();
            tone.type = 'sine';
            tone.frequency.value = frequency;
            tone.connect(gain);
            tone.start();

            return tone;
        });
    }
}

function makeContext(): AudioContext | null {
    const Context = window.AudioContext ?? (window as unknown as { webkitAudioContext?: typeof AudioContext }).webkitAudioContext;

    return Context ? new Context() : null;
}

/** A gain that rises to `peak` over `attack` seconds and dies away by `length`. */
function envelope(context: AudioContext, at: number, peak: number, attack: number, length: number): GainNode {
    const gain = context.createGain();
    gain.gain.setValueAtTime(0.0001, at);
    gain.gain.exponentialRampToValueAtTime(peak, at + attack);
    gain.gain.exponentialRampToValueAtTime(0.0001, at + length);

    return gain;
}

function noiseBuffer(context: AudioContext, seconds: number): AudioBuffer {
    const buffer = context.createBuffer(1, Math.floor(context.sampleRate * seconds), context.sampleRate);
    const data = buffer.getChannelData(0);

    for (let i = 0; i < data.length; i++) {
        data[i] = Math.random() * 2 - 1;
    }

    return buffer;
}
