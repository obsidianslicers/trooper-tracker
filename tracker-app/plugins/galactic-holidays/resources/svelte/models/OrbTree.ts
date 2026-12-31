import type { Point } from './fifty';

interface Branch {
    from: Point;
    to: Point;
    thick: number;
}

const DEPTH = 7;

/** The Tree of Life: a great trunk and branches, with places for orbs of light among them. */
export class OrbTree {
    /** Where the orbs hang, on a tree 1 tall with its roots at 0,0. */
    readonly orbs: Point[] = [];

    private readonly branches: Branch[] = [];

    constructor(private readonly random: () => number = Math.random) {
        // the roots cover the trunk's foot
        this.grow({ x: 0, y: -0.06 }, -Math.PI / 2, 0.25, 0.095, 0);
    }

    draw(context: CanvasRenderingContext2D, x: number, floor: number, height: number, color: string): void {
        context.strokeStyle = color;
        context.fillStyle = color;
        context.lineCap = 'round';

        for (const { from, to, thick } of this.branches) {
            context.lineWidth = Math.max(0.6, thick * height);
            context.beginPath();
            context.moveTo(x + from.x * height, floor + from.y * height);
            context.lineTo(x + to.x * height, floor + to.y * height);
            context.stroke();
        }

        // roots spreading into the snow
        context.beginPath();
        context.moveTo(x - height * 0.17, floor + 2);
        context.quadraticCurveTo(x - height * 0.06, floor - height * 0.02, x - height * 0.045, floor - height * 0.18);
        context.lineTo(x + height * 0.045, floor - height * 0.18);
        context.quadraticCurveTo(x + height * 0.06, floor - height * 0.02, x + height * 0.17, floor + 2);
        context.fill();
    }

    private grow(from: Point, angle: number, length: number, thick: number, depth: number): void {
        const to = { x: from.x + Math.cos(angle) * length, y: from.y + Math.sin(angle) * length };

        this.branches.push({ from, to, thick });

        if (depth >= 3 && this.random() < 0.5) {
            this.orbs.push({ x: to.x, y: to.y + 0.012 });
        }

        if (depth === DEPTH) {
            return;
        }

        const forks = depth === 0 ? 4 : 2;

        for (let fork = 0; fork < forks; fork++) {
            const spread = forks === 4 ? (fork - 1.5) * 0.52 : (fork - 0.5) * 0.95;

            this.grow(to, angle + spread + (this.random() - 0.5) * 0.4, length * (0.66 + this.random() * 0.14), thick * 0.62, depth + 1);
        }
    }
}
