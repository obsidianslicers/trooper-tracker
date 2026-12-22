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
        home_country_code: null,
        home_postal_code: '',
        ...options
    };

    data.locale = data.locale ?? '';
    data.home_postal_code = data.home_postal_code ?? '';

    propertyRemover(data, ['display_costumes', 'theme_enums', 'locale_options', 'postal_code_countries']);

    return useForm<DetailsForm>(data);
}

export type DetailsForm = {
    display_name: string;
    legal_name: string;
    phone: string;
    display_costume_id: number | null;
    theme: string;
    locale: string | null;
    home_country_code: string | null;
    home_postal_code: string | null;
};

export type DetailsPageData = DetailsForm & {
    display_costumes: Option[];
    theme_enums: Option[];
    locale_options: Option[];
    postal_code_countries: Option[];
}

export class DetailsViewModel extends SubmitableViewModel<DetailsViewModel, DetailsForm> {
    display_costumes: Option[] = $state([]);
    theme_enums: Option[] = $state([]);
    locale_options: Option[] = $state([]);
    postal_code_countries: Option[] = $state([]);

    constructor(pageData: DetailsPageData, private readonly onsaved?: () => void) {
        super();
        // Initialize Inertia's useForm hook directly inside the instance
        this.form = generatorForm(pageData);
        this.display_costumes = pageData.display_costumes || [];
        this.theme_enums = pageData.theme_enums || [];
        this.locale_options = pageData.locale_options || [];
        this.postal_code_countries = pageData.postal_code_countries || [];
    }

    //  Empty when the garrison hasn't picked any postal code countries.
    get can_set_home(): boolean {
        return this.postal_code_countries.length > 0;
    }

    get picks_country(): boolean {
        return this.postal_code_countries.length > 1;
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