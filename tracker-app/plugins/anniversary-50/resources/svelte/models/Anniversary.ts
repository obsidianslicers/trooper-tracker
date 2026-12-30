import { ease } from './easing';
import { NightSky } from './NightSky';
import { CUES, TrenchRun } from './TrenchRun';

type Action = 'skip' | 'replay' | 'pause' | 'off' | 'on';

const SEEN = 'tracker-anniversary-seen';
const OFF = 'tracker-anniversary-off';
const FRAME_MS = 1000 / 30;
const LONGEST_STEP = 0.05;
const LONGEST_TIMEOUT_MS = 2 ** 31 - 1;

export function installAnniversary(document: Document): Anniversary | null {
    return document.documentElement.dataset.anniversaryDate ? new Anniversary(document).start() : null;
}

/** Runs the entrance and the moving background, and the footer's buttons for them. */
export class Anniversary {
    private readonly root: HTMLElement;

    private readonly date: string;

    private readonly reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

    private readonly sky = new NightSky();

    private readonly trench_run = new TrenchRun();

    /** Seconds into the entrance, or null when it isn't playing. */
    private at: number | null = null;

    private last = 0;

    private frame = 0;

    private paused = false;

    constructor(private readonly document: Document) {
        this.root = document.documentElement;
        this.date = this.root.dataset.anniversaryDate ?? '';
    }

    start(): this {
        this.document.addEventListener('click', (event) => this.onClick(event));
        this.document.addEventListener('keydown', () => this.finish());
        this.document.addEventListener('visibilitychange', () => this.endIfOver());
        this.reduced.addEventListener('change', () => this.onReducedMotion());
        window.addEventListener('resize', () => this.paint(0));
        this.scheduleEnd();

        if (this.root.dataset.anniversaryEntrance === 'waiting') {
            this.enter();
        } else {
            this.run();
        }

        return this;
    }

    private get isOn(): boolean {
        return this.root.dataset.anniversary !== undefined;
    }

    private get isStill(): boolean {
        return this.at === null && (this.paused || this.reduced.matches);
    }

    private enter(): void {
        this.remember(SEEN);
        this.root.dataset.anniversaryEntrance = 'playing';
        this.at = 0;
        this.run();
    }

    private finish(): void {
        if (this.at === null) {
            return;
        }

        this.at = null;
        delete this.root.dataset.anniversaryEntrance;
        this.opacity('.anniversary-stage', 1);
        this.opacity('.anniversary-years', 0);
        this.paint(0);
    }

    private run(): void {
        cancelAnimationFrame(this.frame);
        this.last = performance.now();
        this.paint(0);
        this.next();
    }

    private next(): void {
        if (this.isOn && !this.isStill) {
            this.frame = requestAnimationFrame((now) => this.tick(now));
        }
    }

    private tick(now: number): void {
        const elapsed = now - this.last;

        // the background moves slowly enough for half the frames
        if (this.at !== null || elapsed >= FRAME_MS) {
            this.last = now;
            this.paint(Math.min(Math.max(0, elapsed) / 1000, LONGEST_STEP));
        }

        this.next();
    }

    private paint(seconds: number): void {
        if (!this.isOn) {
            return;
        }

        if (this.at !== null) {
            this.at += seconds;
            this.entrance(this.at);
        }

        // the stage covers the sky until it starts to fade
        if (this.at === null || this.at >= CUES.fade) {
            this.on('.anniversary-sky', (context, width, height) => this.sky.draw(context, width, height, seconds));
        }
    }

    private entrance(at: number): void {
        if (at >= CUES.end) {
            this.finish();

            return;
        }

        const leaving = ease(CUES.fade, CUES.end, at);

        if (leaving > 0) {
            this.root.dataset.anniversaryEntrance = 'arriving';
        }

        this.opacity('.anniversary-stage', 1 - leaving);
        this.opacity('.anniversary-years', ease(CUES.fifty + 1.2, CUES.fifty + 1.8, at) * (1 - leaving));
        this.on('.anniversary-stage', (context, width, height, detail) => {
            this.trench_run.draw(context, width, height, at, detail);
        });
    }

    private opacity(selector: string, opacity: number): void {
        this.document.querySelector<HTMLElement>(selector)?.style.setProperty('opacity', String(opacity));
    }

    private on(
        selector: string,
        draw: (context: CanvasRenderingContext2D, width: number, height: number, detail: number) => void,
    ): void {
        const canvas = this.document.querySelector<HTMLCanvasElement>(selector);
        const context = canvas?.getContext('2d');

        if (!canvas || !context) {
            return;
        }

        const detail = Math.min(2, window.devicePixelRatio || 1);
        const width = window.innerWidth;
        const height = window.innerHeight;

        if (canvas.width !== Math.round(width * detail) || canvas.height !== Math.round(height * detail)) {
            canvas.width = Math.round(width * detail);
            canvas.height = Math.round(height * detail);
        }

        context.setTransform(detail, 0, 0, detail, 0, 0);
        draw(context, width, height, detail);
    }

    private onClick(event: Event): void {
        const button = (event.target as Element | null)?.closest<HTMLElement>('[data-anniversary-action]');
        const action = button?.dataset.anniversaryAction as Action | undefined;

        this.finish();

        if (action === 'replay') {
            window.scrollTo(0, 0);
            this.enter();
        } else if (action === 'pause') {
            this.paused = !this.paused;
            button?.setAttribute('aria-pressed', String(this.paused));
            this.run();
        } else if (action === 'off') {
            this.remember(OFF);
            this.stop();
        } else if (action === 'on') {
            this.forget(OFF);
            this.root.dataset.anniversary = 'on';
            this.run();
        }
    }

    private onReducedMotion(): void {
        this.finish();
        this.run();
    }

    private stop(): void {
        this.finish();
        delete this.root.dataset.anniversary;
        cancelAnimationFrame(this.frame);
    }

    private get endsAt(): number {
        return Number(this.root.dataset.anniversaryEndsAt ?? 0);
    }

    /** A page left open past midnight goes back to normal. */
    private scheduleEnd(): void {
        if (this.endsAt > 0) {
            const wait = Math.min(Math.max(0, this.endsAt - Date.now()), LONGEST_TIMEOUT_MS);
            window.setTimeout(() => this.endIfOver(), wait);
        }
    }

    private endIfOver(): void {
        if (this.endsAt > 0 && Date.now() >= this.endsAt) {
            this.stop();
            this.document.querySelector('.anniversary-controls')?.remove();
        }
    }

    // Storage can be blocked: the entrance then plays on every page load, and "off" lasts for the page.
    private remember(name: string): void {
        try {
            localStorage.setItem(name, this.date);
        } catch {
            console.warn('The celebration could not save this choice in the browser.');
        }
    }

    private forget(name: string): void {
        try {
            localStorage.removeItem(name);
        } catch {
            console.warn('The celebration could not save this choice in the browser.');
        }
    }
}
