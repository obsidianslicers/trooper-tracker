/** What a ribbon shows in its middle: stripes at first, then silver stars, then gold ones. */
export type RibbonPattern = { mark: "stripes" | "silver" | "gold" | "501"; count: number };

const STRIPES = [1, 10, 25, 50, 75];
const SILVER_STARS = [100, 150, 200, 250];
const GOLD_STARS = [300, 400, 500];

/** Support ribbons: one to three stripes, then a gold star at the last milestone. */
const SUPPORT_STEPS: Record<string, number[]> = {
    supporter: [12, 24, 36, 60],
    donor: [100, 250, 500, 1000],
};

/**
 * The pattern for a ribbon milestone: troops for a club's ribbon, the same for every club, or
 * months and dollars for the supporter and donor ribbons. The first troop has no stripes.
 */
export function ribbonPattern(ribbon: string, count: number): RibbonPattern {
    const steps = SUPPORT_STEPS[ribbon];

    if (steps) {
        const step = steps.indexOf(count);

        return step === steps.length - 1 ? { mark: "gold", count: 1 } : { mark: "stripes", count: Math.max(step + 1, 0) };
    }

    if (count === 501) {
        return { mark: "501", count: 0 };
    }

    if (GOLD_STARS.includes(count)) {
        return { mark: "gold", count: GOLD_STARS.indexOf(count) + 1 };
    }

    if (SILVER_STARS.includes(count)) {
        return { mark: "silver", count: SILVER_STARS.indexOf(count) + 1 };
    }

    return { mark: "stripes", count: Math.max(STRIPES.indexOf(count), 0) };
}

/** Centres of `count` marks, `gap` apart, centred on the ribbon. */
export function spread(count: number, gap: number, centre = 33): number[] {
    return Array.from({ length: count }, (_, index) => centre + (index - (count - 1) / 2) * gap);
}

/** A five-pointed star as SVG polygon points. */
export function starPoints(x: number, y: number, radius: number): string {
    return Array.from({ length: 10 }, (_, index) => {
        const reach = index % 2 === 0 ? radius : radius * 0.42;
        const angle = -Math.PI / 2 + (index * Math.PI) / 5;

        return `${(x + reach * Math.cos(angle)).toFixed(1)},${(y + reach * Math.sin(angle)).toFixed(1)}`;
    }).join(" ");
}
