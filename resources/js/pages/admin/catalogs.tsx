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
    ValueBadge,
} from '@eduksx/ui';
import type { ValueColor } from '@eduksx/ui';
import { useState } from 'react';
import { Nothing } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormField, FormSpec } from '@/components/form-dialog';
import AppLayout from '@/layouts/app-layout';
import { entries, initialValues, withVersion } from '@/lib/form-fields';

type Entry = {
    id: string;
    code?: string;
    area?: string;
    name: string;
    color?: ValueColor;
    address?: string | null;
    position: number;
    is_active?: boolean;
    lock_version: number;
};
type Catalog = 'gruppen' | 'kategorien' | 'standorte';

const TEXTS: Record<Catalog, { title: string; kind: string; about: string }> = {
    gruppen: {
        title: 'Gruppen',
        kind: 'Gruppe',
        about: 'Zielgruppen für Inhalte. Welche Konten dazugehören, steht unter «Konten».',
    },
    kategorien: {
        title: 'Kategorien',
        kind: 'Kategorie',
        about: 'Ordnen Inhalte und geben ihnen eine Farbe.',
    },
    standorte: {
        title: 'Standorte',
        kind: 'Standort',
        about: 'Schulhäuser und andere Orte.',
    },
};
const COLORS: Record<ValueColor, string> = {
    brand: 'Hausfarbe',
    slate: 'Grau',
    sky: 'Hellblau',
    cyan: 'Cyan',
    teal: 'Petrol',
    emerald: 'Grün',
    amber: 'Gelb',
    orange: 'Orange',
    rose: 'Rosa',
    violet: 'Violett',
    indigo: 'Indigo',
};

export default function Catalogs({
    catalog,
    areas,
    entries: list,
}: {
    catalog: Catalog;
    areas: Record<string, string>;
    entries: Entry[];
}) {
    const [form, setForm] = useState<FormSpec | null>(null);
    const text = TEXTS[catalog];
    const fields = (current?: Entry): FormField[] => [
        ...(catalog === 'kategorien'
            ? [
                  {
                      name: 'area',
                      label: 'Bereich',
                      type: 'select' as const,
                      required: true,
                      options: entries(areas),
                  },
              ]
            : []),
        { name: 'name', label: 'Name', required: true },
        ...(catalog === 'gruppen' && !current
            ? [
                  {
                      name: 'code',
                      label: 'Kürzel',
                      required: true,
                      hint: 'Kleinbuchstaben, bleibt für immer, z. B. fachlehrpersonen.',
                  },
              ]
            : []),
        ...(catalog === 'kategorien'
            ? [
                  {
                      name: 'color',
                      label: 'Farbe',
                      type: 'select' as const,
                      required: true,
                      options: entries(COLORS),
                  },
              ]
            : []),
        ...(catalog === 'standorte'
            ? [{ name: 'address', label: 'Adresse' }]
            : []),
        { name: 'position', label: 'Reihenfolge', type: 'number' },
        ...(catalog === 'gruppen'
            ? [
                  {
                      name: 'is_active',
                      label: 'Aktiv',
                      type: 'checkbox' as const,
                      hint: 'Inaktive Gruppen lassen sich nicht mehr wählen.',
                  },
              ]
            : []),
    ];
    const edit = (current?: Entry) =>
        setForm({
            title: `${text.kind} ${current ? 'bearbeiten' : 'erfassen'}`,
            url: `/admin/grundlagen/${catalog}${current ? `/${current.id}` : ''}`,
            method: current ? 'put' : 'post',
            submit: 'Speichern',
            fields: fields(current),
            initial: current
                ? initialValues(
                      current,
                      fields(current).map((f) => f.name as keyof Entry),
                  )
                : { is_active: true, color: 'sky' },
            payload: current ? withVersion(current) : undefined,
        });

    return (
        <AppLayout
            title={text.title}
            description={text.about}
            actions={<Button onClick={() => edit()}>Erfassen</Button>}
        >
            {list.length === 0 ? (
                <Nothing title="Noch nichts erfasst" />
            ) : (
                <Table scrollLabel={text.title}>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            {catalog === 'kategorien' ? (
                                <TableHead>Bereich</TableHead>
                            ) : null}
                            {catalog === 'gruppen' ? (
                                <TableHead>Kürzel</TableHead>
                            ) : null}
                            {catalog === 'standorte' ? (
                                <TableHead>Adresse</TableHead>
                            ) : null}
                            <TableHead>Reihenfolge</TableHead>
                            <TableHead>Aktion</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {list.map((e) => (
                            <TableRow key={e.id}>
                                <TableCell>
                                    {e.color ? (
                                        <ValueBadge color={e.color}>
                                            {e.name}
                                        </ValueBadge>
                                    ) : (
                                        e.name
                                    )}{' '}
                                    {e.is_active === false ? (
                                        <Badge variant="outline">inaktiv</Badge>
                                    ) : null}
                                </TableCell>
                                {catalog === 'kategorien' ? (
                                    <TableCell>{areas[e.area ?? '']}</TableCell>
                                ) : null}
                                {catalog === 'gruppen' ? (
                                    <TableCell>{e.code}</TableCell>
                                ) : null}
                                {catalog === 'standorte' ? (
                                    <TableCell>{e.address}</TableCell>
                                ) : null}
                                <TableCell>{e.position}</TableCell>
                                <TableCell>
                                    <span className="flex flex-wrap gap-2">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            aria-label={`${e.name} bearbeiten`}
                                            onClick={() => edit(e)}
                                        >
                                            Bearbeiten
                                        </Button>
                                        {catalog === 'gruppen' ? null : (
                                            <DeleteButton
                                                size="sm"
                                                itemKind={text.kind}
                                                itemName={e.name}
                                                consequence="Inhalte bleiben bestehen, die Zuordnung ruht. Der Eintrag kommt in den Papierkorb und lässt sich dort eine Zeit lang zurückholen."
                                                onDelete={() =>
                                                    router.delete(
                                                        `/admin/grundlagen/${catalog}/${e.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            />
                                        )}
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
