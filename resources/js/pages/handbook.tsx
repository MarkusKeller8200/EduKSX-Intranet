import { Link, router } from '@inertiajs/react';
import {
    Alert,
    Badge,
    Button,
    DeleteButton,
    Markdown,
    SearchField,
} from '@eduksx/ui';
import { useState } from 'react';
import { Facts, Nothing, Section } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { dateTime, day, matches } from '@/lib/format';
import { initialValues, withVersion } from '@/lib/form-fields';
import { useCan } from '@/lib/use-can';

type Entry = {
    id: string;
    title: string;
    depth: number;
    number: string;
    parent_id: string | null;
    review_on: string | null;
};
type PageDetail = {
    id: string;
    parent_id: string | null;
    title: string;
    body: string;
    position: number;
    responsible: string | null;
    review_on: string | null;
    version_number: number;
    lock_version: number;
    updated_at: string;
    editable: boolean;
};
type Version = {
    version_number: number;
    change_note: string | null;
    created_at: string;
    author: string | null;
};

export default function Handbook({
    tree,
    page,
    version,
    versions,
    today,
}: {
    tree: Entry[];
    page: PageDetail | null;
    version: { version_number: number; title: string; body: string } | null;
    versions: Version[];
    today: string;
}) {
    const can = useCan();
    const [form, setForm] = useState<FormSpec | null>(null);
    const due = tree.filter((t) => t.review_on && t.review_on <= today);
    const edit = (current: PageDetail | null, parent?: string) =>
        setForm({
            title: current ? 'Seite bearbeiten' : 'Seite anlegen',
            url: current ? `/handbuch/${current.id}` : '/handbuch',
            method: current ? 'put' : 'post',
            submit: 'Speichern',
            size: 'lg',
            fields: [
                { name: 'title', label: 'Titel', required: true },
                {
                    name: 'body',
                    label: 'Text',
                    type: 'markdown',
                    required: true,
                    rows: 14,
                },
                {
                    name: 'parent_id',
                    label: 'Liegt unter',
                    type: 'select',
                    hint: 'Leer = eigenes Kapitel.',
                    options: tree
                        .filter((t) => t.id !== current?.id)
                        .map((t) => ({
                            value: t.id,
                            label: `${t.number} ${t.title}`,
                        })),
                },
                {
                    name: 'position',
                    label: 'Reihenfolge',
                    type: 'number',
                    hint: 'Kleine Zahlen stehen weiter oben.',
                },
                {
                    name: 'responsible',
                    label: 'Zuständige Stelle',
                    hint: 'Funktion, keine Person.',
                },
                {
                    name: 'review_on',
                    label: 'Nächste Prüfung',
                    type: 'date',
                },
                {
                    name: 'change_note',
                    label: 'Was hat sich geändert?',
                    hint: 'Steht bei der Fassung.',
                },
            ],
            initial: current
                ? initialValues(current, [
                      'title',
                      'body',
                      'parent_id',
                      'position',
                      'responsible',
                      'review_on',
                  ])
                : { parent_id: parent ?? '' },
            payload: current ? withVersion(current) : undefined,
        });

    return (
        <AppLayout
            title={version?.title ?? page?.title ?? 'Handbuch'}
            description={
                page ? undefined : 'Regeln, Abläufe und Wissen der Schule.'
            }
            actions={
                <>
                    {page ? (
                        <Button
                            variant="outline"
                            onClick={() => window.print()}
                        >
                            Drucken
                        </Button>
                    ) : null}
                    {can('content.create') && page && !version ? (
                        <>
                            <Button
                                variant="outline"
                                onClick={() => edit(null, page.id)}
                            >
                                Unterseite
                            </Button>
                            {page.editable ? (
                                <>
                                    <Button onClick={() => edit(page)}>
                                        Bearbeiten
                                    </Button>
                                    <DeleteButton
                                        itemKind="Seite"
                                        itemName={page.title}
                                        consequence="Mit allen früheren Fassungen. Der Eintrag kommt in den Papierkorb und lässt sich dort eine Zeit lang zurückholen."
                                        onDelete={() =>
                                            router.delete(
                                                `/handbuch/${page.id}`,
                                            )
                                        }
                                    />
                                </>
                            ) : null}
                        </>
                    ) : null}
                    {can('content.create') && !page ? (
                        <Button onClick={() => edit(null)}>
                            Seite anlegen
                        </Button>
                    ) : null}
                </>
            }
        >
            <div className="grid items-start gap-6 lg:grid-cols-[minmax(14rem,18rem)_minmax(0,1fr)]">
                <Contents tree={tree} current={page?.id} compact={!!page} />
                {page ? (
                    <div className="flex min-w-0 flex-col gap-6">
                        {version ? (
                            <Alert variant="warning">
                                Frühere Fassung {version.version_number}.{' '}
                                <TextLink href={`/handbuch/${page.id}`}>
                                    Aktuelle Fassung öffnen
                                </TextLink>
                            </Alert>
                        ) : null}
                        <article className="max-w-3xl">
                            <Markdown source={version?.body ?? page.body} />
                        </article>
                        <div className="max-w-3xl border-t border-border pt-4">
                            <Facts
                                items={[
                                    {
                                        label: 'Zuständig',
                                        value: page.responsible ?? '–',
                                    },
                                    {
                                        label: 'Nächste Prüfung',
                                        value: page.review_on ? (
                                            <>
                                                {day(page.review_on)}{' '}
                                                {page.review_on <= today ? (
                                                    <Badge variant="warning">
                                                        fällig
                                                    </Badge>
                                                ) : null}
                                            </>
                                        ) : (
                                            '–'
                                        ),
                                    },
                                    {
                                        label: 'Fassung',
                                        value: `${page.version_number}, geändert am ${dateTime(page.updated_at)}`,
                                    },
                                ]}
                            />
                        </div>
                        {versions.length > 1 ? (
                            <details className="max-w-3xl text-sm print:hidden">
                                <summary className="cursor-pointer font-medium">
                                    Fassungen ({versions.length})
                                </summary>
                                <ul className="mt-2 flex flex-col gap-2">
                                    {versions.map((v) => (
                                        <li key={v.version_number}>
                                            <TextLink
                                                href={`/handbuch/${page.id}/fassungen/${v.version_number}`}
                                            >
                                                Fassung {v.version_number}
                                            </TextLink>
                                            <span className="text-muted-foreground">
                                                {' '}
                                                {dateTime(v.created_at)}
                                                {v.author
                                                    ? `, ${v.author}`
                                                    : ''}
                                                {v.change_note
                                                    ? `: ${v.change_note}`
                                                    : ''}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </details>
                        ) : null}
                    </div>
                ) : tree.length === 0 ? (
                    <Nothing title="Das Handbuch ist leer" />
                ) : can('content.write') && due.length > 0 ? (
                    <Section
                        title="Prüfung fällig"
                        description="Bitte Inhalt prüfen und ein neues Datum setzen."
                    >
                        <ul className="flex flex-col gap-2 text-sm">
                            {due.map((t) => (
                                <li key={t.id}>
                                    <TextLink href={`/handbuch/${t.id}`}>
                                        {t.number} {t.title}
                                    </TextLink>
                                    <span className="text-muted-foreground">
                                        {' '}
                                        seit {day(t.review_on)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </Section>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        Wählen Sie links ein Thema.
                    </p>
                )}
            </div>
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}

const INDENT = ['', 'pl-4', 'pl-8', 'pl-12'];

function Contents({
    tree,
    current,
    compact,
}: {
    tree: Entry[];
    current?: string;
    /** neben einer Seite: auf kleinen Bildschirmen zugeklappt */
    compact: boolean;
}) {
    const [query, setQuery] = useState('');
    const list = tree.filter((t) => matches(query, t.title));

    return (
        <nav
            aria-label="Inhalt des Handbuchs"
            className={`flex flex-col gap-3 print:hidden ${compact ? 'order-last lg:order-none' : ''}`}
        >
            <SearchField
                aria-label="Inhalt filtern"
                placeholder="Titel filtern"
                value={query}
                onValueChange={setQuery}
            />
            <ul className="flex flex-col text-sm">
                {list.map((t) => (
                    <li key={t.id} className={INDENT[Math.min(t.depth, 3)]}>
                        <Link
                            href={`/handbuch/${t.id}`}
                            aria-current={t.id === current ? 'page' : undefined}
                            className={`block rounded-md px-2 py-1.5 hover:bg-muted focus-visible:outline-2 focus-visible:outline-ring ${t.id === current ? 'bg-muted font-medium' : ''}`}
                        >
                            {t.number} {t.title}
                        </Link>
                    </li>
                ))}
            </ul>
        </nav>
    );
}
