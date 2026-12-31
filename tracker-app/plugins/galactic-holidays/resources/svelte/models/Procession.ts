import { between, ease } from './easing';
import { drawOrb } from './orb';
import { OrbTree } from './OrbTree';
import { Snowfall } from './Snowfall';

interface Walker {
    side: number;
    /** Where they stop: how far from the trunk, and how near the viewer. */
    away: number;
    near: number;
    phase: number;
}

const WALKERS = 18;
const ARRIVED = 2.6;
const LIT = 4.4;

/** The entrance on Life Day: robed figures bring orbs through the snow, and the orbs light the tree. */
export class Procession {
    private readonly tree: OrbTree;

    private readonly snow: Snowfall;

    private readonly walkers: Walker[];

    constructor(random: () => number = Math.random) {
        this.tree = new OrbTree(random);
        this.snow = new Snowfall(220, random);
        this.walkers = Array.from({ length: WALKERS }, (_, i) => ({
            side: i % 2 === 0 ? 1 : -1,
            away: 0.2 + (i / WALKERS) * 0.62 + random() * 0.03,
            near: (i / WALKERS) ** 1.3,
            phase: random() * Math.PI * 2,
        })).sort((a, b) => a.near - b.near);
    }

    draw(context: CanvasRenderingContext2D, width: number, height: number, at: number): void {
        const lit = ease(ARRIVED, LIT, at);
        const floor = height * 0.72;
        const tall = Math.min(height * 0.66, width * 0.9);

        this.night(context, width, height, floor, tall, lit);
        this.tree.draw(context, width / 2, floor, tall, '#160b0f');
        this.orbs(context, width, floor, tall, at);
        this.walkers.forEach((walker) => this.walker(context, width, height, floor, walker, at));
        this.snow.draw(context, width, height, at);
        this.fadeIn(context, width, height, at);
    }

    private night(context: CanvasRenderingContext2D, width: number, height: number, floor: number, tall: number, lit: number): void {
        const sky = context.createLinearGradient(0, 0, 0, floor);
        sky.addColorStop(0, '#07060d');
        sky.addColorStop(1, '#1b0f1a');
        context.globalAlpha = 1;
        context.fillStyle = sky;
        context.fillRect(0, 0, width, height);

        const snow = context.createLinearGradient(0, floor, 0, height);
        snow.addColorStop(0, '#4b3a4c');
        snow.addColorStop(1, '#1a141f');
        context.fillStyle = snow;
        context.fillRect(0, floor, width, height - floor);

        const glow = context.createRadialGradient(width / 2, floor - tall * 0.5, 0, width / 2, floor - tall * 0.5, tall * 1.2);
        glow.addColorStop(0, `rgba(255, 170, 90, ${0.12 + 0.34 * lit})`);
        glow.addColorStop(0.5, `rgba(220, 90, 50, ${0.04 + 0.13 * lit})`);
        glow.addColorStop(1, 'rgba(120, 30, 30, 0)');
        context.fillStyle = glow;
        context.fillRect(0, 0, width, height);
    }

    /** The orbs light from the lowest branches up. */
    private orbs(context: CanvasRenderingContext2D, width: number, floor: number, tall: number, at: number): void {
        for (const { x, y } of this.tree.orbs) {
            const when = between(ARRIVED, LIT - 0.4, Math.min(1, Math.max(0, -y - 0.2)));
            const twinkle = 0.85 + 0.15 * Math.sin(at * 2 + x * 40);

            drawOrb(context, width / 2 + x * tall, floor + y * tall, tall * 0.0075, ease(when, when + 0.5, at) * twinkle);
        }
    }

    private walker(
        context: CanvasRenderingContext2D,
        width: number,
        height: number,
        floor: number,
        { side, away, near, phase }: Walker,
        at: number,
    ): void {
        const left = 1 - Math.min(1, at / (ARRIVED + 0.3));
        const tall = height * between(0.13, 0.36, near);
        const reach = Math.min(width * 0.5, height * 0.95);
        const x = width / 2 + side * reach * (away + left * (0.22 + near * 0.3));
        const sway = left > 0 ? Math.sin(at * 5 + phase) * tall * 0.012 : 0;
        const ground = floor + (height - floor) * between(0.05, 1.05, near);

        this.robe(context, x, ground + Math.abs(sway), tall, side);
        drawOrb(context, x - side * tall * 0.17, ground - tall * 0.58 + sway, tall * 0.045, 0.95);
    }

    /** A hooded robe seen from the side, facing the tree, lit by the orb held in front. */
    private robe(context: CanvasRenderingContext2D, x: number, ground: number, tall: number, side: number): void {
        context.save();
        context.translate(x, ground);
        context.scale(-side * tall, tall);

        const cloth = context.createLinearGradient(-0.2, 0, 0.2, 0);
        cloth.addColorStop(0, '#2c0709');
        cloth.addColorStop(0.55, '#8c1a1b');
        cloth.addColorStop(1, '#d9552f');
        context.fillStyle = cloth;

        // the hem trails behind; the shoulders are broad and the hood comes to a soft point
        context.beginPath();
        context.moveTo(-0.25, 0);
        context.bezierCurveTo(-0.19, -0.28, -0.19, -0.55, -0.16, -0.7);
        context.bezierCurveTo(-0.15, -0.77, -0.11, -0.79, -0.085, -0.81);
        context.bezierCurveTo(-0.12, -0.92, -0.05, -1.01, 0.03, -0.99);
        context.bezierCurveTo(0.075, -0.97, 0.085, -0.9, 0.07, -0.81);
        context.bezierCurveTo(0.13, -0.76, 0.14, -0.3, 0.19, 0);
        context.closePath();
        context.fill();

        // the dark inside the hood, folds in the cloth, and the sleeve held out to the orb
        context.fillStyle = '#1b0507';
        context.beginPath();
        context.ellipse(0.045, -0.89, 0.026, 0.055, 0.1, 0, Math.PI * 2);
        context.fill();
        context.strokeStyle = 'rgba(30, 4, 6, 0.55)';
        context.lineWidth = 0.012;

        for (const fold of [-0.13, -0.04, 0.06]) {
            context.beginPath();
            context.moveTo(fold * 0.7, -0.44);
            context.quadraticCurveTo(fold, -0.2, fold * 1.25, -0.01);
            context.stroke();
        }

        context.fillStyle = '#c23b22';
        context.beginPath();
        context.moveTo(-0.07, -0.72);
        context.quadraticCurveTo(0.05, -0.72, 0.17, -0.6);
        context.lineTo(0.14, -0.46);
        context.quadraticCurveTo(0.02, -0.5, -0.07, -0.72);
        context.closePath();
        context.fill();
        context.restore();
    }

    private fadeIn(context: CanvasRenderingContext2D, width: number, height: number, at: number): void {
        context.globalAlpha = 1 - ease(0, 0.9, at);
        context.fillStyle = '#000';
        context.fillRect(0, 0, width, height);
        context.globalAlpha = 1;
    }
}
