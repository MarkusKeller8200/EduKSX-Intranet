import { router } from '@inertiajs/react';
import {
    Badge,
    Button,
    DeleteButton,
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
import { initialValues, locationField, withVersion } from '@/lib/form-fields';
import type { Bookable, Choice } from '@/types/intranet';

export default function Resources({
    resources,
    locations,
}: {
    resources: Bookable[];
    locations: Choice[];
}) {
    const [form, setForm] = useState<FormSpec | null>(null);
    const edit = (current?: Bookable) =>
        setForm({
            title: current
                ? `${current.name} bearbeiten`
                : 'Raum oder Gerät erfassen',
            url: `/reservationen/ressourcen${current ? `/${current.id}` : ''}`,
            method: current ? 'put' : 'post',
            submit: 'Speichern',
            fields: [
                {
                    name: 'kind',
                    label: 'Art',
                    type: 'select',
                    required: true,
                    options: [
                        { value: 'room', label: 'Raum' },
                        { value: 'device', label: 'Gerät' },
                    ],
                },
                { name: 'name', label: 'Name', required: true },
                {
                    name: 'description',
                    label: 'Ausstattung',
                    type: 'textarea',
                },
                {
                    name: 'capacity',
                    label: 'Plätze',
                    type: 'number',
                    when: (v) => v.kind === 'room',
                },
                locationField(locations),
                {
                    name: 'needs_approval',
                    label: 'Die Redaktion muss Reservationen freigeben',
                    type: 'checkbox',
                },
                {
                    name: 'is_active',
                    label: 'Lässt sich reservieren',
                    type: 'checkbox',
                },
            ],
            initial: current
                ? initialValues(current, [
                      'kind',
                      'name',
                      'description',
                      'capacity',
                      'location_id',
                      'needs_approval',
                      'is_active',
                  ])
                : { kind: 'room', is_active: true },
            payload: current ? withVersion(current) : undefined,
        });

    return (
        <AppLayout
            title="Räume und Geräte"
            description="Was sich reservieren lässt."
            actions={<Button onClick={() => edit()}>Erfassen</Button>}
        >
            {resources.length === 0 ? (
                <Nothing title="Noch nichts erfasst" />
            ) : (
                <Table scrollLabel="Räume und Geräte">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Art</TableHead>
                            <TableHead>Standort</TableHead>
                            <TableHead>Plätze</TableHead>
                            <TableHead>Aktion</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {resources.map((r) => (
                            <TableRow key={r.id}>
                                <TableCell>
                                    {r.name}{' '}
                                    {r.is_active ? null : (
                                        <Badge variant="outline">inaktiv</Badge>
                                    )}{' '}
                                    {r.needs_approval ? (
                                        <Badge variant="info">
                                            mit Freigabe
                                        </Badge>
                                    ) : null}
                                    {r.description ? (
                                        <span className="block text-sm text-muted-foreground">
                                            {r.description}
                                        </span>
                                    ) : null}
                                </TableCell>
                                <TableCell>
                                    {r.kind === 'room' ? 'Raum' : 'Gerät'}
                                </TableCell>
                                <TableCell>{r.location}</TableCell>
                                <TableCell>{r.capacity}</TableCell>
                                <TableCell>
                                    <span className="flex flex-wrap gap-2">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            aria-label={`${r.name} bearbeiten`}
                                            onClick={() => edit(r)}
                                        >
                                            Bearbeiten
                                        </Button>
                                        <DeleteButton
                                            size="sm"
                                            itemKind={
                                                r.kind === 'room'
                                                    ? 'Raum'
                                                    : 'Gerät'
                                            }
                                            itemName={r.name}
                                            consequence="Vergangene Reservationen bleiben vorerst sichtbar. Der Eintrag kommt in den Papierkorb und lässt sich dort eine Zeit lang zurückholen."
                                            onDelete={() =>
                                                router.delete(
                                                    `/reservationen/ressourcen/${r.id}`,
                                                    { preserveScroll: true },
                                                )
                                            }
                                        />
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
