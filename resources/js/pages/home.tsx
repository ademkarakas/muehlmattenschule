import { Pagination } from '@/components/pagination';
import { PostCard } from '@/components/post-card';
import { Reveal } from '@/components/reveal';
import { RubrikenWidget } from '@/components/rubriken-widget';
import { SiteLayout } from '@/layouts/site-layout';
import type { AlbumCardItem, PostCardItem, SharedInertiaProps, UpcomingEventItem } from '@/types/school';
import { Link, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState, type ReactElement, type TouchEvent } from 'react';

export interface HomePageProps {
    posts: PostCardItem[];
    postsPagination?: {
        currentPage: number;
        lastPage: number;
        prevUrl: string | null;
        nextUrl: string | null;
        total: number;
    };
    upcomingEvents: UpcomingEventItem[];
    albums: AlbumCardItem[];
}

const HERO_AUTOPLAY_INTERVAL_MS = 5000;

const SCHOOL_HERO_PHOTOS = [
    {
        url: '/images/school/about-main.jpg',
        alt: 'Schulgebäude und Pausenhof der Mühlmattenschule Freiburg-Hochdorf',
    },
    {
        url: '/images/school/gebaeude-wide.jpg',
        alt: 'Ansicht des Schulhauses im Grünen',
    },
    {
        url: '/images/school/hero.jpg',
        alt: 'Eingangsbereich und Holzdach der Mühlmattenschule',
    },
];

const EVENT_CATEGORY_LABELS: Record<string, { label: string; className: string }> = {
    ferien: { label: 'Ferien / Schulfrei', className: 'bg-emerald-100 text-emerald-900' },
    eltern: { label: 'Eltern & Gremien', className: 'bg-sky-100 text-sky-900' },
    fest: { label: 'Schulfest & Projekttag', className: 'bg-amber-100 text-amber-950' },
    unterricht: { label: 'Unterricht & Klasse', className: 'bg-brand-100 text-brand-900' },
};

/**
 * EduPage-inspirierte Startseite (wie ghsfreiburg.edupage.org) im originalen Logo-Türkis-Design (#029786):
 * Hero-Bereich mit echtem Schulfoto, 1-spaltiger Nachrichten-Stream mit Paginierung links sowie
 * Pausen-, Kalender-, Rubriken- und Sekretariats-Widgets rechts.
 */
