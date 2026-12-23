import { CARD_WIDTH, drawShareCardFrame, ease, shareCardFor, TIMELINE, type ShareCard } from './ShareCard';
import { snowfallFor, type Flake } from './Snowfall';
import type { WrappedStoryViewModel } from './WrappedStoryViewModel.svelte';

/**
 * The video: the story's slides redrawn on a canvas, looking as they do on the page (kicker,
 * glowing gold number, sabers, squad holograms), then the share card.
 */

export interface RankedItem {
    name: string;
    detail: string;
    /** Its count against the first item's, 0 to 1: how long its saber is. */
    share: number;
}

export interface SquadItem {
    name: string;
    detail: string;
    photo: string | null;
}

export type Scene =
    | {
          kind: 'intro';
          prelude: string;
          episode: string;
          title: string;
          paragraphs: string[];
      }
    | {
          kind: 'stat';
          kicker: string;
          value: number;
          money: boolean;
          unit: string;
          lines: string[];
      }
    | {
          kind: 'months';
          kicker: string;
          months: { label: string; troops: number }[];
          lines: string[];
      }
    | {
          kind: 'ranked';
          kicker: string;
          headline: string;
          items: RankedItem[];
          line: string | null;
      }
    | { kind: 'squad'; kicker: string; line: string; members: SquadItem[] }
    | { kind: 'medals'; kicker: string; medals: { icon: string; description: string }[]; lines: string[] }
    | { kind: 'standing'; kicker: string; big: string | null; headline: string | null; line: string }
    | {
          kind: 'garrison';
          kicker: string;
          value: number;
          unit: string;
          stats: { value: number; money: boolean; label: string }[];
          line: string;
      }
    | { kind: 'card' }
    | { kind: 'holidays'; kicker: string; greeting: string; from: string; force: string };

export interface Reel {
    scenes: Scene[];
    card: ShareCard;
    number: (value: number) => string;
    money: (value: number) => string;
    /** Squad photos, loaded before recording (loadReelPhotos); one that can't load is left out. */
    photos: Map<string, CanvasImageSource>;
}

/** When the opening crawl starts rolling, after the prelude, and how long it rolls. */
const CRAWL_START = 3;
const CRAWL_SECONDS = 8;

// Each slide's parts are in by about 2 s; the rest is time to read them. The page holds a slide
// for 7 s, but the video records in real time, so it settles near 5 s.
const SECONDS: Record<Scene['kind'], number> = {
    intro: CRAWL_START + CRAWL_SECONDS,
    stat: 4.8,
    months: 5.6,
    ranked: 5.6,
    squad: 5.4,
    medals: 5.6,
    standing: 5,
    garrison: 5.4,
    card: TIMELINE.tagline + 2.5,
    holidays: 6,
};
const FADE = 0.4;

export function reelFor(vm: WrappedStoryViewModel): Reel {
    const story = vm.story;
    const scenes: Scene[] = [
        {
            kind: 'intro',
            prelude: vm.t('Not so long ago, in a garrison not so far away....'),
            episode: vm.t('Episode :year', { year: story.year }),
            title: vm.t(":name's Year in Armor", { name: story.trooper_name }),
            paragraphs: [
                vm.t(
                    'It is a period of parades, hospital visits and photo ops. Answering the call :count time, :name brought a little of the galaxy to everyone they met.|It is a period of parades, hospital visits and photo ops. Answering the call :count times, :name brought a little of the galaxy to everyone they met.',
                    {
                        count: vm.number(story.troops),
                        name: story.trooper_name,
                    },
                    story.troops,
                ),
                vm.t('Now, the archives of :tracker reveal the whole story....', {
                    tracker: story.tracker_name,
                }),
            ],
        },
        {
            kind: 'stat',
            kicker: vm.t('In :year you suited up for', { year: story.year }),
            value: story.troops,
            money: false,
            unit: vm.t('troop|troops', {}, story.troops),
            lines: [
                story.first_troop
                    ? vm.t('It began with :event on :date.', {
                          event: story.first_troop.event,
                          date: story.first_troop.date,
                      })
                    : '',
                story.last_troop
                    ? vm.t('Your latest: :event on :date.', {
                          event: story.last_troop.event,
                          date: story.last_troop.date,
                      })
                    : '',
            ].filter(Boolean),
        },
    ];

    if (story.hours > 0) {
        scenes.push({
            kind: 'stat',
            kicker: vm.t('You spent'),
            value: story.hours,
            money: false,
            unit: vm.t('hour in armor|hours in armor', {}, story.hours),
            lines: [
                vm.saga_viewings > 0
                    ? vm.t(
                          "That's enough time to watch all nine saga films back to back :count time.|That's enough time to watch all nine saga films back to back :count times.",
                          { count: vm.number(vm.saga_viewings) },
                          vm.saga_viewings,
                      )
                    : vm.t("That's :count minutes of waving, posing for photos and making people smile.", {
                          count: vm.number(story.hours * 60),
                      }),
            ],
        });
    }

    if (story.funds > 0) {
        scenes.push({
            kind: 'stat',
            kicker: vm.t('Your troops raised'),
            value: story.funds,
            money: true,
            unit: vm.t('for charity'),
            lines: story.charities.length > 0 ? [`${vm.t('In support of')} ${story.charities.join(', ')}`] : [],
        });
    }

    if (story.busiest_month) {
        scenes.push({
            kind: 'months',
            kicker: vm.t('Your year, month by month'),
            months: story.months,
            lines: [
                vm.t(
                    'Your busiest month was :month, with :count troop.|Your busiest month was :month, with :count troops.',
                    {
                        month: story.busiest_month.label,
                        count: vm.number(story.busiest_month.troops),
                    },
                    story.busiest_month.troops,
                ),
                story.month_streak > 1
                    ? vm.t('You trooped :count months in a row.', {
                          count: vm.number(story.month_streak),
                      })
                    : '',
            ].filter(Boolean),
        });
    }

    const ranked = (items: { name: string; troops: number }[]): RankedItem[] => {
        const most = Math.max(1, ...items.map((item) => item.troops));

        return items.slice(0, 5).map((item) => ({
            name: item.name,
            detail: vm.t(':count troop|:count troops', { count: vm.number(item.troops) }, item.troops),
            share: item.troops / most,
        }));
    };

    if (story.costumes.length > 0) {
        scenes.push({
            kind: 'ranked',
            kicker: vm.t('Your most-worn armor'),
            headline: story.costumes[0].name,
            items: ranked(story.costumes),
            line:
                story.handler_troops > 0
                    ? vm.t(
                          'Plus :count troop as a handler, keeping everyone safe.|Plus :count troops as a handler, keeping everyone safe.',
                          { count: vm.number(story.handler_troops) },
                          story.handler_troops,
                      )
                    : null,
        });
    }

    if (story.event_types.length > 1) {
        scenes.push({
            kind: 'ranked',
            kicker: vm.t('Your missions'),
            headline: vm.t('Mostly :type', { type: story.event_types[0].name }),
            items: ranked(story.event_types),
            line: null,
        });
    }

    if (story.squad.length > 0) {
        scenes.push({
            kind: 'squad',
            kicker: vm.t('Your squad'),
            line: vm.t('The troopers you stood beside most'),
            members: story.squad.slice(0, 3).map((member) => ({
                name: member.name,
                detail: vm.t(
                    ':count troop together|:count troops together',
                    { count: vm.number(member.troops) },
                    member.troops,
                ),
                photo: member.photo,
            })),
        });
    }

    scenes.push(...closingScenes(vm));

    return {
        scenes,
        card: shareCardFor(vm),
        number: (value) => vm.number(value),
        money: (value) => vm.money(value),
        photos: new Map(),
    };
}

