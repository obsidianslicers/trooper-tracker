import { useForm } from "@inertiajs/svelte";

export type Option = { value: string | number | boolean | object, label: string };

/** The tracker's drawn emoji: the values of App\Enums\Emoji. */
export type EmojiName =
    | 'bolt-left' | 'bolt-right' | 'calendar' | 'danger' | 'group' | 'heart' | 'info' | 'link'
    | 'megaphone' | 'pin' | 'success' | 'target' | 'ticket' | 'trophy' | 'warning';

/** A smiley a plugin offers in the markdown editors; `code` is the text inserted. */
export type Smiley = { title: string; code: string; image_url: string };

/** A notice from Command Staff, as UnreadNoticeResource sends it. */
export type UnreadNotice = {
    id: number;
    type: 'info' | 'success' | 'warning' | 'danger';
    heading: string;
    title: string;
    html: string;
};

export type PageLink = { url: string | null; label: string; active: boolean };

export type Paginated<T> = {
    data: T[];
    links: PageLink[];
};

/** A Laravel resource collection of one page of a paginator. */
export type PaginatedResource<T> = {
    data: T[];
    meta: { links: PageLink[] };
};

export abstract class ViewModel {
}

export interface ITrooperStamps {
    created_id: number;
    created_at: string;
    created_exact: string | null;
    created_by: string;
    updated_id: number;
    updated_at: string;
    updated_exact: string | null;
    updated_by: string;
    deleted_id: number;
    deleted_at: string;
    deleted_exact: string | null;
    deleted_by: string;
}

export interface ISubmitableViewModel<TForm extends Record<string, any> = any> {
    form: ReturnType<typeof useForm<TForm>>;
    submitting: boolean;
    dirty: boolean;
    errors: Record<string, string[]>;
    submit: (e: Event) => void;
}

export abstract class SubmitableViewModel<T, TForm extends Record<string, any> = any> extends ViewModel {
    public form = null as unknown as ReturnType<typeof useForm<TForm>>;

    get submitting(): boolean {
        return this.form?.processing ?? false;
    }

    get dirty(): boolean {
        return this.form?.isDirty ?? false;
    }

    get errors(): Record<string, string[]> {
        return this.form?.errors ?? {};
    }
}