/** 0 before `from`, 1 after `to`, and a smooth climb between them. */
export function ease(from: number, to: number, at: number): number {
    const x = Math.min(1, Math.max(0, (at - from) / (to - from)));

    return x * x * (3 - 2 * x);
}

export function between(from: number, to: number, share: number): number {
    return from + (to - from) * share;
}
