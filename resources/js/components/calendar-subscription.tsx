import { router } from '@inertiajs/react';
import { Alert, Button, CopyField, Dialog, Field } from '@eduksx/ui';

/** Kalender in Outlook oder auf dem Telefon abonnieren: Adresse anlegen, ersetzen, beenden. */
export default function CalendarSubscription({
    open,
    onOpenChange,
    subscribed,
    url,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    subscribed: boolean;
    url: string | null;
}) {
    const options = { preserveScroll: true, preserveState: true };

    return (
        <Dialog
            open={open}
            onOpenChange={onOpenChange}
            title="Kalender abonnieren"
            footer={
                <>
                    {subscribed ? (
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.delete('/termine/abo', options)
                            }
                        >
                            Abo beenden
                        </Button>
                    ) : null}
                    <Button
                        variant={subscribed ? 'outline' : 'default'}
                        onClick={() => router.post('/termine/abo', {}, options)}
                    >
                        {subscribed ? 'Neue Adresse' : 'Adresse erstellen'}
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-4 text-sm">
                <p>
                    Mit einer persönlichen Adresse erscheinen die Termine in
                    Outlook oder im Kalender Ihres Telefons. Dort «Kalender aus
                    dem Internet» bzw. «Kalenderabo hinzufügen» wählen.
                </p>
                <p>
                    Enthalten sind nur Termine für alle, mit Titel, Zeit und
                    Ort. Termine für einzelne Gruppen stehen weiterhin nur hier.
                </p>
                {url ? (
                    <Alert
                        variant="warning"
                        title="Ihre persönliche Adresse"
                        announce
                    >
                        <p className="mb-2">
                            Sie erscheint nur jetzt. Wer sie kennt, sieht die
                            Termine ohne Anmeldung. Bitte nicht weitergeben.
                        </p>
                        <Field label="Adresse">
                            <CopyField label="Adresse kopieren" value={url} />
                        </Field>
                    </Alert>
                ) : subscribed ? (
                    <p>
                        Sie haben ein Abo. Eine neue Adresse ersetzt die
                        bisherige.
                    </p>
                ) : null}
            </div>
        </Dialog>
    );
}
