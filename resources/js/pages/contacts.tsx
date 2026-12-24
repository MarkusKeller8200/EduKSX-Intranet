import { router } from '@inertiajs/react';
import {
    Button,
    buttonClasses,
    DeleteButton,
    NativeSelect,
    SearchField,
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
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { matches } from '@/lib/format';
import { initialValues, locationField, withVersion } from '@/lib/form-fields';
import { useCan } from '@/lib/use-can';
import type { Choice, Contact } from '@/types/intranet';

export default function Contacts({
    contacts,
    groups,
    locations,
}: {
    contacts: Contact[];
    groups: Choice[];
    locations: Choice[];
}) {
    const can = useCan();
    const [form, setForm] = useState<FormSpec | null>(null);
    const [query, setQuery] = useState(
        () => new URLSearchParams(window.location.search).get('q') ?? '',
    );
    const [group, setGroup] = useState('');
    const [location, setLocation] = useState('');
    const groupName = (code: string) =>
        groups.find((g) => g.value === code)?.label ?? code;
    const emergency = contacts.filter((c) => c.kind === 'emergency');
    const list = contacts.filter(
        (c) =>
            c.kind !== 'emergency' &&
            matches(
                query,
                c.name,
                c.function_title,
                c.email,
                c.phone,
                c.mobile,
                c.note,
                ...c.groups.map(groupName),
            ) &&
            (group === '' || c.groups.includes(group)) &&
            (location === '' || c.location_id === location),
    );
    const edit = (contact?: Contact) =>
        setForm({
            title: contact ? `${contact.name} bearbeiten` : 'Eintrag erfassen',
            url: contact ? `/verzeichnis/${contact.id}` : '/verzeichnis',
            method: contact ? 'put' : 'post',
            submit: 'Speichern',
            fields: [
                {
                    name: 'kind',
                    label: 'Art',
                    type: 'select',
                    required: true,
                    options: [
                        { value: 'person', label: 'Person' },
                        { value: 'service', label: 'Stelle' },
                        { value: 'emergency', label: 'Notfallnummer' },
                    ],
                },
                { name: 'name', label: 'Name', required: true },
                {
                    name: 'function_title',
                    label: 'Funktion oder Öffnungszeit',
                },
                { name: 'phone', label: 'Telefon' },
                {
                    name: 'mobile',
                    label: 'Mobil',
                    hint: 'Private Nummern nur mit Einverständnis.',
                },
                { name: 'email', label: 'E-Mail', type: 'email' },
                locationField(locations),
                {
                    name: 'groups',
                    label: 'Gruppen',
                    type: 'multi',
                    options: groups,
                },
                { name: 'note', label: 'Bemerkung' },
                { name: 'position', label: 'Reihenfolge', type: 'number' },
            ],
            initial: contact
                ? initialValues(contact, [
                      'kind',
                      'name',
                      'function_title',
                      'phone',
                      'mobile',
                      'email',
                      'location_id',
                      'groups',
                      'note',
                      'position',
                  ])
                : { kind: 'person', position: 100 },
            payload: contact ? withVersion(contact) : undefined,
        });
    const actions = (contact: Contact) => (
        <span className="flex flex-wrap gap-2 print:hidden">
            <Button
                size="sm"
                variant="outline"
                aria-label={`${contact.name} bearbeiten`}
                onClick={() => edit(contact)}
            >
                Bearbeiten
            </Button>
            <DeleteButton
                size="sm"
                itemKind="Eintrag"
                itemName={contact.name}
                consequence="Der Eintrag kommt in den Papierkorb und lässt sich dort eine Zeit lang zurückholen."
                onDelete={() =>
                    router.delete(`/verzeichnis/${contact.id}`, {
                        preserveScroll: true,
                    })
                }
            />
        </span>
    );

    return (
        <AppLayout
            title="Verzeichnis"
            description="Personen, Stellen und Notfallnummern."
            actions={
                <>
                    <Button variant="outline" onClick={() => window.print()}>
                        Drucken
                    </Button>
                    <a
                        href="/verzeichnis/datei?format=xlsx"
                        download
                        className={buttonClasses({ variant: 'outline' })}
                    >
                        Als Excel exportieren
                    </a>
                    <a
                        href="/verzeichnis/datei"
                        download
                        className={buttonClasses({ variant: 'outline' })}
                    >
                        Als CSV exportieren
                    </a>
                    {can('content.write') ? (
                        <Button onClick={() => edit()}>Eintrag erfassen</Button>
                    ) : null}
                </>
            }
        >
            {emergency.length > 0 ? (
                <Section title="Notfall">
                    <ul className="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                        {emergency.map((c) => (
                            <li
                                key={c.id}
                                className="flex flex-col gap-2 rounded-md border border-border p-3 text-sm"
                            >
                                <span>{c.name}</span>
                                <span className="text-lg font-semibold">
                                    {c.phone ? <Phone number={c.phone} /> : '–'}
                                </span>
                                {can('content.write') ? actions(c) : null}
                            </li>
                        ))}
                    </ul>
                </Section>
            ) : null}
            <Section title="Personen und Stellen">
                <div className="grid gap-2 sm:grid-cols-3 print:hidden">
                    <SearchField
                        aria-label="Verzeichnis filtern"
                        placeholder="Name, Funktion, Nummer"
                        value={query}
                        onValueChange={setQuery}
                    />
                    <NativeSelect
                        aria-label="Gruppe"
                        value={group}
                        onChange={(e) => setGroup(e.target.value)}
                    >
                        <option value="">Alle Gruppen</option>
                        {groups.map((g) => (
                            <option key={g.value} value={g.value}>
                                {g.label}
                            </option>
                        ))}
                    </NativeSelect>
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
                {list.length === 0 ? (
                    <Nothing title="Kein Eintrag passt" />
                ) : (
                    <Table scrollLabel="Verzeichnis">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Name</TableHead>
                                <TableHead>Telefon</TableHead>
                                <TableHead>E-Mail</TableHead>
                                <TableHead>Standort</TableHead>
                                <TableHead>Gruppen</TableHead>
                                {can('content.write') ? (
                                    <TableHead className="print:hidden">
                                        Aktion
                                    </TableHead>
                                ) : null}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {list.map((c) => (
                                <TableRow key={c.id}>
                                    <TableCell>
                                        {c.name}
                                        {[c.function_title, c.note]
                                            .filter(Boolean)
                                            .map((text) => (
                                                <span
                                                    key={text}
                                                    className="block text-sm text-muted-foreground"
                                                >
                                                    {text}
                                                </span>
                                            ))}
                                    </TableCell>
                                    <TableCell>
                                        {[c.phone, c.mobile].map((number) =>
                                            number ? (
                                                <span
                                                    key={number}
                                                    className="block whitespace-nowrap"
                                                >
                                                    <Phone number={number} />
                                                </span>
                                            ) : null,
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        {c.email ? (
                                            <TextLink
                                                external
                                                href={`mailto:${c.email}`}
                                            >
                                                {c.email}
                                            </TextLink>
                                        ) : null}
                                    </TableCell>
                                    <TableCell>{c.location}</TableCell>
                                    <TableCell>
                                        {c.groups.map(groupName).join(', ')}
                                    </TableCell>
                                    {can('content.write') ? (
                                        <TableCell className="print:hidden">
                                            {actions(c)}
                                        </TableCell>
                                    ) : null}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </Section>
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}

function Phone({ number }: { number: string }) {
    return (
        <TextLink external href={`tel:${number.replace(/[^\d+]/g, '')}`}>
            {number}
        </TextLink>
    );
}
