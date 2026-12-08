import { bass, brass, crash, laser, riser, snare, spiccato, strings, timpani } from './SynthVoices';

export const BPM = 150;
/** One sixteenth note, in seconds. */
export const STEP = 60 / BPM / 4;

const DM = [146.83, 174.61, 220.0];
const BB = [116.54, 146.83, 174.61];
const C = [130.81, 164.81, 196.0];
const A = [110.0, 138.59, 164.81];
const GM = [98.0, 116.54, 146.83];

/** An original D minor progression, a bar each, ending on A major to pull back to the top. */
const CHORDS: number[][] = [DM, BB, C, A, DM, GM, BB, A];

/** The original brass theme: [bar, step, frequency, length in steps]. */
const THEME: Array<[number, number, number, number]> = [
    [0, 0, 587.33, 4], [0, 4, 880.0, 8], [0, 12, 698.46, 4],
    [1, 0, 783.99, 2], [1, 2, 698.46, 2], [1, 4, 587.33, 4], [1, 8, 466.16, 8],
    [2, 0, 523.25, 4], [2, 4, 659.25, 4], [2, 8, 783.99, 8],
    [3, 0, 880.0, 12], [3, 12, 554.37, 4],
    [4, 0, 587.33, 4], [4, 4, 880.0, 4], [4, 8, 1174.66, 8],
    [5, 0, 1046.5, 4], [5, 4, 932.33, 4], [5, 8, 783.99, 8],
    [6, 0, 698.46, 4], [6, 4, 783.99, 4], [6, 8, 932.33, 8],
    [7, 0, 880.0, 16],
];

/** War drums in a driving 3-3-2 pattern. */
const DRUMS = [1, 0, 0, 1, 0, 0, 1, 0, 1, 0, 0, 1, 0, 0, 1, 0];
/** Which chord tone the racing strings play on each sixteenth: 0 root, 2 fifth, 3 octave. */
const OSTINATO = [0, 0, 2, 0, 3, 0, 2, 0, 0, 0, 2, 0, 3, 2, 1, 2];

/** Bars of build-up before everything comes in. */
const INTRO_BARS = 1;

/**
 * An original space-opera action cue played step by step: a snare roll and a riser, then racing
 * strings, war drums and a heroic brass theme with cymbal crashes, blaster fire and a rise into
 * every new pass, each a step higher than the last. It loops for as long as the story plays.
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
            this.intro(beat, at);

            return;
        }

        const pass = Math.floor((bar - INTRO_BARS) / 8);
        const chord = (bar - INTRO_BARS) % 8;
        // Each pass a whole step higher, back down after three.
        const key = 2 ** (((pass % 3) * 2) / 12);
        const tones = CHORDS[chord].map((f) => f * key);

        this.drums(chord, beat, at, key);
        spiccato(this.context, this.out, tones[OSTINATO[beat] % 3] * (OSTINATO[beat] === 3 ? 2 : 1), at);

        if (beat % 2 === 0) {
            bass(this.context, this.out, tones[0] / 2, at, STEP * 1.6);
        }

        if (beat === 0) {
            strings(this.context, this.out, tones.map((f) => f * 2), at, STEP * 16, 0.035);
        }

        for (const [b, s, frequency, length] of THEME) {
            if (b === chord && s === beat) {
                brass(this.context, this.out, [frequency * key, (frequency * key) / 2], at, STEP * length, 0.11);
            }
        }

        if (chord === 3 && beat >= 12) {
            laser(this.context, this.out, at, [1, 0.8, 1.25, 0.9][beat - 12]);
        }

        if (chord === 7 && beat === 0) {
            riser(this.context, this.out, at, STEP * 16);
        }
    }

    /** A snare roll growing louder under a riser, with timpani on the beats. */
    private intro(beat: number, at: number): void {
        if (beat === 0) {
            riser(this.context, this.out, at, STEP * 16);
        }

        snare(this.context, this.out, at, 0.05 + (beat / 16) * 0.3);

        if (beat % 4 === 0) {
            timpani(this.context, this.out, 73.42, at, 0.5);
        }
    }

    private drums(chord: number, beat: number, at: number, key: number): void {
        if (beat === 0 && chord % 4 === 0) {
            crash(this.context, this.out, at);
        }

        if (DRUMS[beat]) {
            timpani(this.context, this.out, 55 * key, at, 0.75);
        }

        if (beat === 4 || beat === 12) {
            snare(this.context, this.out, at, 0.32);
        }

        if (chord === 7 && beat >= 8) {
            snare(this.context, this.out, at, 0.12 + ((beat - 8) / 8) * 0.25);
        }
    }
}
