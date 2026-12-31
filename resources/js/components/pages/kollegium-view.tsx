import { Reveal } from "@/components/reveal";
import type { PageBlock, PageShowProps } from "@/pages/pages/show";
import type { PersonItem } from "@/types/school";
import { Link } from "@inertiajs/react";
import { useMemo, useState, type ReactElement } from "react";

/**
 * Eigenschaften für die spezialisierte Kollegiums-Ansicht.
 */
export interface KollegiumViewProps {
    page: PageShowProps["page"];
    people: PersonItem[];
    onOpenImage: (url: string) => void;
    renderExtraBlocks: (blocks: PageBlock[]) => ReactElement | null;
}

interface ParsedClassBadge {
    code: string;
    grade: number;
    animalName: string | null;
}

interface SectionConfig {
    key: string;
    heading: string;
}

const DEFAULT_SECTIONS: SectionConfig[] = [
    { key: "schulleitung", heading: "Schulleitung" },
    { key: "kollegium", heading: "Klassen- und Fachlehrkräfte" },
    { key: "verwaltung", heading: "Sekretariat & Hausmeister" },
    { key: "sozialarbeit", heading: "Schulsozialarbeit" },
];

const CLASS_PATTERN = /^Klasse\s+(\d)([a-z])(?:\s*[·–-]\s*(.+))?$/i;

/**
 * Zerlegt eine Klassenangabe wie "Klasse 1a · Chamäleonklasse" in Code, Jahrgang und Tiernamen.
 */
function parseClassBadge(className: string | null): ParsedClassBadge | null {
    if (!className) {
        return null;
    }
    const match = CLASS_PATTERN.exec(className.trim());
    if (!match) {
        return null;
    }
    const grade = Number(match[1]);
    const letter = match[2].toLowerCase();
    return {
        code: `${grade}${letter}`,
        grade,
        animalName: match[3]?.trim() || null,
    };
}

/**
 * Erzeugt die Initialen einer Person für das Monogramm ohne Anreden.
 */
function getInitials(name: string): string {
    const parts = name
        .replace(/^(Frau|Herr)\s+/i, "")
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    if (parts.length >= 2) {
        return `${parts[0][0] ?? ""}${parts[parts.length - 1][0] ?? ""}`.toUpperCase();
    }
    return (parts[0] ?? "").slice(0, 2).toUpperCase();
}

/**
 * Liefert eine dezente jahrgangsbezogene Farbklasse für das Klassen-Badge im Lehrkräfte-Verzeichnis.
 */
function getGradeBadgeClass(grade: number | null): string {
    switch (grade) {
        case 1:
            return "bg-brand-600 text-white";
        case 2:
            return "bg-violet-600 text-white";
        case 3:
            return "bg-sky-600 text-white";
        case 4:
            return "bg-amber-400 text-slate-950";
        default:
            return "bg-slate-100 text-slate-700 ring-1 ring-slate-200/90";
    }
}

/**
 * Liefert ein passendes Linien-Icon für die jeweilige Personengruppe.
 */
function renderGroupIcon(groupKey: string): ReactElement {
    switch (groupKey) {
        case "schulleitung":
            return (
                <svg
                    className="h-4.5 w-4.5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    strokeWidth="1.8"
                    aria-hidden="true"
                >
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0012 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75z"
                    />
                </svg>
            );
        case "verwaltung":
            return (
                <svg
                    className="h-4.5 w-4.5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    strokeWidth="1.8"
                    aria-hidden="true"
                >
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z"
                    />
                </svg>
            );
        case "sozialarbeit":
            return (
                <svg
                    className="h-4.5 w-4.5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    strokeWidth="1.8"
                    aria-hidden="true"
                >
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"
                    />
                </svg>
            );
        default:
            return (
                <svg
                    className="h-4.5 w-4.5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    strokeWidth="1.8"
                    aria-hidden="true"
                >
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342"
                    />
                </svg>
            );
    }
}

/**
 * Editoryale Kollegiums-Ansicht (Öneri A):
 * - Großes Gruppenfoto in voller Breite mit Einleitung darunter
 * - Schulleitung als zweispaltige Porträt-Showcase-Karten
 * - Klassen- und Fachlehrkräfte als klares, durchsuchbares 2-Spalten-Verzeichnis
 * - Sekretariat & Hausmeister als aufgeräumte Informationskarten
 * - Schulsozialarbeit als gemeinsame Karte mit einem einzelnen Teamfoto
 */
