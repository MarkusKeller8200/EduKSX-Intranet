import { useForm } from '@inertiajs/react';
import { Button, Field, Input } from '@eduksx/ui';
import AuthLayout from '@/layouts/auth-layout';

export default function Password({
    temporary,
    minimum,
}: {
    temporary: boolean;
    minimum: number;
}) {
    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });
    const input = (name: keyof typeof form.data, autoComplete: string) => (
        <Input
            type="password"
            autoComplete={autoComplete}
            value={form.data[name]}
            onChange={(e) => form.setData(name, e.target.value)}
        />
    );

    return (
        <AuthLayout
            title={temporary ? 'Eigenes Passwort setzen' : 'Passwort ändern'}
        >
            {temporary ? (
                <p className="text-sm">
                    Das Einmal-Passwort gilt nur für den Einstieg. Danach
                    brauchen Sie es nicht mehr.
                </p>
            ) : null}
            <form
                noValidate
                className="flex flex-col gap-4"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/passwort', { onError: () => form.reset() });
                }}
            >
                <Field
                    label={
                        temporary ? 'Einmal-Passwort' : 'Bisheriges Passwort'
                    }
                    required
                    error={form.errors.current_password}
                >
                    {input('current_password', 'current-password')}
                </Field>
                <Field
                    label="Neues Passwort"
                    hint={`Mindestens ${minimum} Zeichen. Ein Satz ist gut zu merken.`}
                    required
                    error={form.errors.password}
                >
                    {input('password', 'new-password')}
                </Field>
                <Field label="Neues Passwort wiederholen" required>
                    {input('password_confirmation', 'new-password')}
                </Field>
                <Button type="submit" loading={form.processing}>
                    Speichern
                </Button>
            </form>
        </AuthLayout>
    );
}