/** The story's last slides: medals, standing, the garrison, the card (its summary), the sign-off. */
function closingScenes(vm: WrappedStoryViewModel): Scene[] {
    const story = vm.story;
    const scenes: Scene[] = [];

    if (story.milestones.length > 0 || story.awards.length > 0) {
        scenes.push({
            kind: 'medals',
            kicker: vm.t('Decorated for service'),
            medals: story.milestones.slice(0, 4),
            lines: [
                story.milestones.length > 4
                    ? vm.t('And :count more milestones.', { count: vm.number(story.milestones.length - 4) })
                    : '',
                story.awards.length > 0 ? vm.t('Awarded: :awards', { awards: story.awards.join(', ') }) : '',
                story.photos > 0
                    ? vm.t(
                          'You shared :count photo from your troops.|You shared :count photos from your troops.',
                          { count: vm.number(story.photos) },
                          story.photos,
                      )
                    : '',
            ].filter(Boolean),
        });
    }

    const standing = story.standing;
    const count = vm.number(standing.troopers);
    const scene = (big: string | null, headline: string | null, line: string): Scene => ({
        kind: 'standing',
        kicker: vm.t('Target locked'),
        big,
        headline,
        line,
    });

    if (standing.rank === 1 && standing.troopers > 1) {
        scenes.push(
            scene(
                vm.t('Number one'),
                null,
                vm.t(
                    'No one in the garrison trooped more than you this year. :count troopers, and you led the charge.',
                    { count },
                ),
            ),
        );
    } else if (standing.top_percent <= 50 && standing.troopers > 1) {
        scenes.push(
            scene(
                vm.t('Top :percent%', { percent: standing.top_percent }),
                null,
                vm.t('You out-trooped most of the garrison: number :rank of :count troopers this year.', {
                    rank: vm.number(standing.rank),
                    count,
                }),
            ),
        );
    } else {
        scenes.push(
            scene(
                null,
                vm.t('One of :count', { count }),
                vm.t('You were one of the :count troopers who answered the call this year. Every troop counts.', {
                    count,
                }),
            ),
        );
    }

    const garrison = story.garrison;
    scenes.push(
        {
            kind: 'garrison',
            kicker: vm.t('Together, :tracker', { tracker: story.tracker_name }),
            value: garrison.troops,
            unit: vm.t('troop|troops', {}, garrison.troops),
            stats: [
                { value: garrison.troopers, money: false, label: vm.t('troopers') },
                { value: garrison.hours, money: false, label: vm.t('volunteer hours') },
                ...(garrison.funds > 0
                    ? [{ value: garrison.funds, money: true, label: vm.t('raised for charity') }]
                    : []),
            ],
            line: vm.t('And you were part of every one of those stories.'),
        },
        { kind: 'card' },
        {
            kind: 'holidays',
            kicker: vm.t('Thank you for your service, trooper'),
            greeting: vm.t('Happy holidays'),
            from: vm.t('from the Troop Tracker team at Obsidian Slicers'),
            force: vm.t('May the Force be with you in :year.', { year: story.year + 1 }),
        },
    );

    return scenes;
}

export function reelLength(reel: Reel): number {
    return lastOf(sceneStarts(reel));
}

