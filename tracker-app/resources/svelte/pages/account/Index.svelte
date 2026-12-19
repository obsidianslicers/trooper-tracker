<script lang="ts">
    import { t } from "$lib/i18n";
    import PluginSlot from "$lib/components/PluginSlot.svelte";
    import Alert from "$lib/components/ui/Alert.svelte";
    import Tab from "$lib/components/ui/tabs/Tab.svelte";
    import TabContent from "$lib/components/ui/tabs/TabContent.svelte";
    import TabHeader from "$lib/components/ui/tabs/TabHeader.svelte";
    import TabPanel from "$lib/components/ui/tabs/TabPanel.svelte";
    import Tabs from "$lib/components/ui/tabs/Tabs.svelte";
    import pageState from "$lib/states/page-state.svelte";
    import { usePage } from "@inertiajs/svelte";
    import CancelDeletion from "./components/CancelDeletion.svelte";
    import CheckDetails from "./components/CheckDetails.svelte";
    import Costumes from "./components/Costumes.svelte";
    import CreditRequests from "./components/CreditRequests.svelte";
    import Details from "./components/Details.svelte";
    import Friends from "./components/Friends.svelte";
    import Memberships from "./components/Memberships.svelte";
    import Minors from "./components/Minors.svelte";
    import Notifications from "./components/Notifications.svelte";
    import Delete from "./components/RequestDeletion.svelte";
    import { IndexViewModel, type IndexPageData } from "./models";

    const page = usePage<IndexPageData>();

    pageState.title = t("Trooper Account");

    let vm = new IndexViewModel(page.props);

    let needs_details_check = $state(vm.pageData.needs_details_check);
    const detailsChecked = () => (needs_details_check = false);
</script>

{#if needs_details_check}
    <CheckDetails onconfirmed={detailsChecked} />
{/if}

{#if vm.has_deletion_request}
    <CancelDeletion deletionDate={vm.deletion_date} />
{/if}

<Tabs defaultTab="profile">
    <TabHeader>
        <Tab id="profile">{t("Profile")}</Tab>
        <Tab id="notifications">{t("Notifications")}</Tab>
        {#if !vm.is_handler}
            <Tab id="costumes">{t("Costumes")}</Tab>
        {/if}
        <Tab id="memberships">{t("Memberships")}</Tab>
        <Tab id="credit-requests">{t("Credit Requests")}</Tab>
        {#if vm.has_friends}
            <Tab id="friends">{t("Friends")}</Tab>
        {/if}
        {#if vm.has_minors}
            <Tab id="minors">{t("Cadets")}</Tab>
        {/if}
        {#if !vm.has_deletion_request}
            <Tab id="delete">{t("Delete Account")}</Tab>
        {/if}
    </TabHeader>
    <TabContent>
        <TabPanel id="profile">
            {#if vm.is_visitor && vm.visitation_expiration_datetime}
                <Alert>
                    {t("Your visitor status expires :date", { date: vm.visitation_expiration_datetime })}
                </Alert>
            {/if}
            <Details details={vm.pageData?.details} onsaved={detailsChecked} />
            <PluginSlot name="account.profile.sections" />
        </TabPanel>
        <TabPanel id="notifications">
            <Notifications notifications={vm.pageData?.notifications} />
        </TabPanel>
        <TabPanel id="costumes">
            <Costumes costumes={vm.pageData?.costumes} />
        </TabPanel>
        <TabPanel id="memberships">
            <Memberships
                is_visitor={vm.pageData?.is_visitor}
                memberships={vm.pageData?.memberships}
            />
        </TabPanel>
        <TabPanel id="credit-requests">
            <CreditRequests requests={vm.pageData?.credit_requests ?? []} />
        </TabPanel>
        <TabPanel id="friends">
            <Friends friends={vm.pageData?.friends} />
        </TabPanel>
        <TabPanel id="minors">
            <Minors minors={vm.pageData?.minors} />
        </TabPanel>
        <TabPanel id="delete">
            <Delete />
        </TabPanel>
    </TabContent>
</Tabs>
