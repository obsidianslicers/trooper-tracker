<script lang="ts">
    import { t } from "$lib/i18n";
    import ActionMenu from "$lib/components/ui/actionmenus/ActionMenu.svelte";
    import ActionMenuDelete from "$lib/components/ui/actionmenus/ActionMenuDelete.svelte";
    import ActionMenuUpdate from "$lib/components/ui/actionmenus/ActionMenuUpdate.svelte";
    import InputText from "$lib/components/form/InputText.svelte";
    import CreateButton from "$lib/components/ui/buttons/CreateButton.svelte";
    import Pagination from "$lib/components/ui/Pagination.svelte";
    import pageState from "$lib/states/page-state.svelte";
    import { getRoute } from "$lib/utils";
    import { usePage } from "@inertiajs/svelte";
    import { ANY_FACE_CHARACTER, ListViewModel, type ListPageData } from "./models";

    const page = usePage<ListPageData>();

    pageState.title = t("Costumes");

    let vm = new ListViewModel(page.props);
</script>

<div class="row mb-3">
    <div class="col-sm-12 col-md-6">
        <form
            class="input-group"
            onsubmit={vm.search}
            role="search"
            aria-label={t("Search costumes")}
        >
            <input
                type="text"
                class="form-control rounded-start"
                placeholder={t("Search name or face character (at least 3 chars)")}
                aria-label={t("Search name or face character (at least 3 chars)")}
                bind:value={vm.search_term}
            />
            <button type="submit" class="btn btn-outline-secondary" aria-label={t("Search")}>
                <i class="fa fa-fw fa-search"></i>
            </button>
        </form>
    </div>
    <div class="col-sm-12 col-md-4 mt-2 mt-md-0">
        <select class="form-select" bind:value={vm.character_filter} onchange={vm.filterByCharacter}
                aria-label={t("Show costumes by face character")}>
            <option value="">{t("All costumes")}</option>
            <option value={ANY_FACE_CHARACTER}>{t("Every face character")}</option>
            {#each vm.face_characters as character (character)}
                <option value={character}>{character}</option>
            {/each}
        </select>
    </div>
</div>

{#if vm.selected.size > 0}
    <form class="costume-bulk card card-body mb-3" onsubmit={vm.assignFaceCharacter}
          aria-label={t("Set the face character of the ticked costumes")}>
        <p class="mb-2">
            {t("Face character for the :count ticked costume|Face character for the :count ticked costumes", {}, vm.selected.size)}
        </p>
        <div class="costume-bulk__row">
            <div class="costume-bulk__input">
                <InputText bare={true} bind:value={vm.face_character} options={vm.face_characters}
                           placeholder={t("e.g. Darth Vader")} errors={vm.assign_error ?? []} />
            </div>
            <button type="submit" class="btn btn-primary" disabled={vm.assigning} aria-busy={vm.assigning}>
                {vm.face_character.trim() === "" ? t("Clear") : t("Set")}
            </button>
            <button type="button" class="btn btn-link" onclick={vm.clearSelection}>{t("Never mind")}</button>
        </div>
        <small class="text-muted mt-2">
            {t("Leave it blank to clear it. Only this page's costumes can be ticked at once.")}
        </small>
    </form>
{/if}

<div class="table-responsive">
    <table class="table table-striped align-middle">
        <thead>
            <tr>
                <th class="costume-select">
                    <input type="checkbox" class="form-check-input" checked={vm.all_selected}
                           disabled={vm.costumes.length === 0} onchange={vm.toggleAll}
                           aria-label={t("Tick every costume on this page")} />
                </th>
                <th>{t("Name")}</th>
                <th class="text-end">
                    <CreateButton label={t("Costume")} href={getRoute("admin.costumes.create")} small={true} />
                </th>
            </tr>
        </thead>
        <tbody>
            {#each vm.costumes as costume (costume.id)}
                <tr>
                    <td class="costume-select">
                        <input type="checkbox" class="form-check-input" checked={vm.isSelected(costume)}
                               onchange={() => vm.toggle(costume)}
                               aria-label={t("Tick :name", { name: costume.name })} />
                    </td>
                    <td>
                        {costume.name}
                        {#if costume.face_character}
                            <br />
                            <span class="small">
                                {t("Face character: :character", { character: costume.face_character })}
                            </span>
                        {/if}
                        <br />
                        <i class="text-muted small">{costume.organizations}</i>
                    </td>
                    <td>
                        <ActionMenu>
                            <ActionMenuUpdate href={vm.updateUrl(costume)} />
                            {#if costume.can_delete}
                                <ActionMenuDelete href={vm.deleteUrl(costume)} />
                            {/if}
                        </ActionMenu>
                    </td>
                </tr>
            {:else}
                <tr>
                    <td colspan="3" class="text-muted">{t("No costumes to show.")}</td>
                </tr>
            {/each}
        </tbody>
    </table>
</div>

<Pagination links={page.props.costumes.meta.links} />

<style>
    .costume-select {
        width: 2.5rem;
    }

    .costume-bulk__row {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        gap: 0.5rem;
    }

    .costume-bulk__input {
        flex: 1 1 14rem;
    }
</style>
