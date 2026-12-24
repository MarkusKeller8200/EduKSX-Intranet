<?php

namespace App\Content;

use App\Models\Announcement;
use App\Models\App;
use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Document;
use App\Models\HandbookPage;
use App\Models\Pin;
use App\Models\User;
use App\Support\IntranetSettings;
use App\Support\Today;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Suche über alle Bereiche, mit denselben Zielgruppen wie die Seiten. Suchbegriffe werden nicht gespeichert. */
final class Search
{
    public const LIMIT = 8;

    /** @return list<array{key: string, label: string, items: list<array{title: string, text: string, href: string, external: bool}>}> */
    public static function run(string $query, User $user): array
    {
        $words = array_slice(array_values(array_filter(preg_split('/\s+/u', mb_strtolower(trim($query))) ?: [])), 0, 6);
        if ($words === [] || mb_strlen(implode('', $words)) < 2) {
            return [];
        }
        $result = [];
        foreach (self::areas($user) as $key => [$label, $builder, $columns, $item]) {
            if ($key !== 'announcements' && ! IntranetSettings::enabled($key)) {
                continue;
            }
            foreach ($words as $word) {
                $pattern = '%'.addcslashes($word, '%_\\').'%';
                $builder->where(function (Builder $q) use ($columns, $pattern): void {
                    foreach ($columns as $column) {
                        $q->orWhereRaw(self::lower($column)." like ? escape '\\'", [$pattern]);
                    }
                });
            }
            $items = $builder->limit(self::LIMIT)->get()->map($item)->all();
            if ($items !== []) {
                $result[] = ['key' => $key, 'label' => $label, 'items' => array_values($items)];
            }
        }

        return $result;
    }

    /**
     * @return array<string, array{0: string, 1: Builder<covariant Model>, 2: list<literal-string>, 3: \Closure(mixed): array{title: string, text: string, href: string, external: bool}}>
     */
    private static function areas(User $user): array
    {
        $item = fn (string $title, string $text, string $href, bool $external = false): array => ['title' => $title, 'text' => $text, 'href' => $href, 'external' => $external];

        return [
            'contacts' => ['Verzeichnis', Contact::query()->orderBy('name'), ['name', 'function_title', 'email', 'phone', 'mobile'], fn (Contact $c): array => $item($c->name, implode(', ', array_filter([$c->function_title, $c->phone ?? $c->mobile])), '/verzeichnis?q='.rawurlencode($c->name))],
            'handbook' => ['Handbuch', HandbookPage::query()->orderBy('title'), ['title', 'body', 'responsible'], fn (HandbookPage $p): array => $item($p->title, ContentView::excerpt($p->body, 120), "/handbuch/{$p->id}")],
            'announcements' => ['Mitteilungen', Announcement::query()->visibleTo($user)->published()->orderByDesc('published_at'), ['title', 'body'], fn (Announcement $a): array => $item($a->title, ContentView::excerpt($a->body, 120), "/mitteilungen/{$a->id}")],
            'documents' => ['Dokumente', Document::query()->visibleTo($user)->orderBy('title'), ['title', 'description', 'file_name'], fn (Document $d): array => $item($d->title, (string) ($d->file_name ?? $d->url), $d->kind === 'link' ? (string) $d->url : "/dokumente/{$d->id}/datei", true)],
            'events' => ['Termine', CalendarEvent::query()->visibleTo($user)->where('ends_on', '>=', Today::date())->orderBy('starts_on'), ['title', 'description', 'place'], fn (CalendarEvent $e): array => $item($e->title, implode(', ', array_filter([date('d.m.Y', (int) strtotime($e->starts_on)), $e->place])), "/termine?tag={$e->starts_on}")],
            'apps' => ['Fachanwendungen', App::query()->visibleTo($user)->where('is_active', true)->orderBy('name'), ['name', 'description'], fn (App $a): array => $item($a->name, (string) $a->description, $a->open_mode === 'tab' ? $a->url : "/anwendungen/{$a->id}", $a->open_mode === 'tab')],
            'pins' => ['Pinnwand', Pin::query()->where('expires_on', '>=', Today::date())->orderByDesc('created_at'), ['title', 'body'], fn (Pin $p): array => $item($p->title, ContentView::excerpt($p->body, 120), "/pinnwand#{$p->id}")],
        ];
    }

    /**
     * SQLite kennt lower() nur für ASCII; Umlaute gross zu klein von Hand.
     *
     * @param  literal-string  $column
     * @return literal-string
     */
    private static function lower(string $column): string
    {
        $sql = 'coalesce("'.$column.'", \'\')';
        if (DB::getDriverName() === 'sqlite') {
            foreach (['Ä' => 'ä', 'Ö' => 'ö', 'Ü' => 'ü', 'É' => 'é', 'È' => 'è', 'À' => 'à'] as $upper => $small) {
                $sql = "replace({$sql}, '{$upper}', '{$small}')";
            }
        }

        return "lower({$sql})";
    }
}
