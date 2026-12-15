import { ViewModel } from "$lib/domains/types.svelte";
import { getRoute } from "$lib/utils";
import { router } from "@inertiajs/svelte";
import { SvelteSet } from "svelte/reactivity";
import type { CostumeRow, ListPageData } from "../types";

export class ListViewModel extends ViewModel {
    costumes: CostumeRow[] = $state([]);
    search_term: string = $state("");
    face_characters: string[] = $state([]);
    /** Show only this character's costumes; ANY_FACE_CHARACTER for every tagged one, "" for all. */
    character_filter: string = $state("");

    /** The costumes ticked on this page, to tag as one face character. */
    selected = new SvelteSet<number>();
    face_character: string = $state("");
    assigning: boolean = $state(false);
    assign_error: string | null = $state(null);

    constructor(pageData: ListPageData) {
        super();

        this.costumes = pageData.costumes.data;
        this.search_term = pageData.search_term;
        this.face_characters = pageData.face_characters;
        this.character_filter = pageData.face_character;
    }

    search = (e: Event) => {
        e.preventDefault();

        this.visitList();
    };

    filterByCharacter = () => {
        this.visitList();
    };

    private visitList() {
        const params: Record<string, string> = {};
        const term = this.search_term.trim();

        if (term.length > 0) {
            params.search_term = term;
        }

        if (this.character_filter !== "") {
            params.face_character = this.character_filter;
        }

        router.visit(getRoute("admin.costumes.index", params));
    }

    get all_selected(): boolean {
        return this.costumes.length > 0 && this.costumes.every((costume) => this.selected.has(costume.id));
    }

    isSelected(costume: CostumeRow): boolean {
        return this.selected.has(costume.id);
    }

    toggle(costume: CostumeRow) {
        if (this.selected.has(costume.id)) {
            this.selected.delete(costume.id);
        } else {
            this.selected.add(costume.id);
        }
    }

    toggleAll = () => {
        const select = !this.all_selected;

        this.selected.clear();

        if (select) {
            this.costumes.forEach((costume) => this.selected.add(costume.id));
        }
    };

    clearSelection = () => {
        this.selected.clear();
        this.face_character = "";
    };

    assignFaceCharacter = (e: Event) => {
        e.preventDefault();

        if (this.selected.size === 0) {
            return;
        }

        this.assigning = true;
        this.assign_error = null;

        router.post(getRoute("admin.costumes.assign-face-character"), {
            costume_ids: [...this.selected],
            face_character: this.face_character.trim(),
        }, {
            preserveScroll: true,
            //  the page stays mounted: show the rows and characters as they are now
            onSuccess: (page) => {
                const props = page.props as unknown as ListPageData;
                this.costumes = props.costumes.data;
                this.face_characters = props.face_characters;
                this.clearSelection();
            },
            onError: (errors) => {
                this.assign_error = Object.values(errors)[0] ?? null;
            },
            onFinish: () => {
                this.assigning = false;
            },
        });
    };

    updateUrl(costume: CostumeRow): string {
        return getRoute("admin.costumes.edit", { costume: costume.id });
    }

    deleteUrl(costume: CostumeRow): string {
        return getRoute("admin.costumes.delete", { costume: costume.id });
    }
}
