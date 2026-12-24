import { CodeBlock } from '@eduksx/ui';
import TextLink from '@/components/text-link';
import InfoLayout, { InfoSection } from '@/layouts/info-layout';
import type { PublicProps } from '@/types/public';

export default function Developers({ repository }: PublicProps) {
    return (
        <InfoLayout
            title="Entwickler"
            lead="EduKSX-Intranet ist ein Modul von EduKSX, gebaut mit Laravel, React, @eduksx/ui und eduksx/core."
        >
            <InfoSection title="Ein Modul ins Menü bringen">
                <ol className="list-decimal space-y-2 pl-6">
                    <li>
                        Das Modul beschreibt seine Menüpunkte im Steckbrief{' '}
                        <code>/.well-known/eduksx-module.json</code>, Abschnitt{' '}
                        <code>ui.menu</code>.
                    </li>
                    <li>
                        Die Administration verbindet es unter «EduKSX-Module»
                        mit seiner Adresse.
                    </li>
                </ol>
            </InfoSection>
            <InfoSection title="Termine lesen, Mitteilungen veröffentlichen">
                <p>
                    Andere Module nutzen dafür ein Servicekonto. Die
                    Administration legt es unter «Modulzugänge» an und gibt das
                    Token weiter.
                </p>
                <p>
                    <TextLink href="/api/docs">Beschreibung der API</TextLink>
                </p>
            </InfoSection>
            <InfoSection title="Lokal starten">
                <CodeBlock
                    variant="console"
                    code={`git clone ${repository}\ncd EduKSX-Intranet/docker\ndocker compose up -d --build`}
                />
                <p>
                    Unter Windows erledigt das Script{' '}
                    <code>scripts\intranet-aktualisieren.cmd</code> alle
                    Schritte.
                </p>
            </InfoSection>
            <InfoSection title="Mitmachen">
                <ul className="list-disc space-y-2 pl-6">
                    <li>
                        <TextLink href={repository} external>
                            Quellcode
                        </TextLink>
                    </li>
                    <li>
                        <TextLink href={`${repository}/issues`} external>
                            Fehler melden
                        </TextLink>
                        , immer ohne echte Personendaten
                    </li>
                    <li>
                        <TextLink
                            href={`${repository}/blob/main/SECURITY.md`}
                            external
                        >
                            Sicherheitslücken vertraulich melden
                        </TextLink>
                    </li>
                </ul>
            </InfoSection>
        </InfoLayout>
    );
}
