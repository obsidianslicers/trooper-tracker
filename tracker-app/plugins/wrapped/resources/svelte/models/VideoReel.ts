import {
    CARD_HEIGHT,
    CARD_WIDTH,
    drawShareCardFrame,
    drawSky,
    ease,
    fit,
    shareCardFor,
    TIMELINE,
    type ShareCard,
} from './ShareCard';
import type { WrappedStoryViewModel } from './WrappedStoryViewModel.svelte';

/** One scene of the video, already translated. */
export type Scene =
    | { kind: 'intro'; kicker: string; episode: string; title: string }
    | { kind: 'count'; lead: string; value: number; unit: string; line: string | null }
    | { kind: 'months'; title: string; months: { label: string; troops: number }[]; line: string | null }
    | { kind: 'list'; title: string; items: { name: string; detail: string }[] };

/** The video: the story's highlights, scene by scene, then the share card. */
export interface Reel {
    scenes: Scene[];
    card: ShareCard;
    format: (value: number) => string;
}

const SCENE_SECONDS: Record<Scene['kind'], number> = { intro: 2.6, count: 2.5, months: 3, list: 2.8 };
const CARD_SECONDS = TIMELINE.tagline + 1.3;
const FADE = 0.3;

export function reelFor(vm: WrappedStoryViewModel): Reel {
    const story = vm.story;
    const scenes: Scene[] = [
        {
            kind: 'intro',
            kicker: vm.t('Not so long ago, in a garrison not so far away....'),
            episode: vm.t('Episode :year', { year: story.year }),
            title: vm.t(":name's Year in Armor", { name: story.trooper_name }),
        },
        {
            kind: 'count',
            lead: vm.t('In :year you suited up for', { year: story.year }),
            value: story.troops,
            unit: vm.t('troop|troops', {}, story.troops),
            line: story.first_troop
                ? vm.t('It began with :event on :date.', {
                      event: story.first_troop.event,
                      date: story.first_troop.date,
                  })
                : null,
        },
    ];

    if (story.hours > 0) {
        scenes.push({
            kind: 'count',
            lead: vm.t('You spent'),
            value: story.hours,
            unit: vm.t('hour in armor|hours in armor', {}, story.hours),
            line: null,
        });
    }

    if (story.busiest_month) {
        scenes.push({
            kind: 'months',
            title: vm.t('Your year, month by month'),
            months: story.months,
            line: vm.t(
                'Your busiest month was :month, with :count troop.|Your busiest month was :month, with :count troops.',
                { month: story.busiest_month.label, count: vm.number(story.busiest_month.troops) },
                story.busiest_month.troops,
            ),
        });
    }

    const list = (title: string, items: { name: string; troops: number }[], key: string): void => {
        if (items.length > 0) {
            scenes.push({
                kind: 'list',
                title,
                items: items.slice(0, 3).map((item) => ({
                    name: item.name,
                    detail: vm.t(key, { count: vm.number(item.troops) }, item.troops),
                })),
            });
        }
    };

    list(vm.t('Your most-worn armor'), story.costumes, ':count troop|:count troops');
    list(vm.t('Your squad'), story.squad, ':count troop together|:count troops together');

    return { scenes, card: shareCardFor(vm), format: (value) => vm.number(value) };
}

export function reelLength(reel: Reel): number {
    return reel.scenes.reduce((total, scene) => total + SCENE_SECONDS[scene.kind], 0) + CARD_SECONDS;
}

/** When each scene starts, then when the card starts. */
export function sceneStarts(reel: Reel): number[] {
    const starts: number[] = [];
    let at = 0;

    for (const scene of reel.scenes) {
        starts.push(at);
        at += SCENE_SECONDS[scene.kind];
    }

    return [...starts, at];
}

/** The video as it stands $t seconds in. */
export function drawReelFrame(ctx: CanvasRenderingContext2D, reel: Reel, font: string, t: number): void {
    const starts = sceneStarts(reel);
    const card_at = starts[starts.length - 1];

    if (t >= card_at) {
        drawShareCardFrame(ctx, reel.card, font, t - card_at);

        return;
    }

    const index = Math.max(0, starts.filter((start) => start <= t).length - 1);
    const scene = reel.scenes[index];
    const local = t - starts[index];
    const length = SCENE_SECONDS[scene.kind];

    drawSky(ctx, reel.card.year, ease(local, 0, 0.6));
    ctx.save();
    ctx.globalAlpha = Math.min(ease(local, 0, FADE), 1 - ease(local, length - FADE, FADE));
    ctx.textAlign = 'center';
    ctx.textBaseline = 'alphabetic';
    SCENES[scene.kind](ctx, scene as never, reel, font, local);
    ctx.restore();
}

