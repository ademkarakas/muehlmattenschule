import type { ReactElement } from 'react';

export interface PostLayoutPhoto {
    url: string;
    alt: string;
    caption: string | null;
    width: number | null;
    height: number | null;
    orientation: 'landscape' | 'portrait' | 'square';
    isSmall: boolean;
    linkUrl: string | null;
    linkType: 'none' | 'pdf' | 'video' | 'external';
}

export interface PostMediaCardProps {
    photo: PostLayoutPhoto;
    variant: 'rail' | 'grid' | 'document';
    uniformLandscape?: boolean;
    onOpenLightbox: (url: string) => void;
}

/**
 * Stellt ein einzelnes Beitragsfoto oder Dokument modern gerahmt mit passender
 * Seitenverhältnis-Logik, optionaler Bildunterschrift und Lightbox- oder Link-Aktion dar.
 */
export function PostMediaCard({
    photo,
    variant,
    uniformLandscape = false,
    onOpenLightbox,
}: PostMediaCardProps): ReactElement {
    const mediaContainerClass = (() => {
        if (variant === 'document') {
            return 'group relative flex w-full items-center justify-center bg-gradient-to-br from-brand-50/40 via-slate-50 to-white p-3 sm:p-5';
        }
        if (variant === 'rail') {
            return photo.orientation === 'portrait' || photo.isSmall
                ? 'group relative flex w-full items-center justify-center bg-gradient-to-br from-brand-50/45 via-slate-50 to-white p-3.5 sm:p-4'
                : 'group relative block w-full overflow-hidden bg-slate-100';
        }
        return uniformLandscape
            ? 'group relative block aspect-[4/3] w-full overflow-hidden bg-slate-100'
            : 'group relative flex h-[280px] sm:h-[320px] w-full items-center justify-center bg-gradient-to-br from-brand-50/40 via-slate-50 to-white p-3';
    })();

    const imageClass = (() => {
        if (variant === 'document') {
            return 'mx-auto max-h-[760px] w-auto max-w-full rounded-xl object-contain shadow-xs transition duration-300 group-hover:scale-[1.01]';
        }
        if (variant === 'rail') {
            return photo.orientation === 'portrait' || photo.isSmall
                ? 'max-h-[420px] w-auto max-w-full rounded-xl object-contain shadow-xs transition duration-300 group-hover:scale-[1.02]'
                : 'block h-auto max-h-[380px] w-full object-cover transition duration-500 group-hover:scale-[1.03]';
        }
        return uniformLandscape
            ? 'h-full w-full object-cover transition duration-300 group-hover:scale-105'
            : 'max-h-full w-auto max-w-full rounded-xl object-contain shadow-xs transition duration-300 group-hover:scale-[1.02]';
    })();

    const renderBadge = (): ReactElement => {
        if (photo.linkType === 'pdf') {
            return (
                <span className="pointer-events-none absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-lg bg-slate-900/80 px-2.5 py-1 text-[11px] font-semibold text-white shadow-sm backdrop-blur-xs">
                    <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                    <span>PDF öffnen</span>
                </span>
            );
        }

        if (photo.linkType === 'video') {
            return (
                <span className="pointer-events-none absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-lg bg-slate-900/80 px-2.5 py-1 text-[11px] font-semibold text-white shadow-sm backdrop-blur-xs">
                    <svg className="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M8 5.14v13.72a1 1 0 001.52.85l11-6.86a1 1 0 000-1.7l-11-6.86A1 1 0 008 5.14z" />
                    </svg>
                    <span>Video ansehen</span>
                </span>
            );
        }

        if (photo.linkType === 'external') {
            return (
                <span className="pointer-events-none absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-lg bg-slate-900/80 px-2.5 py-1 text-[11px] font-semibold text-white shadow-sm backdrop-blur-xs">
                    <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                    <span>Link öffnen</span>
                </span>
            );
        }

        return (
            <span
                className="touch-zoom-hint pointer-events-none absolute right-2.5 bottom-2.5 sm:right-3 sm:bottom-3 inline-flex items-center gap-1.5 rounded-lg bg-slate-900/75 px-2 sm:px-2.5 py-1.5 sm:py-1 text-[11px] font-semibold text-white opacity-90 sm:opacity-0 shadow-sm backdrop-blur-xs transition duration-200 sm:group-hover:opacity-100"
                aria-hidden="true"
            >
                <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607zM10.5 7.5v6m3-3h-6" />
                </svg>
                <span className="hidden sm:inline">Vergrößern</span>
            </span>
        );
    };

    const mediaInner = (
        <>
            <img
                src={photo.url}
                alt={photo.alt}
                loading={variant === 'document' ? 'eager' : 'lazy'}
                decoding="async"
                className={imageClass}
            />
            {photo.linkType === 'video' && (
                <span
                    className="pointer-events-none absolute inset-0 flex items-center justify-center"
                    aria-hidden="true"
                >
                    <span className="flex h-14 w-14 items-center justify-center rounded-full bg-slate-950/65 text-white ring-2 ring-white/80 backdrop-blur-xs transition duration-200 group-hover:scale-110 group-hover:bg-brand-600">
                        <svg className="h-6 w-6 ml-0.5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M8 5.14v13.72a1 1 0 001.52.85l11-6.86a1 1 0 000-1.7l-11-6.86A1 1 0 008 5.14z" />
                        </svg>
                    </span>
                </span>
            )}
            {renderBadge()}
        </>
    );

    return (
        <figure className="flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
            {photo.linkUrl && photo.linkType !== 'none' ? (
                <a
                    href={photo.linkUrl}
                    target="_blank"
                    rel="noopener noreferrer"
                    className={`${mediaContainerClass} cursor-pointer`}
                >
                    {mediaInner}
                </a>
            ) : (
                <button
                    type="button"
                    onClick={() => onOpenLightbox(photo.url)}
                    className={`${mediaContainerClass} cursor-zoom-in text-left`}
                >
                    {mediaInner}
                </button>
            )}

            {photo.caption && (
                <figcaption className="border-t border-slate-100 bg-slate-50/75 px-4 py-3 text-xs sm:text-[13px] font-medium leading-relaxed text-slate-600">
                    {photo.caption}
                </figcaption>
            )}
        </figure>
    );
}
