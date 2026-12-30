/** What a ribbon shows in its middle: stripes at first, then silver stars, then gold ones. */
export type RibbonPattern = { mark: "stripes" | "silver" | "gold" | "501"; count: number };

const STRIPES = [1, 10, 25, 50, 75];
const SILVER_STARS = [100, 150, 200, 250];
const GOLD_STARS = [300, 400, 500];

/** The pattern for a troop milestone, the same for every club. The first troop has no stripes. */
export function ribbonPattern(troops: number): RibbonPattern {
    if (troops === 501) {
        return { mark: "501", count: 0 };
    }

    if (GOLD_STARS.includes(troops)) {
        return { mark: "gold", count: GOLD_STARS.indexOf(troops) + 1 };
    }

    if (SILVER_STARS.includes(troops)) {
        return { mark: "silver", count: SILVER_STARS.indexOf(troops) + 1 };
    }

    return { mark: "stripes", count: Math.max(STRIPES.indexOf(troops), 0) };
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
