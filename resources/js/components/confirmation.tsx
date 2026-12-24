import { router } from '@inertiajs/react';
import { Alert, Button } from '@eduksx/ui';
import { Section } from '@/components/data-list';
import { dateTime, plural } from '@/lib/format';
import type { ConfirmationState } from '@/types/intranet';

/** Weisung: Kenntnisnahme bestätigen; die Redaktion sieht, wer noch fehlt. */
export default function Confirmation({
    id,
    state,
}: {
    id: string;
    state: ConfirmationState;
}) {
    return (
        <>
            {state.confirmed_at ? (
                <Alert variant="success">
                    Sie haben am {dateTime(state.confirmed_at)} bestätigt, dass
                    Sie diese Weisung gelesen haben.
                </Alert>
            ) : state.expected ? (
                <Alert variant="info" title="Bitte bestätigen">
                    <p className="mb-3">
                        Mit «Gelesen» bestätigen Sie, dass Sie diese Weisung
                        kennen. Name und Zeitpunkt sehen die Redaktion und die
                        Administration.
                    </p>
                    <Button
                        size="sm"
                        onClick={() =>
                            router.post(
                                `/mitteilungen/${id}/gelesen`,
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        Gelesen
                    </Button>
                </Alert>
            ) : null}
            {state.people ? (
                <Section
                    title="Bestätigungen"
                    description={`${state.people.confirmed.length} bestätigt, ${plural(state.people.missing.length, 'Person fehlt', 'Personen fehlen')}`}
                >
                    <details className="max-w-3xl text-sm">
                        <summary className="cursor-pointer font-medium">
                            Namen anzeigen
                        </summary>
                        <div className="mt-3 grid gap-6 sm:grid-cols-2">
                            <div>
                                <h3 className="font-semibold">Noch offen</h3>
                                <ul className="mt-1">
                                    {state.people.missing.map((name, i) => (
                                        <li key={i}>{name}</li>
                                    ))}
                                    {state.people.missing.length === 0 ? (
                                        <li>niemand</li>
                                    ) : null}
                                </ul>
                            </div>
                            <div>
                                <h3 className="font-semibold">Bestätigt</h3>
                                <ul className="mt-1">
                                    {state.people.confirmed.map((p, i) => (
                                        <li key={i}>
                                            {p.name}
                                            <span className="text-muted-foreground">
                                                , {dateTime(p.at)}
                                            </span>
                                        </li>
                                    ))}
                                    {state.people.confirmed.length === 0 ? (
                                        <li>noch niemand</li>
                                    ) : null}
                                </ul>
                            </div>
                        </div>
                    </details>
                </Section>
            ) : null}
        </>
    );
}
