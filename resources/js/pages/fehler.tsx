import { Link, usePage } from '@inertiajs/react';
import { buttonClasses } from '@eduksx/ui';
import InfoLayout from '@/layouts/info-layout';
import type { SharedProps } from '@/types/shared';

export default function ErrorPage({ status }: { status: 403 | 404 }) {
    const { auth } = usePage<SharedProps>().props;
    const denied = status === 403;

    return (
        <InfoLayout
            title={denied ? 'Kein Zugriff' : 'Seite nicht gefunden'}
            lead={
                denied
                    ? 'Ihr Konto hat für diese Seite oder Aktion kein Recht. Bei Fragen hilft die Administration.'
                    : 'Unter dieser Adresse gibt es nichts, der Bereich ist ausgeschaltet, oder der Inhalt ist nicht für Sie bestimmt.'
            }
        >
            <p className="flex flex-wrap gap-2">
                <Link
                    href={auth ? '/' : '/anmelden'}
                    className={buttonClasses()}
                >
                    {auth ? 'Zum Start' : 'Anmelden'}
                </Link>
                {auth ? (
                    <Link
                        href="/sitemap"
                        className={buttonClasses({ variant: 'outline' })}
                    >
                        Alle Seiten
                    </Link>
                ) : null}
            </p>
        </InfoLayout>
    );
}
