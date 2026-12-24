import { router, useForm } from '@inertiajs/react';
import {
    Button,
    Card,
    CardContent,
    CardHeader,
    DeleteButton,
    Field,
    Input,
    Markdown,
    NativeSelect,
} from '@eduksx/ui';
import { useState } from 'react';
import { Nothing } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import { CategoryBadge } from '@/components/labels';
import AppLayout from '@/layouts/app-layout';
import { dateTime, day, plural } from '@/lib/format';
import {
    categoryField,
    initialValues,
    locationField,
    withVersion,
} from '@/lib/form-fields';
import { useCan } from '@/lib/use-can';
import type { CategoryChoice, Choice, PinEntry } from '@/types/intranet';

export default function Pins({
    pins,
    categories,
    locations,
    suggested_expiry,
}: {
    pins: PinEntry[];
    categories: CategoryChoice[];
    locations: Choice[];
    suggested_expiry: string;
}) {
    const can = useCan();
    const [form, setForm] = useState<FormSpec | null>(null);
    const [category, setCategory] = useState('');
    const list = pins.filter(
        (p) => category === '' || p.category_id === category,
    );
    const edit = (pin?: PinEntry) =>
        setForm({
            title: pin ? 'Beitrag bearbeiten' : 'Beitrag aufhängen',
            url: pin ? `/pinnwand/${pin.id}` : '/pinnwand',
            method: pin ? 'put' : 'post',
            submit: pin ? 'Speichern' : 'Aufhängen',
            fields: [
                { name: 'title', label: 'Titel', required: true },
                {
                    name: 'body',
                    label: 'Text',
                    type: 'textarea',
                    rows: 5,
                    required: true,
                    hint: 'Alle Mitarbeitenden lesen mit. Bitte keine Angaben über Schüler:innen.',
                },
                categoryField(categories),
                locationField(locations),
                {
                    name: 'expires_on',
                    label: 'Hängt bis',
                    type: 'date',
                    required: true,
                },
            ],
            initial: pin
                ? initialValues(pin, [
                      'title',
                      'body',
                      'category_id',
                      'location_id',
                      'expires_on',
                  ])
                : { expires_on: suggested_expiry },
            payload: pin ? withVersion(pin) : undefined,
        });

    return (
        <AppLayout
            title="Pinnwand"
            description="Suchen, anbieten, zusammen fahren: der Platz für das Team."
            actions={<Button onClick={() => edit()}>Beitrag aufhängen</Button>}
        >
            <div className="max-w-xs">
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
            </div>
            {list.length === 0 ? (
                <Nothing title="Die Pinnwand ist leer">
                    Hängen Sie den ersten Beitrag auf.
                </Nothing>
            ) : (
                <div className="grid items-start gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {list.map((pin) => (
                        <Card key={pin.id} id={pin.id} className="scroll-mt-20">
                            <CardHeader
                                title={pin.title}
                                description={`${pin.author}, ${dateTime(pin.created_at)}`}
                                action={
                                    <CategoryBadge category={pin.category} />
                                }
                            />
                            <CardContent className="flex flex-col gap-3">
                                <Markdown source={pin.body} />
                                <p className="text-sm text-muted-foreground">
                                    {pin.location ? `${pin.location}, ` : ''}
                                    hängt bis {day(pin.expires_on)}
                                </p>
                                {pin.own || can('content.write') ? (
                                    <div className="flex flex-wrap gap-2">
                                        {pin.own ? (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                aria-label={`«${pin.title}» bearbeiten`}
                                                onClick={() => edit(pin)}
                                            >
                                                Bearbeiten
                                            </Button>
                                        ) : null}
                                        <DeleteButton
                                            size="sm"
                                            itemKind="Beitrag"
                                            itemName={pin.title}
                                            consequence="Mit den Kommentaren. Der Eintrag kommt in den Papierkorb und lässt sich dort eine Zeit lang zurückholen."
                                            onDelete={() =>
                                                router.delete(
                                                    `/pinnwand/${pin.id}`,
                                                    { preserveScroll: true },
                                                )
                                            }
                                        />
                                    </div>
                                ) : null}
                                <Comments pin={pin} />
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}

function Comments({ pin }: { pin: PinEntry }) {
    const can = useCan();
    const form = useForm({ comment: '' });

    return (
        <section
            aria-label={`Kommentare zu «${pin.title}»`}
            className="flex flex-col gap-3 border-t border-border pt-3"
        >
            {pin.comments.length > 0 ? (
                <>
                    <p className="text-sm font-medium">
                        {plural(pin.comments.length, 'Kommentar', 'Kommentare')}
                    </p>
                    <ul className="flex flex-col gap-2 text-sm">
                        {pin.comments.map((c) => (
                            <li
                                key={c.id}
                                className="flex items-start justify-between gap-2"
                            >
                                <span className="min-w-0 wrap-anywhere">
                                    {c.body}
                                    <span className="block text-muted-foreground">
                                        {c.author}, {dateTime(c.created_at)}
                                    </span>
                                </span>
                                {c.own || can('content.write') ? (
                                    <DeleteButton
                                        size="sm"
                                        iconOnly
                                        itemKind="Kommentar"
                                        itemName={c.body.slice(0, 40)}
                                        onDelete={() =>
                                            router.delete(
                                                `/pinnwand/kommentare/${c.id}`,
                                                { preserveScroll: true },
                                            )
                                        }
                                    />
                                ) : null}
                            </li>
                        ))}
                    </ul>
                </>
            ) : null}
            <form
                noValidate
                className="flex items-end gap-2"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post(`/pinnwand/${pin.id}/kommentare`, {
                        preserveScroll: true,
                        onSuccess: () => form.reset(),
                    });
                }}
            >
                <Field
                    label="Kommentar"
                    error={form.errors.comment}
                    className="flex-1"
                >
                    <Input
                        value={form.data.comment}
                        onChange={(e) =>
                            form.setData('comment', e.target.value)
                        }
                    />
                </Field>
                <Button
                    type="submit"
                    variant="outline"
                    loading={form.processing}
                >
                    Senden
                </Button>
            </form>
        </section>
    );
}
