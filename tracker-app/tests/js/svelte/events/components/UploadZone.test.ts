// @vitest-environment jsdom
import { fireEvent, render } from '@testing-library/svelte';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({ router: { post: vi.fn() } }));

import UploadZone from '../../../../../resources/svelte/pages/events/components/display/UploadZone.svelte';
import { EventDisplayViewModel } from '../../../../../resources/svelte/pages/events/models/vms/EventDisplayViewModel.svelte';

const image = (name: string) => new File(['x'], name, { type: 'image/jpeg' });

describe('UploadZone', () => {
    it('uploads the photos as the kind picked and tells analytics how many', async () => {
        const vm = new EventDisplayViewModel([]);
        const send = vi.spyOn(vm, 'send').mockImplementation(() => {});
        const { container } = render(UploadZone, { vm, url: '/events/upload/4', default_instructional: false });

        const files = [image('a.jpg'), image('b.jpg')];
        await fireEvent.change(container.querySelector('input[type="file"]')!, { target: { files } });

        const [url, data, options] = send.mock.calls[0];
        expect(url).toBe('/events/upload/4');
        expect(data).toMatchObject({ upload_type: 'troop' });
        expect(options?.track).toEqual({ name: 'photo_uploaded', properties: { count: 2, type: 'troop' } });
    });
});
