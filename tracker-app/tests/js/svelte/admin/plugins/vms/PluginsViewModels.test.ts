import { describe, expect, it, vi } from 'vitest';

const { post, reload, formPost } = vi.hoisted(() => ({
    post: vi.fn(),
    reload: vi.fn(),
    formPost: vi.fn(),
}));

vi.mock('@inertiajs/svelte', () => ({
    router: { post, reload },
    useForm: (data: Record<string, unknown>) => ({
        ...data,
        post: formPost,
        reset: vi.fn(),
        errors: { 'settings.webhook_url': 'The webhook url must be a URL.' },
        processing: false,
        isDirty: false,
    }),
}));
vi.mock('ziggy-js', () => ({
    route: (name: string, params: Record<string, unknown> = {}) =>
        `/${name}?${new URLSearchParams(params as Record<string, string>).toString()}`,
}));

import {
    ListViewModel,
    UpdateSettingsViewModel,
} from '../../../../../../resources/svelte/pages/admin/plugins/models/vms';
import type {
    PluginDeployStatus,
    PluginRow,
} from '../../../../../../resources/svelte/pages/admin/plugins/models/types';

const plugin = (overrides: Partial<PluginRow> = {}): PluginRow => ({
    slug: 'discord',
    name: 'Discord',
    description: null,
    author: null,
    capabilities: [],
    version: '1.0.0',
    pending_upgrade: null,
    source: 'Bundled',
    status: { label: 'Disabled', tone: 'secondary', title: null },
    requirements: null,
    last_error: null,
    has_settings: true,
    toggle: 'enable',
    can_enable: true,
    enable_confirm: null,
    is_installed: false,
    ...overrides,
});

const idle: PluginDeployStatus = {
    state: 'idle',
    message: null,
    last_run: null,
    is_runner_missing: false,
};

const listVm = (plugins: PluginRow[], deploy: PluginDeployStatus = idle) =>
    new ListViewModel({
        plugins,
        uploads: { is_enabled: true, max_megabytes: '10' },
        missing: [],
        deploy,
    });

describe('ListViewModel', () => {
    it('enables a plain plugin straight away and shows its new state', () => {
        const vm = listVm([plugin()]);

        vm.toggle(vm.plugins[0]);

        const [url, , options] = post.mock.calls.at(-1)!;
        expect(url).toBe('/admin.plugins.enable?slug=discord');
        expect(vm.working).toBe('discord');

        const enabled = plugin({ toggle: 'disable', status: { label: 'Enabled', tone: 'success', title: null } });
        options.onSuccess({ props: { plugins: [enabled] } });
        options.onFinish();
        expect(vm.plugins[0].toggle).toBe('disable');
        expect(vm.working).toBeNull();
    });

    it('asks before turning on a plugin that can do things', () => {
        post.mockClear();
        const vm = listVm([plugin({ enable_confirm: 'Turn on Discord? It posts events.' })]);

        vm.toggle(vm.plugins[0]);

        expect(post).not.toHaveBeenCalled();
        expect(vm.is_confirming).toBe(true);
        expect(vm.pending?.message).toBe('Turn on Discord? It posts events.');

        vm.confirm();
        expect(post.mock.calls.at(-1)![0]).toBe('/admin.plugins.enable?slug=discord');
        expect(vm.is_confirming).toBe(false);
    });

    it('disables or cancels without asking', () => {
        const vm = listVm([plugin({ toggle: 'cancel' })]);

        vm.toggle(vm.plugins[0]);

        expect(post.mock.calls.at(-1)![0]).toBe('/admin.plugins.disable?slug=discord');
    });

    it('asks before uninstalling, and does nothing when cancelled', () => {
        post.mockClear();
        const vm = listVm([plugin({ is_installed: true })]);

        vm.confirmUninstall(vm.plugins[0]);
        expect(vm.pending?.danger).toBe(true);
        vm.cancel();
        expect(post).not.toHaveBeenCalled();

        vm.confirmUninstall(vm.plugins[0]);
        vm.confirm();
        expect(post.mock.calls.at(-1)![0]).toBe('/admin.plugins.uninstall?slug=discord');
    });

    it('uploads the picked archive as form data', () => {
        const vm = listVm([]);
        const archive = new File(['zip'], 'greeter.zip');

        vm.pickArchive(archive);
        vm.install(new Event('submit'));

        expect(vm.form.archive).toBe(archive);
        expect(formPost).toHaveBeenLastCalledWith('/admin.plugins.install?', expect.objectContaining({ forceFormData: true }));
    });
});

