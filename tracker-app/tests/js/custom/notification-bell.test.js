// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { refreshBell, startBellRefresh } from '../../../resources/js/custom/notification-bell.js';

const URL = '/account/notification-bell';

function bell(count, { open = false } = {}) {
    return `<li class="nav-item dropdown" data-notification-bell="${URL}">
        <a class="nav-link" href="#">Notifications <span class="badge">${count}</span></a>
        <div class="dropdown-menu${open ? ' show' : ''}"><button type="submit">Read</button></div>
    </li>`;
}

function page(count, options) {
    document.body.innerHTML = `<ul class="navbar-nav">${bell(count, options)}</ul>`;
}

function respond(body, { ok = true, redirected = false } = {}) {
    return vi.fn().mockResolvedValue({ ok, redirected, text: () => Promise.resolve(body) });
}

const badge = () => document.querySelector('[data-notification-bell] .badge')?.textContent;

describe('refreshBell', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('swaps in the fresh bell and keeps going', async () => {
        page(3);
        const fetchBell = respond(bell(1));

        expect(await refreshBell(document, fetchBell)).toBe(true);

        expect(fetchBell).toHaveBeenCalledWith(URL, expect.objectContaining({ credentials: 'same-origin' }));
        expect(badge()).toBe('1');
    });

    it('keeps the highlight of the page it is on', async () => {
        page(3);
        document.querySelector('.nav-link').classList.add('active');

        await refreshBell(document, respond(bell(1)));

        expect(document.querySelector('[data-notification-bell] .nav-link').classList.contains('active')).toBe(true);
    });

    it('leaves an open menu alone', async () => {
        page(3, { open: true });
        const fetchBell = respond(bell(1));

        expect(await refreshBell(document, fetchBell)).toBe(true);

        expect(fetchBell).not.toHaveBeenCalled();
        expect(badge()).toBe('3');
    });

    it('leaves the bell alone while focus is inside it', async () => {
        page(3);
        document.querySelector('[data-notification-bell] button').focus();

        expect(await refreshBell(document, respond(bell(1)))).toBe(true);

        expect(badge()).toBe('3');
    });

    it('stops once the session has ended', async () => {
        page(3);

        expect(await refreshBell(document, respond('<form>login</form>', { redirected: true }))).toBe(false);
        expect(await refreshBell(document, respond('', { ok: false }))).toBe(false);
        //  logged out: the partial renders nothing
        expect(await refreshBell(document, respond(''))).toBe(false);

        expect(badge()).toBe('3');
    });

    it('stops on a page without a bell', async () => {
        const fetchBell = respond(bell(1));

        expect(await refreshBell(document, fetchBell)).toBe(false);
        expect(fetchBell).not.toHaveBeenCalled();
    });
});

describe('startBellRefresh', () => {
    let visibility;

    beforeEach(() => {
        vi.useFakeTimers();
        visibility = 'visible';
        vi.spyOn(document, 'visibilityState', 'get').mockImplementation(() => visibility);
        page(3);
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
        document.body.innerHTML = '';
    });

    it('refreshes every interval while the page is visible', async () => {
        const fetchBell = respond(bell(1));
        const stop = startBellRefresh({ fetchBell, interval: 1000 });

        await vi.advanceTimersByTimeAsync(999);
        expect(fetchBell).not.toHaveBeenCalled();
        await vi.advanceTimersByTimeAsync(1);
        expect(badge()).toBe('1');

        stop();
    });

    it('skips hidden pages and catches up when they come back', async () => {
        const fetchBell = respond(bell(1));
        const stop = startBellRefresh({ fetchBell, interval: 1000 });

        visibility = 'hidden';
        await vi.advanceTimersByTimeAsync(5000);
        expect(fetchBell).not.toHaveBeenCalled();

        visibility = 'visible';
        document.dispatchEvent(new Event('visibilitychange'));
        await vi.advanceTimersByTimeAsync(0);
        expect(fetchBell).toHaveBeenCalledTimes(1);

        stop();
    });

    it('keeps going after a network error and stops after a logout', async () => {
        const fetchBell = vi.fn()
            .mockRejectedValueOnce(new TypeError('Failed to fetch'))
            .mockResolvedValue({ ok: true, redirected: true, text: () => Promise.resolve('') });
        startBellRefresh({ fetchBell, interval: 1000 });

        await vi.advanceTimersByTimeAsync(1000);
        await vi.advanceTimersByTimeAsync(1000);
        await vi.advanceTimersByTimeAsync(5000);

        expect(fetchBell).toHaveBeenCalledTimes(2);
    });
});
