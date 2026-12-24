import {
    Alert,
    Badge,
    Button,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    buttonClasses,
} from '@eduksx/ui';
import { useState } from 'react';
import { Nothing } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import AppLayout from '@/layouts/app-layout';
import { dateTime, plural } from '@/lib/format';

type Offer = {
    id: string;
    count: number;
    status: 'offered' | 'taken_over' | 'not_archival';
    offered_at: string;
    reminded: boolean;
    decided_at: string | null;
    decided_by: string | null;
    note: string | null;
};

const STATUS = {
    offered: 'Offen',
    taken_over: 'Vom Archiv übernommen',
    not_archival: 'Nicht archivwürdig',
};

export default function Archive({ offers }: { offers: Offer[] }) {
    const [form, setForm] = useState<FormSpec | null>(null);
    const count = (o: Offer) => plural(o.count, 'Mitteilung', 'Mitteilungen');
    const decide = (o: Offer) =>
        setForm({
            title: 'Über das Angebot entscheiden',
            description: `Danach löscht das Intranet ${count(o)} vom Angebot vom ${dateTime(o.offered_at)} und das Paket endgültig.`,
            url: `/admin/archiv/${o.id}/entscheid`,
            submit: 'Entscheiden und löschen',
            tone: 'destructive',
            fields: [
                {
                    name: 'decision',
                    label: 'Entscheid',
                    type: 'select',
                    required: true,
                    options: [
                        { value: '', label: 'Bitte wählen' },
                        { value: 'taken_over', label: STATUS.taken_over },
                        { value: 'not_archival', label: STATUS.not_archival },
                    ],
                },
                {
                    name: 'note',
                    label: 'Bemerkung',
                    hint: 'Zum Beispiel die Nummer der Ablieferung, keine Namen.',
                },
            ],
            initial: { decision: '', note: '' },
        });

    return (
        <AppLayout
            title="Archiv"
            description="Mitteilungen nach Ablauf der Aufbewahrung. Das Intranet löscht sie erst, wenn Sie entschieden haben."
        >
            {offers.some((o) => o.status === 'offered') ? (
                <Alert variant="info" title="So gehen Sie vor">
                    Paket herunterladen, dem zuständigen Archiv anbieten und
                    danach hier den Entscheid festhalten.
                </Alert>
            ) : null}
            {offers.length === 0 ? (
                <Nothing title="Noch keine Angebote">
                    Das erste entsteht, sobald eine Mitteilung ihre Frist
                    erreicht, danach höchstens eines je Monat.
                </Nothing>
            ) : (
                <Table scrollLabel="Archivangebote">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Angeboten</TableHead>
                            <TableHead>Inhalt</TableHead>
                            <TableHead>Stand</TableHead>
                            <TableHead>Aktionen</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {offers.map((o) => (
                            <TableRow key={o.id}>
                                <TableCell>{dateTime(o.offered_at)}</TableCell>
                                <TableCell>{count(o)}</TableCell>
                                <TableCell>
                                    <Badge
                                        variant={
                                            o.status === 'offered'
                                                ? 'warning'
                                                : 'success'
                                        }
                                    >
                                        {STATUS[o.status]}
                                    </Badge>{' '}
                                    {o.status === 'offered' && o.reminded
                                        ? 'seit über 90 Tagen'
                                        : null}
                                    {o.decided_at
                                        ? `${dateTime(o.decided_at)}, ${o.decided_by ?? 'Konto gelöscht'}`
                                        : null}
                                    {o.note ? <div>{o.note}</div> : null}
                                </TableCell>
                                <TableCell>
                                    {o.status === 'offered' ? (
                                        <span className="flex flex-wrap gap-2">
                                            <a
                                                className={buttonClasses({
                                                    variant: 'outline',
                                                    size: 'sm',
                                                })}
                                                href={`/admin/archiv/${o.id}/datei`}
                                                aria-label={`Angebot vom ${dateTime(o.offered_at)} herunterladen`}
                                            >
                                                Herunterladen
                                            </a>
                                            <Button
                                                size="sm"
                                                aria-label={`Über das Angebot vom ${dateTime(o.offered_at)} entscheiden`}
                                                onClick={() => decide(o)}
                                            >
                                                Entscheiden
                                            </Button>
                                        </span>
                                    ) : null}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}
