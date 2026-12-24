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
import { AudienceBadges, CategoryBadge } from '@/components/labels';
import AppLayout from '@/layouts/app-layout';
import {
    audienceField,
    categoryField,
    entries,
    initialValues,
    withVersion,
} from '@/lib/form-fields';
import type { AppEntry, CategoryChoice, Choice } from '@/types/intranet';

export default function AdminApps({
    apps,
    categories,
    groups,
    modes,
}: {
    apps: AppEntry[];
    categories: CategoryChoice[];
    groups: Choice[];
    modes: Record<string, string>;
}) {
    const [form, setForm] = useState<FormSpec | null>(null);
    const edit = (current?: AppEntry) =>
        setForm({
            title: current
                ? `${current.name} bearbeiten`
                : 'Anwendung erfassen',
            url: `/admin/anwendungen${current ? `/${current.id}` : ''}`,
            method: current ? 'put' : 'post',
            submit: 'Speichern',
            fields: [
                { name: 'name', label: 'Name', required: true },
                {
                    name: 'url',
                    label: 'Adresse',
                    type: 'url',
                    required: true,
                    placeholder: 'https://',
                    hint: 'Ohne Benutzername und Passwort.',
                },
                { name: 'description', label: 'Beschreibung' },
                categoryField(categories),
                audienceField(groups),
                {
                    name: 'open_mode',
                    label: 'Öffnen',
                    type: 'select',
                    required: true,
                    options: entries(modes),
                    hint: 'Viele Anbieter erlauben das Einbetten nicht. Bitte nach dem Speichern ausprobieren.',
                },
                { name: 'position', label: 'Reihenfolge', type: 'number' },
                { name: 'is_active', label: 'Sichtbar', type: 'checkbox' },
            ],
            initial: current
                ? initialValues(current, [
                      'name',
                      'url',
                      'description',
                      'category_id',
                      'audience',
                      'open_mode',
                      'position',
                      'is_active',
                  ])
                : { open_mode: 'tab', is_active: true },
            payload: current ? withVersion(current) : undefined,
        });

    return (
        <AppLayout
            title="Fachanwendungen pflegen"
            description="Verweise auf Programme und Webseiten. Zugangsdaten gehören nicht hierher."
            actions={<Button onClick={() => edit()}>Erfassen</Button>}
        >
            {apps.length === 0 ? (
                <Nothing title="Noch keine Anwendung" />
            ) : (
                <Table scrollLabel="Fachanwendungen">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Kategorie</TableHead>
                            <TableHead>Öffnen</TableHead>
                            <TableHead>Aktion</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {apps.map((a) => (
                            <TableRow key={a.id}>
                                <TableCell>
                                    {a.name}{' '}
                                    {a.is_active ? null : (
                                        <Badge variant="outline">
                                            ausgeblendet
                                        </Badge>
                                    )}{' '}
                                    <AudienceBadges
                                        audience={a.audience}
                                        groups={groups}
                                    />
                                    <span className="block text-sm wrap-anywhere text-muted-foreground">
                                        {a.url}
                                    </span>
                                </TableCell>
                                <TableCell>
                                    <CategoryBadge category={a.category} />
                                </TableCell>
                                <TableCell>{modes[a.open_mode]}</TableCell>
                                <TableCell>
                                    <span className="flex flex-wrap gap-2">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            aria-label={`${a.name} bearbeiten`}
                                            onClick={() => edit(a)}
                                        >
                                            Bearbeiten
                                        </Button>
                                        <DeleteButton
                                            size="sm"
                                            itemKind="Anwendung"
                                            itemName={a.name}
                                            consequence="Der Eintrag kommt in den Papierkorb und lässt sich dort eine Zeit lang zurückholen."
                                            onDelete={() =>
                                                router.delete(
                                                    `/admin/anwendungen/${a.id}`,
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
