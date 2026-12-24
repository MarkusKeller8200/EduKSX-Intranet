import TextLink from '@/components/text-link';
import InfoLayout, { InfoSection } from '@/layouts/info-layout';
import type { PublicProps } from '@/types/public';

export default function Privacy({ operator, retention }: PublicProps) {
    const contact = operator.privacy_contact || operator.email;

    return (
        <InfoLayout
            title="Datenschutz"
            lead="Was EduKSX-Intranet über Personen speichert, wozu und wie lange."
        >
            <InfoSection title="Verantwortlich">
                <p>
                    {operator.name ||
                        'Die Organisation, die diese Installation betreibt'}
                    {contact ? `, Kontakt: ${contact}` : ''}. Es gilt das Gesetz
                    über die Information und den Datenschutz des Kantons Zürich
                    (IDG).
                </p>
                {operator.privacy_url ? (
                    <p>
                        <TextLink href={operator.privacy_url} external>
                            Datenschutzerklärung der Organisation
                        </TextLink>
                    </p>
                ) : null}
            </InfoSection>
            <InfoSection title="Welche Angaben">
                <ul className="list-disc space-y-2 pl-6">
                    <li>
                        <strong>Konten:</strong> Name, E-Mail, Rolle, Gruppen,
                        Tag der letzten Anmeldung und wann Sie die Glocke
                        zuletzt geöffnet haben.
                    </li>
                    <li>
                        <strong>Verzeichnis:</strong> Name, Funktion, Standort
                        und dienstliche Erreichbarkeit. Private Nummern nur mit
                        Einverständnis.
                    </li>
                    <li>
                        <strong>Beiträge:</strong> was Sie an die Pinnwand
                        schreiben und wer eine Mitteilung oder Seite verfasst
                        hat.
                    </li>
                    <li>
                        <strong>Reservationen:</strong> Raum oder Gerät, Zeit
                        und Zweck.
                    </li>
                    <li>
                        <strong>Umfragen:</strong> dass Sie teilgenommen haben.
                        Bei anonymen Umfragen wird Ihre Antwort nie mit Ihnen
                        verbunden, und ein Ergebnis erscheint erst ab drei
                        Teilnahmen.
                    </li>
                    <li>
                        <strong>Weisungen:</strong> wann Sie auf «Gelesen»
                        gedrückt haben. Das Öffnen einer Mitteilung speichert
                        das Intranet nie. Die Bestätigung sehen Redaktion und
                        Administration; sie verschwindet, sobald die Mitteilung
                        ihre Frist erreicht. Ins Archiv kommt nur die Zahl.
                    </li>
                    <li>
                        <strong>Löschregister:</strong> nach einer Löschung nur
                        Art, Kennung, Zeitpunkt und Grund, damit eine
                        zurückgespielte Sicherung nichts wiederbringt.
                    </li>
                    <li>
                        <strong>Protokolle:</strong> Anmeldungen, Exporte und
                        Änderungen an Konten und Einstellungen.
                    </li>
                </ul>
                <p>
                    Angaben über Schüler:innen, Zugangsdaten und Angaben zur
                    Gesundheit gehören nicht ins Intranet.
                </p>
            </InfoSection>
            <InfoSection title="Wer sieht was">
                <p>
                    Mitarbeitende sehen Inhalte für alle und für ihre Gruppen.
                    Eigene Entwürfe sehen nur Sie und die Redaktion. Den Zweck
                    einer Reservation sehen nur die Person selbst und die
                    Redaktion. Bei Umfragen mit Namen sieht die Redaktion, wer
                    wie geantwortet hat; das steht vor dem Abstimmen.
                </p>
            </InfoSection>
            <InfoSection title="Weitergabe">
                <p>
                    Wenn Sie den Kalender abonnieren, ruft der Anbieter Ihres
                    Kalenders die Termine für alle ab, mit Titel, Zeit und Ort.
                    Das Intranet speichert dazu nur, dass es eine Adresse gibt.
                </p>
                <p>
                    Andere EduKSX-Module erhalten höchstens Termine, die für
                    alle bestimmt sind. Eine Fachanwendung lädt erst, wenn Sie
                    sie öffnen; dann gelten die Regeln des Anbieters. Es gibt
                    keine Auswertung durch Dritte, keine Werbung und keine
                    KI-Dienste.
                </p>
            </InfoSection>
            <InfoSection title="Aufbewahrung">
                <p>
                    Danach löscht das Intranet automatisch, Mitteilungen erst,
                    wenn die Schule sie dem Archiv angeboten und entschieden
                    hat:
                </p>
                <ul className="list-disc space-y-2 pl-6">
                    <li>
                        Mitteilungen: {retention.announcements} Tage nach dem
                        Erscheinen
                    </li>
                    <li>Termine: {retention.events} Tage danach</li>
                    <li>
                        Beiträge der Pinnwand: {retention.pins} Tage nach Ablauf
                    </li>
                    <li>Umfragen: {retention.polls} Tage nach Schluss</li>
                    <li>Reservationen: {retention.reservations} Tage danach</li>
                </ul>
                <p>
                    Dokumente, Handbuch und Verzeichnis bleiben, bis jemand sie
                    löscht.
                </p>
                <p>
                    Von Hand Gelöschtes liegt noch {retention.trash} Tage im
                    Papierkorb. Dort sehen es nur Redaktion und Administration.
                    Auf Wunsch löscht die Administration es sofort. Kommentare
                    und gelöschte Konten kommen nicht in den Papierkorb.
                </p>
            </InfoSection>
            <InfoSection title="Cookies">
                <p>
                    Das Intranet setzt nur Cookies, die für die Anmeldung und
                    die gewählte Darstellung nötig sind.
                </p>
            </InfoSection>
            <InfoSection title="Ihre Rechte">
                <p>
                    Unter «Meine Daten», im Menü bei Ihrem Namen, sehen und
                    speichern Sie die Angaben zu Ihrem Konto selbst.
                </p>
                <p>
                    Sie können Auskunft über Ihre Angaben, deren Berichtigung
                    und, wo zulässig, deren Löschung verlangen
                    {contact ? `: ${contact}` : ' (Kontakt im Impressum)'}.
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
