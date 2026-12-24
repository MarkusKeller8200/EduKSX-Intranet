import { Head, router, usePage } from '@inertiajs/react';
import {
    BrandWordmark,
    Breadcrumbs,
    EduksxIcon,
    PageHeader,
    SidebarLayout,
    SideNav,
    SideNavHeader,
    SideNavUser,
    SideNavVersion,
    useViewWidth,
    viewWidthClass,
} from '@eduksx/ui';
import type { ReactNode } from 'react';
import Footer from '@/components/footer';
import HeaderTools from '@/components/header-tools';
import InertiaLinks from '@/components/inertia-links';
import Messages from '@/components/messages';
import { currentPage, navGroups } from '@/lib/nav';
import type { SharedProps } from '@/types/shared';

/** Rahmen der angemeldeten Seiten: Seitenleiste nach Rechten, Pfad, Meldungen, Seitenkopf. */
export default function AppLayout({
    title,
    heading,
    description,
    actions,
    children,
}: {
    /** Titel im Browser und im Pfad */
    title: string;
    /** Überschrift, falls sie mehr zeigt als der Titel */
    heading?: ReactNode;
    description?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
}) {
    const { url, props } = usePage<SharedProps>();
    const { auth, footer, organization } = props;
    const [view] = useViewWidth();
    const path = url.split('?')[0];
    const page = currentPage(path);
    const trail = page
        ? [
              ...(page.group === page.label ? [] : [{ label: page.group }]),
              {
                  label: page.label,
                  href: page.path === path ? undefined : page.path,
              },
              ...(page.path === path ? [] : [{ label: title }]),
          ]
        : [{ label: title }];

    return (
        <>
            <Head title={title} />
            <a
                href="#inhalt"
                className="sr-only bg-background text-sm focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-(--layer-dialog) focus:px-3 focus:py-2 focus:shadow-md"
            >
                Zum Inhalt springen
            </a>
            <SidebarLayout
                sheetTitle="Menü"
                header={
                    <InertiaLinks>
                        <SideNavHeader
                            brand={
                                <BrandWordmark
                                    brand="education"
                                    suffix="Intranet"
                                />
                            }
                            mark={<EduksxIcon name="intranet" size={28} />}
                            organization={organization || undefined}
                            homeHref="/"
                        />
                    </InertiaLinks>
                }
                nav={
                    <InertiaLinks>
                        <SideNav
                            groups={navGroups(auth)}
                            current={
                                page?.group === page?.label
                                    ? page?.group
                                    : page?.id
                            }
                            variant="flaeche"
                            storageKey="intranet"
                        />
                    </InertiaLinks>
                }
                footer={
                    <>
                        <SideNavVersion
                            version={footer.version}
                            build={footer.build ?? undefined}
                            stage={
                                footer.stage === 'stabil'
                                    ? undefined
                                    : footer.stage.toUpperCase()
                            }
                            href={footer.versionHref}
                        />
                        {auth ? (
                            <SideNavUser
                                name={auth.user.name}
                                detail={auth.user.role}
                                items={[
                                    {
                                        id: 'password',
                                        label: 'Passwort ändern',
                                        onSelect: () =>
                                            router.visit('/passwort'),
                                    },
                                    {
                                        id: 'own-data',
                                        label: 'Meine Daten',
                                        onSelect: () =>
                                            router.visit('/meine-daten'),
                                    },
                                    {
                                        id: 'help',
                                        label: 'Hilfe',
                                        onSelect: () => router.visit('/hilfe'),
                                    },
                                    {
                                        id: 'sitemap',
                                        label: 'Sitemap',
                                        onSelect: () =>
                                            router.visit('/sitemap'),
                                    },
                                    {
                                        id: 'logout',
                                        label: 'Abmelden',
                                        separatorBefore: true,
                                        onSelect: () =>
                                            router.post('/abmelden'),
                                    },
                                ]}
                            />
                        ) : null}
                    </>
                }
                topbar={
                    <div className="flex min-h-9 flex-wrap items-center justify-between gap-2">
                        <InertiaLinks className="min-w-0">
                            <Breadcrumbs items={trail} />
                        </InertiaLinks>
                        <div className="ml-auto flex min-w-0 flex-wrap items-center justify-end gap-2">
                            <HeaderTools />
                        </div>
                    </div>
                }
            >
                <div className="flex min-h-[calc(100dvh-3.25rem)] flex-col">
                    <main
                        id="inhalt"
                        className={`flex w-full flex-1 flex-col gap-6 p-4 sm:p-6 ${viewWidthClass(view, false)}`}
                    >
                        <Messages />
                        <PageHeader
                            title={heading ?? title}
                            description={description}
                            actions={actions}
                        />
                        {children}
                    </main>
                    <Footer />
                </div>
            </SidebarLayout>
        </>
    );
}
