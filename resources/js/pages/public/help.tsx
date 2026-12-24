import InfoLayout, { InfoSection } from '@/layouts/info-layout';

const TOPICS = [
    ['start', 'Sich zurechtfinden'],
    ['mitteilungen', 'Mitteilungen und Glocke'],
    ['termine', 'Termine ansehen'],
    ['umfragen', 'An einer Umfrage teilnehmen'],
    ['pinnwand', 'Etwas an die Pinnwand hängen'],
    ['handbuch', 'Im Handbuch nachschlagen'],
    ['verzeichnis', 'Jemanden erreichen'],
    ['reservieren', 'Raum oder Gerät reservieren'],
    ['redaktion', 'Selber schreiben und pflegen'],
    ['administration', 'Konten, Module und Bereiche (Administration)'],
] as const;

export default function Help() {
    return (
        <InfoLayout
            title="Hilfe"
            lead="Das Intranet bündelt, was Mitarbeitende im Alltag brauchen: Neues, Termine, Wissen, Räume und Anwendungen. Alle Namen in den Bildern sind erfunden."
        >
            <nav aria-label="Themen">
                <ul className="list-disc pl-6">
                    {TOPICS.map(([id, label]) => (
                        <li key={id}>
                            <a href={`#${id}`} className="underline">
                                {label}
                            </a>
                        </li>
                    ))}
                </ul>
            </nav>
            <InfoSection id="start" title="Sich zurechtfinden">
                <p>
                    «Start» zeigt neue Mitteilungen, die nächsten Termine,
                    offene Umfragen und Ihre Reservationen. Das Suchfeld findet
                    Personen, Dokumente, Handbuchseiten und mehr. Die Lupe oben
                    rechts oder Ctrl + K springt von jeder Seite zu einer
                    anderen.
                </p>
                <Picture name="start" alt="Startseite des Intranets" />
            </InfoSection>
            <InfoSection id="mitteilungen" title="Mitteilungen und Glocke">
                <p>
                    Die Glocke oben zeigt Neues der letzten 14 Tage:
                    Mitteilungen, Umfragen und Entscheide zu Ihren
                    Reservationen. Sie sehen, was für alle oder für Ihre Gruppen
                    bestimmt ist.
                </p>
            </InfoSection>
            <InfoSection id="termine" title="Termine ansehen">
                <p>
                    Der Kalender zeigt Tag, Woche, Monat oder Schuljahr. «Liste»
                    zeigt die nächsten Monate untereinander, praktisch auf dem
                    Telefon. Ein Klick auf den Termin öffnet die Einzelheiten.
                </p>
                <p>
                    «Abonnieren» erstellt eine persönliche Adresse für Outlook
                    oder den Kalender Ihres Telefons. Dort erscheinen nur
                    Termine für alle. Geben Sie die Adresse nicht weiter. Mit
                    «Neue Adresse» oder «Abo beenden» gilt die bisherige nicht
                    mehr.
                </p>
                <Picture name="termine" alt="Kalender mit Terminen" />
            </InfoSection>
            <InfoSection id="umfragen" title="An einer Umfrage teilnehmen">
                <p>
                    Antwort wählen und «Abstimmen» drücken. Ihre Stimme lässt
                    sich danach nicht ändern. Bei anonymen Umfragen speichert
                    das Intranet nur, dass Sie teilgenommen haben. Deren
                    Ergebnis erscheint nach Schluss, sofern mindestens drei
                    Personen teilgenommen haben.
                </p>
            </InfoSection>
            <InfoSection id="pinnwand" title="Etwas an die Pinnwand hängen">
                <p>
                    «Beitrag aufhängen» wählen, Text schreiben und angeben, wie
                    lange er hängen soll. Ihre Beiträge können Sie jederzeit
                    ändern oder entfernen. Andere antworten mit einem Kommentar.
                </p>
            </InfoSection>
            <InfoSection id="handbuch" title="Im Handbuch nachschlagen">
                <p>
                    Links steht das Inhaltsverzeichnis, rechts die Seite. Unten
                    sehen Sie, welche Stelle zuständig ist, und unter
                    «Fassungen», was sich geändert hat.
                </p>
                <Picture name="handbuch" alt="Seite im Handbuch" />
            </InfoSection>
            <InfoSection id="verzeichnis" title="Jemanden erreichen">
                <p>
                    Das Verzeichnis lässt sich nach Name, Gruppe und Standort
                    filtern. Notfallnummern stehen zuoberst. Ein Klick auf die
                    Nummer wählt sie auf dem Telefon.
                </p>
            </InfoSection>
            <InfoSection id="reservieren" title="Raum oder Gerät reservieren">
                <ol className="list-decimal space-y-1 pl-6">
                    <li>
                        Unter «Belegung und Reservation» die Woche wählen und
                        beim gewünschten Tag «Reservieren» drücken.
                    </li>
                    <li>
                        Zeit und Zweck angeben. Für wöchentliche Termine das
                        letzte Datum ergänzen.
                    </li>
                    <li>
                        Steht «mit Freigabe», entscheidet die Redaktion. Sie
                        erfahren es über die Glocke.
                    </li>
                </ol>
                <p>Absagen geht unter «Meine Reservationen».</p>
                <Picture
                    name="reservationen"
                    alt="Belegung der Räume und Geräte einer Woche"
                />
            </InfoSection>
            <InfoSection id="redaktion" title="Selber schreiben und pflegen">
                <p>
                    Bei einer Weisung verlangt die Redaktion eine Bestätigung.
                    Lesen Sie den Text und drücken Sie darunter «Gelesen». Die
                    Redaktion sieht, wer noch fehlt.
                </p>
                <p>
                    Alle Mitarbeitenden schreiben Mitteilungen, Termine und
                    Handbuchseiten und ändern die eigenen. Fremde Inhalte,
                    Umfragen, Dokumente und Verzeichnis pflegt die Redaktion;
                    nur sie heftet Mitteilungen zuoberst an. Der Knopf zum
                    Erfassen steht oben rechts. Mit «Zielgruppen» bestimmen Sie,
                    wer den Inhalt sieht. Mitteilungen lassen sich als Entwurf
                    speichern oder auf später planen. Jede Änderung am Handbuch
                    ergibt eine neue Fassung.
                </p>
                <p>
                    Gelöschtes liegt zuerst im «Papierkorb», in der Regel 30
                    Tage. Dort holt die Redaktion es mit «Wiederherstellen»
                    zurück. Danach ist es endgültig weg. Haben Sie etwas aus
                    Versehen gelöscht, melden Sie sich bei der Redaktion.
                </p>
            </InfoSection>
            <InfoSection
                id="administration"
                title="Konten, Module und Bereiche (Administration)"
            >
                <p>
                    Unter «Konten» legt die Administration Konten an und weist
                    Rolle und Gruppen zu. Das Passwort erscheint einmal. Unter
                    «EduKSX-Module» kommen andere Module ins Menü, unter
                    «Einstellungen» lassen sich Bereiche ausschalten. Vor
                    heiklen Änderungen fragt das Intranet nach einem frischen
                    Code aus der Authenticator-App.
                </p>
                <p>
                    Alte Mitteilungen warten unter «Archiv»: Paket
                    herunterladen, dem zuständigen Archiv anbieten und den
                    Entscheid festhalten. Erst danach löscht das Intranet sie.
                </p>
                <p>
                    Im «Papierkorb» löscht die Administration einen Eintrag auf
                    Wunsch sofort endgültig, zum Beispiel wenn eine Person es
                    verlangt. Frist und Zugang der Redaktion stehen unter
                    «Einstellungen».
                </p>
            </InfoSection>
        </InfoLayout>
    );
}

function Picture({ name, alt }: { name: string; alt: string }) {
    return (
        <img
            src={`/hilfe-bilder/${name}.png`}
            alt={alt}
            width={1280}
            height={800}
            loading="lazy"
            className="h-auto w-full rounded-lg border border-border"
        />
    );
}
