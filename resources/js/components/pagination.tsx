import { Link } from '@inertiajs/react';
import type { ReactElement } from 'react';

export interface PaginationProps {
    currentPage: number;
    lastPage: number;
    total?: number;
    prevUrl: string | null;
    nextUrl: string | null;
    buildPageHref: (page: number) => string;
    ariaLabel?: string;
    prevLabel?: string;
    prevShortLabel?: string;
    nextLabel?: string;
    nextShortLabel?: string;
    totalUnitLabel?: string;
}

/**
 * Erzeugt eine kompakte Seitenliste mit Auslassungspunkten für die Paginierung.
 */
function buildPaginationRange(currentPage: number, lastPage: number): Array<number | 'ellipsis'> {
    if (lastPage <= 7) {
        return Array.from({ length: lastPage }, (_, index) => index + 1);
    }

    const pages = new Set<number>([1, lastPage, currentPage]);
    if (currentPage - 1 > 1) {
        pages.add(currentPage - 1);
    }
    if (currentPage + 1 < lastPage) {
        pages.add(currentPage + 1);
    }
    if (currentPage <= 3) {
        pages.add(2);
        pages.add(3);
        pages.add(4);
    }
    if (currentPage >= lastPage - 2) {
        pages.add(lastPage - 1);
        pages.add(lastPage - 2);
        pages.add(lastPage - 3);
    }

    const sorted = Array.from(pages)
        .filter((page) => page >= 1 && page <= lastPage)
        .sort((a, b) => a - b);

    const range: Array<number | 'ellipsis'> = [];
    sorted.forEach((page, index) => {
        const prev = sorted[index - 1];
        if (prev !== undefined && page - prev > 1) {
            range.push('ellipsis');
        }
        range.push(page);
    });

    return range;
}

/**
 * Moderne, nummerierte Paginierungsleiste mit kompakten Auslassungspunkten,
 * responsiver Mobilanzeige und optionaler Gesamtanzahl.
 */
export function Pagination({
    currentPage,
    lastPage,
    total,
    prevUrl,
    nextUrl,
    buildPageHref,
    ariaLabel = 'Seitennavigation',
    prevLabel = 'Neuere Beiträge',
    prevShortLabel = 'Neuere',
    nextLabel = 'Ältere Beiträge',
    nextShortLabel = 'Ältere',
    totalUnitLabel = 'Beiträge',
}: PaginationProps): ReactElement | null {
    if (lastPage <= 1) {
        return null;
    }

    return (
        <nav
            aria-label={ariaLabel}
            className="mt-8 flex flex-col items-center gap-3 rounded-2xl border border-slate-200/85 bg-white px-4 py-4 sm:px-6 shadow-xs"
        >
            <div className="flex w-full items-center justify-between gap-1.5 sm:gap-2">
                {prevUrl ? (
                    <Link
                        href={prevUrl}
                        preserveScroll={false}
                        className="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 sm:px-4 py-2 text-xs sm:text-sm font-bold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-800"
                    >
                        <svg className="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2.2" aria-hidden="true">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                        </svg>
                        <span className="hidden sm:inline">{prevLabel}</span>
                        <span className="sm:hidden">{prevShortLabel}</span>
                    </Link>
                ) : (
                    <span
                        aria-disabled="true"
                        className="inline-flex min-h-11 shrink-0 cursor-not-allowed items-center gap-1.5 rounded-xl border border-slate-100 bg-slate-50/70 px-3 sm:px-4 py-2 text-xs sm:text-sm font-semibold text-slate-400"
                    >
                        <svg className="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2.2" aria-hidden="true">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                        </svg>
                        <span className="hidden sm:inline">{prevLabel}</span>
                        <span className="sm:hidden">{prevShortLabel}</span>
                    </span>
                )}

                <div className="hidden sm:flex items-center gap-1">
                    {buildPaginationRange(currentPage, lastPage).map((item, index) => {
                        if (item === 'ellipsis') {
                            return (
                                <span
                                    key={`ellipsis-${index}`}
                                    aria-hidden="true"
                                    className="px-1.5 text-sm font-bold text-slate-400 select-none"
                                >
                                    …
                                </span>
                            );
                        }

                        const isCurrent = item === currentPage;

                        return isCurrent ? (
                            <span
                                key={item}
                                aria-current="page"
                                className="inline-flex h-9 min-w-9 items-center justify-center rounded-xl bg-brand-600 px-3 text-sm font-extrabold text-white shadow-xs"
                            >
                                {item}
                            </span>
                        ) : (
                            <Link
                                key={item}
                                href={buildPageHref(item)}
                                preserveScroll={false}
                                aria-label={`Seite ${item}`}
                                className="inline-flex h-9 min-w-9 items-center justify-center rounded-xl px-3 text-sm font-bold text-slate-600 transition hover:bg-brand-50 hover:text-brand-800"
                            >
                                {item}
                            </Link>
                        );
                    })}
                </div>

                <span className="inline-flex sm:hidden items-center rounded-xl bg-brand-50 px-3 py-1.5 text-xs font-extrabold text-brand-800">
                    {currentPage} / {lastPage}
                </span>

                {nextUrl ? (
                    <Link
                        href={nextUrl}
                        preserveScroll={false}
                        className="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-xl bg-brand-600 px-3 sm:px-4 py-2 text-xs sm:text-sm font-bold text-white shadow-xs transition hover:bg-brand-700"
                    >
                        <span className="hidden sm:inline">{nextLabel}</span>
                        <span className="sm:hidden">{nextShortLabel}</span>
                        <svg className="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2.2" aria-hidden="true">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                    </Link>
                ) : (
                    <span
                        aria-disabled="true"
                        className="inline-flex min-h-11 shrink-0 cursor-not-allowed items-center gap-1.5 rounded-xl border border-slate-100 bg-slate-50/70 px-3 sm:px-4 py-2 text-xs sm:text-sm font-semibold text-slate-400"
                    >
                        <span className="hidden sm:inline">{nextLabel}</span>
                        <span className="sm:hidden">{nextShortLabel}</span>
                        <svg className="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2.2" aria-hidden="true">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                    </span>
                )}
            </div>

            <p className="text-xs font-medium text-slate-500">
                Seite <strong className="font-bold text-slate-700">{currentPage}</strong> von{' '}
                <strong className="font-bold text-slate-700">{lastPage}</strong>
                {typeof total === 'number' && (
                    <>
                        {' '}
                        · {total} {totalUnitLabel} insgesamt
                    </>
                )}
            </p>
        </nav>
    );
}
