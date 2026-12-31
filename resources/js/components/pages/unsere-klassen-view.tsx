import { Reveal } from "@/components/reveal";
import type { PageBlock, PageShowProps } from "@/pages/pages/show";
import type { PersonItem, SharedInertiaProps } from "@/types/school";
import { Link, usePage } from "@inertiajs/react";
import { useMemo, useState, type ReactElement } from "react";

/**
 * Eigenschaften für die spezialisierte Klassenübersicht („Unsere Klassen“).
 */
export interface UnsereKlassenViewProps {
    page: PageShowProps["page"];
    people: PersonItem[];
    renderExtraBlocks: (blocks: PageBlock[]) => ReactElement | null;
}

interface ClassGroupItem {
    code: string;
    grade: number;
    letter: string;
    label: string;
    animalName: string | null;
    teachers: PersonItem[];
    postsCount: number;
}

interface GradeTheme {
    accentBar: string;
    codeBadge: string;
    tabActive: string;
    tabInactive: string;
    teacherAvatar: string;
    linkHover: string;
}

const CLASS_PATTERN = /^Klasse\s+(\d)([a-z])(?:\s*[·–-]\s*(.+))?$/i;

const GRADE_THEMES: Record<number, GradeTheme> = {
    1: {
        accentBar: "bg-brand-500",
        codeBadge: "bg-brand-600 text-white shadow-xs",
        tabActive: "bg-brand-600 text-white shadow-xs",
        tabInactive:
            "bg-brand-50/80 text-brand-800 ring-1 ring-brand-500/20 hover:bg-brand-100/80",
        teacherAvatar:
            "from-brand-50 via-white to-brand-100/80 text-brand-800 ring-brand-500/25",
        linkHover: "hover:bg-brand-50 hover:text-brand-800",
    },
    2: {
        accentBar: "bg-violet-500",
        codeBadge: "bg-violet-600 text-white shadow-xs",
        tabActive: "bg-violet-600 text-white shadow-xs",
        tabInactive:
            "bg-violet-50/80 text-violet-800 ring-1 ring-violet-500/20 hover:bg-violet-100/80",
        teacherAvatar:
            "from-violet-50 via-white to-violet-100/80 text-violet-800 ring-violet-500/25",
        linkHover: "hover:bg-violet-50 hover:text-violet-800",
    },
    3: {
        accentBar: "bg-sky-500",
        codeBadge: "bg-sky-600 text-white shadow-xs",
        tabActive: "bg-sky-600 text-white shadow-xs",
        tabInactive:
            "bg-sky-50/80 text-sky-800 ring-1 ring-sky-500/20 hover:bg-sky-100/80",
        teacherAvatar:
            "from-sky-50 via-white to-sky-100/80 text-sky-800 ring-sky-500/25",
        linkHover: "hover:bg-sky-50 hover:text-sky-800",
    },
    4: {
        accentBar: "bg-amber-400",
        codeBadge: "bg-amber-500 text-slate-950 shadow-xs",
        tabActive: "bg-amber-500 text-slate-950 shadow-xs",
        tabInactive:
            "bg-amber-50/80 text-amber-900 ring-1 ring-amber-500/25 hover:bg-amber-100/80",
        teacherAvatar:
            "from-amber-50 via-white to-amber-100/80 text-amber-900 ring-amber-500/30",
        linkHover: "hover:bg-amber-50 hover:text-amber-900",
    },
};

/**
 * Erzeugt die Initialen einer Lehrkraft ohne Anreden.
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
 * Prüft, ob die Rollenbezeichnung über eine reguläre Klassenleitung hinausgeht
 * (z. B. „Konrektorin“ oder „BiSS-Ansprechperson“).
 */
function getSecondaryRoleLabel(roleTitle: string): string | null {
    const trimmed = roleTitle.trim();
    if (/^Klassenlehrer(in)?$/i.test(trimmed)) {
        return null;
    }
    const extraMatch = trimmed.match(/Klassenlehrer(?:in)?\s*[&·]\s*(.+)$/i);
    if (extraMatch?.[1]) {
        return extraMatch[1].trim();
    }
    return trimmed;
}

/**
 * Moderne, jahrgangsweise strukturierte Klassenübersicht für „Unsere Klassen“.
 */
