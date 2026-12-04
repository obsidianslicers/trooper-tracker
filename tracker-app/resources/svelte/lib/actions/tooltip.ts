import { Tooltip } from "bootstrap";

type Text = string | null | undefined;

/**
 * A Bootstrap tooltip with the given text, for `use:tooltip={text}`. Unlike a plain `title`, it
 * also shows when tapped on a touch screen. Empty text means no tooltip.
 */
export function tooltip(element: HTMLElement, title: Text) {
    function show(text: Text) {
        if (!text) return;
        element.setAttribute("data-bs-title", text);
        if (!element.hasAttribute("tabindex") && !element.matches("a, button, input, select, textarea")) {
            element.setAttribute("tabindex", "0");
        }
        Tooltip.getOrCreateInstance(element);
    }

    show(title);

    return {
        update(next: Text) {
            const instance = Tooltip.getInstance(element);
            if (instance && next) {
                instance.setContent({ ".tooltip-inner": next });
            } else if (instance) {
                instance.dispose();
            } else {
                show(next);
            }
        },
        destroy() {
            Tooltip.getInstance(element)?.dispose();
        },
    };
}
