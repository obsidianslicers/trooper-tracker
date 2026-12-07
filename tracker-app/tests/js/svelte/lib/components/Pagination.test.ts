// @vitest-environment jsdom
import { render } from '@testing-library/svelte';
import { describe, expect, it } from 'vitest';
import type { PageLink } from '../../../../../resources/svelte/lib/domains/types.svelte';
import Pagination from '../../../../../resources/svelte/lib/components/ui/Pagination.svelte';

const url = (n: number) => `/admin/costumes?page=${n}`;

function links(current: number, last: number): PageLink[] {
    return [
        { url: current > 1 ? url(current - 1) : null, label: '&laquo; Previous', active: false },
        ...Array.from({ length: last }, (_, i) => ({ url: url(i + 1), label: String(i + 1), active: i + 1 === current })),
        { url: current < last ? url(current + 1) : null, label: 'Next &raquo;', active: false },
    ];
}

describe('Pagination', () => {
    it('names a disabled Previous as a disabled link, which may carry a label', () => {
        const { container } = render(Pagination, { links: links(1, 3) });

        const previous = container.querySelector('.page-item.disabled .page-link')!;
        expect(previous.tagName).toBe('SPAN');
        expect(previous.getAttribute('role')).toBe('link');
        expect(previous.getAttribute('aria-disabled')).toBe('true');
        expect(previous.getAttribute('aria-label')).toBe('Previous');
    });

    it('leaves the current page as plain text marked current', () => {
        const { container } = render(Pagination, { links: links(2, 3) });

        const current = container.querySelector('[aria-current="page"]')!;
        expect(current.textContent?.trim()).toBe('2');
        expect(current.hasAttribute('role')).toBe(false);
        expect(current.hasAttribute('aria-label')).toBe(false);
    });

    it('keeps an enabled Next a real link', () => {
        const { getByRole } = render(Pagination, { links: links(2, 3) });

        expect(getByRole('link', { name: 'Next' }).getAttribute('href')).toBe(url(3));
        expect(getByRole('link', { name: 'Next' }).hasAttribute('aria-disabled')).toBe(false);
    });
});
