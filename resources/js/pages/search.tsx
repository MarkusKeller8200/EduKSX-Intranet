import { router } from '@inertiajs/react';
import { Button, SearchField } from '@eduksx/ui';
import { useState } from 'react';
import { Nothing, Section } from '@/components/data-list';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';

type Result = {
    key: string;
    label: string;
    items: { title: string; text: string; href: string; external: boolean }[];
};

export default function Search({
    query,
    results,
}: {
    query: string;
    results: Result[];
}) {
    const [value, setValue] = useState(query);

    return (
        <AppLayout
            title="Suche"
            description="Durchsucht alles, was Sie sehen dürfen. Dateien werden nach Titel und Name gefunden, nicht nach Inhalt."
        >
            <form
                role="search"
                className="flex max-w-2xl gap-2"
                onSubmit={(e) => {
                    e.preventDefault();
                    router.get('/suche', { q: value });
                }}
            >
                <div className="min-w-0 flex-1">
                    <SearchField
                        autoFocus
                        aria-label="Suchwörter"
                        value={value}
                        onValueChange={setValue}
                    />
                </div>
                <Button type="submit">Suchen</Button>
            </form>
            {query !== '' && results.length === 0 ? (
                <Nothing title={`Nichts gefunden zu «${query}»`}>
                    Weniger oder andere Wörter helfen oft.
                </Nothing>
            ) : null}
            {results.map((group) => (
                <Section key={group.key} title={group.label}>
                    <ul className="flex max-w-3xl flex-col gap-3 text-sm">
                        {group.items.map((item) => (
                            <li key={item.href + item.title}>
                                <TextLink
                                    href={item.href}
                                    external={item.external}
                                >
                                    {item.title}
                                </TextLink>
                                {item.text ? (
                                    <span className="block wrap-anywhere text-muted-foreground">
                                        {item.text}
                                    </span>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                </Section>
            ))}
        </AppLayout>
    );
}