export function UnsereKlassenView({
    page,
    people,
    renderExtraBlocks,
}: UnsereKlassenViewProps): ReactElement {
    const { rubriken } = usePage<SharedInertiaProps>().props;
    const [activeGrade, setActiveGrade] = useState<number | "all">("all");

    const introIndex = page.content.findIndex(
        (block) => block.type === "rich_text",
    );

    const extraBlocks = useMemo(
        () =>
            page.content.filter(
                (block, idx) =>
                    idx !== introIndex && block.type !== "people_list",
            ),
        [page.content, introIndex],
    );

    const { classGroups, specialistTeachers, classTeacherCount } =
        useMemo(() => {
            const postCounts = new Map<string, number>();
            for (const entry of rubriken?.classes ?? []) {
                postCounts.set(entry.name.trim().toLowerCase(), entry.count);
            }

            const grouped = new Map<string, ClassGroupItem>();
            const specialists: PersonItem[] = [];
            const assignedTeacherIds = new Set<number>();

            // Alle aktiven Personen durchsuchen (auch Schulleitung wie Konrektorin mit Klassenleitung)
            for (const person of people) {
                const classMatch = person.className
                    ? CLASS_PATTERN.exec(person.className.trim())
                    : null;

                if (classMatch) {
                    const grade = Number(classMatch[1]);
                    const letter = classMatch[2].toLowerCase();
                    const code = `${grade}${letter}`;
                    const label = `Klasse ${code}`;
                    const animalName = classMatch[3]?.trim() || null;

                    const existing = grouped.get(code);
                    if (existing) {
                        if (
                            !existing.teachers.some(
                                (teacher) => teacher.id === person.id,
                            )
                        ) {
                            existing.teachers.push(person);
                        }
                        if (!existing.animalName && animalName) {
                            existing.animalName = animalName;
                        }
                    } else {
                        grouped.set(code, {
                            code,
                            grade,
                            letter,
                            label,
                            animalName,
                            teachers: [person],
                            postsCount:
                                postCounts.get(label.toLowerCase()) ?? 0,
                        });
                    }
                    assignedTeacherIds.add(person.id);
                } else if (person.group === "kollegium") {
                    specialists.push(person);
                }
            }

            const sortedClasses = Array.from(grouped.values()).sort((a, b) => {
                if (a.grade !== b.grade) {
                    return a.grade - b.grade;
                }
                return a.letter.localeCompare(b.letter);
            });

            return {
                classGroups: sortedClasses,
                specialistTeachers: specialists,
                classTeacherCount: assignedTeacherIds.size,
            };
        }, [people, rubriken]);

    const availableGrades = useMemo(() => {
        const grades = new Set<number>();
        for (const item of classGroups) {
            grades.add(item.grade);
        }
        return Array.from(grades).sort((a, b) => a - b);
    }, [classGroups]);

    const gradeSections = useMemo(() => {
        return availableGrades
            .filter((grade) => activeGrade === "all" || grade === activeGrade)
            .map((grade) => ({
                grade,
                classes: classGroups.filter((item) => item.grade === grade),
            }));
    }, [availableGrades, classGroups, activeGrade]);

    return (
        <div className="space-y-6 sm:space-y-8">
            {/* Hero Header */}
            <header className="relative overflow-hidden rounded-3xl border border-brand-200/80 bg-white shadow-md shadow-brand-900/5">
                <div
                    className="h-1.5 w-full bg-gradient-to-r from-brand-600 via-brand-500 to-emerald-400"
                    aria-hidden="true"
                />

                <div className="p-6 sm:p-9">
                    <div className="max-w-3xl">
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
                                    d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342"
                                />
                            </svg>
                            <span>Unsere Schule · Jahrgangsstufen 1 – 4</span>
                        </div>

                        <h1 className="mt-3 text-2xl sm:text-4xl font-extrabold tracking-tight text-slate-900">
                            {page.title}
                        </h1>

                        <p className="mt-3 text-sm sm:text-base leading-relaxed text-slate-600">
                            {page.summary ||
                                "Alle Grundschulklassen der Mühlmattenschule mit ihren Klassentieren und Klassenleitungen im Überblick."}
                        </p>
                    </div>

                    <div className="mt-6 flex flex-wrap gap-2.5 border-t border-slate-100 pt-5">
                        <span className="inline-flex items-center gap-2 rounded-xl bg-slate-50 px-3.5 py-2 text-xs font-bold text-slate-800 ring-1 ring-slate-200/90">
                            <span
                                className="h-2 w-2 rounded-full bg-brand-500"
                                aria-hidden="true"
                            />
                            {classGroups.length} Klassen
                        </span>
                        <span className="inline-flex items-center gap-2 rounded-xl bg-slate-50 px-3.5 py-2 text-xs font-bold text-slate-800 ring-1 ring-slate-200/90">
                            <span
                                className="h-2 w-2 rounded-full bg-emerald-500"
                                aria-hidden="true"
                            />
                            {availableGrades.length || 4} Jahrgangsstufen
                        </span>
                        <span className="inline-flex items-center gap-2 rounded-xl bg-slate-50 px-3.5 py-2 text-xs font-bold text-slate-800 ring-1 ring-slate-200/90">
                            <span
                                className="h-2 w-2 rounded-full bg-amber-400"
                                aria-hidden="true"
                            />
                            {classTeacherCount} Klassenlehrkräfte
                        </span>
                    </div>
                </div>
            </header>

            {/* Jahrgangsstufen-Filter */}
            {availableGrades.length > 0 && (
                <div className="rounded-2xl border border-slate-200/90 bg-white p-2.5 sm:p-3 shadow-2xs">
                    <div
                        className="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5 sm:flex-wrap"
                        role="tablist"
                        aria-label="Jahrgangsstufe filtern"
                    >
                        <button
                            type="button"
                            role="tab"
                            aria-selected={activeGrade === "all"}
                            onClick={() => setActiveGrade("all")}
                            className={`inline-flex shrink-0 min-h-11 items-center rounded-xl px-4 py-2 text-xs sm:text-sm font-bold transition cursor-pointer ${
                                activeGrade === "all"
                                    ? "bg-slate-900 text-white shadow-xs"
                                    : "bg-slate-100/90 text-slate-700 ring-1 ring-slate-200/80 hover:bg-slate-200/80"
                            }`}
                        >
                            Alle Jahrgänge
                        </button>

                        {availableGrades.map((grade) => {
                            const isActive = activeGrade === grade;
                            const theme =
                                GRADE_THEMES[grade] ?? GRADE_THEMES[1];
                            return (
                                <button
                                    key={grade}
                                    type="button"
                                    role="tab"
                                    aria-selected={isActive}
                                    onClick={() => setActiveGrade(grade)}
                                    className={`inline-flex shrink-0 min-h-11 items-center gap-2 rounded-xl px-4 py-2 text-xs sm:text-sm font-bold transition cursor-pointer ${
                                        isActive
                                            ? theme.tabActive
                                            : theme.tabInactive
                                    }`}
                                >
                                    <span
                                        className={`h-2 w-2 shrink-0 rounded-full ${
                                            isActive
                                                ? grade === 4
                                                    ? "bg-slate-950/70"
                                                    : "bg-white/90"
                                                : grade === 4
                                                  ? "bg-amber-500"
                                                  : theme.accentBar
                                        }`}
                                        aria-hidden="true"
                                    />
                                    <span>Jahrgang {grade}</span>
                                </button>
                            );
                        })}
                    </div>
                </div>
            )}

            {/* Jahrgangsabschnitte & Klassenkarten */}
            <div className="space-y-8 sm:space-y-10">
                {gradeSections.map((section, sectionIdx) => {
                    const theme =
                        GRADE_THEMES[section.grade] ?? GRADE_THEMES[1];
                    return (
                        <Reveal
                            key={section.grade}
                            as="section"
                            variant="fade-up"
                            delay={Math.min(sectionIdx, 2) * 50}
                            className="space-y-4"
                        >
                            <div className="flex items-center gap-3">
                                <span
                                    className={`h-6 w-1.5 shrink-0 rounded-full ${theme.accentBar}`}
                                    aria-hidden="true"
                                />
                                <h2 className="text-lg sm:text-2xl font-extrabold text-slate-900">
                                    Jahrgangsstufe {section.grade}
                                </h2>
                            </div>

                            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                                {section.classes.map((cls) => (
                                    <article
                                        key={cls.code}
                                        className="flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md"
                                    >
                                        <div
                                            className={`h-1.5 w-full ${theme.accentBar}`}
                                            aria-hidden="true"
                                        />

                                        <div className="flex-1 p-5 flex flex-col gap-4">
                                            <div className="flex items-center gap-3.5">
                                                <div
                                                    className={`flex h-13 w-13 shrink-0 items-center justify-center rounded-2xl text-lg font-extrabold tracking-tight ${theme.codeBadge}`}
                                                >
                                                    {cls.code}
                                                </div>
                                                <div className="min-w-0 flex-1">
                                                    <h3 className="text-base sm:text-lg font-extrabold text-slate-900 leading-snug break-words">
                                                        {cls.animalName ||
                                                            cls.label}
                                                    </h3>
                                                    {cls.animalName && (
                                                        <p className="mt-0.5 text-xs font-semibold text-slate-500">
                                                            {cls.label}
                                                        </p>
                                                    )}
                                                </div>
                                            </div>

                                            <div className="border-t border-slate-100 pt-3.5 space-y-2.5">
                                                <p className="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                                    Klassenleitung
                                                </p>
                                                <ul className="space-y-3">
                                                    {cls.teachers.map(
                                                        (teacher) => {
                                                            const secondaryRole =
                                                                getSecondaryRoleLabel(
                                                                    teacher.roleTitle,
                                                                );
                                                            return (
                                                                <li
                                                                    key={
                                                                        teacher.id
                                                                    }
                                                                    className="flex items-center gap-3 rounded-xl bg-slate-50/80 px-3 py-2.5 ring-1 ring-slate-200/60"
                                                                >
                                                                    {teacher.avatarUrl ? (
                                                                        <img
                                                                            src={
                                                                                teacher.avatarUrl
                                                                            }
                                                                            alt=""
                                                                            loading="lazy"
                                                                            className="h-10 w-10 shrink-0 rounded-full object-cover object-top ring-1 ring-slate-200"
                                                                        />
                                                                    ) : (
                                                                        <span
                                                                            className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br text-xs font-extrabold ring-1 ${theme.teacherAvatar}`}
                                                                            aria-hidden="true"
                                                                        >
                                                                            {getInitials(
                                                                                teacher.name,
                                                                            )}
                                                                        </span>
                                                                    )}
                                                                    <div className="min-w-0 flex-1">
                                                                        <p className="text-sm font-bold text-slate-900 leading-snug truncate">
                                                                            {
                                                                                teacher.name
                                                                            }
                                                                        </p>
                                                                        {secondaryRole && (
                                                                            <p className="mt-0.5 text-[11px] font-semibold text-brand-700 leading-snug">
                                                                                {
                                                                                    secondaryRole
                                                                                }
                                                                            </p>
                                                                        )}
                                                                    </div>
                                                                </li>
                                                            );
                                                        },
                                                    )}
                                                </ul>
                                            </div>
                                        </div>

                                        {cls.postsCount > 0 && (
                                            <Link
                                                href={`/aktuelles?klasse=${encodeURIComponent(cls.label)}`}
                                                className={`flex items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-3 text-xs font-bold text-slate-700 transition ${theme.linkHover}`}
                                            >
                                                <span>
                                                    Beiträge der {cls.label} (
                                                    {cls.postsCount})
                                                </span>
                                                <svg
                                                    className="h-3.5 w-3.5 shrink-0"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                    strokeWidth="2.2"
                                                    aria-hidden="true"
                                                >
                                                    <path
                                                        strokeLinecap="round"
                                                        strokeLinejoin="round"
                                                        d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"
                                                    />
                                                </svg>
                                            </Link>
                                        )}
                                    </article>
                                ))}
                            </div>
                        </Reveal>
                    );
                })}
            </div>

            {/* Fachlehrkräfte & Referendariat */}
            {activeGrade === "all" && specialistTeachers.length > 0 && (
                <Reveal as="section" variant="fade-up" className="space-y-4">
                    <div className="flex items-center gap-3">
                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-500/15">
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
                                    d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"
                                />
                            </svg>
                        </span>
                        <h2 className="text-lg sm:text-2xl font-extrabold text-slate-900">
                            Fachlehrkräfte &amp; Referendariat
                        </h2>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                        {specialistTeachers.map((person) => {
                            const isReferendariat = /referendar/i.test(
                                person.roleTitle,
                            );
                            return (
                                <article
                                    key={person.id}
                                    className="flex min-h-[156px] flex-col justify-between overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-md"
                                >
                                    <div>
                                        <div
                                            className={`h-1.5 w-full ${
                                                isReferendariat
                                                    ? "bg-amber-400"
                                                    : "bg-slate-700"
                                            }`}
                                            aria-hidden="true"
                                        />
                                        <div className="flex items-center gap-3.5 p-5">
                                            <span
                                                className={`flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-sm font-extrabold ring-1 ${
                                                    isReferendariat
                                                        ? "bg-amber-50 text-amber-900 ring-amber-500/30"
                                                        : "bg-slate-100 text-slate-800 ring-slate-200/90"
                                                }`}
                                                aria-hidden="true"
                                            >
                                                {getInitials(person.name)}
                                            </span>
                                            <h3 className="min-w-0 flex-1 text-base font-extrabold text-slate-900 leading-snug break-words">
                                                {person.name}
                                            </h3>
                                        </div>
                                    </div>

                                    <div className="border-t border-slate-100 bg-slate-50/60 px-5 py-3">
                                        <span
                                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 ${
                                                isReferendariat
                                                    ? "bg-amber-50 text-amber-900 ring-amber-500/30"
                                                    : "bg-slate-100 text-slate-700 ring-slate-200/90"
                                            }`}
                                        >
                                            <span
                                                className={`h-1.5 w-1.5 rounded-full ${
                                                    isReferendariat
                                                        ? "bg-amber-500"
                                                        : "bg-slate-500"
                                                }`}
                                                aria-hidden="true"
                                            />
                                            {person.roleTitle}
                                        </span>
                                    </div>
                                </article>
                            );
                        })}
                    </div>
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
