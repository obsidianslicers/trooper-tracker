import { SubmitableViewModel, type Option } from "$lib/domains/types.svelte";
import { createPartialReloadOptions, getRoute, propertyRemover } from "$lib/utils";
import { useForm, type InertiaForm } from "@inertiajs/svelte";

function generatorForm(options: Partial<DetailsForm> = {}): InertiaForm<DetailsForm> {
    const data = {
        id: 0,
        display_name: '',
        legal_name: '',
        display_costume_id: null,
        phone: '',
        theme: '',
        locale: '',
        home_postal_code: '',
        ...options
    };

    data.locale = data.locale ?? '';
    data.home_postal_code = data.home_postal_code ?? '';

    propertyRemover(data, ['display_costumes', 'theme_enums', 'locale_options', 'can_set_home']);

    return useForm<DetailsForm>(data);
}

export type DetailsForm = {
    display_name: string;
    legal_name: string;
    phone: string;
    display_costume_id: number | null;
    theme: string;
    locale: string | null;
    home_postal_code: string | null;
};

export type DetailsPageData = DetailsForm & {
    display_costumes: Option[];
    theme_enums: Option[];
    locale_options: Option[];
    can_set_home: boolean;
}

export class DetailsViewModel extends SubmitableViewModel<DetailsViewModel, DetailsForm> {
    display_costumes: Option[] = $state([]);
    theme_enums: Option[] = $state([]);
    locale_options: Option[] = $state([]);
    //  False when the garrison turned home postal codes off.
    can_set_home: boolean = false;

    constructor(pageData: DetailsPageData, private readonly onsaved?: () => void) {
        super();
        // Initialize Inertia's useForm hook directly inside the instance
        this.form = generatorForm(pageData);
        this.display_costumes = pageData.display_costumes || [];
        this.theme_enums = pageData.theme_enums || [];
        this.locale_options = pageData.locale_options || [];
        this.can_set_home = pageData.can_set_home ?? false;
    }

    submit = async (e: Event) => {
        e.preventDefault();

        const url = getRoute('account.update-profile');

        const options = createPartialReloadOptions({
            preserveScroll: false,
            onSuccess: (page: any) => {
                // Access the direct data return value mapped to page props
                const results = page.props.results;

                this.form.defaults();
                this.onsaved?.();

                if (results) {
                }
            }
        });

        this.form.post(url, options);
    };
}