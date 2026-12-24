import { Button, Field, Markdown, Textarea } from '@eduksx/ui';
import { useState } from 'react';
import type { FormField } from '@/components/form-dialog';

const HINT =
    'Auszeichnung mit Markdown: **fett**, «- » für Listen, «## » für Zwischentitel, [Text](https://…) für Links.';

/** Langer Text in Markdown mit Vorschau. Rohes HTML zeigt der Baustein Markdown nie als HTML an. */
export default function MarkdownField({
    field,
    value,
    error,
    onChange,
}: {
    field: FormField;
    value: string;
    error?: string;
    onChange: (value: string) => void;
}) {
    const [preview, setPreview] = useState(false);

    return (
        <div className="flex flex-col gap-2">
            {preview ? (
                <section aria-label={`Vorschau: ${field.label}`}>
                    <p className="text-sm font-medium">{field.label}</p>
                    <div className="mt-1.5 min-h-40 rounded-md border border-border p-3">
                        <Markdown source={value || '*Noch kein Text*'} />
                    </div>
                </section>
            ) : (
                <Field
                    label={field.label}
                    hint={field.hint ?? HINT}
                    error={error}
                    required={field.required}
                >
                    <Textarea
                        value={value}
                        rows={field.rows ?? 10}
                        onChange={(e) => onChange(e.target.value)}
                    />
                </Field>
            )}
            <div>
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => setPreview(!preview)}
                >
                    {preview ? 'Weiter schreiben' : 'Vorschau'}
                </Button>
            </div>
        </div>
    );
}
