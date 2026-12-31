import { Breadcrumbs } from '@/components/breadcrumbs';
import { Pagination } from '@/components/pagination';
import { PostCard } from '@/components/post-card';
import { Reveal } from '@/components/reveal';
import { RubrikenWidget } from '@/components/rubriken-widget';
import { SiteLayout } from '@/layouts/site-layout';
import type { CategorySummary, PostCardItem, SharedInertiaProps } from '@/types/school';
import { Link, usePage } from '@inertiajs/react';
import type { ReactElement } from 'react';

export interface PostsIndexProps {
    posts: PostCardItem[];
    pagination: {
        currentPage: number;
        lastPage: number;
        total?: number;
        prevUrl: string | null;
        nextUrl: string | null;
    };
    categories: CategorySummary[];
    availableClasses: string[];
    activeCategory: string | null;
    activeClass: string | null;
}

/**
 * Übersichtsseite „Aktuelles & Klassen“ mit Filterung nach Kategorie und Schulklasse
 * sowie der „Beiträge nach Rubriken“-Seitenleiste.
 */
export default function PostsIndexPage({
    posts,
    pagination,
    categories,
    availableClasses,
    activeCategory,
    activeClass,
}: PostsIndexProps): ReactElement {
    const { rubriken } = usePage<SharedInertiaProps>().props;

    const buildPageHref = (page: number): string => {
        const params = new URLSearchParams();
        if (activeCategory) {
            params.set('kategorie', activeCategory);
        }
        if (activeClass) {
            params.set('klasse', activeClass);
        }
        if (page > 1) {
            params.set('page', String(page));
        }
        const query = params.toString();
        return query !== '' ? `/aktuelles?${query}` : '/aktuelles';
    };

    return (
        <SiteLayout>
            <div className="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-10 py-7 sm:py-10">
                <Breadcrumbs />

                <header className="mb-6 sm:mb-8">
                    <h1 className="text-2xl sm:text-3xl font-extrabold text-slate-900 break-words hyphens-auto">
                        Aktuelles & Klassenaktivitäten
                    </h1>
                    <p className="mt-2 text-sm sm:text-base text-slate-600">
                        Berichte aus dem Schulalltag, Ausflüge, Projekte und Neuigkeiten aus unseren Klassen.
                    </p>
                </header>

                {/* Filterleiste für Kategorien und Klassen (horizontal wischbar auf Smartphones mit Rechts-Fade-Hinweis) */}
                <div className="relative mb-6 sm:mb-8">
                    <div
                        role="region"
                        aria-label="Beiträge filtern"
                        className="-mx-4 flex items-center gap-2 overflow-x-auto no-scrollbar px-4 pb-1 pr-10 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0 sm:pr-0"
                    >
                        <Link
                            href="/aktuelles"
                            aria-current={!activeCategory && !activeClass ? 'true' : undefined}
                            className={`inline-flex min-h-11 shrink-0 items-center rounded-full px-4 py-2 text-xs font-bold transition ${
                                !activeCategory && !activeClass
                                    ? 'bg-brand-600 text-white shadow-2xs'
                                    : 'bg-white border border-slate-200 text-slate-700 hover:bg-brand-50'
                            }`}
                        >
                            Alle Beiträge
                        </Link>

                        {categories.map((cat) => (
                            <Link
                                key={cat.slug}
                                href={`/aktuelles?kategorie=${encodeURIComponent(cat.slug)}`}
                                aria-current={activeCategory === cat.slug ? 'true' : undefined}
                                className={`inline-flex min-h-11 shrink-0 items-center rounded-full px-4 py-2 text-xs font-bold transition ${
                                    activeCategory === cat.slug
                                        ? 'bg-brand-600 text-white shadow-2xs'
                                        : 'bg-white border border-slate-200 text-slate-700 hover:bg-brand-50'
                                }`}
                            >
                                {cat.name}
                            </Link>
                        ))}

                        {availableClasses.map((className) => (
                            <Link
                                key={className}
                                href={`/aktuelles?klasse=${encodeURIComponent(className)}`}
                                aria-current={activeClass === className ? 'true' : undefined}
                                className={`inline-flex min-h-11 shrink-0 items-center rounded-full px-4 py-2 text-xs font-bold transition ${
                                    activeClass === className
                                        ? 'bg-amber-500 text-slate-950 shadow-2xs'
                                        : 'bg-amber-50 border border-amber-200 text-amber-900 hover:bg-amber-100'
                                }`}
                            >
                                {className}
                            </Link>
                        ))}
                    </div>
                    <div
                        aria-hidden="true"
                        className="pointer-events-none absolute inset-y-0 -right-4 w-10 bg-gradient-to-l from-surface via-surface/80 to-transparent sm:hidden"
                    />
                </div>

                {(activeCategory || activeClass) && (
                    <div className="mb-5 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-brand-200/80 bg-brand-50/70 px-4 py-2.5 text-xs sm:text-sm">
                        <span className="font-semibold text-brand-900">
                            Filter aktiv:{' '}
                            <strong>
                                {activeClass ??
                                    categories.find((cat) => cat.slug === activeCategory)?.name ??
                                    activeCategory}
                            </strong>
                        </span>
                        <Link
                            href="/aktuelles"
                            className="inline-flex min-h-10 items-center rounded-lg bg-white px-3 py-1.5 text-xs font-bold text-brand-800 ring-1 ring-brand-200 transition hover:bg-brand-600 hover:text-white"
                        >
                            Filter zurücksetzen ×
                        </Link>
                    </div>
                )}

                <div className="grid gap-8 lg:grid-cols-12">
                    <div className="lg:col-span-8">
                        {posts.length === 0 ? (
                            <div className="rounded-2xl border border-slate-200 bg-white p-8 sm:p-10 text-center text-slate-600">
                                Für diese Auswahl wurden keine Beiträge gefunden.
                            </div>
                        ) : (
                            <div className="flex flex-col gap-5 sm:gap-6">
                                {posts.map((post, index) => (
                                    <Reveal key={post.id} variant="fade-up" delay={Math.min(index, 4) * 65}>
                                        <PostCard post={post} layout="horizontal" />
                                    </Reveal>
                                ))}
                            </div>
                        )}

                        <Pagination
                            currentPage={pagination.currentPage}
                            lastPage={pagination.lastPage}
                            total={pagination.total}
                            prevUrl={pagination.prevUrl}
                            nextUrl={pagination.nextUrl}
                            buildPageHref={buildPageHref}
                        />
                    </div>

                    <aside className="lg:col-span-4 space-y-6">
                        <Reveal variant="fade-up" delay={80}>
                            <RubrikenWidget
                                rubriken={rubriken}
                                activeCategory={activeCategory}
                                activeClass={activeClass}
                            />
                        </Reveal>
                    </aside>
                </div>
            </div>
        </SiteLayout>
    );
}
