import { Badge, ValueBadge } from '@eduksx/ui';
import type { Category, Choice } from '@/types/intranet';

export function CategoryBadge({ category }: { category: Category | null }) {
    return category ? (
        <ValueBadge color={category.color}>{category.name}</ValueBadge>
    ) : null;
}

/** Zielgruppen eines Inhalts; ohne übergebene Gruppen erscheint nichts. */
export function AudienceBadges({
    audience,
    groups,
}: {
    audience: string[];
    groups: Choice[];
}) {
    return groups.length === 0
        ? null
        : audience.map((code) => (
              <Badge key={code} variant="outline">
                  {groups.find((g) => g.value === code)?.label ?? code}
              </Badge>
          ));
}
