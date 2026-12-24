import { Badge, Button, NativeSelect } from '@eduksx/ui';
import { useState } from 'react';
import { Nothing } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import { AudienceBadges, CategoryBadge } from '@/components/labels';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { announcementForm } from '@/lib/announcement-form';
import { dateOf, dateTime, day } from '@/lib/format';
import { useCan } from '@/lib/use-can';
import type { Announcement, CategoryChoice, Choice } from '@/types/intranet';

const STATES = { draft: 'Entwurf', planned: 'geplant', expired: 'abgelaufen' };

export default function Announcements({
    announcements,
    categories,
    groups,
}: {
    announcements: Announcement[];
    categories: CategoryChoice[];
    groups: Choice[];
}) {
    const can = useCan();
    const [form, setForm] = useState<FormSpec | null>(null);
    const [category, setCategory] = useState('');
    const list = announcements.filter(
        (a) => category === '' || a.category?.name === category,
    );

    return (
        <AppLayout
            title="Mitteilungen"
            description="Neues aus Schulleitung, Verwaltung und Betrieb."
            actions={
                can('content.create') ? (
                    <Button
                        onClick={() =>
                            setForm(
                                announcementForm(
                                    categories,
                                    groups,
                                    can('content.write'),
                                ),
                            )
                        }
                    >
                        Mitteilung schreiben
                    </Button>
                ) : undefined
            }
        >
            <div className="max-w-xs">
                <NativeSelect
                    aria-label="Kategorie"
                    value={category}
                    onChange={(e) => setCategory(e.target.value)}
                >
                    <option value="">Alle Kategorien</option>
                    {categories.map((c) => (
                        <option key={c.value} value={c.label}>
                            {c.label}
                        </option>
                    ))}
                </NativeSelect>
            </div>
            {list.length === 0 ? (
                <Nothing title="Keine Mitteilungen">
                    Zurzeit gibt es hier nichts Neues.
                </Nothing>
            ) : (
                <ul className="flex max-w-4xl flex-col divide-y divide-border">
                    {list.map((a) => (
                        <li key={a.id} className="flex flex-col gap-1.5 py-4">
                            <div className="flex flex-wrap items-center gap-2">
                                <h2 className="font-semibold">
                                    <TextLink href={`/mitteilungen/${a.id}`}>
                                        {a.title}
                                    </TextLink>
                                </h2>
                                {a.is_pinned ? (
                                    <Badge variant="info">Wichtig</Badge>
                                ) : null}
                                {a.needs_confirmation ? (
                                    <Badge
                                        variant={
                                            a.to_confirm
                                                ? 'warning'
                                                : 'secondary'
                                        }
                                    >
                                        {a.to_confirm
                                            ? 'Weisung, bitte bestätigen'
                                            : 'Weisung'}
                                    </Badge>
                                ) : null}
                                {a.state === 'published' ? null : (
                                    <Badge variant="warning">
                                        {STATES[a.state]}
                                    </Badge>
                                )}
                                <CategoryBadge category={a.category} />
                                <AudienceBadges
                                    audience={a.audience}
                                    groups={groups}
                                />
                            </div>
                            <p className="text-sm">{a.excerpt}</p>
                            <p className="text-sm text-muted-foreground">
                                {a.published_at
                                    ? a.state === 'planned'
                                        ? `erscheint am ${dateTime(a.published_at)}`
                                        : day(dateOf(a.published_at))
                                    : 'noch nicht veröffentlicht'}
                                {a.expires_on
                                    ? `, sichtbar bis ${day(a.expires_on)}`
                                    : ''}
                            </p>
                        </li>
                    ))}
                </ul>
            )}
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}
