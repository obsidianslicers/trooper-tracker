import { Anniversary } from './Anniversary';
import { AprilFools } from './AprilFools';
import { LegionDay } from './LegionDay';
import { LifeDay } from './LifeDay';
import { MayTheFourth } from './MayTheFourth';
import { RevengeOfTheFifth } from './RevengeOfTheFifth';
import type { Show } from './Show';

export type { Show } from './Show';

/** Each holiday's show, by its value in src/Enums/Holiday.php. */
export const SHOWS: Record<string, (root: HTMLElement) => Show> = {
    april_fools: (root) => new AprilFools(root),
    legion: () => new LegionDay(),
    fourth: () => new MayTheFourth(),
    fifth: (root) => new RevengeOfTheFifth(root),
    anniversary: () => new Anniversary(),
    life_day: () => new LifeDay(),
};
