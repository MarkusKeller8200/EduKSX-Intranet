import type { FormField, Values } from '@/components/form-dialog';
import type { Choice } from '@/types/intranet';

/** Wiederkehrende Felder der Formulare. */
export function audienceField(groups: Choice[]): FormField {
    return {
        name: 'audience',
        label: 'Zielgruppen',
        type: 'multi',
        options: groups,
        hint: 'Ohne Auswahl sehen es alle.',
    };
}

export function categoryField(categories: Choice[]): FormField {
    return {
        name: 'category_id',
        label: 'Kategorie',
        type: 'select',
        options: categories,
    };
}

export function locationField(locations: Choice[]): FormField {
    return {
        name: 'location_id',
        label: 'Standort',
        type: 'select',
        options: locations,
    };
}

export function entries(map: Record<string, string>): Choice[] {
    return Object.entries(map).map(([value, label]) => ({ value, label }));
}

/** Bisherige Angaben als Vorgabe; leere Felder als leerer Text. */
export function initialValues<T extends object>(
    entry: T,
    names: (keyof T & string)[],
): Values {
    return Object.fromEntries(
        names.map((name) => [name, (entry[name] ?? '') as Values[string]]),
    );
}

/** Der Server erkennt damit, ob jemand anders inzwischen gespeichert hat. */
export function withVersion(entry: { lock_version: number }) {
    return (values: Values) => ({
        ...values,
        lock_version: entry.lock_version,
    });
}
