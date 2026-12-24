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
import { dateTime } from '@/lib/format';

type Module = {
    id: string;
    module_key: string;
    name: string;
    base_url: string;
    is_active: boolean;
    menu: { title: string; url: string }[];
    module_version: string | null;
    last_error: string | null;
    checked_at: string | null;
};

export default function Modules({ modules }: { modules: Module[] }) {
    const [form, setForm] = useState<FormSpec | null>(null);
    const connect = () =>
        setForm({
            title: 'Modul verbinden',
            description:
                'Das Intranet liest den Steckbrief des Moduls und übernimmt dessen Menüpunkte. Personendaten fliessen dabei nicht.',
            url: '/admin/module',
            submit: 'Verbinden',
            fields: [
                {
                    name: 'base_url',
                    label: 'Adresse',
                    type: 'url',
                    required: true,
                    placeholder: 'https://flow.schule.example',
                },
            ],
        });
    const act = (module: Module, action: 'pruefen' | 'umschalten') => () =>
        router.post(
            `/admin/module/${module.id}/${action}`,
            {},
            { preserveScroll: true },
        );

    return (
        <AppLayout
            title="EduKSX-Module"
            description="Verbundene Module erscheinen im Menü. Ihr Steckbrief wird stündlich neu gelesen."
            actions={<Button onClick={connect}>Modul verbinden</Button>}
        >
            {modules.length === 0 ? (
                <Nothing title="Noch kein Modul verbunden" />
            ) : (
                <Table scrollLabel="EduKSX-Module">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Modul</TableHead>
                            <TableHead>Menüpunkte</TableHead>
                            <TableHead>Zustand</TableHead>
                            <TableHead>Aktion</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {modules.map((m) => (
                            <TableRow key={m.id}>
                                <TableCell>
                                    {m.name}
                                    <span className="block text-sm wrap-anywhere text-muted-foreground">
                                        {m.base_url}
                                        {m.module_version
                                            ? `, Version ${m.module_version}`
                                            : ''}
                                    </span>
                                </TableCell>
                                <TableCell>
                                    {m.menu.map((e) => e.title).join(', ')}
                                </TableCell>
                                <TableCell>
                                    {m.is_active ? (
                                        m.last_error ? (
                                            <Badge variant="destructive">
                                                antwortet nicht
                                            </Badge>
                                        ) : (
                                            <Badge variant="success">
                                                verbunden
                                            </Badge>
                                        )
                                    ) : (
                                        <Badge variant="outline">
                                            ausgeblendet
                                        </Badge>
                                    )}
                                    <span className="block text-sm text-muted-foreground">
                                        {m.last_error ??
                                            (m.checked_at
                                                ? `geprüft ${dateTime(m.checked_at)}`
                                                : '')}
                                    </span>
                                </TableCell>
                                <TableCell>
                                    <span className="flex flex-wrap gap-2">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            aria-label={`${m.name} prüfen`}
                                            onClick={act(m, 'pruefen')}
                                        >
                                            Prüfen
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            aria-label={`${m.name} ${m.is_active ? 'ausblenden' : 'einblenden'}`}
                                            onClick={act(m, 'umschalten')}
                                        >
                                            {m.is_active
                                                ? 'Ausblenden'
                                                : 'Einblenden'}
                                        </Button>
                                        <DeleteButton
                                            size="sm"
                                            itemKind="Verbindung"
                                            itemName={m.name}
                                            consequence="Das Modul selbst bleibt unverändert."
                                            onDelete={() =>
                                                router.delete(
                                                    `/admin/module/${m.id}`,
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
