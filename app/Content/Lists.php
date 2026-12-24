<?php

namespace App\Content;

use App\Models\AudienceGroup;
use App\Models\Category;
use App\Models\Location;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\In;

/** Auswahllisten der Formulare und die passenden Prüfregeln. */
final class Lists
{
    /** @return list<array{value: string, label: string}> */
    public static function groups(): array
    {
        return array_values(AudienceGroup::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get()->map(fn (AudienceGroup $g): array => ['value' => $g->code, 'label' => $g->name])->all());
    }

    /** @return array<string, string> Kürzel → Name, auch inaktive */
    public static function groupNames(): array
    {
        return AudienceGroup::query()->pluck('name', 'code')->all();
    }

    /** @return list<array{value: string, label: string, color: string}> */
    public static function categories(string $area): array
    {
        return array_values(Category::query()->where('area', $area)->orderBy('position')->orderBy('name')->get()->map(fn (Category $c): array => ['value' => $c->id, 'label' => $c->name, 'color' => $c->color])->all());
    }

    /** @return list<array{value: string, label: string}> */
    public static function locations(): array
    {
        return array_values(Location::query()->orderBy('position')->orderBy('name')->get()->map(fn (Location $l): array => ['value' => $l->id, 'label' => $l->name])->all());
    }

    /** @return array<string, list<string|ValidationRule|Exists|In>> */
    public static function audienceRules(string $field = 'audience'): array
    {
        return [$field => ['present', 'array', 'max:30'], "{$field}.*" => ['string', 'distinct', Rule::in(array_keys(self::groupNames()))]];
    }

    /** @return list<string|In> */
    public static function categoryRule(string $area): array
    {
        return ['nullable', 'uuid', Rule::in(array_column(self::categories($area), 'value'))];
    }

    /** @return list<string|In> */
    public static function locationRule(): array
    {
        return ['nullable', 'uuid', Rule::in(array_column(self::locations(), 'value'))];
    }
}