export function KollegiumView({
    page,
    people,
    onOpenImage,
    renderExtraBlocks,
}: KollegiumViewProps): ReactElement {
    const [teacherQuery, setTeacherQuery] = useState<string>("");

    const bannerIndex = page.content.findIndex(
        (block) =>
            block.type === "image_banner" && Boolean(block.data.image_url),
    );
    const introIndex = page.content.findIndex(
        (block) => block.type === "rich_text",
    );

    const bannerBlock = bannerIndex >= 0 ? page.content[bannerIndex] : null;
    const introBlock = introIndex >= 0 ? page.content[introIndex] : null;

    const sectionHeadings = useMemo(() => {
        const map = new Map<string, string>();
        for (const fallback of DEFAULT_SECTIONS) {
            map.set(fallback.key, fallback.heading);
        }
        for (const block of page.content) {
            if (block.type === "people_list" && block.data.group && block.data.heading) {
                map.set(block.data.group, block.data.heading);
            }
        }
        return map;
    }, [page.content]);

    const extraBlocks = useMemo(
        () =>
            page.content.filter(
                (block, idx) =>
                    idx !== bannerIndex &&
                    idx !== introIndex &&
                    block.type !== "people_list",
            ),
        [page.content, bannerIndex, introIndex],
    );

    const schulleitung = useMemo(
        () => people.filter((person) => person.group === "schulleitung"),
        [people],
    );
    const verwaltung = useMemo(
        () => people.filter((person) => person.group === "verwaltung"),
        [people],
    );
    const kollegium = useMemo(
        () => people.filter((person) => person.group === "kollegium"),
        [people],
    );
    const sozialarbeit = useMemo(
        () => people.filter((person) => person.group === "sozialarbeit"),
        [people],
    );

    const normalizedTeacherQuery = teacherQuery.trim().toLowerCase();

    const filteredTeachers = useMemo(() => {
        if (!normalizedTeacherQuery) {
            return kollegium;
        }
        return kollegium.filter((person) => {
            const haystack = [
                person.name,
                person.roleTitle,
                person.className ?? "",
                person.email ?? "",
            ]
                .join(" ")
                .toLowerCase();
            return haystack.includes(normalizedTeacherQuery);
        });
    }, [kollegium, normalizedTeacherQuery]);

    const sharedSocialWorkPhoto = useMemo(
        () => sozialarbeit.find((person) => Boolean(person.avatarUrl))?.avatarUrl ?? null,
        [sozialarbeit],
    );

    return (
        <div className="space-y-8 sm:space-y-10">
            {/* Großes Gruppenfoto + Editorial-Kopfzeile */}
            <header className="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-md shadow-slate-900/5">
                {bannerBlock?.data.image_url && (
                    <button
                        type="button"
                        onClick={() =>
                            onOpenImage(bannerBlock.data.image_url as string)
                        }
                        className="group relative block aspect-[16/9] sm:aspect-[21/9] max-h-[480px] w-full overflow-hidden bg-slate-100 cursor-pointer"
                    >
                        <img
                            src={bannerBlock.data.image_url}
                            alt={bannerBlock.data.caption || page.title}
                            className="h-full w-full object-cover object-center transition duration-500 group-hover:scale-[1.02]"
                        />
                        <span
                            className="pointer-events-none absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-slate-950/65 via-slate-950/20 to-transparent"
                            aria-hidden="true"
                        />
                        <span
                            className="touch-zoom-hint pointer-events-none absolute right-3 top-3 sm:right-4 sm:top-4 inline-flex items-center gap-1.5 rounded-xl bg-slate-900/75 px-2.5 sm:px-3 py-1.5 text-xs font-semibold text-white opacity-90 sm:opacity-0 shadow-sm backdrop-blur-xs transition duration-200 sm:group-hover:opacity-100"
                            aria-hidden="true"
                        >
                            <svg
                                className="h-3.5 w-3.5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                strokeWidth="2"
                            >
                                <path
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607zM10.5 7.5v6m3-3h-6"
                                />
                            </svg>
                            <span className="hidden sm:inline">Vergrößern</span>
                        </span>
                        {bannerBlock.data.caption && (
                            <span className="pointer-events-none absolute inset-x-0 bottom-0 px-5 sm:px-8 py-4 text-left text-xs sm:text-sm font-medium text-white/95">
                                {bannerBlock.data.caption}
                            </span>
                        )}
                    </button>
                )}

                <div className="border-t border-slate-100 p-6 sm:p-8">
                    <div className="inline-flex items-center gap-2 rounded-full border border-brand-200/80 bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
                        <svg
                            className="h-3.5 w-3.5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            strokeWidth="1.9"
                            aria-hidden="true"
                        >
                            <path
                                strokeLinecap="round"
                                strokeLinejoin="round"
                                d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0z"
                            />
                        </svg>
                        <span>Unsere Schule · Unser Team</span>
                    </div>

                    <h1 className="mt-3 text-2xl sm:text-4xl font-extrabold tracking-tight text-slate-900">
                        {page.title}
                    </h1>

                    {introBlock?.data.body ? (
                        <div
                            className="prose-school mt-3 max-w-4xl text-sm sm:text-base leading-relaxed text-slate-600"
                            dangerouslySetInnerHTML={{
                                __html: introBlock.data.body,
                            }}
                        />
                    ) : page.summary ? (
                        <p className="mt-3 max-w-4xl text-sm sm:text-base leading-relaxed text-slate-600">
                            {page.summary}
                        </p>
                    ) : null}
                </div>
            </header>

            {/* 1. Schulleitung */}
            {schulleitung.length > 0 && (
                <Reveal as="section" variant="fade-up" className="space-y-4">
                    <div className="flex items-center gap-3">
                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-500/15">
                            {renderGroupIcon("schulleitung")}
                        </span>
                        <h2 className="text-lg sm:text-2xl font-extrabold text-slate-900">
                            {sectionHeadings.get("schulleitung") ??
                                "Schulleitung"}
                        </h2>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-5 sm:gap-6">
                        {schulleitung.map((person) => {
                            const parsedClass = parseClassBadge(
                                person.className,
                            );
                            const initials = getInitials(person.name);
                            return (
                                <article
                                    key={person.id}
                                    className="group flex flex-col sm:flex-row overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs transition hover:border-brand-300 hover:shadow-md"
                                >
                                    {person.avatarUrl ? (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                onOpenImage(
                                                    person.avatarUrl as string,
                                                )
                                            }
                                            aria-label={`Porträt von ${person.name} vergrößern`}
                                            className="aspect-[4/3] w-full sm:aspect-auto sm:h-full sm:min-h-[210px] sm:w-40 md:w-44 shrink-0 overflow-hidden bg-slate-100 cursor-pointer"
                                        >
                                            <img
                                                src={person.avatarUrl}
                                                alt={person.name}
                                                loading="lazy"
                                                className="h-full w-full object-cover object-top transition duration-300 group-hover:scale-105"
                                            />
                                        </button>
                                    ) : (
                                        <div
                                            className="flex h-36 sm:h-auto sm:min-h-[210px] w-full sm:w-40 md:w-44 shrink-0 items-center justify-center bg-gradient-to-br from-slate-100 to-brand-50 text-2xl font-extrabold text-brand-800"
                                            aria-hidden="true"
                                        >
                                            {initials}
                                        </div>
                                    )}

                                    <div className="flex flex-1 flex-col justify-between gap-3 p-5 sm:p-6 min-w-0">
                                        <div className="space-y-1.5">
                                            <p className="text-xs font-bold uppercase tracking-wider text-brand-700">
                                                {person.roleTitle}
                                            </p>
                                            <h3 className="text-xl font-extrabold text-slate-900 leading-snug break-words">
                                                {person.name}
                                            </h3>
                                            {parsedClass ? (
                                                <span className="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-900 ring-1 ring-amber-500/25">
                                                    Klasse {parsedClass.code}
                                                    {parsedClass.animalName
                                                        ? ` · ${parsedClass.animalName}`
                                                        : ""}
                                                </span>
                                            ) : (
                                                person.className && (
                                                    <span className="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                                        {person.className}
                                                    </span>
                                                )
                                            )}
                                        </div>

                                        {person.email && (
                                            <a
                                                href={`mailto:${person.email}`}
                                                className="inline-flex w-fit max-w-full items-center gap-1.5 rounded-xl bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200/80 transition hover:bg-brand-50 hover:text-brand-800 hover:ring-brand-500/25 break-all"
                                            >
                                                <svg
                                                    className="h-3.5 w-3.5 shrink-0 text-brand-700"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                    strokeWidth="1.8"
                                                    aria-hidden="true"
                                                >
                                                    <path
                                                        strokeLinecap="round"
                                                        strokeLinejoin="round"
                                                        d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"
                                                    />
                                                </svg>
                                                <span>{person.email}</span>
                                            </a>
                                        )}
                                    </div>
                                </article>
                            );
                        })}
                    </div>
                </Reveal>
            )}

            {/* 2. Klassen- und Fachlehrkräfte – Modernes 2-Spalten-Verzeichnis */}
            {kollegium.length > 0 && (
                <Reveal as="section" variant="fade-up" className="space-y-4">
                    <div className="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
                        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200/80 bg-slate-50/60 px-5 sm:px-6 py-4">
                            <div className="flex items-center gap-3 min-w-0">
                                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-brand-700 ring-1 ring-slate-200/90">
                                    {renderGroupIcon("kollegium")}
                                </span>
                                <h2 className="text-lg sm:text-xl font-extrabold text-slate-900 truncate">
                                    {sectionHeadings.get("kollegium") ??
                                        "Klassen- und Fachlehrkräfte"}
                                </h2>
                            </div>

                            <div className="relative w-full sm:w-72 shrink-0">
                                <svg
                                    className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    aria-hidden="true"
                                >
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"
                                    />
                                </svg>
                                <input
                                    type="search"
                                    value={teacherQuery}
                                    onChange={(event) =>
                                        setTeacherQuery(event.target.value)
                                    }
                                    placeholder="Lehrkraft oder Klasse suchen…"
                                    aria-label="Lehrkräfte durchsuchen"
                                    className="min-h-11 w-full rounded-xl border border-slate-200 bg-white py-2 pl-9 pr-10 text-base sm:text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                                />
                                {teacherQuery && (
                                    <button
                                        type="button"
                                        onClick={() => setTeacherQuery("")}
                                        aria-label="Suche leeren"
                                        className="absolute right-1.5 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 cursor-pointer"
                                    >
                                        <svg
                                            className="h-4 w-4"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                            strokeWidth="2"
                                            aria-hidden="true"
                                        >
                                            <path
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                                d="M6 18L18 6M6 6l12 12"
                                            />
                                        </svg>
                                    </button>
                                )}
                            </div>
                        </div>

                        {filteredTeachers.length === 0 ? (
                            <div className="px-6 py-10 text-center">
                                <p className="text-sm font-semibold text-slate-700">
                                    Keine passenden Lehrkräfte gefunden.
                                </p>
                                <button
                                    type="button"
                                    onClick={() => setTeacherQuery("")}
                                    className="mt-3 inline-flex min-h-9 items-center rounded-xl bg-slate-100 px-3.5 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-200 cursor-pointer"
                                >
                                    Suche zurücksetzen
                                </button>
                            </div>
                        ) : (
                            <div className="grid grid-cols-1 md:grid-cols-2">
                                {filteredTeachers.map((person) => {
                                    const parsedClass = parseClassBadge(
                                        person.className,
                                    );
                                    const isReferendariat = /referendar/i.test(
                                        person.roleTitle,
                                    );
                                    const badgeClass = parsedClass
                                        ? getGradeBadgeClass(parsedClass.grade)
                                        : isReferendariat
                                          ? "bg-amber-50 text-amber-900 ring-1 ring-amber-500/30"
                                          : "bg-slate-100 text-slate-700 ring-1 ring-slate-200/90";

                                    return (
                                        <div
                                            key={person.id}
                                            className="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2.5 sm:gap-3 border-b border-slate-100 px-4 sm:px-6 py-4 transition hover:bg-slate-50/80 md:odd:border-r md:odd:border-slate-100"
                                        >
                                            <div className="flex items-center gap-3.5 min-w-0">
                                                <span
                                                    className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-xs font-extrabold ${badgeClass}`}
                                                    aria-hidden="true"
                                                >
                                                    {parsedClass
                                                        ? parsedClass.code
                                                        : getInitials(
                                                              person.name,
                                                          )}
                                                </span>
                                                <div className="min-w-0">
                                                    <p className="text-sm sm:text-base font-bold text-slate-900 leading-snug truncate">
                                                        {person.name}
                                                    </p>
                                                    <p className="text-xs font-medium text-slate-500 truncate">
                                                        {person.roleTitle}
                                                    </p>
                                                </div>
                                            </div>

                                            {parsedClass?.animalName ? (
                                                <span className="shrink-0 rounded-lg bg-slate-100/90 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                                    {parsedClass.animalName}
                                                </span>
                                            ) : isReferendariat ? (
                                                <span className="shrink-0 rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-900 ring-1 ring-amber-500/25">
                                                    Referendariat
                                                </span>
                                            ) : (
                                                <span className="shrink-0 rounded-lg bg-slate-100/90 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                                    Fachunterricht
                                                </span>
                                            )}
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </div>
                </Reveal>
            )}

            {/* 3. Sekretariat & Hausmeister */}
            {verwaltung.length > 0 && (
                <Reveal as="section" variant="fade-up" className="space-y-4">
                    <div className="flex items-center gap-3">
                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-500/15">
                            {renderGroupIcon("verwaltung")}
                        </span>
                        <h2 className="text-lg sm:text-2xl font-extrabold text-slate-900">
                            {sectionHeadings.get("verwaltung") ??
                                "Sekretariat & Hausmeister"}
                        </h2>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                        {verwaltung.map((person) => (
                            <article
                                key={person.id}
                                className="flex items-start gap-4 rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs"
                            >
                                <span
                                    className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-sm font-extrabold text-slate-800 ring-1 ring-slate-200/90"
                                    aria-hidden="true"
                                >
                                    {getInitials(person.name)}
                                </span>
                                <div className="min-w-0 flex-1 space-y-2">
                                    <div>
                                        <span className="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-700">
                                            {person.roleTitle}
                                        </span>
                                        <h3 className="mt-1.5 text-base sm:text-lg font-extrabold text-slate-900 leading-snug break-words">
                                            {person.name}
                                        </h3>
                                    </div>
                                    {person.className && (
                                        <p className="inline-flex items-center gap-1.5 rounded-lg bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 ring-1 ring-slate-200/70">
                                            <svg
                                                className="h-3.5 w-3.5 shrink-0 text-slate-500"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                strokeWidth="1.8"
                                                aria-hidden="true"
                                            >
                                                <path
                                                    strokeLinecap="round"
                                                    strokeLinejoin="round"
                                                    d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"
                                                />
                                            </svg>
                                            <span>{person.className}</span>
                                        </p>
                                    )}
                                    {person.email && (
                                        <div>
                                            <a
                                                href={`mailto:${person.email}`}
                                                className="inline-flex max-w-full items-center gap-1.5 rounded-xl bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200/80 transition hover:bg-brand-50 hover:text-brand-800 hover:ring-brand-500/25 break-all"
                                            >
                                                <svg
                                                    className="h-3.5 w-3.5 shrink-0 text-brand-700"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                    strokeWidth="1.8"
                                                    aria-hidden="true"
                                                >
                                                    <path
                                                        strokeLinecap="round"
                                                        strokeLinejoin="round"
                                                        d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"
                                                    />
                                                </svg>
                                                <span>{person.email}</span>
                                            </a>
                                        </div>
                                    )}
                                </div>
                            </article>
                        ))}
                    </div>
                </Reveal>
            )}

            {/* 4. Schulsozialarbeit – Gemeinsame Karte mit einem Teamfoto */}
            {sozialarbeit.length > 0 && (
                <Reveal as="section" variant="fade-up" className="space-y-4">
                    <div className="flex items-center gap-3">
                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-500/15">
                            {renderGroupIcon("sozialarbeit")}
                        </span>
                        <h2 className="text-lg sm:text-2xl font-extrabold text-slate-900">
                            {sectionHeadings.get("sozialarbeit") ??
                                "Schulsozialarbeit"}
                        </h2>
                    </div>

                    <article className="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
                        <div
                            className={`grid ${
                                sharedSocialWorkPhoto
                                    ? "lg:grid-cols-12"
                                    : "grid-cols-1"
                            }`}
                        >
                            {sharedSocialWorkPhoto && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        onOpenImage(sharedSocialWorkPhoto)
                                    }
                                    aria-label="Teamfoto der Schulsozialarbeit vergrößern"
                                    className="group relative lg:col-span-5 min-h-[240px] h-full w-full overflow-hidden bg-slate-100 cursor-pointer"
                                >
                                    <img
                                        src={sharedSocialWorkPhoto}
                                        alt="Team der Schulsozialarbeit"
                                        loading="lazy"
                                        className="h-full w-full object-cover object-top transition duration-300 group-hover:scale-[1.03]"
                                    />
                                    <span
                                        className="touch-zoom-hint pointer-events-none absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-xl bg-slate-900/75 px-3 py-1.5 text-xs font-semibold text-white opacity-90 sm:opacity-0 shadow-sm backdrop-blur-xs transition duration-200 sm:group-hover:opacity-100"
                                        aria-hidden="true"
                                    >
                                        Vergrößern
                                    </span>
                                </button>
                            )}

                            <div
                                className={`flex flex-col justify-between gap-4 p-5 sm:p-6 ${
                                    sharedSocialWorkPhoto
                                        ? "lg:col-span-7"
                                        : ""
                                }`}
                            >
                                <div className="divide-y divide-slate-100">
                                    {sozialarbeit.map((person) => (
                                        <div
                                            key={person.id}
                                            className="py-4 first:pt-0 last:pb-0 space-y-2"
                                        >
                                            <div>
                                                <h3 className="text-base sm:text-lg font-extrabold text-slate-900 leading-snug">
                                                    {person.name}
                                                </h3>
                                                <p className="mt-0.5 text-xs font-semibold text-slate-600">
                                                    {person.roleTitle}
                                                </p>
                                            </div>
                                            {person.className && (
                                                <p className="inline-flex max-w-full items-start gap-1.5 rounded-lg bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 ring-1 ring-slate-200/70">
                                                    <svg
                                                        className="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-500"
                                                        fill="none"
                                                        viewBox="0 0 24 24"
                                                        stroke="currentColor"
                                                        strokeWidth="1.8"
                                                        aria-hidden="true"
                                                    >
                                                        <path
                                                            strokeLinecap="round"
                                                            strokeLinejoin="round"
                                                            d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"
                                                        />
                                                    </svg>
                                                    <span>
                                                        {person.className}
                                                    </span>
                                                </p>
                                            )}
                                            {person.email && (
                                                <div>
                                                    <a
                                                        href={`mailto:${person.email}`}
                                                        className="inline-flex max-w-full items-center gap-1.5 rounded-xl bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200/80 transition hover:bg-brand-50 hover:text-brand-800 hover:ring-brand-500/25 break-all"
                                                    >
                                                        <svg
                                                            className="h-3.5 w-3.5 shrink-0 text-brand-700"
                                                            fill="none"
                                                            viewBox="0 0 24 24"
                                                            stroke="currentColor"
                                                            strokeWidth="1.8"
                                                            aria-hidden="true"
                                                        >
                                                            <path
                                                                strokeLinecap="round"
                                                                strokeLinejoin="round"
                                                                d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"
                                                            />
                                                        </svg>
                                                        <span>
                                                            {person.email}
                                                        </span>
                                                    </a>
                                                </div>
                                            )}
                                        </div>
                                    ))}
                                </div>

                                <div className="border-t border-slate-100 pt-4">
                                    <Link
                                        href="/unsere-schule/schulsozialarbeit"
                                        className="inline-flex items-center gap-1.5 rounded-xl bg-brand-50 px-3.5 py-2 text-xs sm:text-sm font-bold text-brand-800 ring-1 ring-brand-500/20 transition hover:bg-brand-100/80"
                                    >
                                        <span>Mehr zur Schulsozialarbeit</span>
                                        <svg
                                            className="h-4 w-4"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                            strokeWidth="2"
                                            aria-hidden="true"
                                        >
                                            <path
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                                d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"
                                            />
                                        </svg>
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </article>
                </Reveal>
            )}

            {extraBlocks.length > 0 && (
                <div className="space-y-6 sm:space-y-8">
                    {renderExtraBlocks(extraBlocks)}
                </div>
            )}
        </div>
    );
}
