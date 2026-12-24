import AppLayout from '@/layouts/app-layout';
import TextLink from '@/components/text-link';
import type { AppEntry } from '@/types/intranet';

/**
 * Eingebettete Anwendung. Der Rahmen erlaubt Skripte und Formulare der fremden Seite, aber keinen Wechsel der
 * Adresse dieses Fensters; welche Adressen überhaupt laden dürfen, bestimmt frame-src des Servers.
 */
export default function AppPage({ app }: { app: AppEntry }) {
    return (
        <AppLayout title={app.name} description={app.description ?? undefined}>
            <p className="text-sm text-muted-foreground">
                Bleibt die Fläche leer, erlaubt die Anwendung das Einbetten
                nicht:{' '}
                <TextLink href={app.url} external>
                    direkt öffnen
                </TextLink>
                .
            </p>
            <iframe
                src={app.url}
                title={app.name}
                sandbox="allow-scripts allow-same-origin allow-forms allow-popups allow-downloads"
                referrerPolicy="no-referrer"
                className="min-h-[70vh] w-full flex-1 rounded-md border border-border bg-background"
            />
        </AppLayout>
    );
}
