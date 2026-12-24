import { router } from '@inertiajs/react';
import {
    AlertDialog,
    Badge,
    Button,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import type { BadgeVariant } from '@eduksx/ui';
import { useState } from 'react';
import { Nothing } from '@/components/data-list';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { period } from '@/lib/format';
import type { Reservation } from '@/types/intranet';

const STATUS: Record<Reservation['status'], [string, BadgeVariant]> = {
    requested: ['angefragt', 'warning'],
    approved: ['reserviert', 'success'],
    declined: ['abgelehnt', 'destructive'],
    cancelled: ['abgesagt', 'outline'],
};

export default function OwnReservations({
    reservations,
}: {
    reservations: Reservation[];
}) {
    const [cancel, setCancel] = useState<{
        entry: Reservation;
        series: boolean;
    } | null>(null);

    return (
        <AppLayout
            title="Meine Reservationen"
            description="Ab heute und aus den letzten 30 Tagen."
        >
            {reservations.length === 0 ? (
                <Nothing title="Sie haben nichts reserviert">
                    <TextLink href="/reservationen">Belegung ansehen</TextLink>
                </Nothing>
            ) : (
                <Table scrollLabel="Meine Reservationen">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Wann</TableHead>
                            <TableHead>Raum oder Gerät</TableHead>
                            <TableHead>Zweck</TableHead>
                            <TableHead>Stand</TableHead>
                            <TableHead>Aktion</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {reservations.map((r) => {
                            const active =
                                ['requested', 'approved'].includes(r.status) &&
                                Date.parse(r.ends_at) > Date.now();

                            return (
                                <TableRow key={r.id}>
                                    <TableCell>
                                        {period(r.starts_at, r.ends_at)}
                                    </TableCell>
                                    <TableCell>{r.resource}</TableCell>
                                    <TableCell>{r.purpose}</TableCell>
                                    <TableCell>
                                        <Badge variant={STATUS[r.status][1]}>
                                            {STATUS[r.status][0]}
                                        </Badge>
                                        {r.decision_note ? (
                                            <span className="block text-sm text-muted-foreground">
                                                {r.decision_note}
                                            </span>
                                        ) : null}
                                    </TableCell>
                                    <TableCell>
                                        {active ? (
                                            <span className="flex flex-wrap gap-2">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    aria-label={`${r.resource}, ${period(r.starts_at, r.ends_at)} absagen`}
                                                    onClick={() =>
                                                        setCancel({
                                                            entry: r,
                                                            series: false,
                                                        })
                                                    }
                                                >
                                                    Absagen
                                                </Button>
                                                {r.in_series ? (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        aria-label={`Serie ${r.resource} ab ${period(r.starts_at, r.ends_at)} absagen`}
                                                        onClick={() =>
                                                            setCancel({
                                                                entry: r,
                                                                series: true,
                                                            })
                                                        }
                                                    >
                                                        Serie absagen
                                                    </Button>
                                                ) : null}
                                            </span>
                                        ) : null}
                                    </TableCell>
                                </TableRow>
                            );
                        })}
                    </TableBody>
                </Table>
            )}
            {cancel ? (
                <AlertDialog
                    open
                    onOpenChange={(open) =>
                        open ? undefined : setCancel(null)
                    }
                    title={
                        cancel.series
                            ? 'Ganze Serie absagen?'
                            : 'Reservation absagen?'
                    }
                    description={`${cancel.entry.resource}, ${cancel.series ? 'dieser und alle folgenden Termine der Serie' : period(cancel.entry.starts_at, cancel.entry.ends_at)}. Der Platz wird frei.`}
                    confirmLabel="Absagen"
                    cancelLabel="Behalten"
                    tone="destructive"
                    onConfirm={() =>
                        router.post(
                            `/reservationen/${cancel.entry.id}/absagen`,
                            { series: cancel.series },
                            {
                                preserveScroll: true,
                                onFinish: () => setCancel(null),
                            },
                        )
                    }
                />
            ) : null}
        </AppLayout>
    );
}
