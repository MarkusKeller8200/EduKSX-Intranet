import { Button } from '@eduksx/ui';
import type { ReactNode } from 'react';
import { Section } from '@/components/data-list';
import { plural } from '@/lib/format';

export type PersonResult = {
    name: string;
    created_at: string;
    sections: {
        label: string;
        items: ({ title: string } & Record<string, unknown>)[];
    }[];
};

function save(result: PersonResult, fileName: string) {
    const url = URL.createObjectURL(
        new Blob([JSON.stringify(result, null, 2)], {
            type: 'application/json',
        }),
    );
    const link = document.createElement('a');
    link.href = url;
    link.download = fileName;
    link.click();
    URL.revokeObjectURL(url);
}

/** Angaben zu einer Person nach Bereich, mit Datei zum Speichern; `children` steht als Hinweis davor. */
export default function PersonData({
    result,
    fileName,
    children,
}: {
    result: PersonResult;
    /** ohne Namen: Dateinamen landen in Verläufen */
    fileName: string;
    children: ReactNode;
}) {
    return (
        <Section
            title={plural(
                result.sections.reduce((sum, s) => sum + s.items.length, 0),
                'Eintrag',
                'Einträge',
            )}
            actions={
                <Button
                    variant="outline"
                    onClick={() => save(result, fileName)}
                >
                    Als Datei speichern
                </Button>
            }
        >
            {children}
            {result.sections
                .filter((s) => s.items.length > 0)
                .map((s) => (
                    <div key={s.label}>
                        <h3 className="font-medium">{s.label}</h3>
                        <ul className="list-disc pl-5 text-sm">
                            {s.items.map((item, index) => (
                                <li key={index}>
                                    {item.title}
                                    {item.in_trash_since
                                        ? ' (im Papierkorb)'
                                        : null}
                                </li>
                            ))}
                        </ul>
                    </div>
                ))}
        </Section>
    );
}
