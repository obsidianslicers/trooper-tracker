/**
 * The holiday slide's snow, shared by the page and the video so both get the same snowfall.
 * Seeded, so a trooper sees the same flakes on every visit and the tests can pin them.
 */
export interface Flake {
    /** Where it falls, 0 (left edge) to 1 (right edge). */
    x: number;
    /** Diameter, in rem. */
    size: number;
    /** Seconds from the top of the slide to the bottom. */
    fall: number;
    /** How far through its first fall it already is when the slide opens, 0 to 1. */
    start: number;
    /** How far the wind carries it sideways over one fall, in rem. */
    drift: number;
    /** How far it sways either side, in rem, and the seconds one sway takes. */
    sway: number;
    sway_time: number;
    opacity: number;
    /** Out-of-focus blur, in px: only the near flakes have it. */
    blur: number;
}

export interface Snowfall {
    /** Far and middle flakes, behind the text. */
    back: Flake[];
    /** A few big, soft flakes close to the camera, in front of the text. */
    front: Flake[];
}

const BACK = 64;
const FRONT = 5;

export function snowfallFor(seed: number): Snowfall {
    const random = mulberry32(seed);
    const between = (low: number, high: number): number => low + random() * (high - low);

    const back = Array.from({ length: BACK }, (): Flake => {
        // 0 is far away: small, dim and slow. 1 is near: bigger, brighter and faster.
        // Squared, so most flakes sit in the distance and fewer come close.
        const depth = random() ** 2;

        return {
            x: random(),
            size: 0.24 + depth * 0.4 + between(-0.04, 0.04),
            fall: 15 - depth * 8 + between(-1.5, 1.5),
            start: random(),
            drift: between(0.5, 2.5) * (0.5 + depth),
            sway: between(0.2, 0.9) * (0.4 + depth),
            sway_time: between(2.2, 4.5),
            opacity: 0.5 + depth * 0.45 + between(-0.05, 0.05),
            blur: 0,
        };
    });

    const front = Array.from({ length: FRONT }, (): Flake => ({
        x: random(),
        size: between(0.7, 1.15),
        fall: between(5.5, 7.5),
        start: random(),
        drift: between(1.5, 3.5),
        sway: between(0.6, 1.2),
        sway_time: between(3, 5),
        opacity: between(0.35, 0.5),
        blur: between(1.5, 2.5),
    }));

    return { back, front };
}

/** A small seeded random number generator: 0 to 1, the same sequence for the same seed. */
function mulberry32(seed: number): () => number {
    let state = seed >>> 0;

    return () => {
        state = (state + 0x6d2b79f5) >>> 0;
        let value = state;
        value = Math.imul(value ^ (value >>> 15), value | 1);
        value ^= value + Math.imul(value ^ (value >>> 7), value | 61);

        return ((value ^ (value >>> 14)) >>> 0) / 4294967296;
    };
}
