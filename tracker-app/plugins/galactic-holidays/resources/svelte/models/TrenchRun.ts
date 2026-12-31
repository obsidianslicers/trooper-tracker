import { DeathStar } from './DeathStar';
import { between, ease } from './easing';
import { FIFTY_WIDTH, fiftyPoints, type Point } from './fifty';
import { Firework } from './Firework';

/** Seconds into the entrance at which each part starts. */
export const CUES = {
    torpedoes: 1.3,
    impact: 2.2,
    explosion: 3,
    fireworks: 4.1,
    fifty: 5,
    fade: 8,
    end: 8.8,
} as const;

interface Star extends Point {
    size: number;
}

interface Blast {
    dx: number;
    dy: number;
    speed: number;
    life: number;
    size: number;
    color: string;
}

interface Size {
    width: number;
    height: number;
    /** The shorter side, which everything is measured in. */
    unit: number;
}

const STARS = 420;
const BLAST_SPARKS = 1100;
const BLAST_COLORS = ['#ffffff', '#fff3cf', '#ffd76a', '#ffb13d', '#ff8a2a'];
const BLAST_DRAG = 1.5;
const BURST_SPARKS = 260;
const GOLD = ['#ffe9a8', '#ffd76a', '#f2b632'];

// Where the bursts go off (share of the screen), and their colour before they turn to gold.
const BURSTS: Array<[number, number, string]> = [
    [0.5, 0.3, '#ffd76a'],
    [0.24, 0.36, '#ffffff'],
    [0.77, 0.32, '#ff9d5c'],
    [0.36, 0.62, '#8fb9ff'],
    [0.66, 0.6, '#ffe9a8'],
    [0.14, 0.58, '#ffb347'],
    [0.87, 0.56, '#ffffff'],
];
const BURST_GAP = 0.17;

/**
 * The entrance: the Death Star hangs in space, two torpedoes go in, a beat of silence, then it blows,
 * and the sparks become fireworks that settle into a gold 50. The blast is the 1977 one, a shower of
 * sparks with no shockwave ring. Everything is worked out from `at`, so any moment can be drawn alone.
 */
export class TrenchRun {
    private readonly station: DeathStar;

    private readonly stars: Star[];

    private readonly blast: Blast[];

    private readonly digits: Point[];

    private halo: HTMLCanvasElement | null = null;

    private bursts: Firework[] = [];

    private bursts_for = '';

    constructor(private readonly random: () => number = Math.random) {
        this.station = new DeathStar(random);
        this.digits = fiftyPoints(BURSTS.length * BURST_SPARKS, random)
            .map((point) => ({ point, order: random() }))
            .sort((a, b) => a.order - b.order)
            .map(({ point }) => point);
        this.stars = Array.from({ length: STARS }, () => ({ x: random(), y: random(), size: 0.5 + random() ** 3 * 1.7 }));
        this.blast = Array.from({ length: BLAST_SPARKS }, () => this.blastSpark());
    }

    draw(context: CanvasRenderingContext2D, width: number, height: number, at: number, detail = 1): void {
        const size = { width, height, unit: Math.min(width, height) };

        context.globalCompositeOperation = 'source-over';
        context.globalAlpha = 1;
        context.fillStyle = '#010207';
        context.fillRect(0, 0, width, height);
        this.drawStars(context, size);

        if (at < CUES.explosion) {
            this.drawStation(context, size, at, detail);
            this.drawTorpedoes(context, size, at);
        } else {
            context.globalCompositeOperation = 'lighter';
            this.drawBlast(context, size, at - CUES.explosion);
            this.drawFireworks(context, size, at);
        }

        this.drawFlash(context, size, at);
        context.globalCompositeOperation = 'source-over';
        context.globalAlpha = 1;
    }

    private center({ width, height }: Size): Point {
        return { x: width / 2, y: height * 0.46 };
    }

    private stationRadius({ unit }: Size, at: number): number {
        return unit * between(0.235, 0.25, Math.min(1, at / CUES.explosion));
    }

    /** The exhaust port, on the equatorial trench. */
    private port(size: Size, at: number): Point {
        const center = this.center(size);

        return { x: center.x + this.stationRadius(size, at) * 0.22, y: center.y };
    }

    private drawStars(context: CanvasRenderingContext2D, { width, height }: Size): void {
        context.fillStyle = '#dfe8ff';

        for (const star of this.stars) {
            context.globalAlpha = Math.min(1, 0.3 + star.size * 0.35);
            context.fillRect(star.x * width, star.y * height, star.size, star.size);
        }

        context.globalAlpha = 1;
    }

