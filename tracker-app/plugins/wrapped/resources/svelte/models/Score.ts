import { bass, brass, laser, snare, strings, timpani } from './SynthVoices';

export const BPM = 112;
/** One sixteenth note, in seconds. */
export const STEP = 60 / BPM / 4;

const C = [130.81, 164.81, 196.0];
const AB = [103.83, 130.81, 155.56];
const BB = [116.54, 146.83, 174.61];
const AM = [110.0, 130.81, 164.81];
const F = [87.31, 110.0, 130.81];
const G = [98.0, 123.47, 146.83];

/** An original heroic progression, a bar each: C, C, Ab, Bb, C, Am, F, G. */
const CHORDS: number[][] = [C, C, AB, BB, C, AM, F, G];
const ROOTS = [65.41, 65.41, 51.91, 58.27, 65.41, 55.0, 43.65, 49.0];

/** The original brass theme: [bar, step, frequency, length in steps]. */
const THEME: Array<[number, number, number, number]> = [
    [0, 0, 523.25, 4], [0, 4, 783.99, 8], [0, 12, 659.25, 4],
    [1, 0, 698.46, 2], [1, 2, 659.25, 2], [1, 4, 587.33, 2], [1, 6, 659.25, 10],
    [2, 0, 523.25, 4], [2, 4, 622.25, 4], [2, 8, 830.61, 8],
    [3, 0, 783.99, 4], [3, 4, 698.46, 4], [3, 8, 587.33, 8],
    [4, 0, 659.25, 6], [4, 6, 783.99, 2], [4, 8, 1046.5, 8],
    [5, 0, 987.77, 4], [5, 4, 880.0, 4], [5, 8, 659.25, 8],
    [6, 0, 698.46, 4], [6, 4, 880.0, 4], [6, 8, 1046.5, 4], [6, 12, 880.0, 4],
    [7, 0, 783.99, 12], [7, 12, 493.88, 4],
];

/** Bars of strings and timpani before the brass comes in. */
const INTRO_BARS = 2;

/**
 * An original space-opera march played step by step: trembling strings and a timpani roll to
 * open, then a heroic brass theme over a marching snare, driving low strings and timpani, with a
 * volley of blaster fire at the end of every pass. It loops for as long as the story plays.
 */
export class Score {
    private step = 0;
    private next_at: number;

    constructor(
        private readonly context: BaseAudioContext,
        private readonly out: AudioNode,
        start_at: number,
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

        if (bar < INTRO_BARS) {
            this.intro(bar, beat, at);

            return;
        }

        const pass = bar - INTRO_BARS;
        const chord = pass % 8;

        this.march(chord, beat, at);
        this.lowStrings(chord, beat, at);

        if (beat === 0) {
            strings(this.context, this.out, CHORDS[chord].map((f) => f * 2), at, STEP * 16);
        }

        for (const [b, s, frequency, length] of THEME) {
            if (b === chord && s === beat) {
                const voices = pass % 16 < 8 ? [frequency, frequency / 2] : [frequency, frequency * 2];
                brass(this.context, this.out, voices, at, STEP * length, 0.09);
            }
        }

        if (chord === 7 && beat >= 12) {
            laser(this.context, this.out, at, [1, 0.8, 1.25, 0.9][beat - 12]);
        }
    }

    /** Strings swell while the timpani rolls louder and louder. */
    private intro(bar: number, beat: number, at: number): void {
        if (bar === 0 && beat === 0) {
            strings(this.context, this.out, [65.41, 130.81, 196.0], at, STEP * 32, 0.07);
        }

        const step = bar * 16 + beat;
        timpani(this.context, this.out, 65.41, at, 0.15 + (step / 32) * 0.5);
    }

    private march(chord: number, beat: number, at: number): void {
        if (beat === 0 || beat === 8) {
            timpani(this.context, this.out, ROOTS[chord] * 2, at, 0.6);
        }

        if (chord === 7 && beat === 12) {
            timpani(this.context, this.out, 98.0, at, 0.7);
        }

        const pattern = [1, 0, 0.5, 0.5, 1, 0, 0.5, 0, 1, 0, 0.5, 0.5, 1, 0.5, 0.5, 0.5];

        if (pattern[beat] > 0) {
            snare(this.context, this.out, at, pattern[beat] * 0.28);
        }
    }

    private lowStrings(chord: number, beat: number, at: number): void {
        if (beat % 2 === 1 && beat !== 15) {
            return;
        }

        bass(this.context, this.out, ROOTS[chord], at, STEP * (beat === 15 ? 0.8 : 1.6));
    }
}
