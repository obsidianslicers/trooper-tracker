type Shape = Array<[number, number]>;

/** Width of the picture when the trooper is 1 tall. */
const WIDTH = 0.52;
const WHITE = '#eef1f4';
const SHADE = '#aeb6bf';
const DARK = '#10141a';
const BLUE = '#2f6fd0';

/** One trooper in white armor, seen from the front, drawn once and kept as pictures to march with. */
export class ArmoredTrooper {
    private readonly body: HTMLCanvasElement;

    private readonly arm: HTMLCanvasElement;

    private readonly leg: HTMLCanvasElement;

    /** `pixels` tall, `light` from 0 (a silhouette) to 1 (fully lit). */
    constructor(pixels: number, light: number) {
        this.leg = this.picture(pixels, light, (context) => this.paintLeg(context));
        this.arm = this.picture(pixels, light, (context) => this.paintArm(context));
        this.body = this.picture(pixels, light, (context) => {
            this.paintTorso(context);
            this.paintHelmet(context);
        });
    }

    /** Standing on (x, floor); `lift` raises the right boot when above 0 and the left when below. */
    draw(context: CanvasRenderingContext2D, x: number, floor: number, height: number, lift: number): void {
        const bob = Math.abs(lift) * height * 0.012;

        for (const side of [1, -1]) {
            const up = Math.max(0, lift * side);

            this.stamp(context, this.leg, x, floor - up * height * 0.055, height, side, 1 - up * 0.05);
            this.stamp(context, this.arm, x, floor - bob - Math.max(0, -lift * side) * height * 0.035, height, side, 1);
        }

        this.stamp(context, this.body, x, floor - bob, height, 1, 1);
    }

    private stamp(
        context: CanvasRenderingContext2D,
        picture: HTMLCanvasElement,
        x: number,
        floor: number,
        height: number,
        side: number,
        stretch: number,
    ): void {
        const width = height * WIDTH;

        context.save();
        context.translate(x, floor);
        context.scale(side, stretch);
        context.drawImage(picture, -width / 2, -height, width, height);
        context.restore();
    }

    private picture(pixels: number, light: number, paint: (context: CanvasRenderingContext2D) => void): HTMLCanvasElement {
        const picture = document.createElement('canvas');
        picture.width = Math.ceil(pixels * WIDTH);
        picture.height = Math.ceil(pixels);
        const context = picture.getContext('2d');

        if (!context) {
            return picture;
        }

        // from here on the trooper is 1 tall, centred on x = 0, with the top of the helmet at y = 0
        context.setTransform(pixels, 0, 0, pixels, (pixels * WIDTH) / 2, 0);
        paint(context);

        // lit from above and in front; the dark covers only what was painted
        const dusk = context.createLinearGradient(0, 0, 0, 1);
        dusk.addColorStop(0, `rgba(3, 6, 12, ${1 - light})`);
        dusk.addColorStop(1, `rgba(3, 6, 12, ${1 - light * 0.45})`);
        context.globalCompositeOperation = 'source-atop';
        context.fillStyle = dusk;
        context.fillRect(-1, 0, 2, 1);

        return picture;
    }

    private paintLeg(context: CanvasRenderingContext2D): void {
        this.fill(context, DARK, [[0.004, 0.5], [0.085, 0.5], [0.09, 0.97], [0.02, 0.97]]);
        this.plate(context, [[0.01, 0.55], [0.09, 0.54], [0.086, 0.7], [0.022, 0.7]]);
        this.plate(context, [[0.026, 0.715], [0.084, 0.715], [0.08, 0.755], [0.03, 0.755]]);
        this.plate(context, [[0.022, 0.765], [0.09, 0.765], [0.08, 0.925], [0.03, 0.925]]);
        this.plate(context, [[0.026, 0.935], [0.084, 0.935], [0.1, 0.985], [0.092, 1], [0.022, 1], [0.018, 0.985]]);
    }

    private paintArm(context: CanvasRenderingContext2D): void {
        this.fill(context, DARK, [[0.12, 0.23], [0.18, 0.24], [0.205, 0.56], [0.15, 0.56]]);
        this.plate(context, [[0.108, 0.212], [0.16, 0.205], [0.192, 0.235], [0.192, 0.285], [0.13, 0.285]]);
        this.plate(context, [[0.136, 0.295], [0.19, 0.295], [0.194, 0.375], [0.143, 0.375]]);
        this.plate(context, [[0.146, 0.395], [0.198, 0.395], [0.202, 0.495], [0.156, 0.495]]);
        this.plate(context, [[0.162, 0.51], [0.2, 0.51], [0.2, 0.55], [0.165, 0.55]]);
    }