describe('ListViewModel deploy', () => {
    const requested: PluginDeployStatus = {
        state: 'requested',
        message: 'Requested at 2:59pm. The server starts it within a minute.',
        last_run: null,
        is_runner_missing: false,
    };

    it('asks the server to deploy and shows the request', () => {
        const vm = listVm([plugin()]);
        expect(vm.is_deploying).toBe(false);

        vm.requestDeploy();

        const [url, , options] = post.mock.calls.at(-1)!;
        expect(url).toBe('/admin.plugins.request-deploy?');
        expect(vm.is_requesting_deploy).toBe(true);

        options.onSuccess({ props: { plugins: [plugin()], deploy: requested } });
        options.onFinish();

        expect(vm.deploy).toEqual(requested);
        expect(vm.is_deploying).toBe(true);
        expect(vm.is_requesting_deploy).toBe(false);
    });

    it('reloads the deploy status and the plugins it turned on', () => {
        const vm = listVm([plugin()], requested);

        vm.refreshDeploy();

        const [options] = reload.mock.calls.at(-1)!;
        expect(options.only).toEqual(['deploy', 'plugins']);

        const enabled = plugin({ toggle: 'disable', status: { label: 'Enabled', tone: 'success', title: null } });
        options.onSuccess({ props: { plugins: [enabled], deploy: idle } });

        expect(vm.is_deploying).toBe(false);
        expect(vm.plugins[0].status.label).toBe('Enabled');
    });
});

describe('UpdateSettingsViewModel', () => {
    const vm = new UpdateSettingsViewModel({
        plugin: { slug: 'discord', name: 'Discord' },
        settings: [
            { key: 'webhook_url', type: 'secret', label: 'Webhook URL', help: null, group: null, value: '', is_saved: true, is_from_environment: false },
            { key: 'is_loud', type: 'boolean', label: 'Loud', help: null, group: null, value: '0', is_saved: false, is_from_environment: false },
        ],
    });

    it('keeps settings without a group in one untitled section', () => {
        expect(vm.sections).toEqual([{ title: null, fields: vm.fields }]);
    });

    it('puts each group in its own section, its settings together', () => {
        const field = (key: string, group: string | null) =>
            ({ key, type: 'boolean', label: key, help: null, group, value: '0', is_saved: false, is_from_environment: false }) as const;
        const grouped = new UpdateSettingsViewModel({
            plugin: { slug: 'galactic-holidays', name: 'Galactic Holidays' },
            settings: [
                field('fourth', 'May the Fourth'),
                field('fifth', 'Revenge of the Fifth'),
                field('fourth_preview', 'May the Fourth'),
                field('loose', null),
            ],
        });

        expect(grouped.sections.map((section) => [section.title, section.fields.map((f) => f.key)])).toEqual([
            ['May the Fourth', ['fourth', 'fourth_preview']],
            ['Revenge of the Fifth', ['fifth']],
            [null, ['loose']],
        ]);
    });

    it('starts the form from the saved values', () => {
        expect(vm.form.settings).toEqual({ webhook_url: '', is_loud: '0' });
    });

    it('finds the errors for each setting', () => {
        expect(vm.errorsFor(vm.fields[0])).toBe('The webhook url must be a URL.');
        expect(vm.errorsFor(vm.fields[1])).toEqual([]);
    });

    it('saves to the plugin settings', () => {
        vm.submit(new Event('submit'));

        expect(formPost).toHaveBeenLastCalledWith('/admin.plugins.settings.update?slug=discord');
    });
});
