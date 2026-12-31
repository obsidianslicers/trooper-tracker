/** Width of the picture when the trooper is 1 tall. */
const WIDTH = 0.52;
const BLACK = '#0c0f14';
const CHARCOAL = '#30363f';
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
            this.paintTorso(context);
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
        this.fill(context, BLACK, 'M4 520 L96 520 C98 640 92 720 88 760 L86 930 L30 930 L24 740 C10 660 4 600 4 520Z');

        // the two stripes down the outside of the thigh carry on down the shin
        this.plate(context, 8, 104, 'M9 556 C34 540 80 536 101 548 C106 606 100 660 92 700 C70 710 42 710 26 702 C14 652 8 606 9 556Z', [
            'M74 536 L82 536 L77 712 L70 712Z M90 536 L98 536 L89 712 L82 712Z',
        ]);
        this.plate(context, 16, 102, 'M24 742 C46 732 74 732 94 742 C103 790 97 852 87 902 L34 902 C22 852 16 792 24 742Z', [
            'M77 732 L84 732 L78 904 L71 904Z M91 732 L98 732 L88 904 L82 904Z',
        ]);
        this.line(context, 'M54 770 L57 898');
        // knee, blue along its lower curve
        this.plate(context, 24, 96, 'M31 706 C48 696 74 696 89 706 L93 742 C84 764 72 772 60 772 C48 772 36 764 27 742Z', [
            'M26 734 C36 754 48 761 60 761 C72 761 84 754 94 734 L94 776 L26 776Z',
        ]);
        // boot, with the strap over the foot and its disc
        this.plate(context, 22, 108, 'M32 904 L88 904 C92 934 106 956 107 984 L24 984 C22 956 28 934 32 904Z');
        this.line(context, 'M28 942 C50 930 76 930 97 942 M26 956 C50 944 80 944 102 956 M61 958 L63 984');
        this.disc(context, 93, 948, 7, GREY);
        this.disc(context, 93, 948, 5, WHITE);
        this.fill(context, GREY, 'M23 984 L108 984 L108 996 L23 996Z');
    }

    private paintArm(context: CanvasRenderingContext2D): void {
        this.fill(context, BLACK, 'M112 214 L160 214 C186 300 200 420 204 548 L160 548 C150 440 132 320 112 214Z');

        // white upper arm and elbow, then the forearm with its band at the wrist
        this.plate(context, 126, 190, 'M130 280 C148 272 172 272 184 280 C192 318 194 346 192 374 C174 382 156 382 142 376 C136 344 130 316 130 280Z');
        this.plate(context, 148, 198, 'M150 386 C164 380 184 380 196 386 L198 404 C184 410 166 410 153 404Z');
        this.plate(context, 142, 210, 'M146 412 C162 402 188 402 202 412 C210 440 210 474 204 508 C188 516 170 516 158 510 C150 476 144 440 146 412Z', [
            'M150 478 C168 486 190 486 210 477 L208 498 C190 507 170 507 154 499Z',
        ]);
        this.fill(context, BLACK, 'M158 512 L205 512 C213 534 211 564 201 580 C187 590 170 586 164 572 C158 552 156 530 158 512Z');
        this.plate(context, 164, 206, 'M166 517 C178 513 194 513 204 517 L205 540 L188 554 L168 542Z');
        // the shoulder is blue all over, a teardrop squared off at the bottom
        this.plate(context, 98, 198, 'M100 206 C124 184 162 186 180 214 C195 240 197 270 191 302 C170 311 146 310 128 301 C117 266 106 236 100 206Z', [
            'M90 170 H210 V320 H90Z',
        ]);
        this.line(context, 'M124 288 C146 297 170 298 193 289');
    }

    private paintTorso(context: CanvasRenderingContext2D): void {
        this.fill(context, BLACK, 'M-104 196 L104 196 C112 300 104 420 102 540 L-102 540 C-104 420 -112 300 -104 196Z');

        // abdomen, with a column of holes on each side
        this.plate(context, -100, 100, 'M-94 330 C-40 344 40 344 94 330 C98 370 94 410 90 450 C40 460 -40 460 -90 450 C-94 410 -98 370 -94 330Z');
        this.line(context, 'M-40 340 L-36 456 M40 340 L36 456 M-94 388 C-74 393 -56 395 -38 396 M94 388 C74 393 56 395 38 396');

        for (const y of [366, 386, 406, 426]) {
            this.disc(context, -24, y, 4, BLACK);
            this.disc(context, 24, y, 4, BLACK);
        }

        // breastplate: the blue pillar widens from the neck, and two white blocks make it an A
        this.plate(context, -124, 124, 'M-112 204 C-84 184 -46 178 0 178 C46 178 84 184 112 204 C122 244 118 296 102 336 C80 344 56 348 34 349 L28 338 L-28 338 L-34 349 C-56 348 -80 344 -102 336 C-118 296 -122 244 -112 204Z', [
            'M-12 176 L12 176 L30 350 L-30 350Z',
        ]);
        this.fill(context, WHITE, 'M-12 290 L12 290 L13 300 L-13 300Z M-14 312 L14 312 L16 338 L-16 338Z');
        this.line(context, 'M-114 262 C-80 300 -46 306 -26 304 M114 262 C80 300 46 306 26 304');

        // the helmet's shadow on the chest
        const shadow = context.createRadialGradient(0, 178, 10, 0, 178, 92);
        shadow.addColorStop(0, 'rgba(6, 10, 18, 0.7)');
        shadow.addColorStop(1, 'rgba(6, 10, 18, 0)');
        context.fillStyle = shadow;
        context.fill(new Path2D('M-100 192 C-50 178 50 178 100 192 L90 262 L-90 262Z'));
    }

    private paintBelt(context: CanvasRenderingContext2D): void {
        this.plate(context, -100, 100, 'M-96 486 C-40 498 40 498 96 486 C100 510 98 530 92 544 C66 548 48 558 34 584 C22 602 -22 602 -34 584 C-48 558 -66 548 -92 544 C-98 530 -100 510 -96 486Z');
        this.plate(context, -106, 106, 'M-102 446 C-40 458 40 458 102 446 L104 488 C40 500 -40 500 -104 488Z');

        for (const x of [-96, -72, -48, -24, 2, 26, 50, 74]) {
            this.plate(context, x, x + 21, `M${x} 460 L${x + 21} 460 L${x + 21} 487 L${x} 487Z`);
        }
    }

    /** White dome with its fin, the T-shaped visor, the grille under it, and blue from the chin to the crown. */
    private paintHelmet(context: CanvasRenderingContext2D): void {
        this.fill(context, BLACK, 'M-46 158 L46 158 L56 194 C30 202 -30 202 -56 194Z');

        // drawn as one shell: dome, narrower cheeks, and a jaw that flares out again
        this.plate(context, -72, 72, 'M0 6 C44 6 68 34 69 78 C69 96 66 108 65 120 L73 158 C64 172 44 180 24 183 L-24 183 C-44 180 -64 172 -73 158 L-65 120 C-66 108 -69 96 -69 78 C-68 34 -44 6 0 6Z', [
            'M-24 0 L24 0 C29 28 25 54 17 84 L-17 84 C-25 54 -29 28 -24 0Z',
            'M-8 160 L8 160 L9 186 L-9 186Z',
        ]);
        // the fin stands proud of the dome and stays white
        this.plate(context, -7, 7, 'M-6 4 C-5 -1 5 -1 6 4 L5 66 L-5 66Z');

        // brow, then the visor: the eyes slope down to a stem that runs to the grille
        this.fill(context, BLACK, 'M-68 74 C-34 60 34 60 68 74 L67 84 C34 71 -34 71 -67 84Z');
        const visor = 'M-60 86 C-32 76 32 76 60 86 C63 98 60 108 54 113 C38 112 22 116 13 125 L11 146 L-11 146 L-13 125 C-22 116 -38 112 -54 113 C-60 108 -63 98 -60 86Z';
        const glass = context.createLinearGradient(-50, 78, 40, 130);
        glass.addColorStop(0, '#05070a');
        glass.addColorStop(0.3, '#1b2836');
        glass.addColorStop(0.42, '#0a0e14');
        glass.addColorStop(0.75, '#0a0e14');
        glass.addColorStop(0.86, '#2b3d50');
        glass.addColorStop(1, '#05070a');
        this.fill(context, glass, visor);
        context.strokeStyle = BLACK;
        context.lineWidth = 3;
        context.stroke(new Path2D(visor));

        // the grille: a dark arch with its teeth
        this.fill(context, CHARCOAL, 'M-15 142 L15 142 C26 146 36 154 43 165 L31 168 C22 161 12 159 0 159 C-12 159 -22 161 -31 168 L-43 165 C-36 154 -26 146 -15 142Z');
        this.fill(context, WHITE, 'M-2 144 L2 144 L2 157 L-2 157Z M-13 145 L-9 144 L-10 157 L-14 158Z M13 145 L9 144 L10 157 L14 158Z M-24 150 L-20 148 L-23 159 L-27 161Z M24 150 L20 148 L23 159 L27 161Z');

        for (const side of [1, -1]) {
            context.save();
            context.scale(side, 1);
            // ear cap, the nine marks on the cheek, and the filter at the jaw
            this.fill(context, CHARCOAL, 'M66 78 C73 78 77 84 77 94 L77 112 C77 120 73 125 67 125Z');

            for (let mark = 0; mark < 9; mark++) {
                const y = 121 + mark * 3.6;
                this.fill(context, DEEP_BLUE, `M${50 + mark * 0.7} ${y} l10 -1.4 l0.4 2 l-10 1.4Z`);
            }

            this.disc(context, 50, 169, 8, GREY);
            this.disc(context, 50, 169, 5.5, BLACK);
            context.restore();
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
