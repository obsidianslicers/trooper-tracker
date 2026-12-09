// @vitest-environment jsdom
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { installStoryTakeover } from '../../resources/svelte/models/StoryTakeover';
import type { PlayerProps } from '../../resources/svelte/models/types';
import { props } from './story';

const flush = () => new Promise((resolve) => setTimeout(resolve, 0));

describe('installStoryTakeover', () => {
    let root: Document;

    beforeEach(() => {
        root = document.implementation.createHTMLDocument();
        root.body.innerHTML = `
            <li data-wrapped-story="/plugins/wrapped/2026/story">
                <a href="/plugins/wrapped/2026"><i>star</i> 2026 Wrapped</a>
            </li>`;
    });

    function click(init: MouseEventInit = {}): MouseEvent {
        const event = new MouseEvent('click', { bubbles: true, cancelable: true, ...init });
        root.querySelector('i')!.dispatchEvent(event);

        return event;
    }

    it('plays the story over the page and takes it away on close', async () => {
        const remove = vi.fn();
        let close = () => {};
        const open = vi.fn(async (_: PlayerProps, onclose: () => void) => {
            close = onclose;

            return remove;
        });
        const load = vi.fn(async () => props() as PlayerProps);
        const go = vi.fn();
        installStoryTakeover(root, open, load, go);

        expect(click().defaultPrevented).toBe(true);
        click();
        await flush();

        expect(load).toHaveBeenCalledOnce();
        expect(load).toHaveBeenCalledWith('/plugins/wrapped/2026/story');
        expect(open).toHaveBeenCalledOnce();
        expect(go).not.toHaveBeenCalled();

        close();
        expect(remove).toHaveBeenCalledOnce();

        click();
        await flush();
        expect(open).toHaveBeenCalledTimes(2);
    });

    it('follows the link when the story cannot be loaded', async () => {
        const open = vi.fn();
        const go = vi.fn();
        installStoryTakeover(root, open, async () => null, go);

        click();
        await flush();

        expect(open).not.toHaveBeenCalled();
        expect(go).toHaveBeenCalledWith(expect.stringContaining('/plugins/wrapped/2026'));
    });

    it('leaves new-tab clicks to the browser', () => {
        const load = vi.fn();
        installStoryTakeover(root, vi.fn(), load, vi.fn());

        expect(click({ ctrlKey: true }).defaultPrevented).toBe(false);
        expect(click({ button: 1 }).defaultPrevented).toBe(false);
        expect(load).not.toHaveBeenCalled();
    });
});
