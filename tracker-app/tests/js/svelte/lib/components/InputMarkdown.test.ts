// @vitest-environment jsdom
import { render } from '@testing-library/svelte';
import EasyMDE from 'easymde';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import InputMarkdown from '../../../../../resources/svelte/lib/components/form/InputMarkdown.svelte';

describe('InputMarkdown', () => {
    beforeEach(() => {
        // the test's cleanup removes the editor's DOM before Svelte's teardown puts the textarea back
        vi.spyOn(EasyMDE.prototype, 'toTextArea').mockImplementation(() => {});
    });

    it('gives the editor field its label, since EasyMDE hides the labelled textarea', () => {
        const { container } = render(InputMarkdown, { label: 'Message', value: '' });

        const field = container.querySelector('.CodeMirror textarea')!;
        expect(field.getAttribute('aria-label')).toBe('Message');
    });

    it('adds no name of its own when there is no label', () => {
        const { container } = render(InputMarkdown, { value: '' });

        const field = container.querySelector('.CodeMirror textarea')!;
        expect(field.hasAttribute('aria-label')).toBe(false);
    });
});
