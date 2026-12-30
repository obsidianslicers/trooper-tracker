export interface Point {
    x: number;
    y: number;
}

type Stroke = { length: number; at: (share: number) => Point };

const THICKNESS = 0.15;

/** Width of the "50" when it is 1 high. */
export const FIFTY_WIDTH = 1.38;

function line(x1: number, y1: number, x2: number, y2: number): Stroke {
    return {
        length: Math.hypot(x2 - x1, y2 - y1),
        at: (share) => ({ x: x1 + (x2 - x1) * share, y: y1 + (y2 - y1) * share }),
    };
}

function arc(cx: number, cy: number, rx: number, ry: number, from: number, to: number): Stroke {
    return {
        length: ((rx + ry) / 2) * Math.abs(to - from),
        at: (share) => {
            const angle = from + (to - from) * share;

            return { x: cx + Math.cos(angle) * rx, y: cy + Math.sin(angle) * ry };
        },
    };
}

// Drawn as strokes rather than read from a font, so it looks the same before any font has loaded.
const STROKES: Stroke[] = [
    line(0.58, 0, 0.09, 0),
    line(0.09, 0, 0.05, 0.45),
    arc(0.27, 0.68, 0.33, 0.32, -2.32, 2.55),
    arc(1.09, 0.5, 0.29, 0.5, 0, Math.PI * 2),
];

/** `count` points spread evenly over a "50" that is 1 high, centred on 0,0. */
export function fiftyPoints(count: number, random: () => number = Math.random): Point[] {
    const total = STROKES.reduce((sum, stroke) => sum + stroke.length, 0);

    return Array.from({ length: count }, (_, i) => {
        let along = ((i + random()) / count) * total;
        const stroke = STROKES.find((candidate) => {
            if (along <= candidate.length) {
                return true;
            }

            along -= candidate.length;

            return false;
        }) ?? STROKES[STROKES.length - 1];
        const point = stroke.at(Math.min(1, along / stroke.length));
        const angle = random() * Math.PI * 2;
        const away = Math.sqrt(random()) * (THICKNESS / 2);

        return {
            x: point.x + Math.cos(angle) * away - FIFTY_WIDTH / 2,
            y: point.y + Math.sin(angle) * away - 0.5,
        };
    });
}
