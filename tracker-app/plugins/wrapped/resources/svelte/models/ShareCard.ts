import type { WrappedStoryViewModel } from './WrappedStoryViewModel.svelte';

/** A story image is 9:16, the size phone story apps expect. */
export const CARD_WIDTH = 1080;
export const CARD_HEIGHT = 1920;

export interface CardStat {
    label: string;
    value: string;
    /** Takes the whole row: names can be long. */
    is_wide: boolean;
}

/** Everything drawn on the shared image, already translated. */
export interface ShareCard {
    year: number;
    title: string;
    name: string;
    stats: CardStat[];
    tagline: string;
    footer: string;
    filename: string;
}

export function shareCardFor(vm: WrappedStoryViewModel): ShareCard {
    const story = vm.story;
    const stats: CardStat[] = [
        { label: vm.t('Troops'), value: vm.number(story.troops), is_wide: false },
        { label: vm.t('Hours'), value: vm.number(story.hours), is_wide: false },
    ];
    const add = (label: string, value: string | undefined, is_wide = true): void => {
        if (value) {
            stats.push({ label: vm.t(label), value, is_wide });
        }
    };

    add('Raised', story.funds > 0 ? vm.money(story.funds) : undefined, false);
    add('Busiest month', story.busiest_month?.label, false);
    add('Top armor', story.costumes[0]?.name);
    add('Wingmate', story.squad[0]?.name);

    return {
        year: story.year,
        title: vm.t(':year Wrapped', { year: story.year }),
        name: story.trooper_name,
        stats,
        tagline: vm.t('May the Force be with you in :year.', { year: story.year + 1 }),
        footer: story.tracker_name,
        filename: `wrapped-${story.year}.png`,
    };
}

/** A fixed pseudo-random sequence, so the same year always draws the same sky. */
function stars(seed: number): () => number {
    let value = seed;

    return () => {
        value = (value * 16807) % 2147483647;

        return value / 2147483647;
    };
}

function fit(ctx: CanvasRenderingContext2D, text: string, size: number, font: string): void {
    let px = size;
    ctx.font = `700 ${px}px ${font}`;

    while (px > 24 && ctx.measureText(text).width > CARD_WIDTH - 160) {
        px -= 4;
        ctx.font = `700 ${px}px ${font}`;
    }
}

function drawSky(ctx: CanvasRenderingContext2D, year: number): void {
    const sky = ctx.createLinearGradient(0, 0, 0, CARD_HEIGHT);
    sky.addColorStop(0, '#02040c');
    sky.addColorStop(0.6, '#0b1430');
    sky.addColorStop(1, '#1a0b2e');
    ctx.fillStyle = sky;
    ctx.fillRect(0, 0, CARD_WIDTH, CARD_HEIGHT);

    const random = stars(year);
    const cx = CARD_WIDTH / 2;
    const cy = 640;

    for (let index = 0; index < 220; index++) {
        const angle = random() * Math.PI * 2;
        const from = 60 + random() * 900;
        const length = 20 + random() * 140;
        ctx.strokeStyle = `rgba(${index % 3 === 0 ? '120, 190, 255' : '255, 255, 255'}, ${0.25 + random() * 0.6})`;
        ctx.lineWidth = 1 + random() * 2.5;
        ctx.beginPath();
        ctx.moveTo(cx + Math.cos(angle) * from, cy + Math.sin(angle) * from);
        ctx.lineTo(cx + Math.cos(angle) * (from + length), cy + Math.sin(angle) * (from + length));
        ctx.stroke();
    }
}

function drawBlade(ctx: CanvasRenderingContext2D, from: number, to: number, y: number, glow: string): void {
    const hilt = from < to ? from - 70 : from;
    ctx.save();
    ctx.fillStyle = '#9aa3ad';
    ctx.fillRect(hilt, y - 9, 70, 26);
    ctx.fillStyle = '#3a4048';
    ctx.fillRect(hilt + 12, y - 9, 8, 26);
    ctx.fillRect(hilt + 34, y - 9, 8, 26);
    ctx.shadowColor = glow;
    ctx.shadowBlur = 36;
    ctx.fillStyle = glow;
    ctx.fillRect(Math.min(from, to), y - 4, Math.abs(to - from), 16);
    ctx.shadowBlur = 12;
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(Math.min(from, to), y, Math.abs(to - from), 8);
    ctx.restore();
}

