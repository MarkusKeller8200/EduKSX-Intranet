import { router, usePage } from '@inertiajs/react';
import {
    Badge,
    Button,
    Card,
    CardContent,
    CardHeader,
    SearchField,
} from '@eduksx/ui';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { CategoryBadge } from '@/components/labels';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { day, dateOf, eventTime, period } from '@/lib/format';
import type {
    Announcement,
    AppEntry,
    Poll,
    Reservation,
    SchoolEvent,
} from '@/types/intranet';
import type { SharedProps } from '@/types/shared';

type Props = {
    announcements: Announcement[];
    events: SchoolEvent[] | null;
    polls: Poll[] | null;
    pins:
        | { id: string; title: string; author: string; excerpt: string }[]
        | null;
    reservations: Reservation[] | null;
    apps: AppEntry[] | null;
};

/** Was heute gilt. Ausgeschaltete Bereiche kommen als null und fehlen. */
export default function Start({
    announcements,
    events,
    polls,
    pins,
    reservations,
    apps,
}: Props) {
    const { auth, organization } = usePage<SharedProps>().props;
    const [query, setQuery] = useState('');
    const open = polls?.filter((p) => !p.voted) ?? [];

    return (
        <AppLayout
            title="Start"
            heading={`Guten Tag, ${auth?.user.name ?? ''}`}
            description={organization || undefined}
        >
            <form
                role="search"
                className="flex max-w-2xl gap-2"
                onSubmit={(e) => {
                    e.preventDefault();
                    router.get('/suche', { q: query });
                }}
            >
                <div className="min-w-0 flex-1">
                    <SearchField
                        aria-label="Intranet durchsuchen"
                        placeholder="Person, Dokument, Thema"
                        value={query}
                        onValueChange={setQuery}
                    />
                </div>
                <Button type="submit">Suchen</Button>
            </form>
            <div className="grid items-start gap-4 lg:grid-cols-3">
                <div className="flex min-w-0 flex-col gap-4 lg:col-span-2">
                    <Panel
                        title="Mitteilungen"
                        href="/mitteilungen"
                        empty="Zurzeit gibt es keine Mitteilungen."
                    >
                        {announcements.map((a) => (
                            <li key={a.id} className="flex flex-col gap-1">
                                <span className="flex flex-wrap items-center gap-2">
                                    <span className="font-medium">
                                        <TextLink
                                            href={`/mitteilungen/${a.id}`}
                                        >
                                            {a.title}
                                        </TextLink>
                                    </span>
                                    {a.is_pinned ? (
                                        <Badge variant="info">Wichtig</Badge>
                                    ) : null}
                                    <CategoryBadge category={a.category} />
                                </span>
                                <span className="text-sm">{a.excerpt}</span>
                                <span className="text-sm text-muted-foreground">
                                    {day(
                                        a.published_at
                                            ? dateOf(a.published_at)
                                            : null,
                                    )}
                                </span>
                            </li>
                        ))}
                    </Panel>
                    {apps && apps.length > 0 ? (
                        <Panel title="Fachanwendungen" href="/anwendungen">
                            <li className="flex flex-wrap gap-x-5 gap-y-2">
                                {apps.map((a) => (
                                    <TextLink
                                        key={a.id}
                                        external={a.open_mode === 'tab'}
                                        href={
                                            a.open_mode === 'tab'
                                                ? a.url
                                                : `/anwendungen/${a.id}`
                                        }
                                    >
                                        {a.name}
                                    </TextLink>
                                ))}
                            </li>
                        </Panel>
                    ) : null}
                    {pins ? (
                        <Panel
                            title="Pinnwand"
                            href="/pinnwand"
                            empty="Die Pinnwand ist leer."
                        >
                            {pins.map((p) => (
                                <li key={p.id} className="text-sm">
                                    <TextLink href={`/pinnwand#${p.id}`}>
                                        {p.title}
                                    </TextLink>
                                    <span className="block text-muted-foreground">
                                        {p.author}: {p.excerpt}
                                    </span>
                                </li>
                            ))}
                        </Panel>
                    ) : null}
                </div>
                <div className="flex min-w-0 flex-col gap-4">
                    {events ? (
                        <Panel
                            title="Nächste Termine"
                            href="/termine"
                            empty="Keine Termine erfasst."
                        >
                            {events.map((e) => (
                                <li key={e.id} className="text-sm">
                                    <TextLink
                                        href={`/termine?tag=${e.starts_on}`}
                                    >
                                        {e.title}
                                    </TextLink>
                                    <span className="block text-muted-foreground">
                                        {eventTime(e)}
                                        {e.place ? `, ${e.place}` : ''}
                                    </span>
                                </li>
                            ))}
                        </Panel>
                    ) : null}
                    {open.length > 0 ? (
                        <Panel title="Ihre Meinung zählt" href="/umfragen">
                            {open.map((p) => (
                                <li key={p.id} className="text-sm">
                                    <TextLink href={`/umfragen/${p.id}`}>
                                        {p.title}
                                    </TextLink>
                                    <span className="block text-muted-foreground">
                                        bis {day(p.closes_on)}
                                    </span>
                                </li>
                            ))}
                        </Panel>
                    ) : null}
                    {reservations ? (
                        <Panel
                            title="Meine Reservationen"
                            href="/reservationen/eigene"
                            empty="Sie haben nichts reserviert."
                        >
                            {reservations.map((r) => (
                                <li key={r.id} className="text-sm">
                                    {r.resource}
                                    {r.status === 'requested' ? (
                                        <>
                                            {' '}
                                            <Badge variant="warning">
                                                angefragt
                                            </Badge>
                                        </>
                                    ) : null}
                                    <span className="block text-muted-foreground">
                                        {period(r.starts_at, r.ends_at)}
                                    </span>
                                </li>
                            ))}
                        </Panel>
                    ) : null}
                </div>
            </div>
        </AppLayout>
    );
}

function Panel({
    title,
    href,
    empty,
    children,
}: {
    title: string;
    href: string;
    empty?: string;
    children: ReactNode;
}) {
    const isEmpty = Array.isArray(children) && children.length === 0;

    return (
        <Card>
            <CardHeader
                title={title}
                action={
                    <span className="text-sm">
                        <TextLink href={href}>
                            Alle
                            <span className="sr-only"> in «{title}»</span>
                        </TextLink>
                    </span>
                }
            />
            <CardContent>
                {isEmpty ? (
                    <p className="text-sm text-muted-foreground">{empty}</p>
                ) : (
                    <ul className="flex flex-col gap-3">{children}</ul>
                )}
            </CardContent>
        </Card>
    );
}
