import { usePage } from '@inertiajs/react';
import type { Rule, SharedProps } from '@/types/shared';

/** Darf das angemeldete Konto das? Geprüft wird immer auf dem Server; hier geht es nur um Knöpfe. */
export function useCan(): (rule: Rule) => boolean {
    const { auth } = usePage<SharedProps>().props;

    return (rule) => auth?.can[rule] ?? false;
}
