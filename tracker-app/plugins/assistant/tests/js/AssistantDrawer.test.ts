// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import AssistantDrawer from '../../resources/svelte/AssistantDrawer.svelte';
import type { DrawerProps } from '../../resources/svelte/models/types';
import { answered } from './sse';

const props: DrawerProps = {
    ask_url: '/plugins/assistant/ask',
    feedback_url: '/plugins/assistant/feedback',
    help_url: '/faq',
    max_question_chars: 500,
    reads_records: false,
    messages: {},
};

function openButton(): HTMLAnchorElement {
    const opener = document.createElement('a');
    opener.href = '#';
    opener.dataset.assistantOpen = '';
    opener.textContent = 'Ask';
    document.body.appendChild(opener);

    return opener;
}

describe('AssistantDrawer', () => {
    beforeEach(() => {
        sessionStorage.clear();
        document.body.innerHTML = '';
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('opens from the navbar button and closes with Escape', async () => {
        const { container } = render(AssistantDrawer, { ...props, http: vi.fn() });
        const drawer = container.querySelector('#assistant-drawer') as HTMLElement;

        expect(drawer.classList.contains('open')).toBe(false);
        await fireEvent.click(openButton());
        expect(drawer.classList.contains('open')).toBe(true);

        await fireEvent.keyDown(document, { key: 'Escape' });
        expect(drawer.classList.contains('open')).toBe(false);
    });

    it('leaves no backdrop behind when opened before the page finished loading', async () => {
        await import('bootstrap');
        const { container } = render(AssistantDrawer, { ...props, http: vi.fn() });

        await fireEvent.click(openButton());
        window.dispatchEvent(new Event('load'));
        await fireEvent.click(container.querySelector('.btn-close') as HTMLElement);

        expect(document.querySelectorAll('.offcanvas-backdrop')).toHaveLength(0);
        expect(document.body.style.overflow).toBe('');
    });

    it('says when Ask can look up the member\'s own records', () => {
        const { unmount } = render(AssistantDrawer, { ...props, http: vi.fn() });
        expect(screen.queryByText(/Ask can look up your own sign-ups/)).toBeNull();
        unmount();

        render(AssistantDrawer, { ...props, reads_records: true, http: vi.fn() });
        expect(screen.getByText(/Ask can look up your own sign-ups and costumes/)).toBeTruthy();
        expect(screen.queryByText(/Answers come from the Help page/)).toBeNull();
    });

    it('asks an example question and offers the page as a link', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue(
            answered('Open My account, Costumes tab.', [{ key: 'account', label: 'My account', url: '/account' }]),
        ));
        render(AssistantDrawer, { ...props, http: vi.fn() });
        await fireEvent.click(openButton());

        await fireEvent.click(screen.getByRole('button', { name: 'How do I add a costume?' }));

        // The link comes with the final reply, after the answer has streamed in.
        const link = await screen.findByRole('link', { name: 'Take me there: My account' });
        expect(screen.getByText('Open My account, Costumes tab.')).toBeTruthy();
        expect(link.getAttribute('href')).toBe('/account');
    });

    it('sends the question on Enter', async () => {
        const fetch = vi.fn().mockResolvedValue(answered('Yes.'));
        vi.stubGlobal('fetch', fetch);
        render(AssistantDrawer, { ...props, http: vi.fn() });
        await fireEvent.click(openButton());

        const box = screen.getByLabelText('Your question');
        await fireEvent.input(box, { target: { value: 'Can I bring a guest?' } });
        await fireEvent.keyDown(box, { key: 'Enter' });

        expect(fetch).toHaveBeenCalledTimes(1);
        expect(await screen.findByText('Yes.')).toBeTruthy();
    });
});
