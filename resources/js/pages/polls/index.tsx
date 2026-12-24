import {
    Badge,
    Button,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { useState } from 'react';
import { Nothing, Section } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import { AudienceBadges } from '@/components/labels';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';
import { audienceField } from '@/lib/form-fields';
import { useCan } from '@/lib/use-can';
import type { Choice, Poll } from '@/types/intranet';

export default function Polls({
    polls,
    groups,
}: {
    polls: Poll[];
    groups: Choice[];
}) {
    const can = useCan();
    const [form, setForm] = useState<FormSpec | null>(null);
    const create = () =>
        setForm({
            title: 'Umfrage erstellen',
            description:
                'Nach dem Start lassen sich Frage und Antworten nicht mehr ändern.',
            url: '/umfragen',
            submit: 'Starten',
            fields: [
                { name: 'title', label: 'Frage', required: true },
                {
                    name: 'description',
                    label: 'Erläuterung',
                    type: 'textarea',
                },
                {
                    name: 'options',
                    label: 'Antworten',
                    type: 'textarea',
                    rows: 5,
                    required: true,
                    hint: 'Eine Antwort je Zeile, 2 bis 20.',
                },
                {
                    name: 'closes_on',
                    label: 'Läuft bis und mit',
                    type: 'date',
                    required: true,
                },
                audienceField(groups),
                {
                    name: 'is_multiple',
                    label: 'Mehrere Antworten möglich',
                    type: 'checkbox',
                },
                {
                    name: 'is_anonymous',
                    label: 'Anonym',
                    type: 'checkbox',
                    hint: 'Gespeichert wird nur, wer teilgenommen hat, nie welche Antwort. Das Ergebnis erscheint nach Schluss und ab drei Teilnahmen.',
                },
            ],
            initial: { is_anonymous: true },
        });
    const running = polls.filter((p) => p.open).reverse();
    const closed = polls.filter((p) => !p.open);

    return (
        <AppLayout
            title="Umfragen"
            description="Kurz Ihre Meinung abgeben und Ergebnisse ansehen."
            actions={
                can('content.write') ? (
                    <Button onClick={create}>Umfrage erstellen</Button>
                ) : undefined
            }
        >
            <Section title="Laufend">
                {running.length === 0 ? (
                    <Nothing title="Zurzeit läuft keine Umfrage" />
                ) : (
                    <PollTable polls={running} groups={groups} />
                )}
            </Section>
            {closed.length > 0 ? (
                <Section title="Abgeschlossen">
                    <PollTable polls={closed} groups={groups} />
                </Section>
            ) : null}
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}

function PollTable({ polls, groups }: { polls: Poll[]; groups: Choice[] }) {
    return (
        <Table scrollLabel="Umfragen">
            <TableHeader>
                <TableRow>
                    <TableHead>Frage</TableHead>
                    <TableHead>Bis</TableHead>
                    <TableHead>Teilnahmen</TableHead>
                    <TableHead>Sie</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {polls.map((p) => (
                    <TableRow key={p.id}>
                        <TableCell>
                            <TextLink href={`/umfragen/${p.id}`}>
                                {p.title}
                            </TextLink>{' '}
                            {p.is_anonymous ? (
                                <Badge variant="outline">anonym</Badge>
                            ) : null}{' '}
                            <AudienceBadges
                                audience={p.audience}
                                groups={groups}
                            />
                        </TableCell>
                        <TableCell>{day(p.closes_on)}</TableCell>
                        <TableCell>{p.participants}</TableCell>
                        <TableCell>
                            {p.voted ? (
                                <Badge variant="success">teilgenommen</Badge>
                            ) : p.open ? (
                                <Badge variant="warning">offen</Badge>
                            ) : (
                                'nicht teilgenommen'
                            )}
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}
