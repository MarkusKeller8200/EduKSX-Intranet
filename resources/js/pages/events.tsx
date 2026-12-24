import { router } from '@inertiajs/react';
import {
    Agenda,
    Button,
    CalendarView,
    DeleteButton,
    Dialog,
    Markdown,
    Tabs,
} from '@eduksx/ui';
import type { CalendarViewMode } from '@eduksx/ui';
import { useState } from 'react';
import CalendarSubscription from '@/components/calendar-subscription';
import { Facts } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import { AudienceBadges, CategoryBadge } from '@/components/labels';
import AppLayout from '@/layouts/app-layout';
import { eventTime } from '@/lib/format';
import {
    audienceField,
    categoryField,
    initialValues,
    withVersion,
} from '@/lib/form-fields';
import { useCan } from '@/lib/use-can';
import type {
    CategoryChoice,
    Choice,
    SchoolEvent as BaseEvent,
} from '@/types/intranet';

type SchoolEvent = BaseEvent & { editable: boolean };

export default function Events({
    today,
    subscribed,
    subscription_url,
    events,
    categories,
    groups,
}: {
    today: string;
    subscribed: boolean;
    subscription_url: string | null;
    events: SchoolEvent[];
    categories: CategoryChoice[];
    groups: Choice[];
}) {
    const can = useCan();
    const [view, setView] = useState<CalendarViewMode>('monat');
    const [date, setDate] = useState(() => {
        const wanted = new URLSearchParams(window.location.search).get('tag');

        return /^\d{4}-\d{2}-\d{2}$/.test(wanted ?? '')
            ? (wanted as string)
            : today;
    });
    const [selected, setSelected] = useState<SchoolEvent | null>(null);
    const [form, setForm] = useState<FormSpec | null>(null);
    const [subscribing, setSubscribing] = useState(false);
    const select = (id: string) =>
        setSelected(events.find((e) => e.id === id) ?? null);
    const edit = (event?: SchoolEvent) => {
        setSelected(null);
        setForm({
            title: event ? 'Termin bearbeiten' : 'Termin erfassen',
            url: event ? `/termine/${event.id}` : '/termine',
            method: event ? 'put' : 'post',
            submit: 'Speichern',
            fields: [
                { name: 'title', label: 'Titel', required: true },
                {
                    name: 'starts_on',
                    label: 'Erster Tag',
                    type: 'date',
                    required: true,
                },
                {
                    name: 'ends_on',
                    label: 'Letzter Tag',
                    type: 'date',
                    hint: 'Leer = nur ein Tag.',
                },
                {
                    name: 'start_time',
                    label: 'Beginn',
                    type: 'time',
                    hint: 'Leer = ganztägig.',
                },
                { name: 'end_time', label: 'Ende', type: 'time' },
                { name: 'place', label: 'Ort' },
                categoryField(categories),
                audienceField(groups),
                {
                    name: 'description',
                    label: 'Beschreibung',
                    type: 'textarea',
                },
            ],
            initial: event
                ? initialValues(event, [
                      'title',
                      'starts_on',
                      'ends_on',
                      'start_time',
                      'end_time',
                      'place',
                      'category_id',
                      'audience',
                      'description',
                  ])
                : { starts_on: date },
            payload: event ? withVersion(event) : undefined,
        });
    };
    const items = events.map((e) => ({
        id: e.id,
        title: e.title,
        date: e.starts_on,
        endDate: e.ends_on === e.starts_on ? undefined : e.ends_on,
        start: e.start_time ?? undefined,
        end: e.end_time ?? undefined,
        color: e.category?.color,
        location: e.place ?? undefined,
    }));

    return (
        <AppLayout
            title="Termine"
            description="Sitzungen, Anlässe und Weiterbildungen der Schule."
            actions={
                <>
                    <Button
                        variant="outline"
                        onClick={() => setSubscribing(true)}
                    >
                        Abonnieren
                    </Button>
                    {can('content.create') ? (
                        <Button onClick={() => edit()}>Termin erfassen</Button>
                    ) : null}
                </>
            }
        >
            <Tabs
                label="Darstellung"
                tabs={[
                    {
                        id: 'kalender',
                        title: 'Kalender',
                        content: (
                            <CalendarView
                                view={view}
                                onViewChange={setView}
                                date={date}
                                onDateChange={setDate}
                                events={items}
                                today={today}
                                onEventSelect={(o) => select(o.event.id)}
                            />
                        ),
                    },
                    {
                        id: 'liste',
                        title: 'Liste',
                        content: (
                            <Agenda
                                events={items}
                                from={today}
                                days={120}
                                level={2}
                                emptyText="In den nächsten vier Monaten ist nichts erfasst."
                                onEventSelect={(o) => select(o.event.id)}
                            />
                        ),
                    },
                ]}
            />
            <Dialog
                open={selected !== null}
                onOpenChange={(open) => (open ? undefined : setSelected(null))}
                title={selected?.title ?? ''}
                footer={
                    selected?.editable ? (
                        <>
                            <DeleteButton
                                itemKind="Termin"
                                itemName={selected.title}
                                consequence="Der Eintrag kommt in den Papierkorb und lässt sich dort eine Zeit lang zurückholen."
                                onDelete={() =>
                                    router.delete(`/termine/${selected.id}`, {
                                        preserveScroll: true,
                                        onSuccess: () => setSelected(null),
                                    })
                                }
                            />
                            <Button onClick={() => edit(selected)}>
                                Bearbeiten
                            </Button>
                        </>
                    ) : undefined
                }
            >
                {selected ? (
                    <div className="flex flex-col gap-4">
                        <div className="flex flex-wrap gap-2 empty:hidden">
                            <CategoryBadge category={selected.category} />
                            <AudienceBadges
                                audience={selected.audience}
                                groups={groups}
                            />
                        </div>
                        <Facts
                            items={[
                                { label: 'Zeit', value: eventTime(selected) },
                                { label: 'Ort', value: selected.place ?? '–' },
                            ]}
                        />
                        {selected.description ? (
                            <Markdown source={selected.description} />
                        ) : null}
                        {selected.read_only ? (
                            <p className="text-sm text-muted-foreground">
                                Dieser Termin kommt aus EduKSX-Planner und lässt
                                sich nur dort ändern.
                            </p>
                        ) : null}
                    </div>
                ) : null}
            </Dialog>
            <CalendarSubscription
                open={subscribing}
                onOpenChange={setSubscribing}
                subscribed={subscribed}
                url={subscription_url}
            />
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}
