import { router, usePage } from '@inertiajs/react';
import {
    APPEARANCE_COMMAND,
    APPEARANCE_DEFAULTS,
    APPEARANCE_THEMES,
    AppearanceButton,
    ColorSchemeToggle,
    CommandPaletteButton,
    ContrastToggle,
    NotificationBell,
    useColorScheme,
    useContrast,
    useViewWidth,
    ViewWidthToggle,
} from '@eduksx/ui';
import type { CommandItem } from '@eduksx/ui';
import { dateTime } from '@/lib/format';
import { INFO_PAGES, PAGES, visible } from '@/lib/nav';
import type { SharedProps } from '@/types/shared';

/**
 * Werkzeuge der Kopfzeile: Sprung zu Seiten und zur Suche, Glocke, Breite, Farbschema, Kontrast, Erscheinungsbild. Alle Wahlen liegen nur im
 * Browser.
 */
export default function HeaderTools() {
    const { auth, appearance } = usePage<SharedProps>().props;
    const [scheme, setScheme] = useColorScheme();
    const [contrast, setContrast] = useContrast();
    const [view, setView] = useViewWidth();
    const pages = auth
        ? [
              ...PAGES.filter(
                  (p) => p.ability !== undefined && visible(p, auth),
              ),
              ...INFO_PAGES,
          ]
        : INFO_PAGES.filter((p) => p.id !== 'sitemap');
    const items: CommandItem[] = [
        ...(auth
            ? [
                  {
                      id: 'search',
                      group: 'Aktionen',
                      label: 'In allen Inhalten suchen',
                      keywords: 'finden person telefon dokument',
                      suggested: true,
                      onSelect: () => router.visit('/suche'),
                  },
              ]
            : []),
        ...pages.map((page, index) => ({
            id: page.id,
            group: 'Seiten',
            label: page.label,
            hint: page.group,
            suggested: index < 5,
            onSelect: () => router.visit(page.path),
        })),
        APPEARANCE_COMMAND,
    ];
    const themes = APPEARANCE_THEMES.filter((t) =>
        appearance.themes.includes(t.key),
    );

    return (
        <>
            <CommandPaletteButton
                items={items}
                placeholder="Seite oder Befehl"
                emptyText={
                    auth
                        ? 'Keine Seite gefunden. Personen und Inhalte finden Sie mit dem Suchfeld auf «Start».'
                        : 'Keine Seite gefunden.'
                }
            />
            {auth ? (
                <NotificationBell
                    notifications={auth.notifications.map((n) => ({
                        id: n.id,
                        title: n.title,
                        text: n.text,
                        time: dateTime(n.at),
                        read: !n.unread,
                        onOpen: () => router.visit(n.href),
                    }))}
                    onMarkAllRead={() =>
                        router.post(
                            '/benachrichtigungen/gesehen',
                            {},
                            { preserveScroll: true, preserveState: true },
                        )
                    }
                />
            ) : null}
            <span className="hidden lg:inline-flex">
                <ViewWidthToggle value={view} onChange={setView} />
            </span>
            <ColorSchemeToggle value={scheme} onChange={setScheme} />
            <ContrastToggle value={contrast} onChange={setContrast} />
            <AppearanceButton
                defaults={{ ...APPEARANCE_DEFAULTS, theme: appearance.theme }}
                themes={themes}
            />
        </>
    );
}
