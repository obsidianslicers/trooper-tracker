export type PluginStatus = {
    label: string;
    tone: "success" | "warning" | "danger" | "info" | "secondary";
    title: string | null;
};

export type PluginCapability = {
    value: string;
    label: string;
    explanation: string;
};

export type PluginRow = {
    slug: string;
    name: string;
    description: string | null;
    author: string | null;
    capabilities: PluginCapability[];
    version: string;
    pending_upgrade: string | null;
    source: string;
    status: PluginStatus;
    requirements: { text: string; is_problem: boolean } | null;
    last_error: string | null;
    has_settings: boolean;
    toggle: "enable" | "disable" | "cancel";
    can_enable: boolean;
    enable_confirm: string | null;
    is_installed: boolean;
};

export type MissingPlugin = {
    slug: string;
    details: string;
    last_error: string | null;
};

export type PluginDeployStatus = {
    state: "idle" | "requested" | "running";
    message: string | null;
    last_run: { succeeded: boolean; text: string; log: string | null } | null;
    is_runner_missing: boolean;
};

export type ListPageData = {
    plugins: PluginRow[];
    uploads: { is_enabled: boolean; max_megabytes: string };
    missing: MissingPlugin[];
    deploy: PluginDeployStatus;
};

export type PluginSettingField = {
    key: string;
    type: "text" | "url" | "email" | "number" | "boolean" | "secret";
    label: string;
    help: string | null;
    group: string | null;
    value: string;
    is_saved: boolean;
    is_from_environment: boolean;
};

export type PluginSettingSection = {
    title: string | null;
    fields: PluginSettingField[];
};

export type UpdateSettingsPageData = {
    plugin: { slug: string; name: string };
    settings: PluginSettingField[];
};
