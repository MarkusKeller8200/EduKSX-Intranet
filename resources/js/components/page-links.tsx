import { Link } from '@inertiajs/react';
import { buttonClasses } from '@eduksx/ui';

export function PageLinks({
    prev,
    next,
}: {
    prev: string | null;
    next: string | null;
}) {
    return prev || next ? (
        <nav aria-label="Seiten" className="flex gap-2">
            {prev ? (
                <Link
                    href={prev}
                    className={buttonClasses({ variant: 'outline' })}
                >
                    Neuere
                </Link>
            ) : null}
            {next ? (
                <Link
                    href={next}
                    className={buttonClasses({ variant: 'outline' })}
                >
                    Ältere
                </Link>
            ) : null}
        </nav>
    ) : null;
}
