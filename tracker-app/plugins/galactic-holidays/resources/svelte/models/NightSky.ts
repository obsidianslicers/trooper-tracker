import { between } from './easing';
import { Firework, FIREWORK_SECONDS } from './Firework';

interface Star {
    x: number;
    y: number;
    size: number;
    color: string;
    phase: number;
}

interface Ember {
    x: number;
    y: number;
    size: number;
    speed: number;
    sway: number;
    phase: number;
}

const STARS = 340;
const EMBERS = 42;
const STAR_DRIFT = 0.0012;
const STAR_COLORS = ['#ffffff', '#ffffff', '#cfe0ff', '#ffe7c2'];
const FIREWORK_COLORS = ['#ffd76a', '#ffb347', '#fff1c9', '#9fc4ff'];
const FIREWORK_SPARKS = 46;
const FIREWORK_STRENGTH = 0.7;
const FIRST_FIREWORK = 3;

/** The background: stars, embers of the Death Star drifting up, now and then a quiet firework. */
export class NightSky {
    private readonly stars: Star[];

    private readonly embers: Ember[];

    private clock = 0;

    private firework: Firework | null = null;

    private burst_at = FIRST_FIREWORK;

    constructor(private readonly random: () => number = Math.random) {
        this.stars = Array.from({ length: STARS }, () => ({
            x: random(),
            y: random(),
            size: 0.8 + random() ** 3 * 1.6,
            color: STAR_COLORS[Math.floor(random() * STAR_COLORS.length)],
            phase: random() * Math.PI * 2,
        }));
        this.embers = Array.from({ length: EMBERS }, () => ({
            x: random(),
            y: random(),
            size: 0.8 + random() * 1.5,
            speed: 0.012 + random() * 0.022,
            sway: 0.006 + random() * 0.014,
            phase: random() * Math.PI * 2,
        }));
    }

    draw(context: CanvasRenderingContext2D, width: number, height: number, seconds: number): void {
        this.clock += seconds;
        this.space(context, width, height);
        this.stars.forEach((star) => this.star(context, width, height, star));
        this.embers.forEach((ember) => this.ember(context, width, height, ember));
        this.quietFirework(context, width, height);
        context.globalAlpha = 1;
    }

    private space(context: CanvasRenderingContext2D, width: number, height: number): void {
        const glow = context.createLinearGradient(0, 0, 0, height);
        glow.addColorStop(0, '#02040a');
        glow.addColorStop(0.65, '#060712');
        glow.addColorStop(1, '#1a0e08');
        context.globalAlpha = 1;
        context.fillStyle = glow;
        context.fillRect(0, 0, width, height);
    }

    private star(context: CanvasRenderingContext2D, width: number, height: number, star: Star): void {
        const x = (star.x + this.clock * STAR_DRIFT * star.size) % 1;

        context.globalAlpha = 0.6 + 0.25 * Math.sin(this.clock * 0.7 + star.phase);
        context.fillStyle = star.color;
        context.fillRect(x * width, star.y * height, star.size, star.size);
    }

    private ember(context: CanvasRenderingContext2D, width: number, height: number, ember: Ember): void {
        const up = (ember.y + this.clock * ember.speed) % 1;
        const x = (ember.x + Math.sin(this.clock * 0.35 + ember.phase) * ember.sway) * width;
        const y = (1 - up) * height;
        // brightest low down, burnt out before the top
        const heat = Math.min(1, up * 12) * (1 - up) ** 0.8;

        this.dot(context, x, y, ember.size * 3.2, '#ff7a1f', heat * 0.16);
        this.dot(context, x, y, ember.size, '#ffc06a', heat * 0.9);
    }

    private dot(context: CanvasRenderingContext2D, x: number, y: number, size: number, color: string, alpha: number): void {
        context.globalAlpha = alpha;
        context.fillStyle = color;
        context.beginPath();
        context.arc(x, y, size, 0, Math.PI * 2);
        context.fill();
    }

    private quietFirework(context: CanvasRenderingContext2D, width: number, height: number): void {
        const age = this.clock - this.burst_at;

        if (age < 0) {
            return;
        }

        if (age >= FIREWORK_SECONDS) {
            this.firework = null;
            this.burst_at = this.clock + between(6, 11, this.random());

            return;
        }

        this.firework ??= this.nextFirework(width, height);
        this.firework.draw(context, age, FIREWORK_STRENGTH);
    }

    /** Off to one side, where the page's panel doesn't cover it. */
    private nextFirework(width: number, height: number): Firework {
        const side = between(0.04, 0.2, this.random());
        const x = this.random() < 0.5 ? side : 1 - side;
        const y = between(0.12, 0.5, this.random());
        const radius = Math.min(width, height) * between(0.12, 0.2, this.random());
        const color = FIREWORK_COLORS[Math.floor(this.random() * FIREWORK_COLORS.length)];

        return new Firework({ x: x * width, y: y * height }, radius, color, FIREWORK_SPARKS, this.random);
    }
}
