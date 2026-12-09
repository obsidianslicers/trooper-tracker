// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const { tooltips, sortables } = vi.hoisted(() => ({
    tooltips: new Map<HTMLElement, { setContent: ReturnType<typeof vi.fn>; dispose: ReturnType<typeof vi.fn> }>(),
    sortables: [] as { options: { onEnd: () => void }; destroy: ReturnType<typeof vi.fn> }[],
}));

vi.mock('bootstrap', () => ({
    Tooltip: {
        getInstance: (el: HTMLElement) => tooltips.get(el) ?? null,
        getOrCreateInstance: (el: HTMLElement) => {
            const instance = tooltips.get(el) ?? {
                setContent: vi.fn(),
                dispose: vi.fn(() => tooltips.delete(el)),
            };
            tooltips.set(el, instance);
            return instance;
        },
    },
}));
vi.mock('sortablejs', () => ({
    default: {
        create: (_node: HTMLElement, options: { onEnd: () => void }) => {
            const instance = { options, destroy: vi.fn() };
            sortables.push(instance);
            return instance;
        },
    },
}));

import { sortable } from '../../../../resources/svelte/lib/actions/sortable';
import { tooltip } from '../../../../resources/svelte/lib/actions/tooltip';
import { getCookie, setCookie } from '../../../../resources/svelte/lib/cookies';
import toasts from '../../../../resources/svelte/lib/states/toast-state.svelte';

describe('cookies', () => {
    beforeEach(() => {
        document.cookie.split('; ').forEach((cookie) => {
            document.cookie = `${cookie.split('=')[0]}=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/`;
        });
    });

    it('remembers a value as it was given', () => {
        setCookie('events_hosting', '3,14,15');

        expect(document.cookie).toContain('events_hosting=3,14,15');
        expect(getCookie('events_hosting')).toBe('3,14,15');
    });

    it('finds one cookie among several', () => {
        setCookie('a', '1');
        setCookie('events_only_mine', '1');
        setCookie('ab', '2');

        expect(getCookie('a')).toBe('1');
        expect(getCookie('ab')).toBe('2');
    });

    it('has nothing for a cookie never set', () => {
        expect(getCookie('missing')).toBeNull();
    });

    it('forgets an expired cookie', () => {
        setCookie('stale', '1', -1);

        expect(getCookie('stale')).toBeNull();
    });
});

describe('toast state', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        toasts.clear();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('shows a message and hides it after its delay', () => {
        toasts.success('Saved.', { delay: 1000 });

        expect(toasts.all).toMatchObject([{ text: 'Saved.', type: 'success', delay: 1000, allow_dismiss: true }]);

        vi.advanceTimersByTime(1000);

        expect(toasts.all).toEqual([]);
    });

    it('keeps errors and warnings up longer', () => {
        expect(toasts.danger('Failed.').delay).toBe(7500);
        expect(toasts.warning('Careful.').delay).toBe(5000);
        expect(toasts.info('Note.').delay).toBe(4000);
    });

    it('shows the same message once', () => {
        const first = toasts.danger('Failed.');

        expect(toasts.danger('Failed.').id).toBe(first.id);
        expect(toasts.warning('Failed.').id).not.toBe(first.id);
        expect(toasts.all).toHaveLength(2);
    });

    it('keeps a message with no delay until it is dismissed', () => {
        const toast = toasts.primary('Read me.', { delay: 0, allowDismiss: false });
        vi.advanceTimersByTime(60_000);

        expect(toasts.all).toEqual([toast]);

        toasts.dismiss(toast.id);

        expect(toasts.all).toEqual([]);
    });

    it.each(['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark'] as const)(
        'shows a %s message',
        (type) => {
            expect(toasts[type]('Hello').type).toBe(type);
        },
    );

    it('clears every message and its timer', () => {
        toasts.info('One.');
        toasts.info('Two.');

        toasts.clear();
        vi.advanceTimersByTime(10_000);

        expect(toasts.all).toEqual([]);
    });
});

describe('sortable action', () => {
    it('reports the new order of the rows, by their ids', () => {
        const onReorderComplete = vi.fn();
        const node = document.createElement('div');
        node.innerHTML = '<div data-id="3"></div><div data-id="x"></div><div data-id="1"></div><div></div>';

        const destroy = sortable({ onReorderComplete })(node);
        sortables.at(-1)!.options.onEnd();

        expect(onReorderComplete).toHaveBeenCalledWith([3, 1]);

        destroy();
        expect(sortables.at(-1)!.destroy).toHaveBeenCalled();
    });
});

describe('tooltip action', () => {
    beforeEach(() => tooltips.clear());

    it('adds a tooltip that can be reached by keyboard', () => {
        const span = document.createElement('span');

        tooltip(span, 'Stand-by');

        expect(span.getAttribute('data-bs-title')).toBe('Stand-by');
        expect(span.getAttribute('tabindex')).toBe('0');
        expect(tooltips.has(span)).toBe(true);
    });

    it('leaves the tab order of controls and focusable elements alone', () => {
        const button = document.createElement('button');
        const span = document.createElement('span');
        span.setAttribute('tabindex', '-1');

        tooltip(button, 'Save');
        tooltip(span, 'Hint');

        expect(button.hasAttribute('tabindex')).toBe(false);
        expect(span.getAttribute('tabindex')).toBe('-1');
    });

    it('adds no tooltip without text', () => {
        const span = document.createElement('span');

        tooltip(span, '');

        expect(tooltips.has(span)).toBe(false);
    });

    it('follows the text as it changes, and goes away with it', () => {
        const span = document.createElement('span');
        const action = tooltip(span, null);

        action.update('Going');
        expect(tooltips.has(span)).toBe(true);

        const instance = tooltips.get(span)!;
        action.update('Stand-by');
        expect(instance.setContent).toHaveBeenCalledWith({ '.tooltip-inner': 'Stand-by' });

        action.update(null);
        expect(instance.dispose).toHaveBeenCalled();
        expect(tooltips.has(span)).toBe(false);
    });

    it('removes the tooltip with the element', () => {
        const span = document.createElement('span');
        const action = tooltip(span, 'Going');
        const instance = tooltips.get(span)!;

        action.destroy();

        expect(instance.dispose).toHaveBeenCalled();
    });
});
