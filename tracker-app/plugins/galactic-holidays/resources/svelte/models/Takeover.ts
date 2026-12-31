import { ease } from './easing';
import { SHOWS, type Show } from './shows';

type Action = 'skip' | 'replay' | 'pause' | 'off' | 'on';

const SEEN = 'tracker-takeover-seen';
const OFF = 'tracker-takeover-off';
const FRAME_MS = 1000 / 30;
const LONGEST_STEP = 0.05;
// An entrance over the trooper's own page waits this long at most for Svelte to draw it.
const PAGE_WAIT_MS = 4000;
const LONGEST_TIMEOUT_MS = 2 ** 31 - 1;

export function installTakeover(document: Document): Takeover | null {
    const root = document.documentElement;
    const day = root.dataset.takeoverDay;

    return day && SHOWS[day] ? new Takeover(document, day, SHOWS[day](root)).start() : null;
}

/** Runs the day's entrance and moving background, and the footer's buttons for them. */
export class Takeover {
    private readonly root: HTMLElement;

    private readonly key: string;

    private readonly reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

    /** Seconds into the entrance, or null when it isn't playing. */
    private at: number | null = null;

    private last = 0;

    private frame = 0;

    private paused = false;

    constructor(
        private readonly document: Document,
        private readonly day: string,
        private readonly show: Show,
    ) {
        this.root = document.documentElement;
        this.key = `${this.root.dataset.takeoverDate}${day}`;
    }

    start(): this {
        this.document.addEventListener('click', (event) => this.onClick(event));
        this.document.addEventListener('keydown', () => this.finish());
        this.document.addEventListener('visibilitychange', () => this.endIfOver());
        this.reduced.addEventListener('change', () => this.onReducedMotion());
        window.addEventListener('resize', () => this.paint(0));
        this.scheduleEnd();

        if (this.root.dataset.takeover) {
            this.takeOver();
        }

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

    private takeOver(): void {
        this.root.dataset.takeover = this.day;
        this.show.begin?.();
    }

    private giveBack(): void {
        delete this.root.dataset.takeover;
        this.show.end?.();
    }

    private enter(): void {
        this.remember(SEEN);

        if (this.show.takes_over_at > 0) {
            this.giveBack();
        } else {
            this.takeOver();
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
        this.show.settle?.();
        this.opacity('.takeover-stage', 1);
        this.opacity('.takeover-words', 0);
        this.takeOver();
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

        this.on('.takeover-backdrop', (context, width, height) => {
            this.show.drawBackdrop(context, width, height, seconds, this.at);
        });
    }

    private entrance(at: number): void {
        if (at >= this.show.length) {
            this.finish();

            return;
        }

        if (this.root.dataset.takeover === undefined && at >= this.show.takes_over_at) {
            this.takeOver();
        }

        if (at >= this.show.arrives_at) {
            this.root.dataset.entrance = 'arriving';
        }

        this.opacity('.takeover-words', this.show.wordsAt(at));
        this.opacity('.takeover-stage', 1 - ease(this.show.arrives_at, this.show.length, at));
        this.on('.takeover-stage', (context, width, height, detail) => {
            this.show.drawStage?.(context, width, height, at, detail);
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

    private whenPageIsDrawn(then: () => void): void {
        const deadline = performance.now() + PAGE_WAIT_MS;
        const check = (): void => {
            const loading = this.show.takes_over_at > 0 && this.document.getElementById('app-loading');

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
            this.takeOver();
            this.run();
        }
    }

    private onReducedMotion(): void {
        this.finish();
        this.run();
    }

    private stop(): void {
        this.finish();
        this.giveBack();
        cancelAnimationFrame(this.frame);
    }

    private get endsAt(): number {
        return Number(this.root.dataset.takeoverEndsAt ?? 0);
    }

    /** A page left open past midnight goes back to the trooper's own theme. */
    private scheduleEnd(): void {
        if (this.endsAt > 0) {
            const wait = Math.min(Math.max(0, this.endsAt - Date.now()), LONGEST_TIMEOUT_MS);
            window.setTimeout(() => this.endIfOver(), wait);
        }
    }

    private endIfOver(): void {
        if (this.endsAt > 0 && Date.now() >= this.endsAt) {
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
