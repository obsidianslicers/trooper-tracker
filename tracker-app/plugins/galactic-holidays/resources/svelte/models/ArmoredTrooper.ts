/** Width of the picture when the trooper is 1 tall. */
const WIDTH = 0.52;
const BLACK = '#0c0f14';
const GREY = '#8d97a3';
const WHITE = '#f7f9fb';
const BLUE = '#1f5fd0';
const DEEP_BLUE = '#143f94';

/**
 * A 501st clone trooper in Phase II armor, drawn once and kept as pictures to march with.
 *
 * The blue belongs to these troopers: a classic stormtrooper has none. The markings follow the 501st
 * Legion's own costume reference (https://crls.501st.com/ctd/501st-clone-trooper), so check there
 * before moving one.
 */
export class ArmoredTrooper {
    private readonly body: HTMLCanvasElement;

    private readonly arm: HTMLCanvasElement;

    private readonly leg: HTMLCanvasElement;

    /** `pixels` tall, `light` from 0 (a silhouette) to 1 (fully lit). */
    constructor(pixels: number, light: number) {
        this.leg = this.picture(pixels, light, (context) => this.paintLeg(context));
        this.arm = this.picture(pixels, light, (context) => this.paintArm(context));
        this.body = this.picture(pixels, light, (context) => {
            this.paintAbdomen(context);
            this.paintBreastplate(context);
            this.paintBelt(context);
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

        // from here on the trooper is 1000 tall, centred on x = 0, with the top of the helmet at y = 0
        context.setTransform(pixels / 1000, 0, 0, pixels / 1000, (pixels * WIDTH) / 2, 0);
        context.lineJoin = 'round';
        paint(context);

        // lit from above and in front; the dark covers only what was painted
        const dusk = context.createLinearGradient(0, 0, 0, 1000);
        dusk.addColorStop(0, `rgba(3, 6, 12, ${1 - light})`);
        dusk.addColorStop(1, `rgba(3, 6, 12, ${1 - light * 0.55})`);
        context.globalCompositeOperation = 'source-atop';
        context.fillStyle = dusk;
        context.fillRect(-1000, 0, 2000, 1000);

        return picture;
    }

    private paintLeg(context: CanvasRenderingContext2D): void {
        this.fill(context, BLACK, 'M3.2 526.9 L102.6 442.2 L118.5 569.2 L102.6 717.3 L109 907.8 L68.8 907.8 L51.8 780.8 L26.5 675Z');

        // thigh and shin, creased down the front; their stripes are on the outside, so only an edge shows
        this.plate(context, 5, 122, 'M96.3 452.8 L115.3 465.5 C122.7 548 113.2 632.7 87.8 691.9 L34.9 675 C22.2 632.7 11.6 590.4 6.3 554.4 C37 542.8 77.2 505.7 96.3 452.8Z', [
            'M110 484.6 L122.7 484.6 L122.7 569.2 L98.4 696.2 L85.7 696.2 C102.6 632.7 113.2 558.6 110 484.6Z',
        ]);
        this.line(context, 'M85.7 482.4 C81.5 548 75.1 611.5 64.5 683.5');
        this.plate(context, 45, 128, 'M50.8 723.7 L83.6 755.4 L123.8 730 C131.2 780.8 125.9 844.3 111.1 895.1 L60.3 895.1 C49.7 844.3 43.4 780.8 50.8 723.7Z', [
            'M115.3 734.3 L125.9 727.9 C132.2 786.1 125.9 844.3 112.1 897.2 L102.6 897.2 C114.3 844.3 120.6 791.4 115.3 734.3Z',
        ]);
        this.line(context, 'M54 734.3 C60.3 770.2 73 802 79.4 823.1 L77.2 893 M120.6 738.5 C111.1 770.2 98.4 802 91 823.1 L92 893');
        // knee, blue along its lower edge
        this.plate(context, 42, 118, 'M50.8 668.7 L75.1 663.4 L102.6 675 L116.4 715.2 L113.2 732.1 L83.6 762.8 L47.6 730 L42.3 706.7Z', [
            'M37 706.7 L49.7 708.9 L82.5 744.8 L106.9 717.3 L119.6 706.7 L119.6 738.5 L83.6 770.2 L37 734.3Z',
        ]);
        this.fill(context, GREY, 'M68.8 670.8 L85.7 668.7 L85.7 675 L69.8 677.1Z');
        // boot, with the strap over the foot
        this.plate(context, 62, 144, 'M66.7 901.4 L106.9 901.4 C113.2 928.9 138.6 950.1 141.8 979.7 C132.2 992.4 89.9 992.4 77.2 979.7 C64.5 960.7 64.5 928.9 66.7 901.4Z');
        this.line(context, 'M67.7 935.3 C83.6 924.7 102.6 924.7 118.5 933.2 M73 952.2 C89.9 937.4 111.1 937.4 130.1 948');
        this.fill(context, GREY, 'M77.2 977.6 C89.9 990.3 132.2 990.3 141.8 975.5 L141.8 988.2 C132.2 999.8 89.9 999.8 78.3 988.2Z');
    }

    private paintArm(context: CanvasRenderingContext2D): void {
        this.fill(context, BLACK, 'M77.2 173.5 L132.2 188.3 L161.9 253.9 L191.5 341.7 L198.9 474 L161.9 484.6 L147.1 347 L104.7 283.5Z');

        // upper arm, elbow, then the forearm with its band at the wrist
        this.plate(context, 102, 182, 'M101.6 249.7 C121.7 268.7 149.2 268.7 161.9 251.8 L180.9 311.1 L140.7 338.6 C123.8 315.3 109 285.7 101.6 249.7Z');
        this.plate(context, 144, 205, 'M144.9 344.9 L194.7 330.1 L204.2 370.3 L192.6 375.6 L186.2 353.4 L149.2 364Z');
        this.plate(context, 150, 204, 'M152.4 379.8 L195.7 370.3 C204.2 405.2 204.2 442.2 201 482.4 L159.8 483.5 C153.4 442.2 149.2 410.5 152.4 379.8Z', [
            'M149.2 466.6 L206.3 464.5 L206.3 478.2 L149.2 479.3Z',
        ]);
        // glove, with the plate that comes to a point over the knuckles
        this.fill(context, BLACK, 'M161.9 485.6 L197.8 484.6 L200 548 L185.2 579.8 L172.5 583 L155.5 553.3 L139.7 548 L142.8 524.8Z');
        this.plate(context, 150, 200, 'M161.9 495.1 L187.3 489.9 L198.9 516.3 L194.7 551.2 L174.6 556.5 L152.4 522.7Z');
        // the shoulder is blue all over
        this.plate(context, 90, 164, 'M91 175.6 C116.4 162.9 149.2 177.7 159.8 214.8 L161.9 251.8 L142.8 266.6 C119.6 253.9 96.3 217.9 91 175.6Z', [
            'M79.4 156.6 L174.6 156.6 L174.6 278.3 L79.4 278.3Z',
        ]);
    }

    private paintAbdomen(context: CanvasRenderingContext2D): void {
        this.fill(context, BLACK, 'M0 177.7 L84.6 175.6 L102.6 283.5 L96.3 442.2 L102.6 465.5 L26.5 558.6 L0 558.6 L-26.5 558.6 L-102.6 465.5 L-96.3 442.2 L-102.6 283.5 L-84.6 175.6 L0 177.7Z');

        // abdomen: only the middle shows under the breastplate, with four holes on each side
        this.plate(context, -98, 98, 'M0 336.4 L30.7 336.4 L66.7 368.2 L96.3 368.2 L96.3 391.5 L0 391.5 L-96.3 391.5 L-96.3 368.2 L-66.7 368.2 L-30.7 336.4 L0 336.4Z');
        this.line(context, 'M-16.9 340.7 L-14.8 391.5 M16.9 340.7 L14.8 391.5');

        for (const y of [353, 361, 369, 377]) {
            this.disc(context, -21, y, 2.4, BLACK);
            this.disc(context, 21, y, 2.4, BLACK);
        }
    }

    private paintBreastplate(context: CanvasRenderingContext2D): void {
        // breastplate: the blue runs down from the neck, splits around a white block and follows the lower edge
        this.plate(context, -104, 104, 'M0 194.7 L22.2 193.6 L34.9 177.7 L47.6 165 L75.1 171.4 C81.5 220.1 89.9 253.9 102.6 270.8 L100.5 375.6 L64.5 373.5 L30.7 341.7 L0 341.7 L-30.7 341.7 L-64.5 373.5 L-100.5 375.6 L-102.6 270.8 C-89.9 253.9 -81.5 220.1 -75.1 171.4 L-47.6 165 L-34.9 177.7 L-22.2 193.6 L0 194.7Z', [
            'M0 188.3 L14.8 188.3 L21.2 260.3 L29.6 315.3 L66.7 358.7 L60.3 378.8 L43.4 370.3 L11.6 341.7 L8.5 284.6 L0 284.6 L-8.5 284.6 L-11.6 341.7 L-43.4 370.3 L-60.3 378.8 L-66.7 358.7 L-29.6 315.3 L-21.2 260.3 L-14.8 188.3 L0 188.3Z',
        ]);
        this.fill(context, WHITE, 'M0 275.1 L8.5 275.1 L8.5 280.4 L0 280.4 L-8.5 280.4 L-8.5 275.1 L0 275.1Z');
        this.line(context, 'M-100.5 300.5 C-77.2 277.2 -52.9 269.8 -23.3 269.8 M100.5 300.5 C77.2 277.2 52.9 269.8 23.3 269.8');
        this.line(context, 'M0 196.8 L0 270.8');
        this.fill(context, BLACK, 'M-80.4 255 L-71.9 253.9 L-71.9 256 L-80.4 257.1Z M-80.4 260.3 L-71.9 259.2 L-71.9 261.3 L-80.4 262.4Z');

        // the helmet's shadow on the chest
        const shadow = context.createRadialGradient(0, 178, 10, 0, 178, 80);
        shadow.addColorStop(0, 'rgba(6, 10, 18, 0.6)');
        shadow.addColorStop(1, 'rgba(6, 10, 18, 0)');
        context.fillStyle = shadow;
        context.fill(new Path2D('M-76 174 C-40 166 40 166 76 174 L70 250 L-70 250Z'));
    }

    private paintBelt(context: CanvasRenderingContext2D): void {
        this.plate(context, -92, 92, 'M0 427.4 L92 427.4 C77.2 442.2 52.9 474 43.4 511 L28.6 538.5 L0 541.7 L-28.6 538.5 L-43.4 511 C-52.9 474 -77.2 442.2 -92 427.4 L0 427.4Z');
        this.line(context, 'M-18 492 L18 492 L26.5 507.8 L15.9 538.5 M-18 492 L-26.5 507.8 L-15.9 538.5');
        this.plate(context, -99, 99, 'M0 384.1 L95.2 378.8 L98.4 423.2 L0 429.5 L-98.4 423.2 L-95.2 378.8 L0 384.1Z');

        for (const x of [-34, -17, 1, 18]) {
            this.plate(context, x, x + 15, `M${x} 392 L${x + 15} 392 L${x + 15} 422 L${x} 422Z`);
        }

        for (const side of [1, -1]) {
            context.save();
            context.scale(side, 1);
            this.plate(context, 72, 98, 'M72 380 L95 382 L97 424 L72 426Z');
            this.plate(context, 38, 70, 'M39 374 L69 374 L70 438 L38 440Z');
            this.line(context, 'M45 386 L63 386 L63 416 L45 416Z');
            context.restore();
        }
    }

    /** Dome and fin, the rim, the T-shaped visor, the vents under it, and a jaw with a filter on each side. */
    private paintHelmet(context: CanvasRenderingContext2D): void {
        this.fill(context, BLACK, 'M0 154.5 L34.9 154.5 L49.7 188.3 L24.3 195.7 L0 196.8 L-24.3 195.7 L-49.7 188.3 L-34.9 154.5 L0 154.5Z');

        for (const side of [1, -1]) {
            context.save();
            context.scale(side, 1);
            // ear cap, then the tank at the back of the jaw with its nine marks
            this.plate(context, 58, 71, 'M60.6 74.4 C68 74.4 70.8 79.7 70.8 88.2 C70.8 97.8 67 103.1 60.6 103.1Z');
            this.fill(context, BLACK, 'M68.2 82.9 L71.9 84.4 L71.9 92.1 L68.2 93.8Z');
            this.plate(context, 40, 74, 'M43.6 126.5 C58.5 126.5 71.6 130.7 73.3 143.5 C74.2 156.3 67 165.2 54.2 167.7 L43.6 167.7Z');

            for (let mark = 0; mark < 9; mark++) {
                const x = 51 + mark * 1.9;
                this.fill(context, BLUE, `M${x} ${137 - mark * 0.4} l1.1 -0.2 l2 8 l-1.1 0.2Z`);
            }

            context.restore();
        }

        this.plate(context, -66, 66, 'M0 70.2 L64.8 70.2 C66.5 94.6 64.8 115.9 60.6 129.7 L43.6 141.4 L0 141.4 L-43.6 141.4 L-60.6 129.7 C-64.8 115.9 -66.5 94.6 -64.8 70.2 L0 70.2Z');
        this.plate(context, -58, 58, 'M0 7 C24.4 7 53.8 20.2 57.8 53.2 L58.5 70.2 L0 70.2 L-58.5 70.2 L-57.8 53.2 C-53.8 20.2 -24.4 7 0 7Z', [
            'M0 3.2 L45.7 3.2 L39.8 23.4 C34.7 36.1 27.6 52.1 22.7 70.2 L0 70.2 L-22.7 70.2 C-27.6 52.1 -34.7 36.1 -39.8 23.4 L-45.7 3.2 L0 3.2Z',
        ]);
        this.fill(context, GREY, 'M52.9 53.2 L57.8 53.2 L58.5 67.4 L53.8 67.4Z M-52.9 53.2 L-57.8 53.2 L-58.5 67.4 L-53.8 67.4Z');
        this.plate(context, -9, 9, 'M0 0.6 L7.9 0 L9.1 3.6 L8.3 41.5 L0 42.1 L-8.3 41.5 L-9.1 3.6 L-7.9 0 L0 0.6Z');
        this.fill(context, BLUE, 'M0 72.5 L21 72.5 L19.8 78 L0 78 L-19.8 78 L-21 72.5 L0 72.5Z');

        this.paintVisor(context);
        this.paintJaw(context);
        this.fill(context, BLACK, 'M0 66.5 L61.7 65.9 L63.6 67.8 L62.9 72.9 L0 74.6 L-62.9 72.9 L-63.6 67.8 L-61.7 65.9 L0 66.5Z');
    }

    private paintVisor(context: CanvasRenderingContext2D): void {
        // the vents sit between the face and the jaw
        this.fill(context, BLACK, 'M0 113.7 L5.7 115.9 L24.4 126.5 L41.5 139.7 L0 143.5 L-41.5 139.7 L-24.4 126.5 L-5.7 115.9 L0 113.7Z');
        this.fill(context, GREY, 'M0 115.9 L3.8 115.9 L3.8 128.6 L0 128.6 L-3.8 128.6 L-3.8 115.9 L0 115.9Z');
        this.fill(context, GREY, 'M8.7 119.1 L12.8 121.6 L12.8 129.7 L8.7 128.2Z M18.5 124.8 L22.3 127.1 L22.3 134.2 L18.5 132Z M-8.7 119.1 L-12.8 121.6 L-12.8 129.7 L-8.7 128.2Z M-18.5 124.8 L-22.3 127.1 L-22.3 134.2 L-18.5 132Z');

        const visor = 'M0 77.6 L48.3 77.6 C50.8 78.2 51.7 81.9 51.4 86.1 L50.4 95.7 C49.5 97.4 47.4 97.4 45.7 95.7 C37.2 88.2 24.4 83.6 13.8 83.6 C10 84 7.9 87.2 6.4 94.6 L3.2 116.3 L0 116.3 L-3.2 116.3 L-6.4 94.6 C-7.9 87.2 -10 84 -13.8 83.6 C-24.4 83.6 -37.2 88.2 -45.7 95.7 C-47.4 97.4 -49.5 97.4 -50.4 95.7 L-51.4 86.1 C-51.7 81.9 -50.8 78.2 -48.3 77.6 L0 77.6Z';
        const glass = context.createLinearGradient(-50, 78, 40, 118);
        glass.addColorStop(0, '#05070a');
        glass.addColorStop(0.45, '#0d131b');
        glass.addColorStop(0.55, '#2a3a4a');
        glass.addColorStop(0.68, '#0a0e14');
        glass.addColorStop(1, '#05070a');
        this.fill(context, glass, visor);
        context.strokeStyle = BLACK;
        context.lineWidth = 2;
        context.stroke(new Path2D(visor));

        // blue down both sides of the visor's stem, and the crease of each cheek
        for (const side of [1, -1]) {
            context.save();
            context.scale(side, 1);
            this.fill(context, BLUE, 'M13.4 83.6 L18.1 84 C16.8 94.6 13 107.4 9.6 119.3 L3.2 116.3 C4.5 105.2 5.7 95.7 7.4 89.9 C8.7 86.1 10.8 83.8 13.4 83.6Z');
            this.line(context, 'M51.2 99.3 C43.6 107.4 38.1 120.1 41 138.8');
            context.restore();
        }
    }

    private paintJaw(context: CanvasRenderingContext2D): void {
        this.plate(context, -57, 57, 'M0 125.6 C9.6 126.1 26.6 136.1 41.5 140.7 C53.8 146.7 57.6 157.3 56.3 166.9 C53.2 179.6 43.6 185.6 30.8 185.6 C20.2 185.6 11.7 180.7 8.5 170.5 L0 169.7 L-8.5 170.5 C-11.7 180.7 -20.2 185.6 -30.8 185.6 C-43.6 185.6 -53.2 179.6 -56.3 166.9 C-57.6 157.3 -53.8 146.7 -41.5 140.7 C-26.6 136.1 -9.6 126.1 0 125.6Z', [
            'M0 124.4 L6.6 124.4 L6.6 156.3 L0 156.3 L-6.6 156.3 L-6.6 124.4 L0 124.4Z',
        ]);
        this.fill(context, BLACK, 'M0 157.1 L7.4 157.1 L8.7 163.1 L7 167.3 L0 167.3 L-7 167.3 L-8.7 163.1 L-7.4 157.1 L0 157.1Z');

        for (const x of [-27, 27]) {
            this.disc(context, x, 172.5, 13, '#a9b4c0');
            this.disc(context, x, 173, 10, BLACK);
            this.disc(context, x, 175, 5.5, '#4d5661');
        }
    }

    private disc(context: CanvasRenderingContext2D, x: number, y: number, radius: number, color: string): void {
        context.fillStyle = color;
        context.beginPath();
        context.arc(x, y, radius, 0, Math.PI * 2);
        context.fill();
    }

    /** A piece of white armor from x = `left` to `right`: its blue markings, then the shine of a rounded surface. */
    private plate(context: CanvasRenderingContext2D, left: number, right: number, shape: string, markings: string[] = []): void {
        const plate = new Path2D(shape);

        context.fillStyle = WHITE;
        context.fill(plate);
        context.save();
        context.clip(plate);

        for (const marking of markings) {
            const blue = context.createLinearGradient(left, 0, right, 0);
            blue.addColorStop(0, DEEP_BLUE);
            blue.addColorStop(0.4, BLUE);
            blue.addColorStop(1, DEEP_BLUE);
            this.fill(context, blue, marking);
        }

        const curve = context.createLinearGradient(left, 0, right, 0);
        curve.addColorStop(0, 'rgba(28, 38, 54, 0.62)');
        curve.addColorStop(0.2, 'rgba(60, 74, 94, 0.2)');
        curve.addColorStop(0.36, 'rgba(255, 255, 255, 0.22)');
        curve.addColorStop(0.5, 'rgba(255, 255, 255, 0)');
        curve.addColorStop(0.8, 'rgba(60, 74, 94, 0.24)');
        curve.addColorStop(1, 'rgba(28, 38, 54, 0.68)');
        context.fillStyle = curve;
        context.fill(plate);
        context.restore();
        context.strokeStyle = 'rgba(16, 22, 32, 0.75)';
        context.lineWidth = 2.5;
        context.stroke(plate);
    }

    private line(context: CanvasRenderingContext2D, shape: string): void {
        context.strokeStyle = 'rgba(40, 52, 70, 0.6)';
        context.lineWidth = 3;
        context.stroke(new Path2D(shape));
    }

    private fill(context: CanvasRenderingContext2D, color: string | CanvasGradient, shape: string): void {
        context.fillStyle = color;
        context.fill(new Path2D(shape));
    }
}
