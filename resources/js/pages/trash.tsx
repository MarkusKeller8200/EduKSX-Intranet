import {
    Button,
    DeleteButton,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { router } from '@inertiajs/react';
import { Nothing } from '@/components/data-list';
import { useCan } from '@/lib/use-can';
import AppLayout from '@/layouts/app-layout';
import { dateTime, day, dateOf, plural } from '@/lib/format';

type Entry = {
    kind: string;
    label: string;
    id: string;
    title: string;
    deleted_at: string;
    deleted_by: string | null;
    until: string;
};

export default function Trash({
    entries,
    days,
}: {
    entries: Entry[];
    days: number;
}) {
    const can = useCan();
    const url = (e: Entry) => `/papierkorb/${e.kind}/${e.id}`;
    const scroll = { preserveScroll: true };

    return (
        <AppLayout
            title="Papierkorb"
            description={`Gelöschtes bleibt hier ${plural(days, 'Tag', 'Tage')} und verschwindet danach endgültig.`}
        >
            {entries.length === 0 ? (
                <Nothing title="Der Papierkorb ist leer" />
            ) : (
                <Table scrollLabel="Papierkorb">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Titel</TableHead>
                            <TableHead>Bereich</TableHead>
                            <TableHead>Gelöscht</TableHead>
                            <TableHead>Bleibt bis</TableHead>
                            <TableHead>Aktionen</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {entries.map((e) => (
                            <TableRow key={e.id}>
                                <TableCell className="min-w-40 wrap-anywhere">
                                    {e.title}
                                </TableCell>
                                <TableCell>{e.label}</TableCell>
                                <TableCell>
                                    {dateTime(e.deleted_at)}
                                    {e.deleted_by ? `, ${e.deleted_by}` : null}
                                </TableCell>
                                <TableCell>{day(dateOf(e.until))}</TableCell>
                                <TableCell>
                                    <span className="flex flex-wrap gap-2">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            aria-label={`${e.title} wiederherstellen`}
                                            onClick={() =>
                                                router.post(url(e), {}, scroll)
                                            }
                                        >
                                            Wiederherstellen
                                        </Button>
                                        {can('trash.purge') ? (
                                            <DeleteButton
                                                size="sm"
                                                itemKind={e.label}
                                                itemName={e.title}
                                                consequence="Der Eintrag verschwindet sofort und endgültig."
                                                onDelete={() =>
                                                    router.delete(
                                                        url(e),
                                                        scroll,
                                                    )
                                                }
                                            />
                                        ) : null}
                                    </span>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
        </AppLayout>
    );
}
