import { translate, type Replacements } from '$lib/translate';
import type { PlayerProps, SlideKind, WrappedStory } from './types';

/** How long a slide shows before the next one, in milliseconds. */
export const SLIDE_MS = 7000;

/** The intro holds a little longer, for its crawl. */
export const INTRO_MS = 9000;

/** The nine saga films run about 22 hours, end to end. */
export const SAGA_HOURS = 22;

/**
 * The story player: which slides this year has, which one is showing, and how far through it
 * the timer is. The component feeds it time with advance(); the last slide stays until closed.
 */
export class WrappedStoryViewModel {
    index = $state(0);
    elapsed = $state(0);
    is_paused = $state(false);
    /** True while a finger or the mouse is held down on the story. */
    is_held = $state(false);
    /** Goes up on every slide change, so a slide's animations start over even on a replay. */
    jumps = $state(0);

    readonly slides: SlideKind[];

    private readonly numbers: Intl.NumberFormat;

    constructor(private readonly props: PlayerProps) {
        this.slides = slidesFor(props.story);
        this.numbers = new Intl.NumberFormat(props.locale || 'en', { maximumFractionDigits: 0 });
    }

    get story(): WrappedStory {
        return this.props.story;
    }

    get close_url(): string {
        return this.props.close_url;
    }

    get slide(): SlideKind {
        return this.slides[this.index];
    }

    get is_last(): boolean {
        return this.index === this.slides.length - 1;
    }

    get duration(): number {
        return this.slide === 'intro' ? INTRO_MS : SLIDE_MS;
    }

    /** How far through each slide the story is, 0 to 1, for the progress bars. */
    progressOf(index: number): number {
        if (index < this.index) {
            return 1;
        }

        if (index > this.index) {
            return 0;
        }

        return this.is_last ? 1 : Math.min(this.elapsed / this.duration, 1);
    }

    advance(ms: number): void {
        if (this.is_paused || this.is_held || this.is_last) {
            return;
        }

        this.elapsed += ms;

        if (this.elapsed >= this.duration) {
            this.next();
        }
    }

    next(): void {
        if (!this.is_last) {
            this.go(this.index + 1);
        }
    }

    previous(): void {
        this.go(Math.max(this.index - 1, 0));
    }

    replay(): void {
        this.go(0);
        this.is_paused = false;
    }

    go(index: number): void {
        this.index = Math.min(Math.max(index, 0), this.slides.length - 1);
        this.elapsed = 0;
        this.jumps++;
    }

    togglePause(): void {
        this.is_paused = !this.is_paused;
    }

    t(key: string, replace: Replacements = {}, count: number | null = null): string {
        return translate([this.props.messages], key, replace, count);
    }

    number(value: number): string {
        return this.numbers.format(value);
    }

    money(value: number): string {
        return `$${this.number(value)}`;
    }

    /** How many times the troops' hours would get through the whole saga. */
    get saga_viewings(): number {
        return Math.floor(this.story.hours / SAGA_HOURS);
    }
}

/**
 * The slides worth showing for this year: a slide with nothing to say is left out.
 */
export function slidesFor(story: WrappedStory): SlideKind[] {
    const slides: SlideKind[] = ['intro', 'troops'];

    if (story.hours > 0) {
        slides.push('hours');
    }

    if (story.funds > 0 || story.charities.length > 0) {
        slides.push('charity');
    }

    slides.push('calendar');

    if (story.costumes.length > 0) {
        slides.push('costumes');
    }

    if (story.event_types.length > 1) {
        slides.push('event_types');
    }

    if (story.squad.length > 0) {
        slides.push('squad');
    }

    if (story.milestones.length > 0 || story.awards.length > 0) {
        slides.push('milestones');
    }

    slides.push('standing', 'garrison', 'summary', 'holidays');

    return slides;
}
