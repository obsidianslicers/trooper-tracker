import { describe, expect, it } from 'vitest';
import { INTRO_MS, SLIDE_MS, WrappedStoryViewModel, slidesFor } from '../../resources/svelte/models/WrappedStoryViewModel.svelte';
import { props, story } from './story';

describe('slidesFor', () => {
    it('shows every slide for a full year, ending with the holiday greeting', () => {
        expect(slidesFor(story())).toEqual([
            'intro', 'troops', 'hours', 'charity', 'calendar', 'costumes', 'event_types',
            'squad', 'milestones', 'standing', 'garrison', 'summary', 'holidays',
        ]);
    });

    it('leaves out slides with nothing to say', () => {
        const quiet = story({
            hours: 0, funds: 0, charities: [], costumes: [], event_types: [{ name: 'Parade', troops: 1 }],
            squad: [], milestones: [], awards: [],
        });

        expect(slidesFor(quiet)).toEqual(['intro', 'troops', 'calendar', 'standing', 'garrison', 'summary', 'holidays']);
    });
});

describe('WrappedStoryViewModel', () => {
    it('moves to the next slide when its time is up', () => {
        const vm = new WrappedStoryViewModel(props());

        vm.advance(INTRO_MS - 1);
        expect(vm.slide).toBe('intro');
        expect(vm.progressOf(0)).toBeCloseTo(1, 2);

        vm.advance(1);
        expect(vm.slide).toBe('troops');
        expect(vm.progressOf(0)).toBe(1);
        expect(vm.progressOf(1)).toBe(0);

        vm.advance(SLIDE_MS / 2);
        expect(vm.progressOf(1)).toBe(0.5);
    });

    it('stands still while paused or held', () => {
        const vm = new WrappedStoryViewModel(props());

        vm.togglePause();
        vm.advance(INTRO_MS * 2);
        expect(vm.index).toBe(0);

        vm.togglePause();
        vm.is_held = true;
        vm.advance(INTRO_MS * 2);
        expect(vm.index).toBe(0);
    });

    it('stays on the last slide and can start over', () => {
        const vm = new WrappedStoryViewModel(props());
        const last = vm.slides.length - 1;

        vm.go(99);
        expect(vm.index).toBe(last);
        vm.next();
        vm.advance(SLIDE_MS * 3);
        expect(vm.index).toBe(last);
        expect(vm.progressOf(last)).toBe(1);

        vm.replay();
        expect(vm.index).toBe(0);
        vm.previous();
        expect(vm.index).toBe(0);
    });

    it('restarts animations on every jump', () => {
        const vm = new WrappedStoryViewModel(props());
        const jumps = vm.jumps;

        vm.next();
        vm.previous();
        expect(vm.jumps).toBe(jumps + 2);
    });

    it('formats numbers and money, and counts saga viewings', () => {
        const vm = new WrappedStoryViewModel(props({ hours: 70 }));

        expect(vm.number(1234)).toBe('1,234');
        expect(vm.money(25000)).toBe('$25,000');
        expect(vm.saga_viewings).toBe(3);
    });

    it('translates with plurals, falling back to the English key', () => {
        const vm = new WrappedStoryViewModel({ ...props(), messages: { 'Happy holidays': 'Joyeuses fêtes' } });

        expect(vm.t('Happy holidays')).toBe('Joyeuses fêtes');
        expect(vm.t('troop|troops', {}, 1)).toBe('troop');
        expect(vm.t('troop|troops', {}, 3)).toBe('troops');
    });
});
