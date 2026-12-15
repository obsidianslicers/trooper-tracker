// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { describe, expect, it } from 'vitest';
import NoticeTypePicker from '../../../../../../resources/svelte/pages/admin/notices/components/NoticeTypePicker.svelte';
import type { NoticeFormPageData } from '../../../../../../resources/svelte/pages/admin/notices/models/types';

const options: NoticeFormPageData['type_options'] = [
    { value: 'info', label: 'NOW HEAR THIS!', emoji: 'info' },
    { value: 'warning', label: 'ATTENTION TROOPERS!', emoji: 'warning' },
];

describe('NoticeTypePicker', () => {
    it('shows each type with its drawn emoji', () => {
        const { container } = render(NoticeTypePicker, { label: 'Type', options, value: 'info' });

        expect(screen.getByRole('group', { name: 'Type' })).toBeTruthy();
        const sources = [...container.querySelectorAll('img.emoji')].map((img) => img.getAttribute('src'));
        expect(sources).toEqual(['/img/emoji/info.svg', '/img/emoji/warning.svg']);
        expect((screen.getByRole('radio', { name: 'NOW HEAR THIS!' }) as HTMLInputElement).checked).toBe(true);
    });

    it('picks the type that is pressed', async () => {
        render(NoticeTypePicker, { label: 'Type', options, value: 'info' });

        await fireEvent.click(screen.getByText('ATTENTION TROOPERS!'));

        expect((screen.getByRole('radio', { name: 'ATTENTION TROOPERS!' }) as HTMLInputElement).checked).toBe(true);
    });

    it('shows the errors', () => {
        render(NoticeTypePicker, { label: 'Type', options, value: null, errors: ['Pick a type.'] });

        expect(screen.getByText('Pick a type.')).toBeTruthy();
    });
});
