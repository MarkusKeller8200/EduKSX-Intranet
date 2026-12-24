<?php

namespace App\Support;

use App\Content\Handbook;
use App\Models\Announcement;
use App\Models\App;
use App\Models\AudienceGroup;
use App\Models\Bookable;
use App\Models\CalendarEvent;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Document;
use App\Models\HandbookPage;
use App\Models\Location;
use App\Models\Pin;
use App\Models\PinComment;
use App\Models\Poll;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Beispielinhalte zum Ausprobieren und für Bildschirmfotos. Alle Personen, Adressen und Nummern sind erfunden. */
final class DemoData
{
    public function install(): int
    {
        if (Announcement::query()->exists()) {
            return 0;
        }

        return DB::transaction(function (): int {
            $user = User::query()->where('organization_id', Organization::id())->orderBy('created_at')->first();
            $today = Carbon::parse(Today::date());
            $day = fn (int $offset): string => $today->copy()->addDays($offset)->toDateString();
            // nächster Schultag ab heute
            $school = $today->copy()->addDay();
            while ($school->isWeekend()) {
                $school->addDay();
            }
            $category = fn (string $area, string $name): ?string => Category::query()->where('area', $area)->where('name', $name)->value('id');
            $by = ['created_by_id' => $user?->id];
            $teachers = AudienceGroup::query()->where('code', 'lehrpersonen')->exists() ? ['lehrpersonen'] : [];
            $north = Location::query()->create(['name' => 'Schulhaus Nord', 'address' => 'Musterweg 1', 'position' => 2]);
            $south = Location::query()->create(['name' => 'Schulhaus Süd', 'address' => 'Musterweg 20', 'position' => 3]);
            $count = 0;

            foreach ([
                ['Neues Intranet: So finden Sie sich zurecht', "Ab heute läuft unser Intranet.\n\n- **Start** zeigt, was heute gilt.\n- Das **Handbuch** ersetzt den Ordner im Lehrerzimmer.\n- Räume reservieren Sie unter **Reservationen**.\n\nFragen nimmt die Schulverwaltung gern entgegen.", 'Allgemein', [], true, 0, null],
                ['Drucker im Schulhaus Süd ausser Betrieb', 'Der Drucker im ersten Stock wird morgen ersetzt. Bitte so lange den Drucker im Erdgeschoss verwenden.', 'Informatik', [], false, -1, $day(5)],
                ['Zeugnisse: Eingabe bis Ende Monat', "Bitte die Noten bis zum Monatsende erfassen. Die Klassenlehrpersonen kontrollieren danach die Zeugnisse.\n\n1. Noten erfassen\n2. Absenzen prüfen\n3. Zeugnis freigeben", 'Unterricht', $teachers, false, -2, null],
                ['Heizung am Samstag abgestellt', 'Wegen Arbeiten bleibt die Heizung am Samstag im ganzen Schulhaus Nord aus.', 'Betrieb', [], false, -4, $day(4)],
            ] as [$title, $body, $cat, $audience, $pinned, $offset, $expires]) {
                Announcement::query()->create(['title' => $title, 'body' => $body, 'category_id' => $category('announcement', $cat), 'audience' => $audience, 'is_pinned' => $pinned, 'published_at' => now()->addDays($offset)->subHour(), 'expires_on' => $expires, ...$by]);
                $count++;
            }

            foreach ([
                ['Teamsitzung Schulhaus Nord', 'Sitzung', 1, 1, '15:45', '17:15', 'Lehrerzimmer Nord'], ['Weiterbildung «Lernen begleiten»', 'Weiterbildung', 6, 7, null, null, 'Aula'], ['Besuchsmorgen', 'Anlass', 12, 12, '08:00', '11:50', 'Alle Schulhäuser'],
                ['Konvent', 'Sitzung', 19, 19, '13:30', '16:00', 'Aula'], ['Projektwoche', 'Anlass', 26, 30, null, null, null],
            ] as [$title, $cat, $from, $until, $start, $end, $place]) {
                CalendarEvent::query()->create(['title' => $title, 'category_id' => $category('event', $cat), 'audience' => [], 'starts_on' => $day($from), 'ends_on' => $day($until), 'start_time' => $start, 'end_time' => $end, 'place' => $place]);
                $count++;
            }

            $pin = Pin::query()->create(['title' => 'Mitfahrgelegenheit gesucht', 'body' => 'Ich suche dienstags und donnerstags eine Mitfahrgelegenheit ab dem Bahnhof. Kaffee offeriert!', 'category_id' => $category('pin', 'Mitfahren'), 'location_id' => $north->id, 'expires_on' => $day(30), ...$by]);
            PinComment::query()->create(['pin_id' => $pin->id, 'body' => 'Donnerstags passt es bei mir, Abfahrt um 07:10 Uhr.', ...$by]);
            Pin::query()->create(['title' => '20 Bilderrahmen abzugeben', 'body' => 'Format A4, schwarz. Sie stehen im Werkraum bereit.', 'category_id' => $category('pin', 'Biete'), 'location_id' => $south->id, 'expires_on' => $day(14), ...$by]);

            foreach ([['Welches Thema wünschen Sie für die nächste Weiterbildung?', true, true, ['Digitale Werkzeuge', 'Umgang mit Vielfalt', 'Gesundheit im Beruf', 'Zusammenarbeit im Team']], ['Teamausflug: Welcher Tag passt?', false, false, ['Freitag', 'Samstag']]] as [$title, $anonymous, $multiple, $options]) {
                $poll = Poll::query()->create(['title' => $title, 'audience' => [], 'is_multiple' => $multiple, 'is_anonymous' => $anonymous, 'closes_on' => $day(10)]);
                foreach ($options as $position => $label) {
                    $poll->options()->create(['label' => $label, 'position' => $position, 'vote_count' => 0]);
                }
            }

            foreach ([['Zürcher Volksschulgesetz und Verordnungen', 'Reglemente', 'https://www.zh.ch/de/politik-staat/gesetze-beschluesse.html', false], ['Schulferien im Kanton Zürich', 'Merkblätter', 'https://www.zh.ch/de/bildung/schulen/volksschule.html', false], ['Lehrplan 21: Grundlagen', 'Merkblätter', 'https://zh.lehrplan.ch/', false]] as [$title, $cat, $url, $template]) {
                Document::query()->create(['title' => $title, 'category_id' => $category('document', $cat), 'audience' => [], 'kind' => 'link', 'url' => $url, 'is_template' => $template]);
                $count++;
            }

            $chapter = Handbook::save(null, ['parent_id' => null, 'title' => 'Schulbetrieb', 'body' => "Regeln für den Alltag im Schulhaus.\n\nDie Unterseiten beschreiben einzelne Themen.", 'position' => 3, 'responsible' => 'Schulleitung', 'review_on' => $day(200)], 'Beispiel');
            foreach (['Pausenaufsicht' => "Die Aufsicht beginnt **fünf Minuten vor** der Pause.\n\n| Ort | Zuständig |\n| --- | --- |\n| Pausenplatz Nord | Lehrpersonen Nord |\n| Pausenplatz Süd | Lehrpersonen Süd |\n\n## Bei Regen\n\nDie Schüler:innen bleiben im Schulhaus.", 'Schlüssel und Badges' => "Schlüssel gibt der Hausdienst aus.\n\n- Verlust **sofort** melden\n- Schlüssel nie weitergeben"] as $title => $body) {
                Handbook::save(null, ['parent_id' => $chapter->id, 'title' => $title, 'body' => $body, 'position' => $count++, 'responsible' => 'Hausdienst', 'review_on' => $day(-3)], 'Beispiel');
            }

            foreach ([['Anna Beispiel', 'Schulleiterin', 'schulleitung', 'anna.beispiel@schule.example', '044 000 00 01', $north], ['Beat Muster', 'Klassenlehrperson', 'lehrpersonen', 'beat.muster@schule.example', '044 000 00 02', $north], ['Carla Probe', 'Fachlehrperson Musik', 'lehrpersonen', 'carla.probe@schule.example', '044 000 00 03', $south], ['Dario Test', 'Hausdienst', 'hausdienst', 'dario.test@schule.example', '044 000 00 04', $south]] as [$name, $function, $group, $email, $phone, $location]) {
                Contact::query()->create(['kind' => 'person', 'name' => $name, 'function_title' => $function, 'email' => $email, 'phone' => $phone, 'groups' => [$group], 'location_id' => $location->id, 'position' => 100]);
                $count++;
            }
            Contact::query()->create(['kind' => 'service', 'name' => 'Schulverwaltung', 'function_title' => 'Schalter 08:00 bis 11:30 Uhr', 'email' => 'verwaltung@schule.example', 'phone' => '044 000 00 00', 'groups' => [], 'location_id' => $north->id, 'position' => 50]);

            foreach ([['room', 'Aula', 'Bühne, Beamer, Tonanlage', 200, $north, true], ['room', 'Sitzungszimmer', 'Bildschirm und Whiteboard', 12, $north, false], ['room', 'Musikzimmer', null, 25, $south, false], ['device', 'Laptopwagen A', '24 Geräte', null, $north, false], ['device', 'Kamera-Set', 'Kamera, Stativ, Mikrofon', null, $south, true]] as [$kind, $name, $description, $capacity, $location, $approval]) {
                Bookable::query()->create(['kind' => $kind, 'name' => $name, 'description' => $description, 'capacity' => $capacity, 'location_id' => $location->id, 'needs_approval' => $approval, 'is_active' => true]);
                $count++;
            }
            if ($user !== null) {
                foreach ([['Sitzungszimmer', '10:00', '11:30', 'Fachgruppe Deutsch', 'approved'], ['Laptopwagen A', '08:15', '09:50', 'Medien und Informatik', 'approved'], ['Aula', '18:00', '21:00', 'Elternabend', 'requested']] as [$name, $from, $until, $purpose, $status]) {
                    Reservation::query()->create(['resource_id' => Bookable::query()->where('name', $name)->firstOrFail()->id, 'user_id' => $user->id, 'starts_at' => $school->copy()->setTimeFromTimeString($from), 'ends_at' => $school->copy()->setTimeFromTimeString($until), 'purpose' => $purpose, 'status' => $status]);
                }
            }

            foreach ([['Wikipedia', 'Freie Enzyklopädie', 'https://de.wikipedia.org/', 'Unterricht', 'tab'], ['Swisstopo Karten', 'Landeskarten der Schweiz', 'https://map.geo.admin.ch/', 'Unterricht', 'both'], ['Fahrplan', 'SBB Fahrplan', 'https://www.sbb.ch/de', 'Verwaltung', 'tab']] as $i => [$name, $description, $url, $cat, $mode]) {
                App::query()->firstOrCreate(['name' => $name], ['description' => $description, 'url' => $url, 'category_id' => $category('app', $cat), 'audience' => [], 'open_mode' => $mode, 'is_active' => true, 'position' => $i + 2]);
                $count++;
            }

            return $count + HandbookPage::query()->where('parent_id', $chapter->id)->count();
        });
    }
}