/** When each scene starts, then when the video ends. */
export function sceneStarts(reel: Reel): number[] {
    const starts: number[] = [];
    let at = 0;

    for (const scene of reel.scenes) {
        starts.push(at);
        at += SECONDS[scene.kind];
    }

    return [...starts, at];
}

/**
 * Loads the squad photos so the canvas can draw them. A photo from another site without CORS
 * would stop the canvas from being recorded, so it loads as a failure and is left out.
 */
export async function loadReelPhotos(
    reel: Reel,
    load: (url: string) => Promise<CanvasImageSource> = loadImage,
): Promise<void> {
    const urls = reel.scenes.flatMap((scene) =>
        scene.kind === 'squad' ? scene.members.map((member) => member.photo).filter((url) => url !== null) : [],
    );

    await Promise.all(
        urls.map(async (url) => {
            try {
                reel.photos.set(url, await load(url));
            } catch {
                // The astronaut stands in for it, as on the page.
            }
        }),
    );
}

function loadImage(url: string): Promise<CanvasImageSource> {
    return new Promise((resolve, reject) => {
        const image = new Image();
        image.crossOrigin = 'anonymous';
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error(`No photo: ${url}`));
        image.src = url;
    });
}

/** The video as it stands $t seconds in. */
export function drawReelFrame(ctx: CanvasRenderingContext2D, reel: Reel, font: string, t: number): void {
    const starts = sceneStarts(reel);
    const index = Math.min(reel.scenes.length - 1, Math.max(0, starts.filter((start) => start <= t).length - 1));
    const scene = reel.scenes[index];
    const local = t - starts[index];

    if (scene.kind === 'card') {
        drawShareCardFrame(ctx, reel.card, font, local);

        return;
    }

    drawSpace(ctx, reel.card.year, 1 - ease(local, 0, 0.7));
    ctx.save();
    ctx.globalAlpha = 1 - ease(local, SECONDS[scene.kind] - FADE, FADE);
    ctx.textAlign = 'center';
    ctx.textBaseline = 'alphabetic';
    PAINTERS[scene.kind](new Pen(ctx, font, local), scene as never, reel);
    ctx.restore();
}

// The page is about 390 px wide on a phone; the video is 1080, so 1rem is about 44 px.
const REM = 44;
const GOLD = '#ffd23f';
const CYAN = '#4bd5ee';
const TEXT = '#f1f5fb';
const SOFT = '#9fc8ff';
const SABERS = ['#3fa9ff', '#45ff6a', '#b45cff', '#ffd23f', '#ff3b3b'];
const MIDDLE = CARD_WIDTH / 2;
const WIDTH = CARD_WIDTH - 2 * 1.4 * REM;

/** The night sky behind every slide: stars, streaking into hyperspace as a slide comes in. */
function drawSpace(ctx: CanvasRenderingContext2D, year: number, jump: number): void {
    ctx.fillStyle = '#02040c';
    ctx.fillRect(0, 0, CARD_WIDTH, 1920);
    let seed = year;
    const random = (): number => {
        seed = (seed * 16807) % 2147483647;

        return seed / 2147483647;
    };

    for (let index = 0; index < 160; index++) {
        const x = random() * CARD_WIDTH;
        const y = random() * 1920;
        const size = 1 + random() * 3;
        const dx = x - MIDDLE;
        const dy = y - 960;
        ctx.globalAlpha = 0.4 + random() * 0.6;
        ctx.strokeStyle = index % 3 === 0 ? '#bfe3ff' : '#ffffff';
        ctx.lineWidth = size;
        ctx.lineCap = 'round';
        ctx.beginPath();
        ctx.moveTo(x, y);
        ctx.lineTo(x + dx * 0.35 * jump + 0.01, y + dy * 0.35 * jump);
        ctx.stroke();
    }

    ctx.globalAlpha = 1;
}

/** Draws the slide's parts as the page does, each rising in after the last. */
class Pen {
    y = 0;

    constructor(
        readonly ctx: CanvasRenderingContext2D,
        readonly font: string,
        readonly t: number,
    ) {}

    /** How far in the part arriving at `step` is: the page's .rise with its .d1-.d9 delays. */
    rise(step: number): number {
        return ease(this.t, 0.35 + step * 0.3, 0.7);
    }

    text(
        value: string,
        size: number,
        options: {
            color?: string;
            weight?: number;
            spacing?: number;
            step?: number;
            glow?: string;
        } = {},
    ): void {
        const { color = TEXT, weight = 400, spacing = 0, step = 0, glow } = options;
        const ctx = this.ctx;
        const shown = this.rise(step);
        ctx.save();
        ctx.globalAlpha *= shown;
        ctx.fillStyle = color;
        ctx.font = `${weight} ${size}px ${this.font}`;
        (ctx as unknown as { letterSpacing: string }).letterSpacing = `${spacing}px`;

        if (glow) {
            ctx.shadowColor = glow;
            ctx.shadowBlur = size * 0.25;
        }

        const lines = this.wrap(value);

        for (const line of lines) {
            this.y += size * 1.2;
            ctx.fillText(line, MIDDLE, this.y + (1 - shown) * 30, WIDTH);
        }

        ctx.restore();
    }

    gap(rem: number): void {
        this.y += rem * REM;
    }

    private wrap(value: string): string[] {
        const lines: string[] = [];
        let line = '';

        for (const word of value.split(' ')) {
            const next = line ? `${line} ${word}` : word;

            if (line && this.ctx.measureText(next).width > WIDTH) {
                lines.push(line);
                line = word;
            } else {
                line = next;
            }
        }

        return [...lines, line];
    }
}

