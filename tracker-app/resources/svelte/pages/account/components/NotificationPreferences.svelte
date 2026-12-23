<script lang="ts">
    import { t } from "$lib/i18n";
    import InputCheckbox from "$lib/components/form/InputCheckbox.svelte";
    import type { NotificationPreferenceViewModel } from "../models";

    interface Props {
        vm: NotificationPreferenceViewModel;
    }
    let { vm }: Props = $props();
</script>

<table class="table table-striped">
    <thead>
        <tr>
            <th>{t("Notification Type")}</th>
            <th class="text-center">{t("Email")}</th>
            <th class="text-center">{t("Push")}</th>
            <th class="text-center">{t("Website")}</th>
        </tr>
    </thead>
    <tbody>
        {#each vm.notification_enums as notification (notification.value)}
            <tr>
                <td>{notification.label}</td>
                <td class="text-center">
                    <InputCheckbox
                        bind:checked={
                            vm.notification_preferences[
                                notification.value as string
                            ].mail
                        }
                        aria_label={t(":type by email", { type: notification.label })}
                        onchange={() =>
                            vm.updateMailNotificationPreference(
                                notification.value as string,
                            )}
                    />
                </td>
                <td class="text-center">
                    <InputCheckbox
                        bind:checked={
                            vm.notification_preferences[
                                notification.value as string
                            ].fcm
                        }
                        aria_label={t(":type by push notification", { type: notification.label })}
                        onchange={() =>
                            vm.updateFcmNotificationPreference(
                                notification.value as string,
                            )}
                    />
                </td>
                <td class="text-center">
                    <InputCheckbox
                        bind:checked={
                            vm.notification_preferences[
                                notification.value as string
                            ].database
                        }
                        aria_label={t(":type on the website", { type: notification.label })}
                        onchange={() =>
                            vm.updateDatabaseNotificationPreference(
                                notification.value as string,
                            )}
                    />
                </td>
            </tr>
        {/each}
    </tbody>
</table>

<style>
    /* Four columns outgrew a phone's card, more so with a larger text size: each type's name
       gets its own line, with its three checkboxes under the channel headings */
    @media (max-width: 575.98px) {
        table,
        thead,
        tbody {
            display: block;
        }

        tr {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
        }

        th:first-child {
            display: none;
        }

        td:first-child {
            grid-column: 1 / -1;
            border-bottom-width: 0;
            padding-bottom: 0;
        }
    }
</style>
