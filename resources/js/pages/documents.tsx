import { router } from '@inertiajs/react';
import {
    Badge,
    Button,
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
import { Nothing } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import { AudienceBadges, CategoryBadge } from '@/components/labels';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { dateOf, day, fileSize, matches } from '@/lib/format';
import {
    audienceField,
    categoryField,
    initialValues,
    withVersion,
} from '@/lib/form-fields';
import { useCan } from '@/lib/use-can';
import type { CategoryChoice, Choice, DocumentEntry } from '@/types/intranet';

export default function Documents({
    documents,
    categories,
    groups,
    types,
    max_bytes,
}: {
    documents: DocumentEntry[];
    categories: CategoryChoice[];
    groups: Choice[];
    types: string[];
    max_bytes: number;
}) {
    const can = useCan();
    const [form, setForm] = useState<FormSpec | null>(null);
    const [query, setQuery] = useState('');
    const [category, setCategory] = useState('');
    const [templates, setTemplates] = useState('');
    const list = documents.filter(
        (d) =>
            matches(query, d.title, d.description, d.file_name) &&
            (category === '' || d.category_id === category) &&
            (templates === '' || d.is_template),
    );
    const edit = (kind: 'file' | 'link', current?: DocumentEntry) =>
        setForm({
            title: current
                ? `«${current.title}» bearbeiten`
                : kind === 'file'
                  ? 'Datei hochladen'
                  : 'Link erfassen',
            url: current ? `/dokumente/${current.id}` : '/dokumente',
            submit: 'Speichern',
            fields: [
                { name: 'title', label: 'Titel', required: true },
                kind === 'file'
                    ? {
                          name: 'file',
                          label: current ? 'Datei ersetzen' : 'Datei',
                          type: 'file',
                          accept: types.map((t) => `.${t}`).join(','),
                          hint: types.join(', '),
                          maxSize: max_bytes,
                          required: !current,
                      }
                    : {
                          name: 'url',
                          label: 'Adresse',
                          type: 'url',
                          required: true,
                          placeholder: 'https://',
                      },
                {
                    name: 'description',
                    label: 'Beschreibung',
                    type: 'textarea',
                },
                categoryField(categories),
                audienceField(groups),
                {
                    name: 'is_template',
                    label: 'Vorlage zum Ausfüllen',
                    type: 'checkbox',
                },
            ],
            initial: current
                ? {
                      ...initialValues(current, [
                          'title',
                          'description',
                          'category_id',
                          'audience',
                          'is_template',
                      ]),
                      ...(kind === 'link'
                          ? { url: current.url }
                          : { file: null }),
                  }
                : kind === 'file'
                  ? { file: null }
                  : {},
            payload: (values) => ({
                ...(current ? withVersion(current)(values) : values),
                kind,
            }),
        });

    return (
        <AppLayout
            title="Dokumente"
            description="Formulare, Merkblätter, Reglemente und wichtige Links."
            actions={
                can('content.write') ? (
                    <>
                        <Button variant="outline" onClick={() => edit('link')}>
                            Link erfassen
                        </Button>
                        <Button onClick={() => edit('file')}>
                            Datei hochladen
                        </Button>
                    </>
                ) : undefined
            }
        >
            <div className="grid gap-2 sm:grid-cols-3">
                <SearchField
                    aria-label="Dokumente filtern"
                    placeholder="Titel oder Dateiname"
                    value={query}
                    onValueChange={setQuery}
                />
                <NativeSelect
                    aria-label="Kategorie"
                    value={category}
                    onChange={(e) => setCategory(e.target.value)}
                >
                    <option value="">Alle Kategorien</option>
                    {categories.map((c) => (
                        <option key={c.value} value={c.value}>
                            {c.label}
                        </option>
                    ))}
                </NativeSelect>
                <NativeSelect
                    aria-label="Art"
                    value={templates}
                    onChange={(e) => setTemplates(e.target.value)}
                >
                    <option value="">Dokumente und Vorlagen</option>
                    <option value="1">Nur Vorlagen</option>
                </NativeSelect>
            </div>
            {list.length === 0 ? (
                <Nothing
                    title={
                        documents.length === 0
                            ? 'Noch keine Dokumente'
                            : 'Kein Dokument passt zum Filter'
                    }
                />
            ) : (
                <Table scrollLabel="Dokumente">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Titel</TableHead>
                            <TableHead>Kategorie</TableHead>
                            <TableHead>Datei</TableHead>
                            <TableHead>Geändert</TableHead>
                            {can('content.write') ? (
                                <TableHead>Aktion</TableHead>
                            ) : null}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {list.map((d) => (
                            <TableRow key={d.id}>
                                <TableCell>
                                    <TextLink href={d.url} external>
                                        {d.title}
                                    </TextLink>{' '}
                                    {d.is_template ? (
                                        <Badge variant="info">Vorlage</Badge>
                                    ) : null}{' '}
                                    <AudienceBadges
                                        audience={d.audience}
                                        groups={groups}
                                    />
                                    {d.description ? (
                                        <span className="block text-sm text-muted-foreground">
                                            {d.description}
                                        </span>
                                    ) : null}
                                </TableCell>
                                <TableCell>
                                    <CategoryBadge category={d.category} />
                                </TableCell>
                                <TableCell>
                                    {d.kind === 'link'
                                        ? 'Link'
                                        : `${(d.file_type ?? '').toUpperCase()}, ${fileSize(d.file_size ?? 0)}`}
                                </TableCell>
                                <TableCell>
                                    {day(dateOf(d.updated_at))}
                                </TableCell>
                                {can('content.write') ? (
                                    <TableCell>
                                        <span className="flex flex-wrap gap-2">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                aria-label={`«${d.title}» bearbeiten`}
                                                onClick={() => edit(d.kind, d)}
                                            >
                                                Bearbeiten
                                            </Button>
                                            <DeleteButton
                                                size="sm"
                                                itemKind={
                                                    d.kind === 'file'
                                                        ? 'Dokument'
                                                        : 'Link'
                                                }
                                                itemName={d.title}
                                                consequence="Der Eintrag kommt in den Papierkorb und lässt sich dort eine Zeit lang zurückholen."
                                                onDelete={() =>
                                                    router.delete(
                                                        `/dokumente/${d.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            />
                                        </span>
                                    </TableCell>
                                ) : null}
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}