/** A lightsaber like the page's SaberBar: a striped hilt and a white blade glowing `glow`. */
function saber(
    ctx: CanvasRenderingContext2D,
    x: number,
    y: number,
    length: number,
    glow: string,
    vertical = false,
): void {
    const hilt = vertical ? 0.9 * REM : 1.6 * REM;
    const thick = 0.45 * REM;
    ctx.save();

    for (let at = 0; at < hilt; at += 10) {
        ctx.fillStyle = (at / 10) % 2 === 0 ? '#9aa3ad' : '#3b4148';

        if (vertical) {
            ctx.fillRect(x - 0.35 * REM, y - at - 10, 0.7 * REM, 8);
        } else {
            ctx.fillRect(x + at, y - 0.35 * REM, 8, 0.7 * REM);
        }
    }

    if (length > 0) {
        ctx.fillStyle = '#ffffff';

        for (const [blur, color] of [
            [44, glow],
            [20, glow],
            [8, '#ffffff'],
        ] as const) {
            ctx.shadowColor = color;
            ctx.shadowBlur = blur;

            if (vertical) {
                ctx.beginPath();
                ctx.roundRect(x - thick / 2, y - hilt - length, thick, length, [thick, thick, 0, 0]);
                ctx.fill();
            } else {
                ctx.beginPath();
                ctx.roundRect(x + hilt, y - thick / 2, length, thick, [0, thick, thick, 0]);
                ctx.fill();
            }
        }
    }

    ctx.restore();
}

/** Starts a slide's stack so the whole of it sits in the middle, as the page centers it. */
function start(pen: Pen, height: number): void {
    pen.y = 960 - height / 2;
}

