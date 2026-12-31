import { BackButton } from '@/components/back-button';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { PhotoLightbox, type LightboxImageItem } from '@/components/photo-lightbox';
import { PostMediaCard, type PostLayoutPhoto } from '@/components/post-media-card';
import { Reveal } from '@/components/reveal';
import { SiteLayout } from '@/layouts/site-layout';
import type { CategorySummary, GalleryPhotoItem } from '@/types/school';
import { Link } from '@inertiajs/react';
import { useState, type MouseEvent, type ReactElement } from 'react';

export type PostLayoutMode =
    | 'split_editorial'
    | 'stack_gallery'
    | 'document_showcase'
    | 'text_only';

export interface PostLayoutData {
    mode: PostLayoutMode;
    bodyHtml: string;
    photos: PostLayoutPhoto[];
}

/**
 * Extrahiert eingebettete <img>-Tags aus dem Beitrags-HTML für die Lightbox.
 */
function extractInlinePostImages(html: string, fallbackAlt: string): LightboxImageItem[] {
    if (!html) {
        return [];
    }
    const results: LightboxImageItem[] = [];
    const regex = /<img\b[^>]*?\bsrc=["']([^"']+)["'][^>]*>/gi;
    let match: RegExpExecArray | null;
    while ((match = regex.exec(html)) !== null) {
        const url = match[1]?.trim();
        if (!url) {
            continue;
        }
        const altMatch = /\balt=["']([^"']*)["']/i.exec(match[0]);
        const alt = altMatch?.[1]?.trim() || fallbackAlt;
        results.push({ url, alt });
    }
    return results;
}

/**
 * Prüft, ob ein Link-Ziel direkt auf eine Bilddatei verweist.
 */
