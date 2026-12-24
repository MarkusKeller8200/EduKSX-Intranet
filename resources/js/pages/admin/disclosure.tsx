import { Alert, Button, Field, Input } from '@eduksx/ui';
import { useState } from 'react';
import PersonData from '@/components/person-data';
import type { PersonResult } from '@/components/person-data';
import AppLayout from '@/layouts/app-layout';
import { postJson } from '@/lib/post-json';

type Failure = { message?: string; errors?: Record<string, string[]> };

export default function Disclosure() {
    const [name, setName] = useState('');
    const [reference, setReference] = useState('');
    const [busy, setBusy] = useState(false);
    const [result, setResult] = useState<PersonResult | null>(null);
    const [failure, setFailure] = useState<Failure | null>(null);

    const search = async () => {
        setBusy(true);
        const answer = await postJson<PersonResult & Failure>(
            '/admin/auskunft',
            {
                name,
                reference,
            },
        );
        setBusy(false);
        setResult(answer.ok ? answer.data : null);
        setFailure(
            answer.ok
                ? null
                : (answer.data ?? { message: 'Das hat nicht geklappt.' }),
        );
    };

    return (
        <AppLayout
            title="Auskunft an Personen"
            description="Stellt zusammen, was Intranet zu einer Person enthält. Der Name wird nicht protokolliert, nur die Geschäftsnummer und die Zahl der Treffer."
        >
            <form
                noValidate
                className="flex max-w-xl flex-col gap-4"
                onSubmit={(e) => {
                    e.preventDefault();
                    void search();
                }}
            >
                {failure && !failure.errors ? (
                    <Alert variant="destructive" announce>
                        {failure.message}
                    </Alert>
                ) : null}
                <Field
                    label="Name der Person"
                    required
                    error={failure?.errors?.name?.[0]}
                >
                    <Input
                        value={name}
                        autoComplete="off"
                        onChange={(e) => setName(e.target.value)}
                    />
                </Field>
                <Field
                    label="Geschäftsnummer"
                    required
                    hint="Nummer des Gesuchs"
                    error={failure?.errors?.reference?.[0]}
                >
                    <Input
                        value={reference}
                        onChange={(e) => setReference(e.target.value)}
                    />
                </Field>
                <div>
                    <Button type="submit" loading={busy}>
                        Zusammenstellen
                    </Button>
                </div>
            </form>
            {result ? (
                <PersonData
                    result={result}
                    fileName={`auskunft-${reference.replace(/[^\w-]+/g, '-')}.json`}
                >
                    <Alert variant="warning">
                        Vor der Herausgabe prüfen: Personen gleichen Namens
                        aussortieren und Angaben über Dritte schwärzen.
                    </Alert>
                </PersonData>
            ) : null}
        </AppLayout>
    );
}