const PAINTERS: {
    [K in Scene['kind']]: (pen: Pen, scene: Extract<Scene, { kind: K }>, reel: Reel) => void;
} = {
    intro: (pen, scene) => {
        const ctx = pen.ctx;
        const prelude = Math.min(ease(pen.t, 0, 0.6), 1 - ease(pen.t, 2.6, 0.6));

        if (prelude > 0) {
            pen.y = 900;
            ctx.save();
            ctx.globalAlpha *= prelude;
            pen.text(scene.prelude, 1.35 * REM, { color: CYAN, step: -2 });
            ctx.restore();
        }

        // The opening crawl: the page's justified gold block, tilted back and rising away into
        // the stars, steady like its linear crawl.
        const block = crawlBlock(scene, pen.font);

        if (block && pen.t > CRAWL_START) {
            ctx.save();
            ctx.globalAlpha *= ease(pen.t, CRAWL_START, 0.3);
            tiltBack(ctx, block, Math.min(1, (pen.t - CRAWL_START) / CRAWL_SECONDS));
            ctx.restore();
        }
    },
    stat: (pen, scene, reel) => {
        start(pen, 9 * REM + scene.lines.length * 2.4 * REM);
        pen.text(scene.kicker.toUpperCase(), 1.05 * REM, {
            color: CYAN,
            spacing: 0.08 * 1.05 * REM,
        });
        const value = Math.round(scene.value * ease(pen.t, 0.65, 1.2));
        pen.text(scene.money ? reel.money(value) : reel.number(value), 6 * REM, {
            color: GOLD,
            weight: 800,
            step: 1,
            glow: 'rgba(255, 180, 40, 0.9)',
        });
        pen.gap(0.7);
        pen.text(scene.unit.toUpperCase(), 1.3 * REM, {
            spacing: 0.1 * 1.3 * REM,
            step: 2,
        });
        scene.lines.forEach((line, index) => {
            pen.gap(0.6);
            pen.text(line, 1.05 * REM, { step: 4 + index });
        });
    },
    months: (pen, scene) => {
        start(pen, 13 * REM + scene.lines.length * 2.4 * REM);
        pen.text(scene.kicker.toUpperCase(), 1.05 * REM, {
            color: CYAN,
            spacing: 0.08 * 1.05 * REM,
        });
        pen.gap(1.6);
        const ctx = pen.ctx;
        const most = Math.max(1, ...scene.months.map((month) => month.troops));
        const width = WIDTH / scene.months.length;
        const bottom = pen.y + 8 * REM;
        ctx.save();
        ctx.globalAlpha *= pen.rise(1);

        scene.months.forEach((month, index) => {
            const x = MIDDLE - WIDTH / 2 + width * (index + 0.5);
            const length = (month.troops / most) * 6 * REM;
            const ignited = ease(pen.t, 1 + index * 0.08, 0.7);

            if (month.troops > 0) {
                saber(ctx, x, bottom, length * ignited, month.troops === most ? '#ff3b3b' : '#3fa9ff', true);
                ctx.fillStyle = SOFT;
                ctx.font = `400 ${0.75 * REM}px ${pen.font}`;
                ctx.fillText(reelCount(month.troops), x, bottom - 0.9 * REM - 6 * REM - 0.4 * REM);
            }

            ctx.fillStyle = SOFT;
            ctx.font = `400 ${0.62 * REM}px ${pen.font}`;
            ctx.fillText(month.label.slice(0, 3), x, bottom + 0.9 * REM);
        });

        ctx.restore();
        pen.y = bottom + 1.4 * REM;
        scene.lines.forEach((line, index) => {
            pen.gap(0.6);
            pen.text(line, 1.05 * REM, { step: 4 + index });
        });
    },
    ranked: (pen, scene) => {
        start(pen, 6 * REM + scene.items.length * 2.6 * REM + (scene.line ? 2.4 * REM : 0));
        pen.text(scene.kicker.toUpperCase(), 1.05 * REM, {
            color: CYAN,
            spacing: 0.08 * 1.05 * REM,
        });
        pen.text(scene.headline, 1.9 * REM, { weight: 800, step: 1 });
        pen.gap(1.5);
        const ctx = pen.ctx;
        const left = MIDDLE - WIDTH / 2;

        scene.items.forEach((item, index) => {
            const shown = pen.rise(index + 2);
            const y = pen.y + 1.2 * REM + (1 - shown) * 30;
            ctx.save();
            ctx.globalAlpha *= shown;
            ctx.textAlign = 'left';
            ctx.font = `700 ${REM}px ${pen.font}`;
            ctx.fillStyle = GOLD;
            ctx.fillText(String(index + 1), left, y);
            ctx.fillStyle = TEXT;
            ctx.fillText(item.name, left + 1.5 * REM, y, WIDTH * 0.62);
            ctx.textAlign = 'right';
            ctx.font = `400 ${0.95 * REM}px ${pen.font}`;
            ctx.fillStyle = SOFT;
            ctx.fillText(item.detail, left + WIDTH, y);
            const reach = (WIDTH - 1.6 * REM) * Math.max(item.share, 0.04);
            saber(ctx, left, y + 0.75 * REM, reach * ease(pen.t, 0.85 + index * 0.25, 0.7), SABERS[index % 5]);
            ctx.restore();
            pen.y += 2.6 * REM;
        });

        if (scene.line) {
            pen.gap(0.6);
            pen.text(scene.line, 1.05 * REM, { step: 8 });
        }
    },
    squad: (pen, scene, reel) => {
        start(pen, 4 * REM + scene.members.length * 5.6 * REM);
        pen.text(scene.kicker.toUpperCase(), 1.05 * REM, {
            color: CYAN,
            spacing: 0.08 * 1.05 * REM,
        });
        pen.text(scene.line, 1.05 * REM, { step: 1 });
        pen.gap(1.2);
        const ctx = pen.ctx;
        const left = MIDDLE - WIDTH / 2;

        scene.members.forEach((member, index) => {
            const shown = pen.rise(index * 2 + 2);
            const top = pen.y + (1 - shown) * 30;
            const height = 4.6 * REM;
            ctx.save();
            ctx.globalAlpha *= shown;
            hologram(ctx, left, top, WIDTH, height);
            const photo = member.photo ? reel.photos.get(member.photo) : undefined;
            avatar(ctx, photo, left + 1.1 * REM + 1.75 * REM, top + height / 2, pen.font);
            ctx.textAlign = 'left';
            ctx.fillStyle = '#9fe8ff';
            ctx.font = `700 ${1.15 * REM}px ${pen.font}`;
            ctx.fillText(member.name, left + 5.6 * REM, top + height / 2 - 0.1 * REM, WIDTH - 6.5 * REM);
            ctx.font = `400 ${0.85 * REM}px ${pen.font}`;
            ctx.fillText(member.detail, left + 5.6 * REM, top + height / 2 + 1.1 * REM, WIDTH - 6.5 * REM);
            ctx.restore();
            pen.y += height + REM;
        });
    },
    medals: (pen, scene) => {
        start(pen, 3 * REM + scene.medals.length * 4 * REM + scene.lines.length * 2.4 * REM);
        pen.text(scene.kicker.toUpperCase(), 1.05 * REM, { color: CYAN, spacing: 0.08 * 1.05 * REM });
        pen.gap(1.5);
        const ctx = pen.ctx;
        const left = MIDDLE - WIDTH / 2 + REM;

        scene.medals.forEach((medal, index) => {
            // The page's medals drop in from above, big, and land.
            const landed = ease(pen.t, 0.45 + index * 0.45, 0.8);
            const y = pen.y + 1.6 * REM - (1 - landed) * 2.6 * REM;
            const scale = 1 + (1 - landed) * 0.6;
            ctx.save();
            ctx.globalAlpha *= landed;
            ctx.translate(left + 1.6 * REM, y);
            ctx.scale(scale, scale);
            medalBadge(ctx, medal.icon, pen.font);
            ctx.restore();
            ctx.save();
            ctx.globalAlpha *= landed;
            ctx.textAlign = 'left';
            ctx.fillStyle = TEXT;
            ctx.font = `400 ${1.05 * REM}px ${pen.font}`;
            ctx.textBaseline = 'middle';
            wrapWidth(ctx, medal.description, WIDTH - 4.6 * REM)
                .slice(0, 2)
                .forEach((line, row, lines) => {
                    ctx.fillText(line, left + 3.8 * REM, y + (row - (lines.length - 1) / 2) * 1.3 * REM);
                });
            ctx.restore();
            pen.y += 4 * REM;
        });

        scene.lines.forEach((line, index) => {
            pen.gap(0.6);
            pen.text(line, 1.05 * REM, { step: 6 + index });
        });
    },
    standing: (pen, scene) => {
        const ctx = pen.ctx;
        start(pen, 18 * REM);
        reticle(ctx, MIDDLE, pen.y + 5.5 * REM, pen.t);
        pen.y += 12.5 * REM;
        pen.text(scene.kicker.toUpperCase(), 1.05 * REM, {
            color: CYAN,
            spacing: 0.08 * 1.05 * REM,
            step: 3,
        });

        if (scene.big) {
            pen.text(scene.big, 4 * REM, { color: GOLD, weight: 800, step: 4, glow: 'rgba(255, 180, 40, 0.9)' });
        } else if (scene.headline) {
            pen.text(scene.headline, 1.9 * REM, { weight: 800, step: 4 });
        }

        pen.gap(0.6);
        pen.text(scene.line, 1.05 * REM, { step: 5 });
    },
    garrison: (pen, scene, reel) => {
        start(pen, 16 * REM);
        pen.text(scene.kicker.toUpperCase(), 1.05 * REM, { color: CYAN, spacing: 0.08 * 1.05 * REM });
        pen.text(reel.number(Math.round(scene.value * ease(pen.t, 0.65, 1.2))), 6 * REM, {
            color: GOLD,
            weight: 800,
            step: 1,
            glow: 'rgba(255, 180, 40, 0.9)',
        });
        pen.gap(0.7);
        pen.text(scene.unit.toUpperCase(), 1.3 * REM, { spacing: 0.1 * 1.3 * REM, step: 2 });
        pen.gap(1.5);
        const ctx = pen.ctx;
        const width = WIDTH / scene.stats.length;

        scene.stats.forEach((stat, index) => {
            const shown = pen.rise(index + 4);
            const x = MIDDLE - WIDTH / 2 + width * (index + 0.5);
            const value = Math.round(stat.value * ease(pen.t, 0.9 + index * 0.2, 1.2));
            ctx.save();
            ctx.globalAlpha *= shown;
            ctx.fillStyle = GOLD;
            ctx.shadowColor = 'rgba(255, 210, 63, 0.6)';
            ctx.shadowBlur = 24;
            ctx.font = `700 ${1.8 * REM}px ${pen.font}`;
            ctx.fillText(stat.money ? reel.money(value) : reel.number(value), x, pen.y + 1.8 * REM, width - 10);
            ctx.shadowBlur = 0;
            ctx.fillStyle = '#c9d6ea';
            ctx.font = `400 ${0.8 * REM}px ${pen.font}`;
            ctx.fillText(stat.label, x, pen.y + 3 * REM, width - 10);
            ctx.restore();
        });

        pen.y += 4.5 * REM;
        pen.text(scene.line, 1.05 * REM, { step: 8 });
    },
    card: () => {},
    holidays: (pen, scene, reel) => {
        const snowfall = snowfallFor(reel.card.year);
        snow(pen.ctx, snowfall.back, pen.t);
        start(pen, 11 * REM);
        pen.text(scene.kicker.toUpperCase(), 1.05 * REM, { color: CYAN, spacing: 0.08 * 1.05 * REM });
        pen.gap(0.6);
        const ctx = pen.ctx;
        const shown = pen.rise(1);
        ctx.save();
        ctx.globalAlpha *= shown;
        ctx.font = `700 ${2.8 * REM}px ${pen.font}`;
        ctx.fillStyle = '#ffffff';

        for (const [color, blur] of [
            ['#45ff6a', 72],
            ['#ff3b3b', 40],
            ['#ffffff', 16],
        ] as const) {
            ctx.shadowColor = color;
            ctx.shadowBlur = blur;
            ctx.fillText(scene.greeting, MIDDLE, pen.y + 2.8 * REM + (1 - shown) * 30, WIDTH);
        }

        ctx.restore();
        pen.y += 3.6 * REM;
        pen.gap(0.6);
        pen.text(scene.from, 1.05 * REM, { step: 3 });
        pen.gap(0.6);
        pen.text(scene.force, 1.05 * REM, { color: GOLD, step: 5 });
        snow(pen.ctx, snowfall.front, pen.t);
    },
};

