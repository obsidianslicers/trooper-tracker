const PANEL_WIDTH = 156;
const PANEL_HEIGHT = 236;
const LIGHTS = [34, 72, 110];
const SWEEP_SPEED = 90;
const SWEEP_MARGIN = 450;

/** Star Destroyer wall panels, their red lights brightening as a slow sweep passes. */
export class ImperialCorridor {
    private clock = 0;

    draw(context: CanvasRenderingContext2D, width: number, height: number, seconds: number): void {
        this.clock += seconds;

        const sweep = ((this.clock * SWEEP_SPEED) % (width + SWEEP_MARGIN * 2)) - SWEEP_MARGIN;

        context.globalAlpha = 1;
        context.fillStyle = '#070303';
        context.fillRect(0, 0, width, height);

        for (let x = ((width / 2) % PANEL_WIDTH) - PANEL_WIDTH; x < width; x += PANEL_WIDTH) {
            for (let y = -40; y < height; y += PANEL_HEIGHT) {
                this.panel(context, x, y);

                for (const light of LIGHTS) {
                    // dimmest in the middle, behind the page's title and text
                    const edge = Math.min(1, Math.abs(x + light - width / 2) / (width * 0.45));
                    const glow = Math.exp(-(((x + light - sweep) / 190) ** 2));

                    this.light(context, x + light, y + 34, (0.1 + 0.9 * edge) * (0.3 + 0.7 * glow), glow);
                }
            }
        }

        context.globalAlpha = 1;
    }

    private panel(context: CanvasRenderingContext2D, x: number, y: number): void {
        context.globalAlpha = 1;
        context.fillStyle = '#0e0707';
        context.fillRect(x + 3, y + 3, PANEL_WIDTH - 6, PANEL_HEIGHT - 6);
        context.fillStyle = '#1d0f0e';
        context.fillRect(x + 3, y + 3, PANEL_WIDTH - 6, 2);
        context.fillRect(x + 3, y + 3, 2, PANEL_HEIGHT - 6);
    }

    private light(context: CanvasRenderingContext2D, x: number, y: number, strength: number, glow: number): void {
        const height = PANEL_HEIGHT - 68;

        context.lineCap = 'round';
        this.bar(context, x + 6, y, height, 12, '#d8201a', strength);
        this.bar(context, x + 6, y, height, 4, '#ff9a90', strength * glow);
    }

    // a round-ended line rather than roundRect(), which older Safari doesn't have
    private bar(
        context: CanvasRenderingContext2D,
        x: number,
        y: number,
        height: number,
        width: number,
        color: string,
        alpha: number,
    ): void {
        context.globalAlpha = alpha;
        context.strokeStyle = color;
        context.lineWidth = width;
        context.beginPath();
        context.moveTo(x, y + 6);
        context.lineTo(x, y + height - 6);
        context.stroke();
    }
}
