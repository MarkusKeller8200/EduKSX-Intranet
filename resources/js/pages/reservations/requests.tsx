import { router } from '@inertiajs/react';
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
import { Nothing } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import AppLayout from '@/layouts/app-layout';
import { period } from '@/lib/format';
import type { Reservation } from '@/types/intranet';

export default function Requests({
    reservations,
}: {
    reservations: Reservation[];
}) {
    const [form, setForm] = useState<FormSpec | null>(null);
    const decline = (r: Reservation) =>
        setForm({
            title: 'Anfrage ablehnen',
            description: `${r.resource}, ${period(r.starts_at, r.ends_at)}, ${r.person}`,
            url: `/reservationen/${r.id}/entscheid`,
            submit: 'Ablehnen',
            tone: 'destructive',
            fields: [
                {
                    name: 'note',
                    label: 'Begründung',
                    type: 'textarea',
                    required: true,
                    hint: 'Sieht die anfragende Person.',
                },
            ],
            payload: (values) => ({ ...values, approve: false }),
        });

    return (
        <AppLayout
            title="Anfragen"
            description="Reservationen, die eine Freigabe brauchen. Der Zeitraum ist bis zum Entscheid besetzt."
        >
            {reservations.length === 0 ? (
                <Nothing title="Keine offenen Anfragen" />
            ) : (
                <Table scrollLabel="Offene Anfragen">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Wann</TableHead>
                            <TableHead>Raum oder Gerät</TableHead>
                            <TableHead>Person</TableHead>
                            <TableHead>Zweck</TableHead>
                            <TableHead>Entscheid</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {reservations.map((r) => (
                            <TableRow key={r.id}>
                                <TableCell>
                                    {period(r.starts_at, r.ends_at)}{' '}
                                    {r.in_series ? (
                                        <Badge variant="info">
                                            ganze Serie
                                        </Badge>
                                    ) : null}
                                </TableCell>
                                <TableCell>{r.resource}</TableCell>
                                <TableCell>{r.person}</TableCell>
                                <TableCell>{r.purpose}</TableCell>
                                <TableCell>
                                    <span className="flex flex-wrap gap-2">
                                        <Button
                                            size="sm"
                                            aria-label={`Anfrage von ${r.person} für ${r.resource} freigeben`}
                                            onClick={() =>
                                                router.post(
                                                    `/reservationen/${r.id}/entscheid`,
                                                    { approve: true },
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Freigeben
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            aria-label={`Anfrage von ${r.person} für ${r.resource} ablehnen`}
                                            onClick={() => decline(r)}
                                        >
                                            Ablehnen
                                        </Button>
                                    </span>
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