function reelCount(value: number): string {
    return String(value);
}

function wrapWidth(ctx: CanvasRenderingContext2D, text: string, width: number): string[] {
    const lines: string[] = [];
    let line = '';

    for (const word of text.split(' ')) {
        const next = line ? `${line} ${word}` : word;

        if (line && ctx.measureText(next).width > width) {
            lines.push(line);
            line = word;
        } else {
            line = next;
        }
    }

    return [...lines, line];
}

type Canvas = HTMLCanvasElement | OffscreenCanvas;

const blocks = new WeakMap<object, { font: string; canvas: Canvas | null }>();

function makeCanvas(width: number, height: number): Canvas | null {
    if (typeof document !== 'undefined') {
        return Object.assign(document.createElement('canvas'), { width, height });
    }

    return typeof OffscreenCanvas === 'undefined' ? null : new OffscreenCanvas(width, height);
}

/**
 * The crawl laid out flat as the page sets it (IntroSlide's .crawl): bold gold justified text,
 * centered episode and title, 1rem under each paragraph. Drawn once per scene, then tilted.
 */
function crawlBlock(scene: Extract<Scene, { kind: 'intro' }>, font: string): Canvas | null {
    const cached = blocks.get(scene);

    if (cached?.font === font) {
        return cached.canvas;
    }

    const width = Math.round(CARD_WIDTH * 0.88);
    const parts: { text: string; size: number; centered: boolean }[] = [
        { text: scene.episode, size: 1.35, centered: true },
        { text: scene.title.toUpperCase(), size: 1.9, centered: true },
        ...scene.paragraphs.map((text) => ({ text, size: 1.35, centered: false })),
    ];
    const measure = makeCanvas(1, 1)?.getContext('2d') as CanvasRenderingContext2D | null;
    const laid = parts.map((part) => {
        if (measure) measure.font = `700 ${part.size * REM}px ${font}`;

        return { ...part, lines: measure ? wrapWidth(measure, part.text, width) : [] };
    });
    const height = Math.ceil(
        laid.reduce((sum, part) => sum + part.lines.length * part.size * REM * 1.5 + REM, 0),
    );
    const canvas = measure ? makeCanvas(width, height) : null;
    const ctx = canvas?.getContext('2d') as CanvasRenderingContext2D | null;

    if (ctx) {
        ctx.fillStyle = GOLD;
        ctx.textBaseline = 'middle';
        let y = 0;

        for (const part of laid) {
            ctx.font = `700 ${part.size * REM}px ${font}`;
            const leading = part.size * REM * 1.5;

            part.lines.forEach((line, index) => {
                const last = index === part.lines.length - 1;
                const align = part.centered ? 'center' : last ? 'left' : 'justify';
                justify(ctx, line, width, y + leading / 2, align);
                y += leading;
            });
            y += REM;
        }
    }

    blocks.set(scene, { font, canvas });

    return canvas;
}

