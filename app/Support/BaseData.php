<?php

namespace App\Support;

use App\Content\Handbook;
use App\Models\App;
use App\Models\AudienceGroup;
use App\Models\Category;
use App\Models\Contact;
use App\Models\HandbookPage;
use App\Models\Location;
use Illuminate\Support\Facades\DB;

/** Grundbestand einer neuen Organisation. Jeder Teil entsteht nur, solange er leer ist: Gelöschtes kommt nicht zurück. */
final class BaseData
{
    private const GROUPS = ['lehrpersonen' => 'Lehrpersonen', 'schulleitung' => 'Schulleitung', 'schulverwaltung' => 'Schulverwaltung', 'betreuung' => 'Betreuung', 'fachpersonen' => 'Fachpersonen', 'hausdienst' => 'Hausdienst', 'behoerde' => 'Behörde'];

    private const CATEGORIES = [
        'announcement' => ['Allgemein' => 'slate', 'Personelles' => 'violet', 'Unterricht' => 'sky', 'Informatik' => 'teal', 'Betrieb' => 'amber'],
        'event' => ['Sitzung' => 'sky', 'Weiterbildung' => 'violet', 'Anlass' => 'emerald', 'Ferien und Feiertage' => 'orange', 'Termin' => 'slate'],
        'document' => ['Formulare' => 'sky', 'Reglemente' => 'violet', 'Merkblätter' => 'emerald', 'Protokolle' => 'slate'],
        'pin' => ['Suche' => 'sky', 'Biete' => 'emerald', 'Mitfahren' => 'amber', 'Verschiedenes' => 'slate'],
        'app' => ['Unterricht' => 'sky', 'Verwaltung' => 'violet', 'Kommunikation' => 'emerald', 'Informatik' => 'teal'],
    ];

    /** Nationale Notrufnummern (öffentlich) */
    private const EMERGENCY = ['Sanität' => '144', 'Feuerwehr' => '118', 'Polizei' => '117', 'Vergiftungen (Tox Info Suisse)' => '145', 'Rega' => '1414', 'Die Dargebotene Hand' => '143', 'Pro Juventute (Kinder und Jugendliche)' => '147'];

    /** @return array<string, int> neu angelegte Einträge je Bereich */
    public function install(): array
    {
        return DB::transaction(fn (): array => [
            'Gruppen' => AudienceGroup::query()->exists() ? 0 : $this->groups(),
            'Kategorien' => Category::withTrashed()->exists() ? 0 : $this->categories(),
            'Standorte' => Location::withTrashed()->exists() ? 0 : count([Location::query()->create(['name' => 'Schulhaus', 'position' => 1])]),
            'Notfallnummern' => Contact::withTrashed()->exists() ? 0 : $this->emergency(),
            'Handbuchseiten' => HandbookPage::withTrashed()->exists() ? 0 : $this->handbook(),
            'Fachanwendungen' => App::withTrashed()->exists() ? 0 : count([App::query()->create(['name' => 'Lehrplan 21', 'description' => 'Zürcher Lehrplan 21', 'url' => 'https://zh.lehrplan.ch/', 'category_id' => Category::query()->where('area', 'app')->where('name', 'Unterricht')->value('id'), 'audience' => [], 'open_mode' => 'tab', 'is_active' => true, 'position' => 1])]),
        ]);
    }

    private function groups(): int
    {
        $position = 0;
        foreach (self::GROUPS as $code => $name) {
            AudienceGroup::query()->create(['code' => $code, 'name' => $name, 'position' => ++$position, 'is_active' => true]);
        }

        return $position;
    }

    private function categories(): int
    {
        $count = 0;
        foreach (self::CATEGORIES as $area => $names) {
            $position = 0;
            foreach ($names as $name => $color) {
                Category::query()->create(['area' => $area, 'name' => $name, 'color' => $color, 'position' => ++$position]);
                $count++;
            }
        }

        return $count;
    }

    private function emergency(): int
    {
        $position = 0;
        foreach (self::EMERGENCY as $name => $phone) {
            Contact::query()->create(['kind' => 'emergency', 'name' => $name, 'phone' => $phone, 'groups' => [], 'position' => ++$position]);
        }

        return $position;
    }

    private function handbook(): int
    {
        $pages = [
            ['Arbeiten mit dem Intranet', "Hier steht, wie das Intranet unserer Schule funktioniert.\n\n## Was Sie finden\n\n- **Start:** Neues, Termine und Ihre Reservationen\n- **Handbuch:** Regeln und Abläufe der Schule\n- **Verzeichnis:** Personen, Stellen und Notfallnummern\n\n## Was nicht hierher gehört\n\n- Angaben über Schüler:innen\n- Zugangsdaten und Passwörter\n- Angaben zur Gesundheit von Personen"],
            ['Notfall', "**Zuerst Hilfe holen, dann melden.**\n\n1. Ruhe bewahren und sich selbst schützen\n2. Notruf wählen (Nummern im Verzeichnis)\n3. Erste Hilfe leisten\n4. Schulleitung informieren\n\nDiese Seite ist ein Beispiel. Bitte durch das Notfallkonzept Ihrer Schule ersetzen."],
        ];
        foreach ($pages as $index => [$title, $body]) {
            Handbook::save(null, ['parent_id' => null, 'title' => $title, 'body' => $body, 'position' => $index + 1, 'responsible' => 'Schulleitung', 'review_on' => null], 'Grundbestand');
        }

        return count($pages);
    }
}
