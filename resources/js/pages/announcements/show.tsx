import { router } from '@inertiajs/react';
import { Alert, Button, DeleteButton, Markdown } from '@eduksx/ui';
import { useState } from 'react';
import Confirmation from '@/components/confirmation';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import { AudienceBadges, CategoryBadge } from '@/components/labels';
import AppLayout from '@/layouts/app-layout';
import { announcementForm } from '@/lib/announcement-form';
import { dateTime, day } from '@/lib/format';
import { useCan } from '@/lib/use-can';
import type {
    AnnouncementDetail,
    CategoryChoice,
    Choice,
} from '@/types/intranet';

export default function AnnouncementPage({
    announcement: a,
    categories,
    groups,
}: {
    announcement: AnnouncementDetail;
    categories: CategoryChoice[];
    groups: Choice[];
}) {
    const can = useCan();
    const [form, setForm] = useState<FormSpec | null>(null);

    return (
        <AppLayout
            title={a.title}
            description={[
                a.published_at ? dateTime(a.published_at) : 'Entwurf',
                a.author,
                a.expires_on ? `sichtbar bis ${day(a.expires_on)}` : null,
            ]
                .filter(Boolean)
                .join(' · ')}
            actions={
                a.editable ? (
                    <>
                        <Button
                            variant="outline"
                            onClick={() =>
                                setForm(
                                    announcementForm(
                                        categories,
                                        groups,
                                        can('content.write'),
                                        a,
                                    ),
                                )
                            }
                        >
                            Bearbeiten
                        </Button>
                        <DeleteButton
                            itemKind="Mitteilung"
                            itemName={a.title}
                            consequence="Der Eintrag kommt in den Papierkorb und lässt sich dort eine Zeit lang zurückholen."
                            onDelete={() =>
                                router.delete(`/mitteilungen/${a.id}`)
                            }
                        />
                    </>
                ) : undefined
            }
        >
            {a.state === 'published' ? null : (
                <Alert variant="info">
                    {a.state === 'draft'
                        ? 'Entwurf: Nur die Verfasser:in und die Redaktion sehen diese Mitteilung.'
                        : a.state === 'planned'
                          ? 'Geplant: Bis zum Erscheinen sehen nur die Verfasser:in und die Redaktion diese Mitteilung.'
                          : 'Abgelaufen: Nur die Verfasser:in und die Redaktion sehen diese Mitteilung noch.'}
                </Alert>
            )}
            <div className="flex flex-wrap gap-2 empty:hidden">
                <CategoryBadge category={a.category} />
                <AudienceBadges audience={a.audience} groups={groups} />
            </div>
            <article className="max-w-3xl">
                <Markdown source={a.body} />
            </article>
            {a.confirmation ? (
                <Confirmation id={a.id} state={a.confirmation} />
            ) : null}
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}