function justify(
    ctx: CanvasRenderingContext2D,
    line: string,
    width: number,
    y: number,
    align: 'center' | 'left' | 'justify',
): void {
    const words = line.split(' ');

    if (align !== 'justify' || words.length < 2) {
        ctx.textAlign = align === 'center' ? 'center' : 'left';
        ctx.fillText(line, align === 'center' ? width / 2 : 0, y);

        return;
    }

    ctx.textAlign = 'left';
    const used = words.reduce((sum, word) => sum + ctx.measureText(word).width, 0);
    const gap = (width - used) / (words.length - 1);
    let x = 0;

    for (const word of words) {
        ctx.fillText(word, x, y);
        x += ctx.measureText(word).width + gap;
    }
}

/**
 * Draws the flat crawl as the page shows it: `perspective: 320px` on the slide and
 * `rotateX(24deg) translateY(-190% × progress)` about the block's bottom edge, which starts just
 * below the frame. Each row of the frame is traced back to the row of the block it shows, and
 * that row is drawn narrowed by its depth, so the letters flatten and lean as on the page.
 */
function tiltBack(ctx: CanvasRenderingContext2D, block: Canvas, progress: number): void {
    const HEIGHT = 1920;
    const angle = (24 * Math.PI) / 180;
    const cos = Math.cos(angle);
    const sin = Math.sin(angle);
    const perspective = 20 * REM; // 320 px at the page's 16 px rem
    const pivot = HEIGHT + block.height - HEIGHT / 2; // the block's bottom, from the vanishing point
    const shift = 1.9 * block.height * progress;
    // How far up the tilted block (from its bottom edge) the frame's row `y` lands.
    const along = (y: number): number => {
        const offset = y - HEIGHT / 2;

        return (perspective * (offset - pivot)) / (cos * perspective + offset * sin);
    };
    const STEP = 2;

    for (let y = 0; y < HEIGHT; y += STEP) {
        const top = along(y);
        const row = top + block.height + shift;
        const rows = along(y + STEP) - top;

        if (row + rows <= 0 || row >= block.height) {
            continue;
        }

        const scale = perspective / (perspective - top * sin);
        const width = block.width * scale;
        ctx.save();
        // The page's mask: solid over the lower 55%, fading out toward the top.
        ctx.globalAlpha *= Math.min(1, y / (HEIGHT * 0.45));
        ctx.drawImage(block, 0, row, block.width, rows, MIDDLE - width / 2, y, width, STEP);
        ctx.restore();
    }
}

/** The page's squad card: a flickering blue hologram with scan lines. */
function hologram(ctx: CanvasRenderingContext2D, x: number, y: number, width: number, height: number): void {
    ctx.save();
    ctx.shadowColor = 'rgba(80, 190, 255, 0.5)';
    ctx.shadowBlur = 40;
    ctx.fillStyle = 'rgba(40, 140, 220, 0.14)';
    ctx.beginPath();
    ctx.roundRect(x, y, width, height, 0.5 * REM);
    ctx.fill();
    ctx.shadowBlur = 0;
    ctx.save();
    ctx.clip();
    ctx.fillStyle = 'rgba(120, 220, 255, 0.1)';

    for (let line = y; line < y + height; line += 8) {
        ctx.fillRect(x, line, width, 4);
    }

    ctx.restore();
    ctx.strokeStyle = 'rgba(110, 210, 255, 0.6)';
    ctx.lineWidth = 3;
    ctx.stroke();
    ctx.restore();
}

/** A round photo, or the page's astronaut helmet where there's none. */
function avatar(
    ctx: CanvasRenderingContext2D,
    photo: CanvasImageSource | undefined,
    x: number,
    y: number,
    font: string,
): void {
    const radius = 1.75 * REM;
    ctx.save();

    if (photo) {
        ctx.beginPath();
        ctx.arc(x, y, radius, 0, Math.PI * 2);
        ctx.save();
        ctx.clip();
        const source = photo as { width: number; height: number };
        const scale = (radius * 2) / Math.min(source.width, source.height);
        ctx.drawImage(
            photo,
            x - (source.width * scale) / 2,
            y - (source.height * scale) / 2,
            source.width * scale,
            source.height * scale,
        );
        ctx.restore();
        ctx.strokeStyle = 'rgba(110, 210, 255, 0.8)';
        ctx.lineWidth = 3;
        ctx.stroke();
    } else {
        ctx.shadowColor = CYAN;
        ctx.shadowBlur = 24;
        ctx.fillStyle = '#9fe8ff';
        ctx.textAlign = 'center';
        ctx.font = `900 ${2.2 * REM}px "Font Awesome 6 Free", ${font}`;
        // fa-user-astronaut
        ctx.fillText('', x, y + 0.8 * REM);
    }

    ctx.restore();
}

function lastOf(values: number[]): number {
    return values[values.length - 1];
}

