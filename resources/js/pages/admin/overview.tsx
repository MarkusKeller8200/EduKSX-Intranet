import { Alert, Metric } from '@eduksx/ui';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';

export default function AdminOverview({
    counts,
    failing,
    archive,
    operator,
}: {
    counts: Record<string, number>;
    /** Namen der Module, die nicht antworten */
    failing: string[];
    /** Archivangebote ohne Entscheid */
    archive: number;
    operator: boolean;
}) {
    return (
        <AppLayout title="Cockpit" description="Zahlen zum Betrieb.">
            {operator ? null : (
                <Alert variant="warning" title="Angaben zum Betreiber fehlen">
                    Impressum und Datenschutz brauchen Name und Kontakt der
                    Organisation.{' '}
                    <TextLink href="/admin/einstellungen">Ergänzen</TextLink>
                </Alert>
            )}
            {failing.length > 0 ? (
                <Alert variant="warning" title="Module antworten nicht">
                    {failing.join(', ')}.{' '}
                    <TextLink href="/admin/module">Prüfen</TextLink>
                </Alert>
            ) : null}
            {archive > 0 ? (
                <Alert variant="info" title="Archivangebote warten">
                    Alte Mitteilungen bleiben, bis über sie entschieden ist.{' '}
                    <TextLink href="/admin/archiv">Entscheiden</TextLink>
                </Alert>
            ) : null}
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {Object.entries(counts).map(([label, value]) => (
                    <Metric key={label} label={label} value={value} />
                ))}
            </div>
        </AppLayout>
    );
}
