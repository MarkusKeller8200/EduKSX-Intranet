import type { FooterLink } from '@eduksx/ui';

export type Rule =
    | 'participation.write'
    | 'content.create'
    | 'content.write'
    | 'resources.write'
    | 'catalogs.write'
    | 'apps.write'
    | 'administration.access'
    | 'users.manage'
    | 'settings.write'
    | 'archive.decide'
    | 'trash.restore'
    | 'trash.purge'
    | 'persons.read_sensitive';

export type Feature =
    | 'events'
    | 'pins'
    | 'polls'
    | 'documents'
    | 'handbook'
    | 'contacts'
    | 'reservations'
    | 'apps';

export type Notice = {
    id: string;
    title: string;
    text: string;
    at: string;
    href: string;
    unread: boolean;
};

export type Auth = {
    user: { name: string; role: string };
    can: Record<Rule, boolean>;
    features: Record<Feature, boolean>;
    notifications: Notice[];
    modules: {
        key: string;
        name: string;
        menu: { title: string; url: string }[];
    }[];
};

export type SharedProps = {
    name: string;
    auth: Auth | null;
    flash: { status: string | null };
    footer: {
        version: string;
        stage: string;
        build: string | null;
        versionHref: string;
        helpHref: string;
        privacyHref: string;
        legalHref: string;
        sourceUrl: string;
        issuesUrl: string | null;
        links: FooterLink[];
    };
    appearance: { theme: string; themes: string[] };
    organization: string;
    errors: Record<string, string>;
    [key: string]: unknown;
};