    private drawStation(context: CanvasRenderingContext2D, size: Size, at: number, detail: number): void {
        const center = this.center(size);

        context.globalAlpha = ease(0, 0.6, at);
        this.station.draw(context, center.x, center.y, this.stationRadius(size, at), detail);
        context.globalAlpha = 1;
    }

    private drawTorpedoes(context: CanvasRenderingContext2D, size: Size, at: number): void {
        if (at >= CUES.torpedoes && at < CUES.impact) {
            context.globalCompositeOperation = 'lighter';

            for (const lane of [0, 1]) {
                this.drawTorpedo(context, size, at, lane);
            }

            context.globalCompositeOperation = 'source-over';
        }

        // the only thing that moves in the silence: a spark at the port, going out
        const port = this.port(size, at);
        const glint = ease(CUES.impact - 0.04, CUES.impact + 0.04, at) * (1 - ease(CUES.impact + 0.04, CUES.impact + 0.4, at));
        this.glow(context, port, size.unit * 0.035, '255, 190, 170', glint);
    }

    private drawTorpedo(context: CanvasRenderingContext2D, size: Size, at: number, lane: number): void {
        const flown = (at - CUES.torpedoes) / (CUES.impact - CUES.torpedoes);
        const head = this.torpedoAt(size, at, lane, flown);
        const tail = this.torpedoAt(size, at, lane, Math.max(0, flown - 0.16));
        const thick = size.unit * 0.012 * (1 - flown * 0.8);
        const streak = context.createLinearGradient(tail.x, tail.y, head.x, head.y);

        streak.addColorStop(0, 'rgba(255, 90, 120, 0)');
        streak.addColorStop(1, 'rgba(255, 170, 190, 0.95)');
        context.strokeStyle = streak;
        context.lineCap = 'round';
        context.lineWidth = thick;
        context.beginPath();
        context.moveTo(tail.x, tail.y);
        context.lineTo(head.x, head.y);
        context.stroke();
        this.glow(context, head, thick * 4, '255, 120, 150', 0.9);
        this.glow(context, head, thick * 1.3, '255, 255, 255', 1);
    }

    /** From beside the viewer, side by side, slowing with distance as they close on the port. */
    private torpedoAt(size: Size, at: number, lane: number, flown: number): Point {
        const port = this.port(size, at);
        const away = (1 - flown) ** 2.2;
        const start = { x: size.width * 0.5 + size.unit * (0.62 + lane * 0.13), y: size.height + size.unit * (0.16 - lane * 0.06) };

        return { x: port.x + (start.x - port.x) * away, y: port.y + (start.y - port.y) * away };
    }

    /** One swell of light, never a strobe (WCAG 2.3.1 allows three flashes a second). */
    private drawFlash(context: CanvasRenderingContext2D, size: Size, at: number): void {
        const light = ease(CUES.explosion - 0.12, CUES.explosion + 0.12, at) * (1 - ease(CUES.explosion + 0.12, CUES.explosion + 1.3, at));
        const reach = size.unit * between(0.3, 1.25, ease(CUES.explosion - 0.12, CUES.explosion + 0.6, at));

        this.glow(context, this.center(size), reach, '255, 236, 200', light * 0.95);
    }

    private glow(context: CanvasRenderingContext2D, { x, y }: Point, radius: number, rgb: string, alpha: number): void {
        if (alpha <= 0) {
            return;
        }

        const light = context.createRadialGradient(x, y, 0, x, y, radius);
        light.addColorStop(0, `rgba(${rgb}, ${alpha})`);
        light.addColorStop(0.2, `rgba(${rgb}, ${alpha * 0.62})`);
        light.addColorStop(0.45, `rgba(${rgb}, ${alpha * 0.24})`);
        light.addColorStop(0.7, `rgba(${rgb}, ${alpha * 0.06})`);
        light.addColorStop(1, `rgba(${rgb}, 0)`);
        context.globalAlpha = 1;
        context.fillStyle = light;
        context.fillRect(x - radius, y - radius, radius * 2, radius * 2);
    }

