import { ease } from './easing';
import { ImperialCorridor } from './ImperialCorridor';
import { Interference, SEIZED_AT } from './Interference';
import { jumpSpeed, Starfield } from './Starfield';

type Day = 'fourth' | 'fifth';
type Action = 'skip' | 'replay' | 'pause' | 'off' | 'on';

const SEEN = 'tracker-takeover-seen';
const OFF = 'tracker-takeover-off';
const LENGTH: Record<Day, number> = { fourth: 3.4, fifth: 4.2 };
const FRAME_MS = 1000 / 30;
// The Fifth breaks up the trooper's own page, so it waits this long at most for Svelte to draw it.
const PAGE_WAIT_MS = 4000;
const LONGEST_TIMEOUT_MS = 2 ** 31 - 1;

export function installTakeover(document: Document): Takeover | null {
    const day = document.documentElement.dataset.takeoverDay as Day | undefined;

    return day ? new Takeover(document, day).start() : null;
}

/** Runs the day's entrance and moving background, and the footer's buttons for them. */
export class Takeover {
    private readonly root: HTMLElement;

    private readonly key: string;

    private readonly reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

    private readonly backdrop: { draw: Starfield['draw'] };

    private readonly interference: Interference;

    private at: number | null = null;

    private last = 0;

    private frame = 0;

    private paused = false;

    constructor(
        private readonly document: Document,
        private readonly day: Day,
    ) {
        this.root = document.documentElement;
        this.key = `${this.root.dataset.takeoverDate}${day}`;
        this.backdrop = day === 'fourth' ? new Starfield() : new ImperialCorridor();
        this.interference = new Interference(this.root);
    }

    start(): this {
        this.document.addEventListener('click', (event) => this.onClick(event));
        this.document.addEventListener('keydown', () => this.finish());
        this.document.addEventListener('visibilitychange', () => this.endIfOver());
        this.reduced.addEventListener('change', () => this.onReducedMotion());
        window.addEventListener('resize', () => this.paint(0));
        this.scheduleEnd();

        if (this.root.dataset.entrance === 'waiting') {
            this.whenPageIsDrawn(() => this.enter());
        } else {
            this.run();
        }

        return this;
    }

    private get isOn(): boolean {
        return this.root.dataset.takeover !== undefined || this.at !== null;
    }

    private get isStill(): boolean {
        return this.at === null && (this.paused || this.reduced.matches);
    }

    private enter(): void {
        this.remember(SEEN);

        if (this.day === 'fifth') {
            delete this.root.dataset.takeover;
        } else {
            this.root.dataset.takeover = this.day;
        }

        this.root.dataset.entrance = 'playing';
        this.at = 0;
        this.run();
    }

    private finish(): void {
        if (this.at === null) {
            return;
        }

        this.at = null;
        this.interference.calm();
        this.words(0);
        this.root.dataset.takeover = this.day;
        delete this.root.dataset.entrance;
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

        // the settled background moves slowly enough for half the frames
        if (this.at !== null || elapsed >= FRAME_MS) {
            this.last = now;
            this.paint(Math.min(elapsed / 1000, 0.05));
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

        this.on('.takeover-backdrop', (context, width, height) => {
            const jump = this.day === 'fourth' && this.at !== null ? jumpSpeed(this.at) : 0;
            this.backdrop.draw(context, width, height, seconds, jump);
        });
    }

    private entrance(at: number): void {
        if (at >= LENGTH[this.day]) {
            this.finish();

            return;
        }

        if (this.day === 'fourth') {
            this.words(ease(1.1, 1.5, at) * (1 - ease(2.7, 3.1, at)));

            if (at > 2.8) {
                this.root.dataset.entrance = 'arriving';
            }

            return;
        }

        if (at >= SEIZED_AT) {
            this.root.dataset.takeover = this.day;
        }

        this.words(ease(2.1, 2.4, at) * (1 - ease(3.2, 3.6, at)));
        this.on('.takeover-static', (context, width, height) => {
            this.interference.draw(context, width, height, at);
        });
    }

    private words(opacity: number): void {
        this.document.querySelector<HTMLElement>('.takeover-words')?.style.setProperty('opacity', String(opacity));
    }

    private on(
        selector: string,
        draw: (context: CanvasRenderingContext2D, width: number, height: number) => void,
    ): void {
        const canvas = this.document.querySelector<HTMLCanvasElement>(selector);
        const context = canvas?.getContext('2d');

        if (!canvas || !context) {
            return;
        }

        const ratio = Math.min(2, window.devicePixelRatio || 1);
        const width = window.innerWidth;
        const height = window.innerHeight;

        if (canvas.width !== Math.round(width * ratio) || canvas.height !== Math.round(height * ratio)) {
            canvas.width = Math.round(width * ratio);
            canvas.height = Math.round(height * ratio);
        }

        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        draw(context, width, height);
    }

    private whenPageIsDrawn(then: () => void): void {
        const deadline = performance.now() + PAGE_WAIT_MS;
        const check = (): void => {
            const loading = this.day === 'fifth' && this.document.getElementById('app-loading');

            if (loading && performance.now() < deadline) {
                requestAnimationFrame(check);
            } else {
                then();
            }
        };

        check();
    }

    private onClick(event: Event): void {
        const button = (event.target as Element | null)?.closest<HTMLElement>('[data-takeover-action]');
        const action = button?.dataset.takeoverAction as Action | undefined;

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
            this.root.dataset.takeover = this.day;
            this.run();
        }
    }

    private onReducedMotion(): void {
        this.finish();
        this.run();
    }

    private stop(): void {
        this.finish();
        delete this.root.dataset.takeover;
        cancelAnimationFrame(this.frame);
    }

    /** A page left open past midnight goes back to the trooper's own theme. */
    private scheduleEnd(): void {
        const ends_at = Number(this.root.dataset.takeoverEndsAt ?? 0);

        if (ends_at > 0) {
            window.setTimeout(() => this.endIfOver(), Math.min(Math.max(0, ends_at - Date.now()), LONGEST_TIMEOUT_MS));
        }
    }

    private endIfOver(): void {
        const ends_at = Number(this.root.dataset.takeoverEndsAt ?? 0);

        if (ends_at > 0 && Date.now() >= ends_at) {
            this.stop();
            this.document.querySelector('.takeover-controls')?.remove();
        }
    }

    // Storage can be blocked: the entrance then plays on every page load, and "off" lasts for the page.
    private remember(name: string): void {
        try {
            localStorage.setItem(name, this.key);
        } catch {
            console.warn('The takeover could not save this choice in the browser.');
        }
    }

    private forget(name: string): void {
        try {
            localStorage.removeItem(name);
        } catch {
            console.warn('The takeover could not save this choice in the browser.');
        }
    }
}
