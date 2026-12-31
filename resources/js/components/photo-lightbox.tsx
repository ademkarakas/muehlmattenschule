import { useCallback, useEffect, useRef, type ReactElement, type TouchEvent } from 'react';
import { createPortal } from 'react-dom';

export interface LightboxImageItem {
    url: string;
    alt: string;
}

export interface PhotoLightboxProps {
    images: LightboxImageItem[];
    activeIndex: number | null;
    onClose: () => void;
    onChangeIndex: (newIndex: number) => void;
}

/**
 * Moderne Vollbild-Lightbox mit Tastatursteuerung (Pfeiltasten Links/Rechts, Escape),
 * gut sichtbarem Schließen-Button (×) direkt am Bild sowie oben rechts, Klick auf den Hintergrund
 * und mobiler Touch-Swipe-Geste (Links/Rechts wischen).
 */
export function PhotoLightbox({
    images,
    activeIndex,
    onClose,
    onChangeIndex,
}: PhotoLightboxProps): ReactElement | null {
    const total = images.length;
    const touchStartX = useRef<number | null>(null);
    const touchStartY = useRef<number | null>(null);
    const dialogRef = useRef<HTMLDivElement | null>(null);
    const closeButtonRef = useRef<HTMLButtonElement | null>(null);
    const previouslyFocusedRef = useRef<HTMLElement | null>(null);

    const showPrev = useCallback((): void => {
        if (activeIndex === null || total <= 1) {
            return;
        }
        onChangeIndex((activeIndex - 1 + total) % total);
    }, [activeIndex, total, onChangeIndex]);

    const showNext = useCallback((): void => {
        if (activeIndex === null || total <= 1) {
            return;
        }
        onChangeIndex((activeIndex + 1) % total);
    }, [activeIndex, total, onChangeIndex]);

    useEffect(() => {
        if (activeIndex === null) {
            return;
        }

        if (previouslyFocusedRef.current === null && document.activeElement instanceof HTMLElement) {
            previouslyFocusedRef.current = document.activeElement;
        }

        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        closeButtonRef.current?.focus();

        const handleKeyDown = (event: KeyboardEvent): void => {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                showPrev();
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                showNext();
            } else if (event.key === 'Escape' || event.key === 'Esc') {
                event.preventDefault();
                event.stopPropagation();
                onClose();
            } else if (event.key === 'Tab' && dialogRef.current) {
                const focusables = dialogRef.current.querySelectorAll<HTMLElement>(
                    'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
                );
                if (focusables.length === 0) {
                    return;
                }
                const first = focusables[0];
                const last = focusables[focusables.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        };

        window.addEventListener('keydown', handleKeyDown, true);
        return () => {
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', handleKeyDown, true);
        };
    }, [activeIndex, showPrev, showNext, onClose]);

    useEffect(() => {
        if (activeIndex === null && previouslyFocusedRef.current) {
            previouslyFocusedRef.current.focus();
            previouslyFocusedRef.current = null;
        }
    }, [activeIndex]);

    if (activeIndex === null || !images[activeIndex]) {
        return null;
    }

    const current = images[activeIndex];

    const handleTouchStart = (event: TouchEvent<HTMLDivElement>): void => {
        const firstTouch = event.touches[0];
        if (!firstTouch) {
            return;
        }
        touchStartX.current = firstTouch.clientX;
        touchStartY.current = firstTouch.clientY;
    };

    const handleTouchEnd = (event: TouchEvent<HTMLDivElement>): void => {
        const endTouch = event.changedTouches[0];
        if (!endTouch || touchStartX.current === null || touchStartY.current === null) {
            return;
        }

        const deltaX = endTouch.clientX - touchStartX.current;
        const deltaY = endTouch.clientY - touchStartY.current;
        touchStartX.current = null;
        touchStartY.current = null;

        // Vertikales Wischen nach unten schließt die Großansicht (Swipe-to-Dismiss)
        if (deltaY > 80 && Math.abs(deltaY) > Math.abs(deltaX) * 1.4) {
            onClose();
            return;
        }

        // Horizontales Wischen erkennen (mind. 40px und stärker als vertikales Scrollen)
        if (Math.abs(deltaX) > 40 && Math.abs(deltaX) > Math.abs(deltaY)) {
            if (deltaX < 0) {
                showNext();
            } else {
                showPrev();
            }
        }
    };

    const modalContent = (
        <div
            ref={dialogRef}
            role="dialog"
            aria-modal="true"
            aria-label={current.alt || 'Großansicht'}
            className="fixed inset-0 z-[100] flex flex-col items-center justify-center bg-slate-950/92 backdrop-blur-md px-3 sm:px-8 pt-[calc(4.25rem+env(safe-area-inset-top))] pb-[calc(1rem+env(safe-area-inset-bottom))] sm:py-8 select-none cursor-zoom-out"
            onClick={onClose}
            onTouchStart={handleTouchStart}
            onTouchEnd={handleTouchEnd}
        >
            {/* Feste obere Steuerleiste (Safe-Area-kompatibel, kein Abschneiden am Bildschirmrand) */}
            <div
                onClick={(e) => e.stopPropagation()}
                className="fixed top-0 inset-x-0 z-20 flex items-center justify-between gap-3 bg-gradient-to-b from-slate-950/85 via-slate-950/45 to-transparent px-3 sm:px-6 pt-[calc(0.75rem+env(safe-area-inset-top))] pb-3 cursor-default"
            >
                {total > 1 ? (
                    <div className="rounded-full border border-white/20 bg-slate-900/80 px-3.5 py-1.5 text-xs font-extrabold text-white backdrop-blur-md tabular-nums">
                        {activeIndex + 1} / {total}
                    </div>
                ) : (
                    <span />
                )}

                <button
                    ref={closeButtonRef}
                    type="button"
                    onClick={(e) => {
                        e.stopPropagation();
                        onClose();
                    }}
                    aria-label="Foto schließen"
                    title="Schließen (Esc)"
                    className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border-2 border-white/80 bg-slate-900/90 text-white shadow-lg backdrop-blur-md transition hover:scale-105 hover:bg-brand-600 hover:border-white focus:outline-2 focus:outline-brand-400 cursor-pointer"
                >
                    <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" aria-hidden="true">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {/* Linker Pfeil-Button (Desktop & Tablet) */}
            {total > 1 && (
                <button
                    type="button"
                    onClick={(e) => {
                        e.stopPropagation();
                        showPrev();
                    }}
                    aria-label="Vorheriges Foto"
                    className="hidden sm:flex fixed left-4 lg:left-6 top-1/2 -translate-y-1/2 z-20 h-13 w-13 lg:h-14 lg:w-14 items-center justify-center rounded-full border border-white/25 bg-slate-900/75 text-white shadow-xl backdrop-blur-md transition duration-200 hover:scale-110 hover:bg-brand-600 hover:border-brand-400 focus:outline-2 focus:outline-brand-400 cursor-pointer"
                >
                    <svg
                        className="h-7 w-7 -ml-0.5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2.4"
                    >
                        <path strokeLinecap="round" strokeLinejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>
            )}

            {/* Hauptbild + Bildunterschrift */}
            <div
                className="relative flex flex-col max-h-full max-w-[96vw] sm:max-w-[82vw] items-center justify-center cursor-default"
                onClick={(e) => e.stopPropagation()}
            >
                <img
                    src={current.url}
                    alt={current.alt}
                    className="max-h-[62dvh] sm:max-h-[78dvh] max-w-[94vw] sm:max-w-[80vw] rounded-2xl bg-white/95 object-contain shadow-2xl ring-1 ring-white/20"
                />
                {current.alt && (
                    <p className="mt-3 max-w-2xl rounded-xl bg-slate-900/75 px-3.5 py-2 text-center text-xs sm:text-sm font-medium text-slate-100 backdrop-blur-xs">
                        {current.alt}
                    </p>
                )}

                {/* Kompakte mobile Steuerleiste unter dem Bild (verdeckt das Foto nicht) */}
                {total > 1 && (
                    <div className="mt-3 flex sm:hidden w-full max-w-xs items-center justify-between gap-2">
                        <button
                            type="button"
                            onClick={showPrev}
                            aria-label="Vorheriges Foto"
                            className="inline-flex min-h-11 items-center gap-1 rounded-full border border-white/25 bg-slate-900/80 px-4 text-xs font-bold text-white backdrop-blur-md active:bg-brand-600 cursor-pointer"
                        >
                            <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" aria-hidden="true">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>Zurück</span>
                        </button>
                        <span className="text-[11px] font-medium text-white/65">Wischen</span>
                        <button
                            type="button"
                            onClick={showNext}
                            aria-label="Nächstes Foto"
                            className="inline-flex min-h-11 items-center gap-1 rounded-full border border-white/25 bg-slate-900/80 px-4 text-xs font-bold text-white backdrop-blur-md active:bg-brand-600 cursor-pointer"
                        >
                            <span>Weiter</span>
                            <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" aria-hidden="true">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>
                )}
            </div>

            {/* Rechter Pfeil-Button (Desktop & Tablet) */}
            {total > 1 && (
                <button
                    type="button"
                    onClick={(e) => {
                        e.stopPropagation();
                        showNext();
                    }}
                    aria-label="Nächstes Foto"
                    className="hidden sm:flex fixed right-4 lg:right-6 top-1/2 -translate-y-1/2 z-20 h-13 w-13 lg:h-14 lg:w-14 items-center justify-center rounded-full border border-white/25 bg-slate-900/75 text-white shadow-xl backdrop-blur-md transition duration-200 hover:scale-110 hover:bg-brand-600 hover:border-brand-400 focus:outline-2 focus:outline-brand-400 cursor-pointer"
                >
                    <svg
                        className="h-7 w-7 ml-0.5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2.4"
                    >
                        <path strokeLinecap="round" strokeLinejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            )}
        </div>
    );

    if (typeof document !== 'undefined') {
        return createPortal(modalContent, document.body);
    }

    return modalContent;
}