    private paintTorso(context: CanvasRenderingContext2D): void {
        this.fill(context, DARK, [[-0.13, 0.19], [0.13, 0.19], [0.105, 0.54], [-0.105, 0.54]]);
        this.plate(context, [[-0.128, 0.205], [-0.05, 0.188], [0.05, 0.188], [0.128, 0.205], [0.112, 0.335], [-0.112, 0.335]]);
        this.plate(context, [[-0.1, 0.345], [0.1, 0.345], [0.092, 0.43], [-0.092, 0.43]]);
        this.plate(context, [[-0.1, 0.45], [0.1, 0.45], [0.094, 0.52], [0.028, 0.545], [0, 0.575], [-0.028, 0.545], [-0.094, 0.52]]);
        // chest line, the buttons on the abdomen and the belt
        this.fill(context, SHADE, [[-0.105, 0.292], [0.105, 0.292], [0.104, 0.3], [-0.104, 0.3]]);
        this.fill(context, SHADE, [[-0.03, 0.358], [0.045, 0.358], [0.045, 0.418], [-0.03, 0.418]]);
        this.fill(context, BLUE, [[-0.02, 0.37], [-0.004, 0.37], [-0.004, 0.386], [-0.02, 0.386]]);
        this.fill(context, DARK, [[0.012, 0.37], [0.034, 0.37], [0.034, 0.376], [0.012, 0.376]]);
        this.fill(context, DARK, [[0.012, 0.39], [0.034, 0.39], [0.034, 0.396], [0.012, 0.396]]);
        this.fill(context, SHADE, [[-0.104, 0.436], [0.104, 0.436], [0.104, 0.452], [-0.104, 0.452]]);
    }

    /** The bucket: a dome, a black brow, two lenses, a frown and the tubes at the cheeks. */
    private paintHelmet(context: CanvasRenderingContext2D): void {
        this.fill(context, DARK, [[-0.05, 0.165], [0.05, 0.165], [0.055, 0.2], [-0.055, 0.2]]);

        const dome = new Path2D();
        dome.moveTo(-0.068, 0.095);
        dome.bezierCurveTo(-0.075, -0.03, 0.075, -0.03, 0.068, 0.095);
        dome.lineTo(0.078, 0.15);
        dome.lineTo(0.05, 0.182);
        dome.lineTo(-0.05, 0.182);
        dome.lineTo(-0.078, 0.15);
        dome.closePath();
        context.fillStyle = this.metal(context, 0.08);
        context.fill(dome);

        for (const side of [1, -1]) {
            const mirror = (shape: Shape): Shape => shape.map(([x, y]) => [x * side, y]);

            // ear, lens, cheek vent and its blue stripes
            this.fill(context, SHADE, mirror([[0.066, 0.075], [0.081, 0.08], [0.083, 0.13], [0.07, 0.13]]));
            this.fill(context, DARK, mirror([[0.008, 0.088], [0.055, 0.08], [0.058, 0.102], [0.04, 0.116], [0.016, 0.112]]));
            this.fill(context, BLUE, mirror([[0.052, 0.132], [0.07, 0.126], [0.068, 0.142], [0.054, 0.148]]));
            this.fill(context, DARK, mirror([[0.036, 0.158], [0.052, 0.15], [0.05, 0.166], [0.038, 0.172]]));
        }

        this.fill(context, DARK, [[-0.066, 0.066], [0.066, 0.066], [0.064, 0.076], [-0.064, 0.076]]);
        this.fill(context, SHADE, [[-0.01, 0.112], [0.01, 0.112], [0.018, 0.142], [-0.018, 0.142]]);
        this.fill(context, DARK, [[-0.022, 0.144], [0.022, 0.144], [0.034, 0.162], [0.024, 0.16], [0.016, 0.152], [-0.016, 0.152], [-0.024, 0.16], [-0.034, 0.162]]);
    }

    private plate(context: CanvasRenderingContext2D, shape: Shape): void {
        const reach = Math.max(...shape.map(([x]) => Math.abs(x)));

        this.fill(context, this.metal(context, reach), shape);
    }

    /** White armor, darker where it curves away at the sides. */
    private metal(context: CanvasRenderingContext2D, reach: number): CanvasGradient {
        const metal = context.createLinearGradient(-reach, 0, reach, 0);
        metal.addColorStop(0, '#8f99a5');
        metal.addColorStop(0.3, WHITE);
        metal.addColorStop(0.62, WHITE);
        metal.addColorStop(1, '#7f8a97');

        return metal;
    }

    private fill(context: CanvasRenderingContext2D, color: string | CanvasGradient, shape: Shape): void {
        context.fillStyle = color;
        context.beginPath();
        shape.forEach(([x, y], i) => (i === 0 ? context.moveTo(x, y) : context.lineTo(x, y)));
        context.closePath();
        context.fill();
    }
}