function isImageLinkHref(href: string): boolean {
    const cleanPath = href.split(/[?#]/)[0] ?? '';
    return /\.(jpe?g|png|webp|gif)$/i.test(cleanPath);
}

export interface PostShowProps {
    post: {
        id: number;
        title: string;
        slug: string;
        excerpt: string | null;
        body: string;
        className: string | null;
        publishedAt: string | null;
        publishedAtIso?: string | null;
        authorName: string | null;
        adminMeta?: {
            authorName: string;
            publishedAtFull: string | null;
            updatedAtFull: string | null;
            editUrl: string;
        } | null;
        coverUrl: string | null;
        category: CategorySummary | null;
        galleryPhotos?: GalleryPhotoItem[];
        layout?: PostLayoutData;
        linkedAlbum: {
            title: string;
            slug: string;
            photosCount: number;
        } | null;
    };
}

/**
 * Detailansicht eines einzelnen Beitrags mit adaptivem Editorial-Layout (Split, Galerie,
 * Dokumentansicht oder reiner Text), integrierter Fotostrecke (Lightbox) und optionaler
 * Verknüpfung zum Fotoalbum.
 */
export default function PostShowPage({ post }: PostShowProps): ReactElement {
    const [activeLightboxIndex, setActiveLightboxIndex] = useState<number | null>(null);
    const galleryPhotos = post.galleryPhotos ?? [];

    const fallbackLayout: PostLayoutData = {
        mode: post.coverUrl ? 'split_editorial' : 'text_only',
        bodyHtml: post.body,
        photos: post.coverUrl
            ? [
                  {
                      url: post.coverUrl,
                      alt: post.title,
                      caption: null,
                      width: null,
                      height: null,
                      orientation: 'landscape',
                      isSmall: false,
                      linkUrl: null,
                      linkType: 'none',
                  },
              ]
            : [],
    };
    const layout = post.layout ?? fallbackLayout;
    const hasBodyHtml = layout.bodyHtml.trim() !== '';
    const hasLayoutPhotos = layout.photos.length > 0;
    const hasCardBody = hasBodyHtml || hasLayoutPhotos;
    const totalVisiblePhotos = layout.photos.length + galleryPhotos.length;

    const lightboxImages: LightboxImageItem[] = [];
    for (const photo of layout.photos) {
        if (photo.linkType !== 'none') {
            continue;
        }
        if (!lightboxImages.some((existing) => existing.url === photo.url)) {
            lightboxImages.push({
                url: photo.url,
                alt: photo.caption || photo.alt || post.title,
            });
        }
    }
    for (const inlineImg of extractInlinePostImages(layout.bodyHtml, post.title)) {
        if (!lightboxImages.some((existing) => existing.url === inlineImg.url)) {
            lightboxImages.push(inlineImg);
        }
    }
    for (const photo of galleryPhotos) {
        if (!lightboxImages.some((existing) => existing.url === photo.largeUrl)) {
            lightboxImages.push({
                url: photo.largeUrl,
                alt: photo.alt,
            });
        }
    }

    const openImageUrlInLightbox = (url: string): void => {
        const normalizedTarget = url.replace(/^https?:\/\/[^/]+/i, '');
        const idx = lightboxImages.findIndex(
            (img) => img.url === url || img.url === normalizedTarget,
        );
        if (idx !== -1) {
            setActiveLightboxIndex(idx);
        }
    };

    const handlePostBodyClick = (event: MouseEvent<HTMLDivElement>): void => {
        const target = event.target as HTMLElement | null;
        if (!target) {
            return;
        }
        const imgEl = target.closest('img');
        if (!imgEl) {
            return;
        }
        const parentLink = imgEl.closest('a');
        if (parentLink) {
            const href = parentLink.getAttribute('href')?.trim() ?? '';
            if (href !== '' && !isImageLinkHref(href)) {
                return;
            }
        }
        const rawSrc = imgEl.getAttribute('src') || imgEl.src;
        if (rawSrc) {
            event.preventDefault();
            openImageUrlInLightbox(rawSrc);
        }
    };

    const renderBodyContent = (): ReactElement | null => {
        if (!hasCardBody) {
            return null;
        }

        if (layout.mode === 'split_editorial') {
            const isSinglePhoto = layout.photos.length === 1;
            return (
                <div className="grid gap-7 lg:gap-10 lg:grid-cols-12 lg:items-start">
                    <div
                        className={`min-w-0 lg:col-span-7 ${
                            isSinglePhoto ? 'order-2 lg:order-1' : 'order-1'
                        }`}
                    >
                        <div
                            onClick={handlePostBodyClick}
                            className="prose-school prose-school-editorial text-sm sm:text-base text-slate-800"
                            dangerouslySetInnerHTML={{ __html: layout.bodyHtml }}
                        />
                    </div>

                    <aside
                        className={`lg:col-span-5 lg:sticky lg:top-24 ${
                            isSinglePhoto ? 'order-1 lg:order-2' : 'order-2'
                        }`}
                    >
                        <div
                            className={
                                layout.photos.length > 1
                                    ? 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-4 sm:gap-5'
                                    : ''
                            }
                        >
                            {layout.photos.map((photo, idx) => (
                                <Reveal key={`${photo.url}-${idx}`} variant="zoom-in" delay={idx * 60}>
                                    <PostMediaCard
                                        photo={photo}
                                        variant="rail"
                                        onOpenLightbox={openImageUrlInLightbox}
                                    />
                                </Reveal>
                            ))}
                        </div>
                    </aside>
                </div>
            );
        }

        if (layout.mode === 'stack_gallery') {
            const allUniformLandscape = layout.photos.every(
                (photo) => photo.orientation === 'landscape' && !photo.isSmall,
            );
            const gridColsClass =
                layout.photos.length === 2
                    ? 'sm:grid-cols-2'
                    : 'sm:grid-cols-2 lg:grid-cols-3';

            return (
                <div>
                    {hasBodyHtml && (
                        <div
                            onClick={handlePostBodyClick}
                            className="prose-school prose-school-editorial max-w-3xl text-sm sm:text-base text-slate-800"
                            dangerouslySetInnerHTML={{ __html: layout.bodyHtml }}
                        />
                    )}
                    <div
                        className={`${hasBodyHtml ? 'mt-6 ' : ''}grid gap-4 sm:gap-5 ${gridColsClass}`}
                    >
                        {layout.photos.map((photo, idx) => (
                            <Reveal
                                key={`${photo.url}-${idx}`}
                                variant="zoom-in"
                                delay={Math.min(idx, 6) * 45}
                            >
                                <PostMediaCard
                                    photo={photo}
                                    variant="grid"
                                    uniformLandscape={allUniformLandscape}
                                    onOpenLightbox={openImageUrlInLightbox}
                                />
                            </Reveal>
                        ))}
                    </div>
                </div>
            );
        }

        if (layout.mode === 'document_showcase') {
            const docWrapperClass =
                layout.photos.length === 1
                    ? 'mx-auto max-w-3xl'
                    : layout.photos.length === 2
                      ? 'grid gap-5 sm:grid-cols-2'
                      : 'grid gap-5 sm:grid-cols-2 lg:grid-cols-3';

            return (
                <div>
                    {hasBodyHtml && (
                        <div
                            onClick={handlePostBodyClick}
                            className="prose-school mb-6 rounded-2xl border border-brand-200/80 bg-brand-50/55 px-4 sm:px-5 py-3.5 text-sm text-slate-800"
                            dangerouslySetInnerHTML={{ __html: layout.bodyHtml }}
                        />
                    )}
                    <div className={docWrapperClass}>
                        {layout.photos.map((photo, idx) => (
                            <Reveal key={`${photo.url}-${idx}`} variant="zoom-in" delay={idx * 60}>
                                <PostMediaCard
                                    photo={photo}
                                    variant="document"
                                    onOpenLightbox={openImageUrlInLightbox}
                                />
                            </Reveal>
                        ))}
                    </div>
                </div>
            );
        }

        return (
            <div
                onClick={handlePostBodyClick}
                className="prose-school prose-school-editorial max-w-4xl text-sm sm:text-base text-slate-800"
                dangerouslySetInnerHTML={{ __html: layout.bodyHtml }}
            />
        );
    };

    return (
        <SiteLayout>
            <article className="mx-auto max-w-6xl px-4 sm:px-6 py-7 sm:py-10">
                <Breadcrumbs />

                <BackButton href="/aktuelles" label="Zurück zur Übersicht" />

                <div className="mt-4 overflow-hidden rounded-2xl sm:rounded-3xl border border-slate-200/90 bg-white shadow-2xs">
                    <header className="border-t-4 border-brand-500 border-b border-slate-100 bg-gradient-to-br from-brand-50/55 via-white to-white px-5 sm:px-8 md:px-10 pt-6 sm:pt-7 pb-5 sm:pb-6">
                        <div className="flex flex-wrap items-center gap-2 text-xs font-semibold">
                            {post.category && (
                                <Link
                                    href={`/aktuelles?kategorie=${encodeURIComponent(post.category.slug)}`}
                                    className="rounded-full bg-brand-100 px-3 py-1 text-brand-800 transition hover:bg-brand-200"
                                >
                                    {post.category.name}
                                </Link>
                            )}
                            {post.className && (
                                <Link
                                    href={`/aktuelles?klasse=${encodeURIComponent(post.className)}`}
                                    className="rounded-full bg-amber-400 px-3 py-1 text-slate-950 transition hover:bg-amber-300"
                                >
                                    {post.className}
                                </Link>
                            )}
                            {post.publishedAt && (
                                <span className="inline-flex items-center gap-1.5 px-1 text-slate-500">
                                    <svg
                                        className="h-3.5 w-3.5 text-brand-600"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        strokeWidth="1.9"
                                        aria-hidden="true"
                                    >
                                        <path
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"
                                        />
                                    </svg>
                                    <time dateTime={post.publishedAtIso ?? undefined}>
                                        Veröffentlicht am {post.publishedAt}
                                    </time>
                                </span>
                            )}
                            {totalVisiblePhotos > 0 && (
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-slate-600">
                                    <svg
                                        className="h-3.5 w-3.5 text-brand-600"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        strokeWidth="1.9"
                                        aria-hidden="true"
                                    >
                                        <path
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"
                                        />
                                        <path
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"
                                        />
                                    </svg>
                                    <span>
                                        {totalVisiblePhotos}{' '}
                                        {totalVisiblePhotos === 1 ? 'Foto' : 'Fotos'}
                                    </span>
                                </span>
                            )}
                        </div>

                        <h1 className="mt-3 text-2xl sm:text-3xl md:text-[2.15rem] font-extrabold tracking-tight text-slate-900 leading-[1.2] break-words hyphens-auto">
                            {post.title}
                        </h1>

                        {post.adminMeta && (
                            <div className="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-brand-200 bg-brand-50/80 px-3.5 py-2 text-xs text-brand-900">
                                <span>
                                    <strong>Admin-Info:</strong> Verfasst von{' '}
                                    <span className="font-bold">{post.adminMeta.authorName}</span>
                                    {post.adminMeta.publishedAtFull &&
                                        ` · Veröffentlicht: ${post.adminMeta.publishedAtFull} Uhr`}
                                    {post.adminMeta.updatedAtFull &&
                                        ` · Aktualisiert: ${post.adminMeta.updatedAtFull} Uhr`}
                                </span>
                                <a
                                    href={post.adminMeta.editUrl}
                                    className="font-bold text-brand-700 underline hover:text-brand-900"
                                >
                                    Im Adminbereich bearbeiten →
                                </a>
                            </div>
                        )}
                    </header>

                    {hasCardBody && (
                        <div className="px-5 sm:px-8 md:px-10 py-6 sm:py-8 md:py-9">
                            {renderBodyContent()}
                        </div>
                    )}
                </div>

                {galleryPhotos.length > 0 && (
                    <section className="mt-6 sm:mt-8 rounded-2xl sm:rounded-3xl border border-slate-200/90 bg-white p-5 sm:p-6 md:p-8 shadow-2xs">
                        <div className="mb-4 flex items-center justify-between gap-2">
                            <div className="flex items-center gap-3">
                                <span
                                    className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-500/15"
                                    aria-hidden="true"
                                >
                                    <svg
                                        className="h-5 w-5"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        strokeWidth="1.8"
                                    >
                                        <path
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"
                                        />
                                        <path
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"
                                        />
                                    </svg>
                                </span>
                                <div>
                                    <span className="text-xs font-extrabold uppercase tracking-wider text-brand-700">
                                        Fotostrecke zum Beitrag
                                    </span>
                                    <h2 className="text-lg sm:text-xl font-extrabold text-slate-900">
                                        Bilder & Impressionen ({galleryPhotos.length} Fotos)
                                    </h2>
                                </div>
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 sm:gap-4">
                            {galleryPhotos.map((photo) => (
                                <button
                                    key={photo.id}
                                    type="button"
                                    onClick={() => openImageUrlInLightbox(photo.largeUrl)}
                                    className="group relative aspect-[4/3] overflow-hidden rounded-xl border border-slate-200 bg-slate-100 shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-400 hover:shadow-md cursor-zoom-in"
                                >
                                    <img
                                        src={photo.thumbUrl}
                                        alt={photo.alt}
                                        loading="lazy"
                                        decoding="async"
                                        className="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                    />
                                    <span
                                        className="touch-zoom-hint pointer-events-none absolute right-2 bottom-2 sm:right-2.5 sm:bottom-2.5 inline-flex items-center gap-1 rounded-lg bg-slate-900/75 px-1.5 sm:px-2 py-1.5 sm:py-1 text-[11px] font-semibold text-white opacity-90 sm:opacity-0 shadow-sm backdrop-blur-xs transition duration-200 sm:group-hover:opacity-100"
                                        aria-hidden="true"
                                    >
                                        <svg
                                            className="h-3.5 w-3.5 sm:h-3 sm:w-3"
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
                                </button>
                            ))}
                        </div>
                    </section>
                )}

                {post.linkedAlbum && (
                    <div className="mt-6 sm:mt-8 rounded-2xl sm:rounded-3xl border border-brand-200 bg-brand-50 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div className="flex items-center gap-3.5">
                            <span
                                className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-brand-700 ring-1 ring-brand-500/15"
                                aria-hidden="true"
                            >
                                <svg
                                    className="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                >
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"
                                    />
                                </svg>
                            </span>
                            <div>
                                <p className="text-xs font-bold uppercase tracking-wider text-brand-700">
                                    Zugehöriges Fotoalbum ({post.linkedAlbum.photosCount} Fotos)
                                </p>
                                <p className="mt-0.5 text-base sm:text-lg font-bold text-slate-900 break-words">
                                    {post.linkedAlbum.title}
                                </p>
                            </div>
                        </div>
                        <Link
                            href={`/galerie/${post.linkedAlbum.slug}`}
                            className="inline-flex min-h-11 w-full sm:w-auto items-center justify-center rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700"
                        >
                            Fotoalbum ansehen →
                        </Link>
                    </div>
                )}

                <PhotoLightbox
                    images={lightboxImages}
                    activeIndex={activeLightboxIndex}
                    onClose={() => setActiveLightboxIndex(null)}
                    onChangeIndex={setActiveLightboxIndex}
                />
            </article>
        </SiteLayout>
    );
}
