// @vitest-environment jsdom
import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';

const { getOrCreateInstance } = vi.hoisted(() => ({
    // opening a section in Bootstrap is animated; here it opens at once and says so
    getOrCreateInstance: vi.fn((el) => ({
        show: () => {
            el.classList.add('show');
            el.dispatchEvent(new Event('shown.bs.collapse'));
        },
    })),
}));

vi.mock('bootstrap', () => ({ Collapse: { getOrCreateInstance } }));

const page = `
    <a id="to-row" href="#row-7">Your sign-up</a>
    <a id="to-roster" href="#roster" data-expand=".shift">Sign up</a>
    <a id="to-open" href="#open-row">Open row</a>
    <a id="to-missing" href="#nowhere">Missing</a>
    <a id="to-bad" href="#%E0%A4%A">Bad</a>
    <a id="to-top" href="#">Top</a>
    <div class="collapse" id="outer">
        <div class="collapse" id="inner"><div id="row-7">Row 7</div></div>
    </div>
    <div class="collapse show"><div id="open-row">Open</div></div>
    <div id="roster">Roster</div>
    <div class="collapse shift" id="shift-1"></div>
    <div class="collapse shift show" id="shift-2"></div>
`;

const click = (id) => {
    const event = new MouseEvent('click', { bubbles: true, cancelable: true });
    document.getElementById(id).dispatchEvent(event);

    return event;
};

describe('hash links into collapsed sections', () => {
    beforeAll(async () => {
        await import('../../../resources/js/custom/hash-link-collapse.js');
    });

    beforeEach(() => {
        document.body.innerHTML = page;
        getOrCreateInstance.mockClear();
        Element.prototype.scrollIntoView = vi.fn();
        vi.spyOn(history, 'pushState');
    });

    it('opens every closed section around the target, then scrolls to it', () => {
        const event = click('to-row');

        expect(event.defaultPrevented).toBe(true);
        expect(getOrCreateInstance.mock.calls.map(([el, options]) => [el.id, options])).toEqual([
            ['inner', { toggle: false }],
            ['outer', { toggle: false }],
        ]);
        expect(document.getElementById('row-7').scrollIntoView).toHaveBeenCalledWith({ behavior: 'smooth', block: 'start' });
        expect(history.pushState).toHaveBeenCalledWith(null, '', '#row-7');
    });

    it('also opens the sections the link names', () => {
        const event = click('to-roster');

        expect(event.defaultPrevented).toBe(true);
        expect(getOrCreateInstance.mock.calls.map(([el]) => el.id)).toEqual(['shift-1']);
    });

    it('leaves a link to a visible target to the browser', () => {
        const event = click('to-open');

        expect(event.defaultPrevented).toBe(false);
        expect(getOrCreateInstance).not.toHaveBeenCalled();
        expect(history.pushState).not.toHaveBeenCalled();
    });

    it.each(['to-missing', 'to-bad', 'to-top'])('ignores a link with no target (%s)', (id) => {
        expect(click(id).defaultPrevented).toBe(false);
        expect(getOrCreateInstance).not.toHaveBeenCalled();
    });

    it('ignores clicks that are not on a hash link', () => {
        document.getElementById('roster').dispatchEvent(new MouseEvent('click', { bubbles: true }));

        expect(getOrCreateInstance).not.toHaveBeenCalled();
    });

    it('opens the sections around the target in the address on arrival', () => {
        history.replaceState(null, '', '#row-7');

        document.dispatchEvent(new Event('DOMContentLoaded'));

        expect(getOrCreateInstance).toHaveBeenCalledTimes(2);
        history.replaceState(null, '', '#');
    });

    it('does nothing on arrival without a hash', () => {
        history.replaceState(null, '', location.pathname);

        document.dispatchEvent(new Event('DOMContentLoaded'));

        expect(getOrCreateInstance).not.toHaveBeenCalled();
    });
});
