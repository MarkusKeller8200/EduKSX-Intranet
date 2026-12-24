import type { NavGroup } from '@eduksx/ui';
import {
    Archive,
    Blocks,
    BookOpen,
    BookUser,
    CalendarCheck,
    CalendarClock,
    CalendarDays,
    DoorOpen,
    FileText,
    Inbox,
    KeyRound,
    LayoutDashboard,
    LayoutGrid,
    MapPin,
    Megaphone,
    Pin,
    ScrollText,
    Search,
    Server,
    Settings,
    Shield,
    Tags,
    Trash2,
    Users,
    UsersRound,
    Vote,
} from '@eduksx/ui/lucide';
import type { ComponentType } from 'react';
import pages from '@/lib/pages.json';
import type { Auth, Feature, Rule } from '@/types/shared';

/**
 * Alle Seiten aus einer Quelle (`pages.json`): Menü, Suche und Sitemap. Dass keine Seite fehlt, prüft SitemapTest.
 */
export type Page = {
    id: string;
    path: string;
    label: string;
    group: string;
    icon?: string;
    /** nötiges Recht; null = für alle Angemeldeten; fehlt = nicht im Menü */
    ability?: Rule | null;
    /** Bereich, den die Administration ausschalten kann */
    feature?: Feature;
    /** Weg dorthin, wenn die Seite nicht im Menü steht */
    via?: string;
};

const ICONS: Record<string, ComponentType<{ className?: string }>> = {
    Blocks,
    BookOpen,
    BookUser,
    CalendarCheck,
    CalendarClock,
    CalendarDays,
    DoorOpen,
    FileText,
    Inbox,
    KeyRound,
    LayoutDashboard,
    Archive,
    LayoutGrid,
    MapPin,
    Megaphone,
    Pin,
    ScrollText,
    Search,
    Server,
    Settings,
    Shield,
    Tags,
    Trash2,
    Users,
    UsersRound,
    Vote,
};

export const PAGES = pages as Page[];

export const INFO_PAGES = PAGES.filter((p) => p.group === 'Info' && !p.via);

export function visible(page: Page, auth: Auth | null): boolean {
    if (page.feature && !auth?.features[page.feature]) return false;

    return page.ability ? (auth?.can[page.ability] ?? false) : true;
}

function icon(name: string | undefined) {
    const Icon = ICONS[name ?? ''];

    return Icon ? <Icon className="size-4" aria-hidden /> : undefined;
}

export function navGroups(auth: Auth | null): NavGroup[] {
    const groups: NavGroup[] = [];
    for (const page of PAGES) {
        if (page.ability === undefined || !visible(page, auth)) continue;
        const link = {
            id: page.id,
            label: page.label,
            href: page.path,
            icon: icon(page.icon),
        };
        const group = groups.find((g) => g.id === page.group);
        if (page.group === page.label) {
            groups.push({ ...link, id: page.group });
        } else if (group) {
            group.items?.push(link);
        } else {
            groups.push({
                id: page.group,
                label: page.group,
                icon: icon(page.icon),
                items: [link],
            });
        }
    }

    if (auth && auth.modules.length > 0) {
        // vor «Administration», die immer zuletzt steht
        const last = groups.findIndex((g) => g.id === 'Administration');
        groups.splice(last < 0 ? groups.length : last, 0, {
            id: 'Module',
            label: 'EduKSX-Module',
            icon: icon('Blocks'),
            items: auth.modules.map((module) => ({
                id: `module-${module.key}`,
                label: module.name,
                ...(module.menu.length === 1
                    ? { href: module.menu[0].url, external: 'tab' as const }
                    : {
                          items: module.menu.map((entry, index) => ({
                              id: `module-${module.key}-${index}`,
                              label: entry.title,
                              href: entry.url,
                              external: 'tab' as const,
                          })),
                      }),
            })),
        });
    }

    return groups;
}

/** Aktueller Menüeintrag: die längste Adresse, unter der die Seite liegt. */
export function currentPage(path: string): Page | undefined {
    return PAGES.filter(
        (p) =>
            p.ability !== undefined &&
            (path === p.path ||
                (p.path !== '/' &&
                    p.path !== '/admin' &&
                    path.startsWith(`${p.path}/`))),
    ).sort((a, b) => b.path.length - a.path.length)[0];
}
