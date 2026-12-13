import { t } from "$lib/i18n";
import type { CostumeOption } from "./display-types";

/** A costume picker's option text, marked when someone else is already its face character on the shift. */
export function costumeOptionLabel(option: CostumeOption): string {
    return option.warning ? t(":costume (taken on this shift)", { costume: option.label }) : option.label;
}