export default function HomePage({ posts, postsPagination, upcomingEvents, albums }: HomePageProps): ReactElement {
    const { school, rubriken } = usePage<SharedInertiaProps>().props;
    const heroPhotos =
        school.hero_slides && school.hero_slides.length > 0 ? school.hero_slides : SCHOOL_HERO_PHOTOS;
    const [heroPhotoIndex, setHeroPhotoIndex] = useState(0);
    const [isHeroPaused, setIsHeroPaused] = useState(false);
    const [prefersReducedMotion, setPrefersReducedMotion] = useState(false);
    const touchStartX = useRef<number | null>(null);

    useEffect(() => {
        const mediaQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
        setPrefersReducedMotion(mediaQuery.matches);
        const handleChange = (event: MediaQueryListEvent): void => {
            setPrefersReducedMotion(event.matches);
        };
        mediaQuery.addEventListener('change', handleChange);
        return () => mediaQuery.removeEventListener('change', handleChange);
    }, []);

    useEffect(() => {
        if (heroPhotos.length <= 1 || isHeroPaused || prefersReducedMotion) {
            return;
        }

        const timer = window.setInterval(() => {
            if (!document.hidden) {
                setHeroPhotoIndex((prev) => (prev + 1) % heroPhotos.length);
            }
        }, HERO_AUTOPLAY_INTERVAL_MS);

        return () => window.clearInterval(timer);
    }, [heroPhotoIndex, heroPhotos.length, isHeroPaused, prefersReducedMotion]);

    const showPrevHero = (): void => {
        setHeroPhotoIndex((prev) => (prev - 1 + heroPhotos.length) % heroPhotos.length);
    };

    const showNextHero = (): void => {
        setHeroPhotoIndex((prev) => (prev + 1) % heroPhotos.length);
    };

    const handleHeroTouchStart = (event: TouchEvent<HTMLDivElement>): void => {
        const firstTouch = event.touches[0];
        if (firstTouch) {
            touchStartX.current = firstTouch.clientX;
        }
    };

    const handleHeroTouchEnd = (event: TouchEvent<HTMLDivElement>): void => {
        const endTouch = event.changedTouches[0];
        if (!endTouch || touchStartX.current === null) {
            return;
        }
        const deltaX = endTouch.clientX - touchStartX.current;
        touchStartX.current = null;
        if (Math.abs(deltaX) > 40) {
            if (deltaX < 0) {
                showNextHero();
            } else {
                showPrevHero();
            }
        }
    };

    return (
        <SiteLayout>
            {/* Architektonischer Bento-Hero-Bereich: Großformatige Fotobühne links und strukturierter Willkommens- & Schnellzugriffs-Bereich rechts */}
            <section className="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-10 pt-5 sm:pt-7">
                <div className="overflow-hidden rounded-2xl sm:rounded-3xl border border-slate-200/85 bg-white shadow-xs">
                    <div className="grid lg:grid-cols-12 items-stretch">
                        {/* Linke Spalte (7/12 auf XL, 6/12 auf LG): Nahtlos integrierte Fotobühne mit Bildunterschrift & Steuerung */}
                        <Reveal
                            variant="fade"
                            duration={600}
                            className="lg:col-span-6 xl:col-span-7 relative aspect-[16/10] sm:aspect-[16/9] lg:aspect-auto lg:min-h-[310px] border-b lg:border-b-0 lg:border-r border-slate-200/80 bg-slate-900"
                        >
                            <div
                                onTouchStart={handleHeroTouchStart}
                                onTouchEnd={handleHeroTouchEnd}
                                onMouseEnter={() => setIsHeroPaused(true)}
                                onMouseLeave={() => setIsHeroPaused(false)}
                                onFocus={() => setIsHeroPaused(true)}
                                onBlur={(event) => {
                                    if (!event.currentTarget.contains(event.relatedTarget)) {
                                        setIsHeroPaused(false);
                                    }
                                }}
                                className="relative h-full w-full lg:min-h-[310px] overflow-hidden"
                            >
                                {heroPhotos.map((photo, index) => (
                                    <img
                                        key={`${photo.url}-${index}`}
                                        src={photo.url}
                                        alt={photo.alt}
                                        fetchPriority={index === 0 ? 'high' : 'auto'}
                                        decoding="async"
                                        aria-hidden={heroPhotoIndex !== index}
                                        className={`absolute inset-0 h-full w-full object-cover select-none transition-opacity duration-700 ease-in-out ${
                                            heroPhotoIndex === index ? 'opacity-100' : 'opacity-0 pointer-events-none'
                                        }`}
                                    />
                                ))}

                                {/* Sanfter Verlauf am unteren Bildrand für Bildunterschrift & Indikatoren */}
                                <div
                                    aria-hidden="true"
                                    className="pointer-events-none absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-slate-950/80 via-slate-950/35 to-transparent"
                                />

                                <button
                                    type="button"
                                    onClick={showPrevHero}
                                    aria-label="Vorheriges Schulfoto"
                                    className="absolute left-2.5 sm:left-3 top-1/2 -translate-y-1/2 flex h-11 w-11 items-center justify-center rounded-full border border-white/25 bg-slate-950/50 text-white backdrop-blur-md transition hover:scale-105 hover:bg-brand-600 cursor-pointer"
                                >
                                    <svg
                                        className="h-4.5 w-4.5 -ml-0.5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2.2"
                                    >
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M15 19l-7-7 7-7" />
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    onClick={showNextHero}
                                    aria-label="Nächstes Schulfoto"
                                    className="absolute right-2.5 sm:right-3 top-1/2 -translate-y-1/2 flex h-11 w-11 items-center justify-center rounded-full border border-white/25 bg-slate-950/50 text-white backdrop-blur-md transition hover:scale-105 hover:bg-brand-600 cursor-pointer"
                                >
                                    <svg
                                        className="h-4.5 w-4.5 ml-0.5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2.2"
                                    >
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>

                                {/* Untere Info- & Indikatorleiste im Foto */}
                                <div className="absolute inset-x-3 sm:inset-x-4 bottom-2 sm:bottom-3 flex items-center justify-between gap-2 sm:gap-3">
                                    <p className="truncate text-xs sm:text-sm font-semibold text-white/95 drop-shadow-xs">
                                        {heroPhotos[heroPhotoIndex]?.alt || school.name}
                                    </p>

                                    <div className="flex shrink-0 items-center rounded-full bg-slate-950/55 px-1 backdrop-blur-xs ring-1 ring-white/15">
                                        {heroPhotos.map((photo, index) => (
                                            <button
                                                key={photo.url}
                                                type="button"
                                                onClick={() => setHeroPhotoIndex(index)}
                                                aria-label={`Schulfoto ${index + 1} anzeigen`}
                                                aria-current={heroPhotoIndex === index ? 'true' : undefined}
                                                className="flex min-h-10 min-w-7 sm:min-h-8 sm:min-w-6 items-center justify-center cursor-pointer"
                                            >
                                                <span
                                                    className={`block h-2 rounded-full transition-all ${
                                                        heroPhotoIndex === index
                                                            ? 'w-5 bg-white'
                                                            : 'w-2 bg-white/50 hover:bg-white/80'
                                                    }`}
                                                />
                                            </button>
                                        ))}
                                    </div>
                                </div>
                            </div>
                        </Reveal>

                        {/* Rechte Spalte (5/12 auf XL, 6/12 auf LG): Redaktioneller Willkommens- & Schulportrait-Text von muehlmattenschule.de */}
                        <Reveal
                            variant="fade-up"
                            delay={80}
                            duration={550}
                            className="lg:col-span-6 xl:col-span-5 p-6 sm:p-7 lg:p-8 flex flex-col justify-center bg-gradient-to-br from-white via-white to-brand-50/35"
                        >
                            <h1 className="text-xl sm:text-2xl lg:text-3xl font-extrabold leading-snug text-slate-900 break-words hyphens-auto">
                                {school.welcome_title || `Willkommen an der ${school.name}`}
                            </h1>

                            <p className="mt-2 text-sm sm:text-base font-semibold text-brand-700 leading-relaxed">
                                {school.welcome_text ||
                                    'Die Grundschule für den Freiburger Stadtteil Hochdorf mit Benzhausen – ein Ort zum Lernen, Wachsen und Entdecken.'}
                            </p>

                            {/* Original-Vorstellungstext von der Startseite & dem Schulportrait (muehlmattenschule.de) */}
                            <div className="mt-4 pt-4 border-t border-slate-200/80 space-y-3 text-sm sm:text-base leading-relaxed text-slate-600 break-words">
                                <p>
                                    Die Mühlmattenschule im Freiburger Stadtteil Hochdorf besuchen alle Kinder aus{' '}
                                    <strong className="font-semibold text-slate-800">Hochdorf, Benzhausen</strong> und
                                    dem angrenzenden Gewerbegebiet. Aktuell werden{' '}
                                    <strong className="font-semibold text-slate-800">187 Kinder in 9 Klassen</strong>{' '}
                                    und einer Außenklasse von{' '}
                                    <strong className="font-semibold text-slate-800">
                                        20 Lehrerinnen und Lehrern
                                    </strong>{' '}
                                    sowie Referendarinnen und Referendaren unterrichtet.
                                </p>
                                <p>
                                    Unmittelbar am Naturschutzgebiet „Mühlmatten“ gelegen, verbindet unser helles
                                    Schulgebäude mit seiner warmen Holzarchitektur eine ruhige, freundliche
                                    Atmosphäre im Grünen mit viel Platz zum gemeinsamen Lernen, Spielen und Leben.
                                </p>
                            </div>
                        </Reveal>
                    </div>
                </div>
            </section>

            {/* Mobiler Schnellzugriff (nur Smartphone/Tablet < lg), damit Termine, Pausenzeiten & Kontakt sofort erreichbar sind */}
            <nav
                aria-label="Schnellzugriff"
                className="lg:hidden mx-auto max-w-[1440px] px-4 sm:px-6 pt-4"
            >
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <Link
                        href="/termine"
                        className="flex min-h-12 items-center gap-2.5 rounded-2xl border border-slate-200/85 bg-white px-3.5 py-3 text-xs font-extrabold text-slate-800 shadow-2xs active:scale-[0.98] transition hover:border-brand-300 hover:bg-brand-50/40"
                    >
                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-500/15" aria-hidden="true">
                            <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.9">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                            </svg>
                        </span>
                        <span className="truncate">Termine</span>
                    </Link>

                    <Link
                        href="/unsere-schule/unterrichtszeiten"
                        className="flex min-h-12 items-center gap-2.5 rounded-2xl border border-slate-200/85 bg-white px-3.5 py-3 text-xs font-extrabold text-slate-800 shadow-2xs active:scale-[0.98] transition hover:border-brand-300 hover:bg-brand-50/40"
                    >
                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-500/15" aria-hidden="true">
                            <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.9">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z" />
                            </svg>
                        </span>
                        <span className="truncate">Pausenzeiten</span>
                    </Link>

                    <Link
                        href="/downloads"
                        className="flex min-h-12 items-center gap-2.5 rounded-2xl border border-slate-200/85 bg-white px-3.5 py-3 text-xs font-extrabold text-slate-800 shadow-2xs active:scale-[0.98] transition hover:border-brand-300 hover:bg-brand-50/40"
                    >
                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-500/15" aria-hidden="true">
                            <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.9">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                        </span>
                        <span className="truncate">Downloads</span>
                    </Link>

                    <Link
                        href="/kontakt"
                        className="flex min-h-12 items-center gap-2.5 rounded-2xl border border-slate-200/85 bg-white px-3.5 py-3 text-xs font-extrabold text-slate-800 shadow-2xs active:scale-[0.98] transition hover:border-brand-300 hover:bg-brand-50/40"
                    >
                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-500/15" aria-hidden="true">
                            <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.9">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                            </svg>
                        </span>
                        <span className="truncate">Kontakt</span>
                    </Link>
                </div>
            </nav>

            {/* Hauptbereich im EduPage-Portal-Layout (1 Beitrag pro Zeile links, Pausen/Kalender/Rubriken/Kontakt rechts) */}
            <div className="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-10 py-8 sm:py-12 grid gap-8 sm:gap-10 lg:grid-cols-12">
                {/* Linke Spalte (8/12): Aktuelle Nachrichten & Klassenaktivitäten untereinander (1 pro Zeile) + Paginierung */}
                <section className="lg:col-span-8">
                    <div className="flex flex-wrap items-end justify-between gap-3 sm:gap-4 mb-5 sm:mb-6">
                        <div>
                            <span className="text-xs font-extrabold uppercase tracking-wider text-brand-700">
                                Neuigkeiten & Schulleben
                            </span>
                            <h2 className="text-xl sm:text-3xl font-extrabold text-slate-900">
                                Aktuelles aus der Mühlmattenschule
                            </h2>
                        </div>
                        <Link
                            href="/aktuelles"
                            className="inline-flex min-h-10 items-center rounded-xl bg-brand-100 px-4 py-2 text-xs font-extrabold text-brand-800 hover:bg-brand-200"
                        >
                            Alle Beiträge & Filter →
                        </Link>
                    </div>

                    {posts.length === 0 ? (
                        <div className="rounded-2xl border border-slate-200 bg-white p-8 sm:p-10 text-center text-slate-600">
                            Aktuell sind noch keine Beiträge veröffentlicht.
                        </div>
                    ) : (
                        <div className="flex flex-col gap-5 sm:gap-6">
                            {posts.map((post, index) => (
                                <Reveal key={post.id} variant="fade-up" delay={Math.min(index, 3) * 65}>
                                    <PostCard post={post} layout="horizontal" />
                                </Reveal>
                            ))}
                        </div>
                    )}

                    {/* Moderne, nummerierte Paginierung direkt auf der Startseite */}
                    {postsPagination && (
                        <Pagination
                            currentPage={postsPagination.currentPage}
                            lastPage={postsPagination.lastPage}
                            total={postsPagination.total}
                            prevUrl={postsPagination.prevUrl}
                            nextUrl={postsPagination.nextUrl}
                            ariaLabel="Nachrichten-Seitennavigation"
                            buildPageHref={(page) => (page === 1 ? '/' : `/?page=${page}`)}
                        />
                    )}
                </section>

                {/* Rechte Spalte (4/12): EduPage-Sidebar-Widgets (Kalender, Pausen, Beiträge nach Rubriken, Sekretariat) */}
                <aside className="lg:col-span-4 space-y-6">
                    {/* 1. Terminkalender-Widget mit Klassen-/Typ-Badges & iCal-Download */}
                    <Reveal
                        as="section"
                        variant="fade-up"
                        delay={60}
                        aria-label="Nächste Termine"
                        className="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs"
                    >
                        <div className="mms-card-header flex items-center justify-between gap-2 px-5 py-3.5 sm:px-6 sm:py-4">
                            <h2 className="flex min-w-0 items-center gap-2.5 text-base font-extrabold text-slate-900 sm:text-lg">
                                <span
                                    aria-hidden="true"
                                    className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white shadow-xs ring-2 ring-brand-500/15"
                                >
                                    <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.8">
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                                    </svg>
                                </span>
                                <span className="truncate">Nächste Termine</span>
                            </h2>
                            <Link
                                href="/termine"
                                className="inline-flex min-h-9 shrink-0 items-center rounded-full bg-white px-3.5 py-1.5 text-xs font-extrabold text-brand-700 shadow-2xs ring-1 ring-brand-200/80 transition hover:bg-brand-600 hover:text-white hover:ring-brand-600"
                            >
                                Alle →
                            </Link>
                        </div>

                        {upcomingEvents.length === 0 ? (
                            <p className="p-5 text-sm text-slate-500">Derzeit stehen keine neuen Termine an.</p>
                        ) : (
                            <ul className="divide-y divide-slate-100 p-4">
                                {upcomingEvents.map((event) => {
                                    const catBadge = event.category
                                        ? EVENT_CATEGORY_LABELS[event.category]
                                        : undefined;
                                    return (
                                        <li
                                            key={event.id}
                                            className="py-3.5 first:pt-1 last:pb-1 flex items-start gap-3.5"
                                        >
                                            <div className="flex h-13 w-13 shrink-0 flex-col items-center justify-center rounded-xl bg-brand-50 border border-brand-200 text-brand-800">
                                                <span className="text-base font-extrabold leading-none">
                                                    {event.day}
                                                </span>
                                                <span className="mt-0.5 text-[10px] font-bold uppercase text-brand-700">
                                                    {event.monthShort}
                                                </span>
                                            </div>
                                            <div className="min-w-0 flex-1">
                                                <div className="flex flex-wrap items-center gap-1.5 mb-1">
                                                    {catBadge && (
                                                        <span
                                                            className={`rounded-md px-2 py-0.5 text-[10px] font-bold ${catBadge.className}`}
                                                        >
                                                            {catBadge.label}
                                                        </span>
                                                    )}
                                                    {event.className && (
                                                        <span className="rounded-md bg-amber-400 px-2 py-0.5 text-[10px] font-extrabold text-slate-950">
                                                            {event.className}
                                                        </span>
                                                    )}
                                                </div>
                                                <p className="font-bold text-sm text-slate-900 leading-snug break-words">
                                                    {event.title}
                                                </p>
                                                <p className="mt-0.5 text-xs text-slate-500">
                                                    {event.dateFormatted} · {event.timeFormatted}
                                                </p>
                                                <div className="mt-1.5 flex flex-wrap items-center justify-between gap-2">
                                                    {event.location ? (
                                                        <span className="inline-flex items-center gap-1 text-xs font-semibold text-brand-700">
                                                            <svg className="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                                                                <path strokeLinecap="round" strokeLinejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                                                <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                                            </svg>
                                                            <span>{event.location}</span>
                                                        </span>
                                                    ) : (
                                                        <span />
                                                    )}
                                                    {event.icalUrl && (
                                                        <a
                                                            href={event.icalUrl}
                                                            title="Termin im Kalender speichern (.ics)"
                                                            className="inline-flex min-h-9 items-center gap-1 rounded-lg border border-slate-200/80 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-700 transition hover:border-brand-200 hover:bg-brand-50 hover:text-brand-800"
                                                        >
                                                            <svg className="h-3.5 w-3.5 text-brand-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                                                                <path strokeLinecap="round" strokeLinejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                                                            </svg>
                                                            <span>.ics</span>
                                                        </a>
                                                    )}
                                                </div>
                                            </div>
                                        </li>
                                    );
                                })}
                            </ul>
                        )}

                        <div className="border-t border-slate-100 bg-slate-50/70 px-4 py-2.5 flex items-center justify-between text-xs">
                            <a
                                href="/termine.ics"
                                className="font-bold text-brand-800 hover:text-brand-950 inline-flex items-center gap-1.5"
                            >
                                <svg className="h-4 w-4 text-brand-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                                </svg>
                                <span>Kalender exportieren (.ics)</span>
                            </a>
                            <Link href="/termine" className="font-semibold text-slate-600 hover:text-brand-800">
                                Monatsübersicht →
                            </Link>
                        </div>
                    </Reveal>

                    {/* 2. EduPage-Widget „Unterrichts- & Pausenzeiten“ im Stil von „Beiträge nach Rubriken“ */}
                    {school.bell_schedule && school.bell_schedule.length > 0 && (
                        <Reveal
                            as="section"
                            variant="fade-up"
                            delay={120}
                            aria-label="Unterrichts- & Pausenzeiten"
                            className="overflow-hidden rounded-2xl bg-white shadow-xs border border-slate-200/80"
                        >
                            <div className="mms-card-header flex items-center justify-between gap-2 px-5 py-3.5 sm:px-6 sm:py-4">
                                <h2 className="text-base sm:text-lg font-extrabold text-slate-900 flex items-center gap-2.5 min-w-0">
                                    <span
                                        aria-hidden="true"
                                        className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white shadow-xs ring-2 ring-brand-500/15"
                                    >
                                        <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.8">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z" />
                                        </svg>
                                    </span>
                                    <span className="truncate">Unterrichts- &amp; Pausenzeiten</span>
                                </h2>
                                <Link
                                    href="/unsere-schule/unterrichtszeiten"
                                    className="inline-flex min-h-9 shrink-0 items-center rounded-full bg-white px-3.5 py-1.5 text-xs font-extrabold text-brand-700 shadow-2xs ring-1 ring-brand-200/80 transition hover:bg-brand-600 hover:text-white hover:ring-brand-600"
                                >
                                    Details →
                                </Link>
                            </div>

                            <ul className="p-4 sm:p-5 space-y-1.5 text-xs sm:text-sm">
                                {school.bell_schedule.map((slot, idx) => {
                                    const isBreak = slot.type === 'break' || Boolean(slot.is_break);
                                    const isBetreuung = slot.type === 'betreuung';

                                    const rowClasses = isBreak
                                        ? 'bg-amber-50/75 text-amber-950 ring-1 ring-amber-200/70'
                                        : isBetreuung
                                          ? 'bg-slate-50/80 text-slate-700'
                                          : 'text-slate-700 hover:bg-brand-50/60 hover:text-brand-900';

                                    const dotClasses = isBreak
                                        ? 'bg-amber-500'
                                        : isBetreuung
                                          ? 'bg-slate-400'
                                          : 'bg-brand-500';

                                    const timeClasses = isBreak
                                        ? 'bg-amber-100/80 text-amber-950'
                                        : isBetreuung
                                          ? 'bg-slate-200/70 text-slate-700'
                                          : 'bg-slate-100 text-slate-700';

                                    return (
                                        <li
                                            key={idx}
                                            className={`flex items-center justify-between gap-2.5 rounded-xl px-3 py-2 transition ${rowClasses}`}
                                        >
                                            <span className="flex items-center gap-2.5 min-w-0">
                                                <span
                                                    className={`h-2 w-2 shrink-0 rounded-full ${dotClasses}`}
                                                    aria-hidden="true"
                                                />
                                                <span className="font-semibold truncate">{slot.label}</span>
                                            </span>
                                            <span
                                                className={`shrink-0 rounded-lg px-2 py-0.5 font-mono text-[11px] sm:text-xs font-bold tabular-nums ${timeClasses}`}
                                            >
                                                {slot.time}
                                            </span>
                                        </li>
                                    );
                                })}
                            </ul>
                        </Reveal>
                    )}

                    {/* 3. Original-Widget „Beiträge nach Rubriken“ */}
                    <Reveal variant="fade-up" delay={150}>
                        <RubrikenWidget rubriken={rubriken} />
                    </Reveal>

                    {/* 4. Kontakt- & Sekretariats-Widget im modernen Kontakt-Kartendesign */}
                    <Reveal variant="fade-up" delay={180} className="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                        <div className="mms-card-header flex items-center gap-2.5 px-5 py-3.5 sm:px-6 sm:py-4">
                            <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white shadow-xs ring-2 ring-brand-500/15" aria-hidden="true">
                                <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.8">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                                </svg>
                            </span>
                            <div>
                                <span className="block text-[11px] font-extrabold uppercase tracking-wider text-brand-700">
                                    Schulbüro & Krankmeldung
                                </span>
                                <h3 className="text-base sm:text-lg font-extrabold text-slate-900 leading-tight">
                                    Sekretariat
                                </h3>
                            </div>
                        </div>

                        <div className="p-5 sm:p-6">
                            <p className="text-xs leading-relaxed text-slate-600">
                                Bitte melden Sie Ihr Kind im Krankheitsfall morgens vor Unterrichtsbeginn telefonisch oder
                                per E-Mail im Sekretariat ab.
                            </p>

                            <div className="mt-4 space-y-2.5 text-sm">
                                <div className="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-3">
                                    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-500/15" aria-hidden="true">
                                        <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.8">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />
                                        </svg>
                                    </span>
                                    <div className="min-w-0">
                                        <span className="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                            Telefon
                                        </span>
                                        <span className="font-bold text-slate-900 select-all">{school.phone}</span>
                                    </div>
                                </div>

                                <a
                                    href={`mailto:${school.email}`}
                                    className="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-3 transition hover:border-brand-200 hover:bg-brand-50/30"
                                >
                                    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-500/15" aria-hidden="true">
                                        <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.8">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                                        </svg>
                                    </span>
                                    <div className="min-w-0">
                                        <span className="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                            E-Mail
                                        </span>
                                        <span className="block truncate font-bold text-slate-900">{school.email}</span>
                                    </div>
                                </a>

                                <div className="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-3">
                                    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-500/15" aria-hidden="true">
                                        <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.8">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z" />
                                        </svg>
                                    </span>
                                    <div className="min-w-0">
                                        <span className="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                            Öffnungszeiten
                                        </span>
                                        <span className="font-semibold text-slate-800">{school.office_hours}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </Reveal>
                </aside>
            </div>

            {/* Fotogalerie-Vorschau */}
            {albums.length > 0 && (
                <section className="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-10 pb-8">
                    <Reveal variant="fade-up" className="rounded-2xl sm:rounded-3xl border border-slate-200 bg-white p-4 sm:p-8 shadow-xs">
                        <div className="flex flex-wrap items-end justify-between gap-3 sm:gap-4 mb-5 sm:mb-6">
                            <div>
                                <span className="text-xs font-extrabold uppercase tracking-wider text-brand-700">
                                    Fotogalerie
                                </span>
                                <h2 className="text-xl sm:text-2xl font-extrabold text-slate-900">
                                    Einblicke in unser Schulleben
                                </h2>
                            </div>
                            <Link
                                href="/galerie"
                                className="inline-flex min-h-10 items-center rounded-xl bg-brand-100 px-4 py-2 text-xs font-extrabold text-brand-800 hover:bg-brand-200"
                            >
                                Alle Fotoalben →
                            </Link>
                        </div>

                        <div className="grid grid-cols-2 gap-3.5 sm:gap-5 lg:grid-cols-4">
                            {albums.map((album, index) => (
                                <Reveal key={album.id} variant="zoom-in" delay={Math.min(index, 3) * 70}>
                                    <Link
                                        href={`/galerie/${album.slug}`}
                                        className="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-surface transition hover:-translate-y-1 hover:border-brand-300 hover:shadow-md"
                                    >
                                    <div className="relative aspect-[4/3] w-full overflow-hidden bg-brand-100">
                                        {album.coverUrl ? (
                                            <img
                                                src={album.coverUrl}
                                                alt={album.title}
                                                loading="lazy"
                                                className="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                            />
                                        ) : (
                                            <div className="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-500 to-brand-700 p-3 sm:p-4 text-center text-white text-xs sm:text-sm font-bold">
                                                {album.title}
                                            </div>
                                        )}
                                        {album.photosCount > 0 && (
                                            <span className="absolute bottom-2 right-2 inline-flex items-center gap-1.5 rounded-full bg-slate-950/75 px-2.5 py-0.5 text-[11px] font-bold text-white backdrop-blur-xs">
                                                <svg className="h-3.5 w-3.5 text-brand-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />
                                                </svg>
                                                <span>{album.photosCount} Fotos</span>
                                            </span>
                                        )}
                                    </div>
                                    <div className="p-3 sm:p-4">
                                        <div className="flex flex-wrap items-center justify-between gap-1 text-[11px] sm:text-xs text-slate-500">
                                            <span>{album.eventDate || 'Schuljahr'}</span>
                                            {album.className && (
                                                <span className="rounded-full bg-amber-400 px-2 py-0.5 font-bold text-slate-950">
                                                    {album.className}
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-1 sm:mt-1.5 text-sm sm:text-base font-extrabold text-slate-900 group-hover:text-brand-700 line-clamp-2 break-words">
                                            {album.title}
                                        </p>
                                    </div>
                                </Link>
                                </Reveal>
                            ))}
                        </div>
                    </Reveal>
                </section>
            )}
        </SiteLayout>
    );
}
