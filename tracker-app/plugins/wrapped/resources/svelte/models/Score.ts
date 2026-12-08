import { bass, brass, hat, kick, laser, pluck, snare } from './SynthVoices';

export const BPM = 128;
/** One sixteenth note, in seconds. */
export const STEP = 60 / BPM / 4;

/** An original A minor progression: Am, F, C, G, a bar each. */
const CHORDS: number[][] = [
    [220.0, 261.63, 329.63],
    [174.61, 220.0, 261.63],
    [261.63, 329.63, 392.0],
    [196.0, 246.94, 293.66],
];
const ROOTS = [55.0, 43.65, 65.41, 49.0];
const ARP = [0, 1, 2, 3, 2, 1, 0, 2, 0, 1, 2, 3, 4, 3, 2, 1];

/** The opening call over the first four bars: [bar, step, frequency, length in steps]. */
const FANFARE: Array<[number, number, number, number]> = [
    [0, 0, 440.0, 6], [0, 6, 523.25, 2], [0, 8, 659.25, 8],
    [1, 0, 698.46, 6], [1, 6, 659.25, 2], [1, 8, 523.25, 8],
    [2, 0, 783.99, 12], [2, 12, 659.25, 4],
    [3, 0, 587.33, 4], [3, 4, 493.88, 4], [3, 8, 587.33, 4], [3, 12, 783.99, 4],
];

/**
 * A driving sci-fi score played step by step: four-on-the-floor kick, a pulsing bass, synth
 * arpeggios that open up as it goes, brass stabs on every chord, and a volley of blaster fire
 * every eighth bar. It loops for as long as the story plays.
 */
export class Score {
    private step = 0;
    private next_at: number;

    constructor(
        private readonly context: BaseAudioContext,
        private readonly out: AudioNode,
        private readonly echo: AudioNode,
        start_at: number,
        private readonly with_fanfare: boolean,
    ) {
        this.next_at = start_at;
    }

    /** Schedules every step that starts before `until`. */
    scheduleUntil(until: number): void {
        while (this.next_at < until) {
            this.play(this.step, this.next_at);
            this.step++;
            this.next_at += STEP;
        }
    }

    private play(step: number, at: number): void {
        const bar = Math.floor(step / 16);
        const beat = step % 16;
        const chord = bar % 4;
        const is_full = bar >= 4;

        this.drums(bar, beat, at, is_full);
        this.bassline(chord, beat, at);
        this.arpeggio(bar, chord, beat, at);

        if (beat === 0 && is_full) {
            brass(this.context, this.out, CHORDS[chord].map((f) => f / 2), at, STEP * 3, 0.07);
        }

        if (this.with_fanfare && bar < 4) {
            for (const [b, s, frequency, length] of FANFARE) {
                if (b === bar && s === beat) {
                    brass(this.context, this.out, [frequency, frequency / 2], at, STEP * length, 0.09);
                }
            }
        }

        if (bar % 8 === 7 && beat >= 12) {
            laser(this.context, this.out, at, [1, 0.8, 1.25, 0.9][beat - 12]);
        }
    }

    private drums(bar: number, beat: number, at: number, is_full: boolean): void {
        if (beat % 4 === 0 || (is_full && beat === 14)) {
            kick(this.context, this.out, at);
        }

        if (!is_full) {
            return;
        }

        if (beat === 4 || beat === 12 || (bar % 4 === 3 && beat >= 13)) {
            snare(this.context, this.out, at);
        }

        if (beat % 2 === 0) {
            hat(this.context, this.out, at, beat % 4 === 2);
        }
    }

    private bassline(chord: number, beat: number, at: number): void {
        if (beat % 4 === 1) {
            return;
        }

        const root = ROOTS[chord] * (beat % 4 === 3 ? 2 : 1);
        bass(this.context, this.out, root, at, STEP * 0.9);
    }

    private arpeggio(bar: number, chord: number, beat: number, at: number): void {
        const tones = CHORDS[chord];
        const index = ARP[beat];
        const frequency = tones[index % 3] * 2 * (index >= 3 ? 2 : 1);
        const brightness = Math.min(((bar % 8) + 1) / 8, 1);

        pluck(this.context, this.echo, frequency, at, brightness);
    }
}
