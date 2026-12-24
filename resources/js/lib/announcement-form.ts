import type { FormSpec } from '@/components/form-dialog';
import { dateOf, time } from '@/lib/format';
import { audienceField, categoryField, withVersion } from '@/lib/form-fields';
import type { AnnouncementDetail, Choice } from '@/types/intranet';

/** Formular zum Erfassen und Ändern einer Mitteilung. */
export function announcementForm(
    categories: Choice[],
    groups: Choice[],
    isEditor: boolean,
    current?: AnnouncementDetail,
): FormSpec {
    return {
        title: current ? 'Mitteilung bearbeiten' : 'Mitteilung schreiben',
        url: current ? `/mitteilungen/${current.id}` : '/mitteilungen',
        method: current ? 'put' : 'post',
        submit: 'Speichern',
        size: 'lg',
        fields: [
            { name: 'title', label: 'Titel', required: true },
            { name: 'body', label: 'Text', type: 'markdown', required: true },
            categoryField(categories),
            audienceField(groups),
            {
                name: 'publish',
                label: 'Veröffentlichen',
                type: 'select',
                required: true,
                options: [
                    { value: 'now', label: 'Sofort' },
                    { value: 'later', label: 'Zu einem späteren Zeitpunkt' },
                    { value: 'draft', label: 'Noch nicht, als Entwurf' },
                ],
            },
            {
                name: 'publish_date',
                label: 'Tag',
                type: 'date',
                required: true,
                when: (v) => v.publish === 'later',
            },
            {
                name: 'publish_time',
                label: 'Uhrzeit',
                type: 'time',
                when: (v) => v.publish === 'later',
            },
            {
                name: 'expires_on',
                label: 'Sichtbar bis',
                type: 'date',
                hint: 'Leer = unbefristet.',
            },
            ...(isEditor
                ? [
                      {
                          name: 'is_pinned',
                          label: 'Als wichtig zuoberst anheften',
                          type: 'checkbox' as const,
                      },
                      {
                          name: 'needs_confirmation',
                          label: 'Weisung: Bestätigung verlangen',
                          type: 'checkbox' as const,
                      },
                      ...(current?.confirmation?.people?.confirmed.length
                          ? [
                                {
                                    name: 'reset_confirmations',
                                    label: 'Alle sollen neu bestätigen, weil sich der Inhalt geändert hat',
                                    type: 'checkbox' as const,
                                },
                            ]
                          : []),
                  ]
                : []),
        ],
        initial: current
            ? {
                  title: current.title,
                  body: current.body,
                  category_id: current.category_id ?? '',
                  audience: current.audience,
                  publish:
                      current.state === 'draft'
                          ? 'draft'
                          : current.state === 'planned'
                            ? 'later'
                            : 'now',
                  publish_date:
                      current.state === 'planned' && current.published_at
                          ? dateOf(current.published_at)
                          : '',
                  publish_time:
                      current.state === 'planned' && current.published_at
                          ? time(current.published_at)
                          : '07:00',
                  expires_on: current.expires_on ?? '',
                  is_pinned: current.is_pinned,
                  needs_confirmation: current.needs_confirmation,
              }
            : { publish: 'now', publish_time: '07:00' },
        payload: current ? withVersion(current) : undefined,
    };
}
