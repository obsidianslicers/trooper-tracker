/** Width of the picture when the trooper is 1 tall. */
const WIDTH = 0.52;
const BLACK = '#0c0f14';
const GREY = '#8d97a3';
const WHITE = '#f7f9fb';
/** The helmet against the body: a little small, which makes the trooper look tall and lean. */
const HEAD = 0.92;
const NECK = 186;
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
            context.translate(0, NECK * (1 - HEAD));
            context.scale(HEAD, HEAD);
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
        this.fill(context, BLACK, 'M6.6 526.9 L90.9 442.2 L104 569.2 L91.3 717.3 L96.9 907.8 L63 907.8 L47.9 780.8 L27.1 675Z');

        // thigh and shin, creased down the front; their stripes are on the outside, so only an edge shows
        this.plate(context, 10, 108, 'M85.4 452.8 L101.7 465.5 C107.5 548 99.8 632.7 78.7 691.9 L34.2 675 C23.3 632.7 14.3 590.4 9.6 554.4 C35.3 542.8 69.1 505.7 85.4 452.8Z', [
            'M97 484.6 L107.9 484.6 L107.5 569.2 L87.6 696.2 L76.9 696.2 C90.9 632.7 99.5 558.6 97 484.6Z',
        ]);
        this.line(context, 'M76.3 482.4 C72.9 548 67.7 611.5 59.1 683.5');
        this.plate(context, 41, 116, 'M47.3 723.7 L75.2 755.4 L109.4 730 C116 780.8 111.2 844.3 98.5 895.1 L55.8 895.1 C46.5 844.3 40.7 780.8 47.3 723.7Z', [
            'M102.2 734.3 L111.2 727.9 C116.8 786.1 111.2 844.3 99.3 897.2 L91.3 897.2 C101.3 844.3 106.9 791.4 102.2 734.3Z',
        ]);
        this.line(context, 'M49.9 734.3 C55.2 770.2 66.2 802 71.7 823.1 L70 893 M106.8 738.5 C98.8 770.2 87.9 802 81.5 823.1 L82.4 893');
        // knee, blue along its lower edge
        this.plate(context, 40, 103, 'M47.5 668.7 L67.9 663.4 L91 675 L102.9 715.2 L100.4 732.1 L75.2 762.8 L44.5 730 L40.3 706.7Z', [
            'M35.8 706.7 L46.5 708.9 L74.2 744.8 L94.9 717.3 L105.6 706.7 L105.9 738.5 L75.2 770.2 L35.4 734.3Z',
        ]);
        this.fill(context, GREY, 'M62.6 670.8 L76.8 668.7 L76.9 675 L63.5 677.1Z');
        // boot, with the strap over the foot
        this.plate(context, 59, 126, 'M61.2 901.4 L95 901.4 C100.8 928.9 122.9 950.1 126.4 979.7 C118.2 992.4 81.1 992.4 70 979.7 C59.1 960.7 59.3 928.9 61.2 901.4Z');
        this.line(context, 'M62 935.3 C75.5 924.7 91.7 924.7 105.3 933.2 M66.5 952.2 C81 937.4 99.1 937.4 115.6 948');
        this.fill(context, GREY, 'M70 977.6 C81.1 990.3 118.2 990.3 126.3 975.5 L126.5 988.2 C118.3 999.8 81.1 999.8 71 988.2Z');
    }

    private paintArm(context: CanvasRenderingContext2D): void {
        this.fill(context, BLACK, 'M77.2 173.5 L131.7 188.3 L158.5 253.9 L172.9 341.7 L175.1 474 L144.1 484.6 L135 347 L102.8 283.5Z');

        // upper arm, elbow, then the forearm with its band at the wrist
        this.plate(context, 101, 167, 'M101 249.7 C119.3 268.7 145 268.7 158.6 251.8 L166.9 311.1 L130.2 338.6 C117.7 315.3 106.6 285.7 101 249.7Z');
        this.plate(context, 133, 182, 'M133.2 344.9 L176.8 330.1 L181.9 370.3 L172 375.6 L167.7 353.4 L136.2 364Z');
        this.plate(context, 135, 180, 'M138.3 379.8 L174.8 370.3 C180.2 405.2 179.5 442.2 176.8 482.4 L142.3 483.5 C137.6 442.2 134.6 410.5 138.3 379.8Z', [
            'M133.8 466.6 L181.2 464.5 L181.2 478.2 L133.6 479.3Z',
        ]);
        // glove, with the plate that comes to a point over the knuckles
        this.fill(context, BLACK, 'M144 485.6 L174.1 484.6 L174.8 548 L161.5 579.8 L150.6 583 L136.8 553.3 L123.5 548 L126.8 524.8Z');
        this.plate(context, 135, 174, 'M143.8 495.1 L165.2 489.9 L174.4 516.3 L170.2 551.2 L153 556.5 L135 522.7Z');
        // the shoulder is blue all over
        this.plate(context, 91, 159, 'M91 175.6 C116.4 162.9 148.9 177.7 158 214.8 L158.6 251.8 L139.3 266.6 C118.1 253.9 96 217.9 91 175.6Z', [
            'M79.4 156.6 L174.6 156.6 L166.7 278.3 L79.9 278.3Z',
        ]);
    }

    private paintAbdomen(context: CanvasRenderingContext2D): void {
        this.fill(context, BLACK, 'M0 177.7 L84.6 175.6 L96.3 283.5 L76.1 442.2 L82.9 465.5 L22.8 558.6 L0 558.6 L-22.8 558.6 L-82.9 465.5 L-76.1 442.2 L-96.3 283.5 L-84.6 175.6 L0 177.7Z');

        // abdomen: only the middle shows under the breastplate, with four holes on each side
        this.plate(context, -78, 78, 'M0 336.4 L26.5 336.4 L54.1 368.2 L78.1 368.2 L76.5 391.5 L0 391.5 L-76.5 391.5 L-78.1 368.2 L-54.1 368.2 L-26.5 336.4 L0 336.4Z');
        this.line(context, 'M-14.4 340.7 L-11.8 391.5 M14.4 340.7 L11.8 391.5');

        for (const y of [353, 361, 369, 377]) {
            this.disc(context, -17, y, 2.2, BLACK);
            this.disc(context, 17, y, 2.2, BLACK);
        }
    }

    private paintBreastplate(context: CanvasRenderingContext2D): void {
        // breastplate: the blue runs down from the neck, splits around a white block and follows the lower edge
        this.plate(context, -98, 98, 'M0 194.7 L22.2 193.6 L34.9 177.7 L47.6 165 L75.1 171.4 C81.5 220.1 87.4 253.9 97.8 270.8 L80.4 375.6 L51.8 373.5 L26.2 341.7 L0 341.7 L-26.2 341.7 L-51.8 373.5 L-80.4 375.6 L-97.8 270.8 C-87.4 253.9 -81.5 220.1 -75.1 171.4 L-47.6 165 L-34.9 177.7 L-22.2 193.6 L0 194.7Z', [
            'M0 188.3 L14.8 188.3 L20.5 260.3 L26.5 315.3 L55.1 358.7 L48.2 378.8 L35 370.3 L9.9 341.7 L8 284.6 L0 284.6 L-8 284.6 L-9.9 341.7 L-35 370.3 L-48.2 378.8 L-55.1 358.7 L-26.5 315.3 L-20.5 260.3 L-14.8 188.3 L0 188.3Z',
        ]);
        this.fill(context, WHITE, 'M0 275.1 L8.1 275.1 L8 280.4 L0 280.4 L-8 280.4 L-8.1 275.1 L0 275.1Z');
        this.line(context, 'M-92.4 300.5 C-73 277.2 -50.5 269.8 -22.2 269.8 M92.4 300.5 C73 277.2 50.5 269.8 22.2 269.8');
        this.line(context, 'M0 196.8 L0 270.8');
        this.fill(context, BLACK, 'M-78.1 255 L-69.9 253.9 L-69.8 256 L-77.9 257.1Z M-77.6 260.3 L-69.5 259.2 L-69.3 261.3 L-77.4 262.4Z');

        // the helmet's shadow on the chest
        const shadow = context.createRadialGradient(0, 178, 10, 0, 178, 80);
        shadow.addColorStop(0, 'rgba(6, 10, 18, 0.6)');
        shadow.addColorStop(1, 'rgba(6, 10, 18, 0)');
        context.fillStyle = shadow;
        context.fill(new Path2D('M-76 174 C-40 166 40 166 76 174 L68.4 250 L-68.4 250Z'));
    }

    private paintBelt(context: CanvasRenderingContext2D): void {
        this.plate(context, -72, 72, 'M0 427.4 L71.8 427.4 C61 442.2 43.1 474 36.4 511 L24.5 538.5 L0 541.7 L-24.5 538.5 L-36.4 511 C-43.1 474 -61 442.2 -71.8 427.4 L0 427.4Z');
        this.line(context, 'M-14.9 492 L14.9 492 L22.2 507.8 L13.6 538.5 M-14.9 492 L-22.2 507.8 L-13.6 538.5');
        this.plate(context, -77, 77, 'M0 384.1 L76 378.8 L77 423.2 L0 429.5 L-77 423.2 L-76 378.8 L0 384.1Z');

        for (const x of [-27, -13.5, 1, 14.5]) {
            this.plate(context, x, x + 12, `M${x} 392 L${x + 12} 392 L${x + 12} 422 L${x} 422Z`);
        }

        for (const side of [1, -1]) {
            context.save();
            context.scale(side, 1);
            this.plate(context, 56, 76, 'M57.5 380 L75.8 382 L75.9 424 L56.3 426Z');
            this.plate(context, 30, 55, 'M31.3 374 L55.3 374 L55 438 L29.9 440Z');
            this.line(context, 'M35.8 386 L50.1 386 L49.5 416 L35.3 416Z');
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
