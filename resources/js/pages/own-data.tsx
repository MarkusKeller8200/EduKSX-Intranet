import { Alert } from '@eduksx/ui';
import PersonData from '@/components/person-data';
import type { PersonResult } from '@/components/person-data';
import AppLayout from '@/layouts/app-layout';

export default function OwnData({ result }: { result: PersonResult }) {
    return (
        <AppLayout
            title="Meine Daten"
            description="Was das Intranet zu Ihrem Konto gespeichert hat. Die Datei enthält alle Einzelheiten."
        >
            <PersonData result={result} fileName="meine-daten.json">
                <Alert variant="info">
                    Diese Auskunft enthält keine Angaben über andere Personen,
                    deren Bekanntgabe eingeschränkt sein kann. Texte anderer,
                    die Ihren Namen nennen, und das Sicherheitsprotokoll fehlen
                    hier. Über weitergehende Auskunft entscheidet die zuständige
                    Stelle auf Gesuch.
                </Alert>
            </PersonData>
        </AppLayout>
    );
}
