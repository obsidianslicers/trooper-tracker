const PANELS = 900;
const LIGHTS = 130;
const TRENCH = 0.022;

/** The battle station, drawn once per size and kept as a picture. */
export class DeathStar {
    private picture: HTMLCanvasElement | null = null;

    constructor(private readonly random: () => number = Math.random) {}

    draw(context: CanvasRenderingContext2D, x: number, y: number, radius: number, detail: number): void {
        const size = Math.ceil(radius * 2 * detail);

        if (this.picture === null || Math.abs(this.picture.width - size) > size * 0.1) {
            this.picture = this.paint(size);
        }

        context.drawImage(this.picture, x - radius, y - radius, radius * 2, radius * 2);
    }

    private paint(size: number): HTMLCanvasElement {
        const picture = document.createElement('canvas');
        picture.width = size;
        picture.height = size;
        const context = picture.getContext('2d');

        if (!context) {
            return picture;
        }

        // from here on the sphere is 1 in radius, centred on 0,0
        context.setTransform(size / 2, 0, 0, size / 2, size / 2, size / 2);
        context.beginPath();
        context.arc(0, 0, 0.995, 0, Math.PI * 2);
        context.clip();
        context.fillStyle = '#8d939b';
        context.fillRect(-1, -1, 2, 2);
        this.plating(context);
        this.trench(context);
        this.dish(context);
        this.shade(context);
        this.windows(context);

        return picture;
    }

    /** Hull panels in rows, narrower toward the edge as they turn away. */
    private plating(context: CanvasRenderingContext2D): void {
        for (let i = 0; i < PANELS; i++) {
            const latitude = Math.asin(this.random() * 2 - 1);
            const longitude = (this.random() - 0.5) * Math.PI;
            const x = Math.sin(longitude) * Math.cos(latitude);
            const y = Math.round(Math.sin(latitude) * 34) / 34;
            const width = (0.03 + this.random() * 0.1) * Math.cos(longitude);

            context.globalAlpha = 0.1 + this.random() * 0.2;
            context.fillStyle = this.random() < 0.6 ? '#50565e' : '#c3c8ce';
            context.fillRect(x, y, width, 0.008 + this.random() * 0.02);
        }

        context.globalAlpha = 0.35;
        context.fillStyle = '#4a5058';

        for (const y of [-0.78, -0.56, -0.24, 0.24, 0.42, 0.63, 0.82]) {
            context.fillRect(-1, y, 2, 0.007);
        }

        context.globalAlpha = 1;
    }

    private trench(context: CanvasRenderingContext2D): void {
        context.fillStyle = '#c0c5cb';
        context.fillRect(-1, -TRENCH - 0.012, 2, 0.012);
        context.fillStyle = '#23272c';
        context.fillRect(-1, -TRENCH, 2, TRENCH * 2);
    }

    private dish(context: CanvasRenderingContext2D): void {
        context.save();
        context.translate(-0.36, -0.42);
        context.rotate(-0.72);
        context.scale(0.84, 1);

        const bowl = context.createLinearGradient(-0.26, -0.26, 0.26, 0.26);
        bowl.addColorStop(0, '#3f454c');
        bowl.addColorStop(1, '#aab0b7');

        this.disc(context, 0.29, '#6a7078');
        this.disc(context, 0.265, bowl);
        context.strokeStyle = 'rgba(40, 45, 51, 0.45)';
        context.lineWidth = 0.006;

        for (let i = 0; i < 8; i++) {
            const angle = (i / 8) * Math.PI * 2;
            context.beginPath();
            context.moveTo(Math.cos(angle) * 0.06, Math.sin(angle) * 0.06);
            context.lineTo(Math.cos(angle) * 0.26, Math.sin(angle) * 0.26);
            context.stroke();
        }

        context.beginPath();
        context.arc(0, 0, 0.16, 0, Math.PI * 2);
        context.stroke();
        this.disc(context, 0.055, '#343a41');
        context.restore();
    }

    private disc(context: CanvasRenderingContext2D, radius: number, fill: string | CanvasGradient): void {
        context.fillStyle = fill;
        context.beginPath();
        context.arc(0, 0, radius, 0, Math.PI * 2);
        context.fill();
    }

    /** Lit from the upper left; the far side falls into darkness. */
    private shade(context: CanvasRenderingContext2D): void {
        const light = context.createRadialGradient(-0.5, -0.5, 0.1, -0.35, -0.35, 1.5);
        light.addColorStop(0, 'rgba(255, 255, 255, 0.16)');
        light.addColorStop(0.35, 'rgba(10, 13, 18, 0.12)');
        light.addColorStop(0.7, 'rgba(6, 8, 12, 0.74)');
        light.addColorStop(1, 'rgba(2, 4, 8, 0.97)');
        context.fillStyle = light;
        context.fillRect(-1, -1, 2, 2);
    }

    private windows(context: CanvasRenderingContext2D): void {
        context.fillStyle = '#ffe9b8';

        for (let i = 0; i < LIGHTS; i++) {
            const y = (this.random() * 2 - 1) * 0.9;
            const edge = Math.sqrt(1 - y * y);

            context.globalAlpha = 0.25 + this.random() * 0.5;
            context.fillRect((0.1 + this.random() * 0.85) * edge, y, 0.007, 0.005);
        }

        context.globalAlpha = 1;
    }
}
