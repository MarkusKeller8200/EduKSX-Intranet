import { usePage } from '@inertiajs/react';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import TextLink from '@/components/text-link';
import InfoLayout, { InfoSection } from '@/layouts/info-layout';
import type { PublicProps } from '@/types/public';
import type { SharedProps } from '@/types/shared';

export default function Legal({ repository, components }: PublicProps) {
    const { footer } = usePage<SharedProps>().props;

    return (
        <InfoLayout title="Rechtliches" wide>
            <InfoSection title="Nutzung">
                <ul className="list-disc space-y-2 pl-6">
                    <li>
                        Das Intranet dient dienstlichen Zwecken der
                        Organisation, die diese Installation betreibt.
                    </li>
                    <li>
                        Zugänge sind persönlich. Passwort und zweiter Faktor
                        dürfen nicht weitergegeben werden.
                    </li>
                    <li>
                        Für Inhalte verlinkter Anwendungen und Webseiten sind
                        deren Anbieter verantwortlich.
                    </li>
                </ul>
            </InfoSection>
            <InfoSection id="lizenz" title="Lizenz">
                <p>
                    EduKSX-Intranet ist freie Software unter der GNU Affero
                    General Public License, Version 3 oder später. Sie dürfen
                    sie nach diesen Bedingungen nutzen, weitergeben und
                    verändern. Es besteht keine Gewährleistung.
                </p>
                <p>
                    <TextLink href={footer.sourceUrl} external>
                        Quellcode der laufenden Version {footer.version}
                    </TextLink>
                    {', '}
                    <TextLink href={`${repository}/blob/main/LICENSE`} external>
                        Lizenztext
                    </TextLink>
                </p>
            </InfoSection>
            <InfoSection title="Verwendete Software">
                <Table scrollLabel="Verwendete Software">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Wofür</TableHead>
                            <TableHead>Lizenz</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {components
                            .filter((c) => c.group !== 'app')
                            .map((c) => (
                                <TableRow key={c.id}>
                                    <TableCell>
                                        <TextLink href={c.url} external>
                                            {c.name}
                                        </TextLink>
                                    </TableCell>
                                    <TableCell>{c.use}</TableCell>
                                    <TableCell>{c.license}</TableCell>
                                </TableRow>
                            ))}
                    </TableBody>
                </Table>
            </InfoSection>
        </InfoLayout>
    );
}
