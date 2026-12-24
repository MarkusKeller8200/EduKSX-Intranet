<?php

namespace App\Content;

use App\Models\HandbookPage;
use App\Models\HandbookVersion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Handbuch: Kapitelbaum und Fassungen. */
final class Handbook
{
    /**
     * Seiten in Lesereihenfolge mit Tiefe.
     *
     * @return list<array{id: string, title: string, depth: int, number: string, parent_id: string|null, review_on: string|null}>
     */
    public static function tree(): array
    {
        $children = HandbookPage::query()->orderBy('position')->orderBy('title')->get(['id', 'organization_id', 'parent_id', 'title', 'position', 'review_on'])->groupBy(fn (HandbookPage $p): string => (string) $p->parent_id);

        return self::branch($children, '', 0, '');
    }

    /** @param  array{parent_id: string|null, title: string, body: string, position: int, responsible: string|null, review_on: string|null}  $data */
    public static function save(?HandbookPage $page, array $data, ?string $note): HandbookPage
    {
        if ($page !== null) {
            self::preventCycle($page, $data['parent_id']);
        }

        return DB::transaction(function () use ($page, $data, $note): HandbookPage {
            $changed = $page === null || $page->title !== $data['title'] || $page->body !== $data['body'];
            $number = $page === null ? 1 : $page->version_number + ($changed ? 1 : 0);
            if ($page === null) {
                $page = HandbookPage::query()->create([...$data, 'version_number' => $number]);
            } else {
                $page->update([...$data, 'version_number' => $number]);
            }
            if ($changed) {
                HandbookVersion::query()->create(['page_id' => $page->id, 'version_number' => $number, 'title' => $data['title'], 'body' => $data['body'], 'change_note' => $note]);
            }

            return $page;
        });
    }

    private static function preventCycle(HandbookPage $page, ?string $parent): void
    {
        $parents = HandbookPage::query()->pluck('parent_id', 'id');
        for ($id = $parent; $id !== null; $id = $parents[$id] ?? null) {
            if ($id === $page->id) {
                throw ValidationException::withMessages(['parent_id' => 'Eine Seite kann nicht unter sich selbst liegen.']);
            }
        }
    }

    /**
     * @param  Collection<string, \Illuminate\Database\Eloquent\Collection<int, HandbookPage>>  $children
     * @return list<array{id: string, title: string, depth: int, number: string, parent_id: string|null, review_on: string|null}>
     */
    private static function branch(Collection $children, string $parent, int $depth, string $prefix): array
    {
        $list = [];
        foreach (($children[$parent] ?? collect())->values() as $index => $page) {
            $number = $prefix.($index + 1);
            array_push($list, ['id' => $page->id, 'title' => $page->title, 'depth' => $depth, 'number' => $number, 'parent_id' => $page->parent_id, 'review_on' => $page->review_on], ...self::branch($children, $page->id, $depth + 1, "{$number}."));
        }

        return $list;
    }
}