/** Two sabers, Jedi blue and Sith red, meeting in a clash of sparks. */
function drawDuel(ctx: CanvasRenderingContext2D, y: number): void {
    const middle = CARD_WIDTH / 2;
    drawBlade(ctx, 170, middle - 6, y, '#3fa9ff');
    drawBlade(ctx, CARD_WIDTH - 170, middle + 6, y, '#ff3b3b');
    const spark = ctx.createRadialGradient(middle, y + 4, 0, middle, y + 4, 70);
    spark.addColorStop(0, 'rgba(255, 255, 255, 1)');
    spark.addColorStop(0.3, 'rgba(255, 220, 140, 0.8)');
    spark.addColorStop(1, 'rgba(255, 160, 60, 0)');
    ctx.fillStyle = spark;
    ctx.fillRect(middle - 70, y - 66, 140, 140);
}

const SHORT_ROW = 170;
const WIDE_ROW = 150;
/** The stats panel sits in the middle of the space between the sabers and the tagline. */
const PANEL_SPACE_TOP = 720;
const PANEL_SPACE_BOTTOM = 1600;
const PANEL_PADDING = 90;

interface PlacedStat {
    stat: CardStat;
    x: number;
    /** From the top of the first row. */
    y: number;
}

/**
 * Two short stats share a row; a wide one takes a row of its own, after any short one left
 * alone on the row before it.
 */
export function layoutStats(stats: CardStat[]): { placed: PlacedStat[]; height: number } {
    const placed: PlacedStat[] = [];
    let y = 0;
    let column = 0;

    for (const stat of stats) {
        if (stat.is_wide) {
            if (column === 1) {
                y += SHORT_ROW;
                column = 0;
            }

            placed.push({ stat, x: 140, y });
            y += WIDE_ROW;
            continue;
        }

        placed.push({ stat, x: column === 0 ? 140 : CARD_WIDTH / 2 + 20, y });

        if (column === 1) {
            y += SHORT_ROW;
        }

        column = 1 - column;
    }

    return { placed, height: y + (column === 1 ? SHORT_ROW : 0) };
}

function drawPanel(ctx: CanvasRenderingContext2D, top: number, height: number): void {
    ctx.save();
    ctx.fillStyle = 'rgba(10, 16, 32, 0.82)';
    ctx.strokeStyle = 'rgba(160, 190, 230, 0.55)';
    ctx.lineWidth = 3;
    ctx.shadowColor = 'rgba(63, 169, 255, 0.5)';
    ctx.shadowBlur = 40;
    ctx.beginPath();
    ctx.roundRect(90, top, CARD_WIDTH - 180, height, 28);
    ctx.fill();
    ctx.stroke();
    ctx.restore();
}

function drawStats(ctx: CanvasRenderingContext2D, stats: CardStat[], font: string): void {
    const { placed, height } = layoutStats(stats);
    const panel_height = height + PANEL_PADDING - 10;
    const top = Math.round(
        PANEL_SPACE_TOP + (PANEL_SPACE_BOTTOM - PANEL_SPACE_TOP - panel_height) / 2,
    );
    drawPanel(ctx, top, panel_height);

    for (const { stat, x, y } of placed) {
        const baseline = top + PANEL_PADDING + y;
        ctx.textAlign = 'left';
        ctx.fillStyle = '#8fb3e0';
        ctx.font = `400 34px ${font}`;
        ctx.fillText(stat.label.toUpperCase(), x, baseline);
        ctx.fillStyle = '#ffffff';
        ctx.font = `700 ${stat.is_wide ? 60 : 84}px ${font}`;
        ctx.fillText(
            stat.value,
            x,
            baseline + (stat.is_wide ? 70 : 92),
            stat.is_wide ? 800 : 380,
        );
    }
}

/** Draws the card on a 1080 by 1920 canvas. */
export function drawShareCard(ctx: CanvasRenderingContext2D, card: ShareCard, font: string): void {
    drawSky(ctx, card.year);

    ctx.textAlign = 'center';
    ctx.textBaseline = 'alphabetic';
    ctx.fillStyle = '#ffd23f';
    ctx.shadowColor = '#ffb100';
    ctx.shadowBlur = 24;
    fit(ctx, card.title, 120, font);
    ctx.fillText(card.title, CARD_WIDTH / 2, 380);
    ctx.shadowBlur = 0;

    ctx.fillStyle = '#ffffff';
    fit(ctx, card.name, 76, font);
    ctx.fillText(card.name, CARD_WIDTH / 2, 520);

    drawDuel(ctx, 640);
    drawStats(ctx, card.stats, font);

    ctx.textAlign = 'center';
    ctx.fillStyle = '#ffd23f';
    fit(ctx, card.tagline, 52, font);
    ctx.fillText(card.tagline, CARD_WIDTH / 2, 1700);
    ctx.fillStyle = '#8fb3e0';
    ctx.font = `400 36px ${font}`;
    ctx.fillText(card.footer, CARD_WIDTH / 2, 1790, CARD_WIDTH - 160);
}
