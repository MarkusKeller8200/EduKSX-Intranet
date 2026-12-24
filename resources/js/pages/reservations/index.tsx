import { router } from '@inertiajs/react';
import {
    Badge,
    Button,
    DatePicker,
    NativeSelect,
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
import { addDays, dateOf, day, plural, time, weekday } from '@/lib/format';
import type { Bookable, Choice, Reservation } from '@/types/intranet';

export default function Reservations({
    week,
    today,
    resources,
    reservations,
    locations,
}: {
    /** Montag der gezeigten Woche */
    week: string;
    today: string;
    resources: Bookable[];
    reservations: Reservation[];
    locations: Choice[];
}) {
    const [form, setForm] = useState<FormSpec | null>(null);
    const [kind, setKind] = useState('');
    const [location, setLocation] = useState('');
    const days = [0, 1, 2, 3, 4, 5, 6].map((n) => addDays(week, n));
    const list = resources.filter(
        (r) =>
            (kind === '' || r.kind === kind) &&
            (location === '' || r.location_id === location),
    );
    const go = (date: string) =>
        router.get(
            '/reservationen',
            { tag: date },
            { preserveState: true, preserveScroll: true },
        );
    const reserve = (resource?: Bookable, date?: string) =>
        setForm({
            title: 'Reservieren',
            url: '/reservationen',
            submit: 'Reservieren',
            description: resource?.needs_approval
                ? 'Diese Reservation muss die Redaktion freigeben.'
                : undefined,
            fields: [
                {
                    name: 'resource_id',
                    label: 'Raum oder Gerät',
                    type: 'select',
                    required: true,
                    options: resources.map((r) => ({
                        value: r.id,
                        label: [r.name, r.location].filter(Boolean).join(', '),
                    })),
                },
                { name: 'date', label: 'Tag', type: 'date', required: true },
                { name: 'from', label: 'Von', type: 'time', required: true },
                { name: 'until', label: 'Bis', type: 'time', required: true },
                {
                    name: 'purpose',
                    label: 'Zweck',
                    required: true,
                    hint: 'Sehen nur Sie und die Redaktion.',
                },
                {
                    name: 'end_date',
                    label: 'Letzter Tag',
                    type: 'date',
                    hint: 'Nur für mehrtägige Reservationen.',
                },
                {
                    name: 'repeat_until',
                    label: 'Jede Woche wiederholen bis',
                    type: 'date',
                    hint: 'Leer = einmalig. Ist ein Termin besetzt, wird keiner reserviert.',
                },
            ],
            initial: {
                resource_id: resource?.id ?? '',
                date: date ?? (week > today ? week : today),
                from: '08:00',
                until: '09:00',
            },
        });

    return (
        <AppLayout
            title="Belegung und Reservation"
            description={`Woche vom ${day(week)} bis ${day(days[6])}`}
            actions={<Button onClick={() => reserve()}>Reservieren</Button>}
        >
            <div className="flex flex-wrap items-end gap-2">
                <Button variant="outline" onClick={() => go(addDays(week, -7))}>
                    Vorherige Woche
                </Button>
                <Button variant="outline" onClick={() => go(today)}>
                    Heute
                </Button>
                <Button variant="outline" onClick={() => go(addDays(week, 7))}>
                    Nächste Woche
                </Button>
                <div className="w-44">
                    <DatePicker
                        aria-label="Woche wählen"
                        value={week}
                        onChange={(v) => (v ? go(v) : undefined)}
                    />
                </div>
                <div className="w-44">
                    <NativeSelect
                        aria-label="Art"
                        value={kind}
                        onChange={(e) => setKind(e.target.value)}
                    >
                        <option value="">Räume und Geräte</option>
                        <option value="room">Nur Räume</option>
                        <option value="device">Nur Geräte</option>
                    </NativeSelect>
                </div>
                <div className="w-44">
                    <NativeSelect
                        aria-label="Standort"
                        value={location}
                        onChange={(e) => setLocation(e.target.value)}
                    >
                        <option value="">Alle Standorte</option>
                        {locations.map((l) => (
                            <option key={l.value} value={l.value}>
                                {l.label}
                            </option>
                        ))}
                    </NativeSelect>
                </div>
            </div>
            {list.length === 0 ? (
                <Nothing title="Keine Räume oder Geräte">
                    Die Redaktion erfasst sie unter «Räume und Geräte».
                </Nothing>
            ) : (
                <Table scrollLabel="Belegung der Woche">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Raum oder Gerät</TableHead>
                            {days.map((d) => (
                                <TableHead
                                    key={d}
                                    aria-current={
                                        d === today ? 'date' : undefined
                                    }
                                    className={
                                        d === today ? 'bg-muted' : undefined
                                    }
                                >
                                    {weekday(d)}
                                </TableHead>
                            ))}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {list.map((r) => (
                            <TableRow key={r.id}>
                                <TableCell className="min-w-40 align-top">
                                    {r.name}
                                    <span className="block text-sm text-muted-foreground">
                                        {[
                                            r.location,
                                            r.capacity
                                                ? plural(
                                                      r.capacity,
                                                      'Platz',
                                                      'Plätze',
                                                  )
                                                : null,
                                            r.description,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                    {r.needs_approval ? (
                                        <Badge variant="outline">
                                            mit Freigabe
                                        </Badge>
                                    ) : null}
                                </TableCell>
                                {days.map((d) => (
                                    <TableCell
                                        key={d}
                                        className={`min-w-32 align-top ${d === today ? 'bg-muted' : ''}`}
                                    >
                                        <ul className="flex flex-col gap-1.5 text-sm">
                                            {reservations
                                                .filter(
                                                    (x) =>
                                                        x.resource_id ===
                                                            r.id &&
                                                        dateOf(x.starts_at) <=
                                                            d &&
                                                        // Ende um Mitternacht gehört noch zum Vortag
                                                        dateOf(
                                                            new Date(
                                                                Date.parse(
                                                                    x.ends_at,
                                                                ) - 1,
                                                            ).toISOString(),
                                                        ) >= d,
                                                )
                                                .map((x) => (
                                                    <Occupied
                                                        key={x.id}
                                                        entry={x}
                                                        date={d}
                                                    />
                                                ))}
                                        </ul>
                                        {d >= today ? (
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                className="mt-1"
                                                aria-label={`${r.name} am ${day(d)} reservieren`}
                                                onClick={() => reserve(r, d)}
                                            >
                                                + Reservieren
                                            </Button>
                                        ) : null}
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}

function Occupied({ entry, date }: { entry: Reservation; date: string }) {
    const from =
        dateOf(entry.starts_at) < date ? '00:00' : time(entry.starts_at);
    const until = dateOf(entry.ends_at) > date ? '24:00' : time(entry.ends_at);

    return (
        <li
            className={`rounded-sm border-l-4 bg-background px-2 py-1 ${entry.own ? 'border-l-primary' : 'border-l-border'}`}
        >
            <span className="font-medium whitespace-nowrap tabular-nums">
                {from}–{until}
            </span>
            <span className="block">
                {entry.own ? 'Sie' : entry.person}
                {entry.status === 'requested' ? ' (angefragt)' : ''}
            </span>
            {entry.purpose ? (
                <span className="block text-muted-foreground">
                    {entry.purpose}
                </span>
            ) : null}
        </li>
    );
}