type Painter<S> = (ctx: CanvasRenderingContext2D, scene: S, reel: Reel, font: string, t: number) => void;

const GOLD = '#ffd23f';
const BLUE = '#8fb3e0';
const MIDDLE = CARD_WIDTH / 2;

function text(
    ctx: CanvasRenderingContext2D,
    value: string,
    y: number,
    size: number,
    font: string,
    color: string,
    weight = 700,
): void {
    ctx.fillStyle = color;
    ctx.font = `${weight} ${size}px ${font}`;

    if (weight === 700) {
        fit(ctx, value, size, font);
    }

    ctx.fillText(value, MIDDLE, y, CARD_WIDTH - 140);
}

/** Splits a sentence over lines that fit the card. */
function wrap(ctx: CanvasRenderingContext2D, value: string, y: number, size: number, font: string): void {
    ctx.fillStyle = '#dfe9f7';
    ctx.font = `400 ${size}px ${font}`;
    const lines: string[] = [];
    let line = '';

    for (const word of value.split(' ')) {
        const next = line ? `${line} ${word}` : word;

        if (ctx.measureText(next).width > CARD_WIDTH - 200 && line) {
            lines.push(line);
            line = word;
        } else {
            line = next;
        }
    }

    lines.push(line);
    lines.forEach((part, index) => ctx.fillText(part, MIDDLE, y + index * size * 1.3));
}

const SCENES: { [K in Scene['kind']]: Painter<Extract<Scene, { kind: K }>> } = {
    intro: (ctx, scene, _reel, font, t) => {
        text(ctx, scene.kicker, 760, 44, font, '#4bd5ee', 400);
        ctx.globalAlpha *= ease(t, 0.6, 0.6);
        text(ctx, scene.episode, 960, 56, font, GOLD);
        const rise = 1 - ease(t, 0.9, 1);
        ctx.shadowColor = '#ffb100';
        ctx.shadowBlur = 24;
        text(ctx, scene.title, 1100 + rise * 120, 92, font, GOLD);
    },
    count: (ctx, scene, reel, font, t) => {
        text(ctx, scene.lead, 700, 52, font, BLUE, 400);
        ctx.save();
        ctx.shadowColor = '#3fa9ff';
        ctx.shadowBlur = 40;
        text(ctx, reel.format(Math.round(scene.value * ease(t, 0.2, 1.4))), 1000, 260, font, '#ffffff');
        ctx.restore();
        text(ctx, scene.unit, 1120, 64, font, GOLD);

        if (scene.line) {
            ctx.globalAlpha *= ease(t, 1.2, 0.5);
            wrap(ctx, scene.line, 1300, 40, font);
        }
    },
    months: (ctx, scene, _reel, font, t) => {
        text(ctx, scene.title, 520, 60, font, GOLD);
        const most = Math.max(1, ...scene.months.map((month) => month.troops));
        const width = (CARD_WIDTH - 200) / scene.months.length;
        const grow = ease(t, 0.2, 1.2);

        scene.months.forEach((month, index) => {
            const x = 100 + index * width;
            const height = (month.troops / most) * 520 * grow;
            const top = 1200 - height;
            const bar = ctx.createLinearGradient(0, top, 0, 1200);
            bar.addColorStop(0, month.troops === most ? GOLD : '#3fa9ff');
            bar.addColorStop(1, 'rgba(63, 169, 255, 0.2)');
            ctx.fillStyle = bar;
            ctx.fillRect(x + 8, top, width - 16, height);
            ctx.fillStyle = BLUE;
            ctx.font = `400 26px ${font}`;
            ctx.fillText(month.label.slice(0, 3), x + width / 2, 1245);
        });

        if (scene.line) {
            ctx.globalAlpha *= ease(t, 1.2, 0.5);
            wrap(ctx, scene.line, 1400, 44, font);
        }
    },
    list: (ctx, scene, _reel, font, t) => {
        text(ctx, scene.title, 620, 64, font, GOLD);

        scene.items.forEach((item, index) => {
            const shown = ease(t, 0.4 + index * 0.35, 0.5);
            ctx.save();
            ctx.globalAlpha *= shown;
            const y = 820 + index * 210 + (1 - shown) * 40;
            text(ctx, item.name, y, 60, font, '#ffffff');
            text(ctx, item.detail, y + 60, 38, font, BLUE, 400);
            ctx.restore();
        });
    },
};

export { CARD_HEIGHT, CARD_WIDTH };
