import type { AnnouncementItem } from '@/types/school';
import { Link } from '@inertiajs/react';
import { useCallback, useMemo, useState, type ReactElement } from 'react';

export interface AnnouncementBannerProps {
    announcements: AnnouncementItem[];
}

const STORAGE_KEY = 'mms_dismissed_announcement_banners_v1';

/**
 * Erzeugt eine eindeutige Signatur für eine Info-Ankündigung, damit das Banner automatisch
 * wieder erscheint, sobald im Admin-Panel ein neuer Hinweis erstellt oder geändert wird.
 */
function getBannerSignature(item: AnnouncementItem): string {
    return `${item.id}:${item.level}:${item.text}:${item.linkUrl ?? ''}:${item.linkLabel ?? ''}`;
}

/**
 * Liest bereits geschlossene Banner-Signaturen aus dem SessionStorage.
 */
function readDismissedSignatures(): Set<string> {
    if (typeof window === 'undefined') {
        return new Set<string>();
    }

    try {
        const raw = window.sessionStorage.getItem(STORAGE_KEY);
        if (!raw) {
            return new Set<string>();
        }
        const parsed: unknown = JSON.parse(raw);
        if (Array.isArray(parsed)) {
            return new Set<string>(parsed.filter((entry): entry is string => typeof entry === 'string'));
        }
    } catch {
        // SessionStorage nicht verfügbar oder ungültiges Format
    }

    return new Set<string>();
}

/**
 * Speichert geschlossene Banner-Signaturen im SessionStorage, damit ausgeblendete Hinweise
 * während derselben Sitzung nicht erneut erscheinen.
 */
function writeDismissedSignatures(signatures: Iterable<string>): void {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify(Array.from(signatures)));
    } catch {
        // Ignorieren (z. B. im privaten Modus blockiert)
    }
}

/**
 * Prüft, ob eine Ziel-URL extern ist (http/https), damit externe Links regulär
 * über ein Anchor-Element statt über Inertia-Navigation geöffnet werden.
 */
function isExternalUrl(url: string): boolean {
    return /^https?:\/\//i.test(url);
}

/**
 * Dezentes, nicht-blockierendes Hinweis-Banner für allgemeine Schulankündigungen (`level === 'info'`).
 * Hält den Hauptinhalt auf Mobilgeräten und Desktop beim ersten Laden sofort sichtbar
 * (Google Intrusive Interstitial-konform) und erlaubt das barrierefreie Schließen pro Hinweis.
 */
export function AnnouncementBanner({ announcements }: AnnouncementBannerProps): ReactElement | null {
    const infoAnnouncements = useMemo(
        () => announcements.filter((item) => item.level === 'info'),
        [announcements],
    );

    const [dismissedSignatures, setDismissedSignatures] = useState<Set<string>>(() =>
        readDismissedSignatures(),
    );

    const visibleAnnouncements = useMemo(
        () => infoAnnouncements.filter((item) => !dismissedSignatures.has(getBannerSignature(item))),
        [infoAnnouncements, dismissedSignatures],
    );

    const handleDismiss = useCallback((item: AnnouncementItem): void => {
        const signature = getBannerSignature(item);
        setDismissedSignatures((previous) => {
            const next = new Set(previous);
            next.add(signature);
            writeDismissedSignatures(next);
            return next;
        });
    }, []);

    if (visibleAnnouncements.length === 0) {
        return null;
    }

    return (
        <section
            role="region"
            aria-label="Aktuelle Schulhinweise"
            aria-live="polite"
            className="border-b border-brand-200/90 bg-gradient-to-r from-brand-50 via-white to-brand-50/90 text-slate-900"
        >
            <div className="mx-auto max-w-[1440px] divide-y divide-brand-200/70 px-4 sm:px-6 lg:px-10">
                {visibleAnnouncements.map((item) => (
                    <div
                        key={item.id}
                        className="flex items-center justify-between gap-3 py-2.5 sm:py-3"
                    >
                        <div className="flex min-w-0 flex-1 flex-wrap items-center gap-x-3 gap-y-1.5 sm:flex-nowrap">
                            <span
                                aria-hidden="true"
                                className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-white shadow-2xs"
                            >
                                <svg
                                    className="h-4 w-4"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    strokeWidth="2.1"
                                >
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"
                                    />
                                </svg>
                            </span>

                            <div className="flex min-w-0 flex-1 flex-wrap items-center gap-x-3 gap-y-1">
                                <span className="inline-flex shrink-0 items-center rounded-md bg-brand-100 px-2 py-0.5 text-[11px] font-extrabold uppercase tracking-wider text-brand-800 ring-1 ring-brand-500/20">
                                    Hinweis
                                </span>
                                <p className="min-w-0 text-sm font-semibold leading-snug text-slate-900 break-words">
                                    {item.text}
                                </p>
                            </div>

                            {item.linkUrl &&
                                (isExternalUrl(item.linkUrl) ? (
                                    <a
                                        href={item.linkUrl}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-lg bg-brand-700 px-3 py-1.5 text-xs font-extrabold text-white shadow-2xs transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700"
                                    >
                                        <span>{item.linkLabel || 'Mehr erfahren'}</span>
                                        <span aria-hidden="true">→</span>
                                    </a>
                                ) : (
                                    <Link
                                        href={item.linkUrl}
                                        className="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-lg bg-brand-700 px-3 py-1.5 text-xs font-extrabold text-white shadow-2xs transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700"
                                    >
                                        <span>{item.linkLabel || 'Mehr erfahren'}</span>
                                        <span aria-hidden="true">→</span>
                                    </Link>
                                ))}
                        </div>

                        <button
                            type="button"
                            onClick={() => handleDismiss(item)}
                            aria-label="Hinweis schließen"
                            title="Hinweis schließen"
                            className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-slate-600 transition hover:bg-brand-100 hover:text-brand-900 focus-visible:outline-2 focus-visible:outline-brand-700 cursor-pointer"
                        >
                            <svg
                                className="h-5 w-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                strokeWidth="2.2"
                                aria-hidden="true"
                            >
                                <path
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>
                ))}
            </div>
        </section>
    );
}
