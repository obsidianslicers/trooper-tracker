// Keeps the navbar's notification bell current while a page stays open: a new notification
// shows up, and one another officer already handled goes away, without a page load. Once a
// minute, while the tab is visible, it fetches the bell again and swaps it in. It never swaps
// while the menu is open or focus is inside it, so nothing moves under the trooper's hand.
// A page that comes back into view catches up at once.

export const REFRESH_MS = 60_000;

const BELL = '[data-notification-bell]';

function isInUse(bell, doc) {
    return bell.querySelector('.dropdown-menu.show') !== null || bell.contains(doc.activeElement);
}

// Resolves true to keep refreshing, false to stop: the bell is gone or the session ended
// (a redirect to the login or setup page, or an error status).
export async function refreshBell(doc = document, fetchBell = fetch) {
    const bell = doc.querySelector(BELL);
    if (!bell) {
        return false;
    }
    if (isInUse(bell, doc)) {
        return true;
    }

    const response = await fetchBell(bell.dataset.notificationBell, {
        credentials: 'same-origin',
        headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
    });
    if (!response.ok || response.redirected) {
        return false;
    }

    const template = doc.createElement('template');
    template.innerHTML = (await response.text()).trim();
    const fresh = template.content.firstElementChild;
    if (!fresh?.matches(BELL)) {
        return false;
    }

    //  the trooper may have opened it while the request was out
    if (isInUse(bell, doc)) {
        return true;
    }
    //  the server can't tell which page asked, so keep the page's own "you are here" highlight
    const active = bell.querySelector('.nav-link')?.classList.contains('active') ?? false;
    fresh.querySelector('.nav-link')?.classList.toggle('active', active);
    bell.replaceWith(fresh);
    return true;
}

export function startBellRefresh({
    doc = document,
    fetchBell = fetch,
    interval = REFRESH_MS,
    now = () => Date.now(),
} = {}) {
    let last = now();
    let stopped = false;

    const tick = async () => {
        if (stopped || doc.visibilityState !== 'visible') {
            return;
        }
        last = now();
        //  a network blip isn't the end of the session: try again next time
        const keep = await refreshBell(doc, fetchBell).catch(() => true);
        if (!keep) {
            stop();
        }
    };

    const timer = setInterval(tick, interval);
    const onVisible = () => {
        if (now() - last >= interval) {
            tick();
        }
    };
    doc.addEventListener('visibilitychange', onVisible);

    function stop() {
        stopped = true;
        clearInterval(timer);
        doc.removeEventListener('visibilitychange', onVisible);
    }

    return stop;
}