// Font Awesome's code points for the milestone icons (AchievementType::toIcon()).
const ICONS: Record<string, string> = {
    'fa-award': '\uf559',
    'fa-calendar': '\uf133',
    'fa-calendar-check': '\uf274',
    'fa-calendar-days': '\uf073',
    'fa-certificate': '\uf0a3',
    'fa-crown': '\uf521',
    'fa-empire': '\uf1d1',
    'fa-feather-pointed': '\uf56b',
    'fa-file-shield': '\ue4f0',
    'fa-grip-lines': '\uf7a4',
    'fa-hand-holding-heart': '\uf4be',
    'fa-id-badge': '\uf2c1',
    'fa-medal': '\uf5a2',
    'fa-network-wired': '\uf6ff',
    'fa-ribbon': '\uf4d6',
    'fa-shield-halved': '\uf3ed',
    'fa-star': '\uf005',
    'fa-star-of-life': '\uf621',
    'fa-trophy': '\uf091',
    'fa-user-plus': '\uf234',
};

/** The page's gold medal: a glowing gold coin with the milestone's icon, centred on 0, 0. */
function medalBadge(ctx: CanvasRenderingContext2D, icon: string, font: string): void {
    const radius = 1.6 * REM;
    const gold = ctx.createRadialGradient(-0.5 * REM, -0.6 * REM, 0, 0, 0, radius);
    gold.addColorStop(0, '#fff6c2');
    gold.addColorStop(0.45, '#ffd23f');
    gold.addColorStop(1, '#b7871a');
    ctx.shadowColor = 'rgba(255, 210, 63, 0.7)';
    ctx.shadowBlur = 32;
    ctx.fillStyle = gold;
    ctx.beginPath();
    ctx.arc(0, 0, radius, 0, Math.PI * 2);
    ctx.fill();
    ctx.shadowBlur = 0;
    const names = icon.split(' ');
    const brand = names.includes('fa-brands') || names.includes('fa-empire');
    const glyph = names.map((name) => ICONS[name]).find(Boolean) ?? ICONS['fa-medal'];
    ctx.fillStyle = '#3a2a00';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.font = brand
        ? `400 ${1.5 * REM}px "Font Awesome 6 Brands", ${font}`
        : `900 ${1.5 * REM}px "Font Awesome 6 Free", ${font}`;
    ctx.fillText(glyph, 0, 0);
}

/** The page's targeting reticle: dashed red rings that swing in and lock on. */
function reticle(ctx: CanvasRenderingContext2D, x: number, y: number, t: number): void {
    const size = 5.5 * REM;
    const locked = ease(t, 0, 1.8);
    ctx.save();
    ctx.strokeStyle = 'rgba(255, 70, 70, 0.85)';
    ctx.shadowColor = 'rgba(255, 60, 60, 0.5)';
    ctx.shadowBlur = 24;
    ctx.globalAlpha *= locked;

    ctx.save();
    ctx.translate(x, y);
    ctx.rotate((-120 * (1 - locked) * Math.PI) / 180 + Math.max(0, t - 1.8) * ((Math.PI * 2) / 9));
    ctx.scale(2.4 - 1.4 * locked, 2.4 - 1.4 * locked);
    ctx.setLineDash([14, 10]);
    ctx.lineWidth = 5;
    ctx.beginPath();
    ctx.arc(0, 0, size, 0, Math.PI * 2);
    ctx.stroke();
    ctx.restore();

    const drift = 1 - locked;
    ctx.translate(x + drift * size * 0.8, y - drift * size * 0.6);
    ctx.lineWidth = 3;
    ctx.beginPath();
    ctx.arc(0, 0, size * 0.56, 0, Math.PI * 2);
    ctx.stroke();
    ctx.fillStyle = 'rgba(255, 70, 70, 0.9)';
    ctx.fillRect(-1.5, -size, 3, size * 2);
    ctx.fillRect(-size, -1.5, size * 2, 3);
    ctx.restore();
}

/** The sign-off's falling snow. */
/** The holiday slide's snow, falling and swaying as HolidaysSlide's CSS moves it. */
function snow(ctx: CanvasRenderingContext2D, flakes: Flake[], t: number): void {
    ctx.save();
    const alpha = ctx.globalAlpha;

    for (const flake of flakes) {
        const progress = (t / flake.fall + flake.start) % 1;
        const swaying = (t + flake.start * flake.sway_time * 2) / flake.sway_time;
        const sway = -flake.sway * Math.cos(Math.PI * swaying);
        const x = flake.x * CARD_WIDTH + (flake.drift * progress + sway) * REM;
        const y = -1.5 * REM + progress * (1920 + 3 * REM);
        // The page blurs the near flakes; a canvas blur isn't everywhere, so they get a softer edge.
        const radius = ((flake.size * REM) / 2) * (1 + flake.blur * 0.25);
        const core = flake.blur > 0 ? 0.05 : 0.38;
        const glow = ctx.createRadialGradient(x, y, 0, x, y, radius);
        glow.addColorStop(0, '#ffffff');
        glow.addColorStop(core, '#ffffff');
        glow.addColorStop(flake.blur > 0 ? 0.42 : 0.55, 'rgba(225, 240, 255, 0.6)');
        glow.addColorStop(0.72, 'rgba(225, 240, 255, 0)');
        ctx.globalAlpha = alpha * flake.opacity;
        ctx.fillStyle = glow;
        ctx.fillRect(x - radius, y - radius, radius * 2, radius * 2);
    }

    ctx.restore();
}