    /** Thrown out in every direction, so seen flat there are more toward the middle. */
    private blastSpark(): Blast {
        const angle = this.random() * Math.PI * 2;
        const across = Math.sqrt(1 - (this.random() * 2 - 1) ** 2);

        return {
            dx: Math.cos(angle) * across,
            dy: Math.sin(angle) * across,
            speed: 0.25 + this.random() ** 1.6 * 1.55,
            life: 0.9 + this.random() * 1.5,
            size: 0.8 + this.random() ** 2 * 2.4,
            color: BLAST_COLORS[Math.floor(this.random() * BLAST_COLORS.length)],
        };
    }

    private drawBlast(context: CanvasRenderingContext2D, size: Size, age: number): void {
        const center = this.center(size);
        const flown = (seconds: number): number => 0.12 + (1 - Math.exp(-BLAST_DRAG * Math.max(0, seconds))) / BLAST_DRAG;

        context.lineCap = 'round';

        for (const spark of this.blast) {
            if (age >= spark.life) {
                continue;
            }

            const head = flown(age) * spark.speed * size.unit;
            const tail = flown(age - 0.05) * spark.speed * size.unit;

            context.globalAlpha = 1 - ease(spark.life * 0.45, spark.life, age);
            context.strokeStyle = spark.color;
            context.lineWidth = spark.size;
            context.beginPath();
            context.moveTo(center.x + spark.dx * tail, center.y + spark.dy * tail);
            context.lineTo(center.x + spark.dx * head + 0.01, center.y + spark.dy * head);
            context.stroke();
        }
    }

    private drawFireworks(context: CanvasRenderingContext2D, size: Size, at: number): void {
        if (at < CUES.fireworks) {
            return;
        }

        this.lightBursts(size);
        this.bursts.forEach((burst, index) => {
            const age = at - CUES.fireworks - index * BURST_GAP;

            if (age > 0) {
                burst.draw(context, age, 0.55 * (1 - ease(CUES.fifty + 0.4, CUES.fifty + 1.4, at)));
                this.drawSettling(context, size, at, burst, index, age);
            }
        });

        const height = this.fiftyHeight(size);
        this.glow(context, this.center(size), height * 1.1, '255, 190, 70', 0.16 * ease(CUES.fifty + 0.8, CUES.fifty + 1.8, at));
    }

    /** Every spark of every burst flies out with it, then finds its place in the 50. */
    private drawSettling(context: CanvasRenderingContext2D, size: Size, at: number, burst: Firework, index: number, age: number): void {
        const center = this.center(size);
        const height = this.fiftyHeight(size);
        const dot = Math.max(1.4, height * 0.0085);
        const halo = (this.halo ??= this.paintHalo());

        burst.sparks.forEach((_, i) => {
            const place = this.digits[index * BURST_SPARKS + i];
            const late = (i % 17) / 17;
            const settled = ease(CUES.fifty + late * 0.5, CUES.fifty + 1.1 + late * 0.5, at);
            const flying = burst.sparkAt(i, age);
            const twinkle = 0.78 + 0.22 * Math.sin(at * 5 + i * 1.7);

            const alpha = ease(0, 0.12, age) * between(0.9, twinkle, settled);
            const x = between(flying.x, center.x + place.x * height, settled);
            const y = between(flying.y, center.y + place.y * height, settled);

            context.fillStyle = settled < 0.35 ? burst.color : GOLD[i % GOLD.length];
            context.globalAlpha = alpha;
            context.fillRect(x - dot / 2, y - dot / 2, dot, dot);

            if (settled > 0) {
                context.globalAlpha = alpha * settled * 0.4;
                context.drawImage(halo, x - dot * 3, y - dot * 3, dot * 6, dot * 6);
            }
        });
    }

    /** A soft gold light, drawn once and stamped on every spark of the 50. */
    private paintHalo(): HTMLCanvasElement {
        const halo = document.createElement('canvas');
        halo.width = 32;
        halo.height = 32;
        const context = halo.getContext('2d');

        if (context) {
            this.glow(context, { x: 16, y: 16 }, 16, '255, 190, 80', 0.9);
        }

        return halo;
    }

    private fiftyHeight({ width, unit }: Size): number {
        return Math.min(unit * 0.46, (width * 0.78) / FIFTY_WIDTH);
    }

    private lightBursts({ width, height, unit }: Size): void {
        const size = `${width}x${height}`;

        if (this.bursts_for === size) {
            return;
        }

        this.bursts_for = size;
        this.bursts = BURSTS.map(([x, y, color]) => new Firework(
            { x: x * width, y: y * height },
            unit * between(0.2, 0.3, this.random()),
            color,
            BURST_SPARKS,
            this.random,
        ));
    }
}
