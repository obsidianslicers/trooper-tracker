import { SubmitableViewModel, type ISubmitableViewModel } from "$lib/domains/types.svelte";
import { getRoute } from "$lib/utils";
import { useForm } from "@inertiajs/svelte";
import type { PluginSettingField, PluginSettingSection, UpdateSettingsPageData } from "../types";

type SettingsForm = { settings: Record<string, string> };

export class UpdateSettingsViewModel
    extends SubmitableViewModel<UpdateSettingsViewModel, SettingsForm>
    implements ISubmitableViewModel<SettingsForm> {

    plugin: UpdateSettingsPageData["plugin"];
    fields: PluginSettingField[];
    sections: PluginSettingSection[];

    constructor(pageData: UpdateSettingsPageData) {
        super();

        this.plugin = pageData.plugin;
        this.fields = pageData.settings;
        this.sections = groupFields(pageData.settings);
        this.form = useForm<SettingsForm>({
            settings: Object.fromEntries(pageData.settings.map((field) => [field.key, field.value])),
        });
    }

    errorsFor(field: PluginSettingField): string | string[] {
        return (this.form.errors as Record<string, string>)[`settings.${field.key}`] ?? [];
    }

    submit = (e: Event) => {
        e.preventDefault();

        this.form.post(getRoute("admin.plugins.settings.update", { slug: this.plugin.slug }));
    };
}

/**
 * One section per group, in the order each group first appears, so a group's settings stay
 * together. Settings without a group get a section with no title.
 */
function groupFields(fields: PluginSettingField[]): PluginSettingSection[] {
    const sections = new Map<string | null, PluginSettingSection>();

    for (const field of fields) {
        const section = sections.get(field.group) ?? { title: field.group, fields: [] };
        section.fields.push(field);
        sections.set(field.group, section);
    }

    return [...sections.values()];
}
