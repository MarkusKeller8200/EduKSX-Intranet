import { Link } from '@inertiajs/react';
import { buttonClasses, SearchField, Tile, TileGrid } from '@eduksx/ui';
import { useState } from 'react';
import { Nothing, Section } from '@/components/data-list';
import AppLayout from '@/layouts/app-layout';
import { matches } from '@/lib/format';
import type { AppEntry } from '@/types/intranet';

export default function Apps({ apps }: { apps: AppEntry[] }) {
    const [query, setQuery] = useState('');
    const list = apps.filter((a) => matches(query, a.name, a.description));
    const groups = [...new Set(list.map((a) => a.category?.name ?? 'Weitere'))];

    return (
        <AppLayout
            title="Fachanwendungen"
            description="Programme und Webseiten für die tägliche Arbeit. Anmelden müssen Sie sich dort selbst."
        >
            <div className="max-w-sm">
                <SearchField
                    aria-label="Anwendungen filtern"
                    placeholder="Name filtern"
                    value={query}
                    onValueChange={setQuery}
                />
            </div>
            {list.length === 0 ? <Nothing title="Keine Anwendung" /> : null}
            {groups.map((group) => (
                <Section key={group} title={group}>
                    <TileGrid label={group}>
                        {list
                            .filter(
                                (a) =>
                                    (a.category?.name ?? 'Weitere') === group,
                            )
                            .map((a) => (
                                <Tile
                                    key={a.id}
                                    title={a.name}
                                    action={
                                        <span className="flex flex-wrap gap-2">
                                            {a.open_mode === 'tab' ? null : (
                                                <Link
                                                    href={`/anwendungen/${a.id}`}
                                                    className={buttonClasses({
                                                        size: 'sm',
                                                    })}
                                                    aria-label={`Im Intranet öffnen: ${a.name}`}
                                                >
                                                    Im Intranet öffnen
                                                </Link>
                                            )}
                                            {a.open_mode === 'embed' ? null : (
                                                <a
                                                    href={a.url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className={buttonClasses({
                                                        size: 'sm',
                                                        variant: 'outline',
                                                    })}
                                                    aria-label={`Neuer Tab: ${a.name}`}
                                                >
                                                    Neuer Tab
                                                </a>
                                            )}
                                        </span>
                                    }
                                >
                                    {a.description}
                                </Tile>
                            ))}
                    </TileGrid>
                </Section>
            ))}
        </AppLayout>
    );
}
