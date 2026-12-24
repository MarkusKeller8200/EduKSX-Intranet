import { router, useForm } from '@inertiajs/react';
import {
    Alert,
    Button,
    Checkbox,
    DeleteButton,
    Markdown,
    RadioGroup,
} from '@eduksx/ui';
import { Section } from '@/components/data-list';
import AppLayout from '@/layouts/app-layout';
import { day, plural } from '@/lib/format';
import { useCan } from '@/lib/use-can';
import type { PollDetail } from '@/types/intranet';

export default function PollPage({ poll }: { poll: PollDetail }) {
    const can = useCan();

    return (
        <AppLayout
            title={poll.title}
            description={`${poll.open ? 'Läuft bis' : 'Geschlossen seit'} ${day(poll.closes_on)} · ${plural(poll.participants, 'Teilnahme', 'Teilnahmen')} · ${poll.is_anonymous ? 'anonym' : 'mit Namen für die Redaktion'}`}
            actions={
                can('content.write') ? (
                    <>
                        {poll.open ? (
                            <Button
                                variant="outline"
                                onClick={() =>
                                    router.post(
                                        `/umfragen/${poll.id}/schliessen`,
                                    )
                                }
                            >
                                Jetzt schliessen
                            </Button>
                        ) : null}
                        <DeleteButton
                            itemKind="Umfrage"
                            itemName={poll.title}
                            consequence="Mit allen Antworten. Der Eintrag kommt in den Papierkorb und lässt sich dort eine Zeit lang zurückholen."
                            onDelete={() =>
                                router.delete(`/umfragen/${poll.id}`)
                            }
                        />
                    </>
                ) : undefined
            }
        >
            {poll.description ? (
                <div className="max-w-3xl">
                    <Markdown source={poll.description} />
                </div>
            ) : null}
            {poll.open && !poll.voted ? <Ballot poll={poll} /> : null}
            {poll.voted && poll.open ? (
                <Alert variant="success">
                    Sie haben teilgenommen.
                    {poll.mine
                        ? ` Ihre Antwort: ${poll.options
                              .filter((o) => poll.mine?.includes(o.id))
                              .map((o) => o.label)
                              .join(', ')}.`
                        : ''}
                </Alert>
            ) : null}
            <Section title="Ergebnis">
                {'hidden' in poll.results ? (
                    <p className="text-sm text-muted-foreground">
                        {poll.results.hidden}
                    </p>
                ) : (
                    <Results
                        options={poll.results.options}
                        participants={poll.participants}
                    />
                )}
            </Section>
        </AppLayout>
    );
}

function Ballot({ poll }: { poll: PollDetail }) {
    const form = useForm<{ options: string[] }>({ options: [] });
    const chosen = form.data.options;
    const error =
        form.errors.options ??
        (form.errors as Record<string, string | undefined>)['options.0'];

    return (
        <form
            noValidate
            className="flex max-w-xl flex-col gap-4"
            onSubmit={(e) => {
                e.preventDefault();
                form.post(`/umfragen/${poll.id}/stimme`, {
                    preserveScroll: true,
                });
            }}
        >
            {poll.is_multiple ? (
                <fieldset className="flex flex-col gap-2">
                    <legend className="mb-2 text-sm font-medium">
                        Ihre Antworten
                    </legend>
                    {poll.options.map((o) => (
                        <Checkbox
                            key={o.id}
                            label={o.label}
                            checked={chosen.includes(o.id)}
                            onChange={(e) =>
                                form.setData(
                                    'options',
                                    e.target.checked
                                        ? [...chosen, o.id]
                                        : chosen.filter((id) => id !== o.id),
                                )
                            }
                        />
                    ))}
                    {error ? (
                        <p role="alert" className="text-sm text-destructive">
                            {error}
                        </p>
                    ) : null}
                </fieldset>
            ) : (
                <RadioGroup
                    legend="Ihre Antwort"
                    options={poll.options.map((o) => ({
                        value: o.id,
                        label: o.label,
                    }))}
                    value={chosen[0] ?? null}
                    error={error}
                    onChange={(id) => form.setData('options', [id])}
                />
            )}
            <p className="text-sm text-muted-foreground">
                {poll.is_anonymous
                    ? 'Gespeichert wird, dass Sie teilgenommen haben, nicht Ihre Antwort. Sie lässt sich deshalb später nicht ändern.'
                    : 'Die Redaktion sieht, wer welche Antwort gegeben hat.'}
            </p>
            <div>
                <Button type="submit" loading={form.processing}>
                    Abstimmen
                </Button>
            </div>
        </form>
    );
}

function Results({
    options,
    participants,
}: {
    options: { label: string; votes: number; names: string[] | null }[];
    participants: number;
}) {
    return (
        <ul className="flex max-w-2xl flex-col gap-4">
            {options.map((o) => {
                const share =
                    participants > 0
                        ? Math.round((o.votes / participants) * 100)
                        : 0;

                return (
                    <li key={o.label} className="flex flex-col gap-1 text-sm">
                        <span className="flex justify-between gap-4">
                            <span>{o.label}</span>
                            <span className="tabular-nums">
                                {plural(o.votes, 'Stimme', 'Stimmen')}, {share}{' '}
                                %
                            </span>
                        </span>
                        <span
                            aria-hidden
                            className="h-2.5 overflow-hidden rounded-full bg-muted"
                        >
                            <span
                                className="block h-full rounded-full bg-primary"
                                style={{ width: `${share}%` }}
                            />
                        </span>
                        {o.names && o.names.length > 0 ? (
                            <span className="text-muted-foreground">
                                {o.names.join(', ')}
                            </span>
                        ) : null}
                    </li>
                );
            })}
        </ul>
    );
}
