<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class PostContentLayout
{
    /**
     * Erzeugt aus dem Beitrags-HTML und einem optionalen Titelbild ein modernes,
     * strukturiertes Darstellungsmodell für die Beitrags-Detailseite.
     *
     * @return array{
     *     mode: 'split_editorial'|'stack_gallery'|'document_showcase'|'text_only',
     *     bodyHtml: string,
     *     photos: list<array{
     *         url: string,
     *         alt: string,
     *         caption: ?string,
     *         width: ?int,
     *         height: ?int,
     *         orientation: 'landscape'|'portrait'|'square',
     *         isSmall: bool,
     *         linkUrl: ?string,
     *         linkType: 'none'|'pdf'|'video'|'external'
     *     }>
     * }
     */
    public static function build(string $html, ?string $coverUrl, ?string $coverFileStem, string $fallbackAlt): array
    {
        $photos = [];
        $cleanBodyHtml = '';

        if (trim($html) !== '') {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $previousErrorState = libxml_use_internal_errors(true);

            $wrappedHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'
                .$html
                .'</body></html>';

            $dom->loadHTML($wrappedHtml, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorState);

            $body = $dom->getElementsByTagName('body')->item(0);

            if ($body instanceof DOMElement) {
                $images = iterator_to_array($body->getElementsByTagName('img'));
                $nodesToClean = [];

                foreach ($images as $img) {
                    if (! $img instanceof DOMElement || $img->parentNode === null) {
                        continue;
                    }

                    $src = trim($img->getAttribute('src'));
                    if ($src === '') {
                        continue;
                    }

                    if (self::hasAncestorTag($img, ['td', 'th'])) {
                        continue;
                    }

                    [$width, $height] = self::resolveDimensions($src, $img);

                    if (($height !== null && $height < 120) || ($width !== null && $width < 150)) {
                        continue;
                    }

                    [$linkUrl, $linkType] = self::resolveLinkInfo($img, $src);
                    $orientation = self::resolveOrientation($width, $height);
                    $isSmall = ($width !== null && $width < 260) || ($height !== null && $height < 170);
                    $alt = self::resolveAltText($img->getAttribute('alt'), $fallbackAlt);

                    $imageNode = self::resolveRemovableImageNode($img);
                    $caption = null;

                    $figureParent = self::findAncestorTag($imageNode, 'figure');
                    if ($figureParent instanceof DOMElement) {
                        $caption = self::extractFigureCaption($figureParent);
                        if (self::isFigureEmptyExceptImage($figureParent, $imageNode)) {
                            $nodesToClean[] = $figureParent;
                            $figureParent->parentNode?->removeChild($figureParent);
                        } else {
                            self::removeNode($imageNode);
                            $nodesToClean[] = $figureParent;
                        }
                    } else {
                        $paragraphParent = self::findAncestorTag($imageNode, 'p');
                        if ($paragraphParent instanceof DOMElement) {
                            $captionFromParagraph = self::extractParagraphCaptionIfCaptionOnly($paragraphParent, $imageNode);
                            if ($captionFromParagraph !== null) {
                                $caption = $captionFromParagraph;
                                $paragraphParent->parentNode?->removeChild($paragraphParent);
                            } else {
                                self::removeImageNodeFromParagraph($paragraphParent, $imageNode);
                                $nodesToClean[] = $paragraphParent;
                            }
                        } else {
                            self::removeNode($imageNode);
                        }
                    }

                    $photos[] = [
                        'url' => $src,
                        'alt' => $alt,
                        'caption' => $caption,
                        'width' => $width,
                        'height' => $height,
                        'orientation' => $orientation,
                        'isSmall' => $isSmall,
                        'linkUrl' => $linkUrl,
                        'linkType' => $linkType,
                    ];
                }

                foreach ($nodesToClean as $node) {
                    if ($node->parentNode !== null && self::isNodeEmptyOrBreaksOnly($node)) {
                        $node->parentNode->removeChild($node);
                    }
                }

                // Entfernt verwaiste leere Absätze nach mehrfacher Bildextraktion.
                $paragraphs = iterator_to_array($body->getElementsByTagName('p'));
                foreach ($paragraphs as $paragraph) {
                    if ($paragraph instanceof DOMElement && $paragraph->parentNode !== null && self::isNodeEmptyOrBreaksOnly($paragraph)) {
                        $paragraph->parentNode->removeChild($paragraph);
                    }
                }

                foreach ($body->childNodes as $child) {
                    $cleanBodyHtml .= $dom->saveHTML($child);
                }

                $cleanBodyHtml = trim($cleanBodyHtml);
            }
        }

        if ($coverUrl !== null && trim($coverUrl) !== '') {
            $trimmedCoverUrl = trim($coverUrl);
            $normalizedCoverStem = self::normalizeFileStem($coverFileStem ?? self::extractStemFromUrl($trimmedCoverUrl));

            $isDuplicate = false;
            foreach ($photos as $existingPhoto) {
                if ($existingPhoto['url'] === $trimmedCoverUrl) {
                    $isDuplicate = true;
                    break;
                }

                $existingStem = self::normalizeFileStem(self::extractStemFromUrl($existingPhoto['url']));
                if ($normalizedCoverStem !== '' && $existingStem !== '' && $existingStem === $normalizedCoverStem) {
                    $isDuplicate = true;
                    break;
                }
            }

            if (! $isDuplicate) {
                [$coverWidth, $coverHeight] = self::resolveLocalDimensions($trimmedCoverUrl);

                array_unshift($photos, [
                    'url' => $trimmedCoverUrl,
                    'alt' => $fallbackAlt,
                    'caption' => null,
                    'width' => $coverWidth,
                    'height' => $coverHeight,
                    'orientation' => self::resolveOrientation($coverWidth, $coverHeight),
                    'isSmall' => ($coverWidth !== null && $coverWidth < 260) || ($coverHeight !== null && $coverHeight < 170),
                    'linkUrl' => null,
                    'linkType' => 'none',
                ]);
            }
        }

        $plainText = html_entity_decode(strip_tags($cleanBodyHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalizedPlainText = trim((string) preg_replace('/\s+/u', ' ', $plainText));
        $plainTextLength = mb_strlen($normalizedPlainText);
        $photoCount = count($photos);

        if ($photoCount === 0) {
            $mode = 'text_only';
        } elseif ($plainTextLength < 100) {
            $mode = 'document_showcase';
        } elseif ($photoCount >= 4) {
            $mode = 'stack_gallery';
        } elseif ($photoCount >= 2 && $plainTextLength < 340) {
            $mode = 'stack_gallery';
        } else {
            $mode = 'split_editorial';
        }

        return [
            'mode' => $mode,
            'bodyHtml' => $cleanBodyHtml,
            'photos' => $photos,
        ];
    }

    /**
     * Ermittelt Bildabmessungen bevorzugt direkt aus der lokalen Datei unter public/,
     * andernfalls über positive width/height-Attribute des img-Tags.
     *
     * @return array{0: ?int, 1: ?int}
     */
    private static function resolveDimensions(string $src, DOMElement $img): array
    {
        [$localWidth, $localHeight] = self::resolveLocalDimensions($src);
        if ($localWidth !== null && $localHeight !== null) {
            return [$localWidth, $localHeight];
        }

        $attrWidth = self::parsePositiveInt($img->getAttribute('width'));
        $attrHeight = self::parsePositiveInt($img->getAttribute('height'));

        return [
            $localWidth ?? $attrWidth,
            $localHeight ?? $attrHeight,
        ];
    }

    /**
     * Liest die tatsächlichen Pixelmaße einer sicheren lokalen Bilddatei unter public/.
     *
     * @return array{0: ?int, 1: ?int}
     */
    private static function resolveLocalDimensions(string $src): array
    {
        $path = (string) parse_url($src, PHP_URL_PATH);
        if ($path === '' || str_contains($path, '..')) {
            return [null, null];
        }

        if (! str_starts_with($path, '/images/') && ! str_starts_with($path, '/storage/')) {
            return [null, null];
        }

        $decodedPath = rawurldecode($path);
        if (str_contains($decodedPath, '..')) {
            return [null, null];
        }

        $fullPath = public_path(ltrim($decodedPath, '/'));
        if (! is_file($fullPath)) {
            return [null, null];
        }

        $imageSize = @getimagesize($fullPath);
        if (! is_array($imageSize) || ! isset($imageSize[0], $imageSize[1])) {
            return [null, null];
        }

        $width = (int) $imageSize[0];
        $height = (int) $imageSize[1];

        return [
            $width > 0 ? $width : null,
            $height > 0 ? $height : null,
        ];
    }

    /**
     * Parst einen positiven Ganzzahlwert aus einem HTML-Attribut.
     */
    private static function parsePositiveInt(string $value): ?int
    {
        $trimmed = trim($value);
        if ($trimmed === '' || ! ctype_digit($trimmed)) {
            return null;
        }

        $parsed = (int) $trimmed;

        return $parsed > 0 ? $parsed : null;
    }

    /**
     * Klassifiziert die Bildausrichtung anhand des Seitenverhältnisses.
     *
     * @return 'landscape'|'portrait'|'square'
     */
    private static function resolveOrientation(?int $width, ?int $height): string
    {
        if ($width === null || $height === null || $width <= 0 || $height <= 0) {
            return 'landscape';
        }

        $ratio = $width / $height;
        if ($ratio >= 1.15) {
            return 'landscape';
        }

        if ($ratio <= 0.90) {
            return 'portrait';
        }

        return 'square';
    }

    /**
     * Prüft, ob ein img-Element in einem Link steckt, und klassifiziert dessen Zieltyp.
     *
     * @return array{0: ?string, 1: 'none'|'pdf'|'video'|'external'}
     */
    private static function resolveLinkInfo(DOMElement $img, string $src): array
    {
        $parent = $img->parentNode;
        if (! $parent instanceof DOMElement || strtolower($parent->tagName) !== 'a') {
            return [null, 'none'];
        }

        $href = trim($parent->getAttribute('href'));
        if ($href === '') {
            return [null, 'none'];
        }

        $srcPath = strtolower((string) parse_url($src, PHP_URL_PATH));
        $hrefPath = strtolower((string) parse_url($href, PHP_URL_PATH));

        if ($href === $src || ($srcPath !== '' && $hrefPath === $srcPath)) {
            return [null, 'none'];
        }

        if (preg_match('/\.(jpe?g|png|webp|gif)$/i', $hrefPath) === 1) {
            return [null, 'none'];
        }

        if (preg_match('/\.pdf$/i', $hrefPath) === 1) {
            return [$href, 'pdf'];
        }

        $host = strtolower((string) parse_url($href, PHP_URL_HOST));
        if (
            str_contains($host, 'youtu.be')
            || str_contains($host, 'youtube.com')
            || str_contains($host, 'vimeo.com')
        ) {
            return [$href, 'video'];
        }

        return [$href, 'external'];
    }

    /**
     * Bereinigt den Alt-Text und verwirft technische Dateinamen oder Hashes.
     */
    private static function resolveAltText(string $rawAlt, string $fallbackAlt): string
    {
        $trimmed = trim($rawAlt);
        if ($trimmed === '') {
            return $fallbackAlt;
        }

        if (
            preg_match('/^(cache_|img_|dsc|eb\d|ei_?\d)/i', $trimmed) === 1
            || preg_match('/\.(jpe?g|png|webp|gif)$/i', $trimmed) === 1
        ) {
            return $fallbackAlt;
        }

        return $trimmed;
    }

    /**
     * Liefert den entfernbaren DOM-Knoten (entweder den bildreinen <a>-Wrapper oder das <img> selbst).
     */
    private static function resolveRemovableImageNode(DOMElement $img): DOMElement
    {
        $parent = $img->parentNode;
        if ($parent instanceof DOMElement && strtolower($parent->tagName) === 'a') {
            $hasOtherContent = false;
            foreach ($parent->childNodes as $child) {
                if ($child->isSameNode($img)) {
                    continue;
                }
                if ($child->nodeType === XML_TEXT_NODE && trim((string) $child->nodeValue) === '') {
                    continue;
                }
                $hasOtherContent = true;
                break;
            }

            if (! $hasOtherContent) {
                return $parent;
            }
        }

        return $img;
    }

    /**
     * Extrahiert eine etwaige figcaption aus einem figure-Element.
     */
    private static function extractFigureCaption(DOMElement $figure): ?string
    {
        $captions = $figure->getElementsByTagName('figcaption');
        if ($captions->length === 0) {
            return null;
        }

        $text = trim((string) $captions->item(0)?->textContent);

        return $text !== '' ? $text : null;
    }

    /**
     * Prüft, ob ein figure-Element außer dem Bild (und optionaler figcaption/Whitespace) keinen Inhalt enthält.
     */
    private static function isFigureEmptyExceptImage(DOMElement $figure, DOMNode $imageNode): bool
    {
        foreach ($figure->childNodes as $child) {
            if ($child->isSameNode($imageNode)) {
                continue;
            }
            if ($child->nodeType === XML_TEXT_NODE && trim((string) $child->nodeValue) === '') {
                continue;
            }
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if ($tag === 'figcaption' || $tag === 'br') {
                    continue;
                }
            }

            return false;
        }

        return true;
    }

    /**
     * Erkennt Absätze, die ausschließlich ein Bild plus Bildunterschrift nach einem <br> enthalten,
     * und schützt regulären Fließtext strikt vor versehentlichem Entfernen.
     */
    private static function extractParagraphCaptionIfCaptionOnly(DOMElement $paragraph, DOMNode $imageNode): ?string
    {
        $children = iterator_to_array($paragraph->childNodes);
        $imageIndex = null;

        foreach ($children as $idx => $child) {
            if ($child->isSameNode($imageNode)) {
                $imageIndex = $idx;
                break;
            }
        }

        if ($imageIndex === null) {
            return null;
        }

        // Kein relevanter Text oder Element vor dem Bild erlaubt.
        for ($i = 0; $i < $imageIndex; $i++) {
            $before = $children[$i];
            if ($before->nodeType === XML_TEXT_NODE && trim((string) $before->nodeValue) === '') {
                continue;
            }

            return null;
        }

        // Direkt nach dem Bild muss (optional nach Leerzeichen) ein <br> folgen.
        $cursor = $imageIndex + 1;
        while ($cursor < count($children) && $children[$cursor]->nodeType === XML_TEXT_NODE && trim((string) $children[$cursor]->nodeValue) === '') {
            $cursor++;
        }

        if ($cursor >= count($children) || ! $children[$cursor] instanceof DOMElement || strtolower($children[$cursor]->tagName) !== 'br') {
            return null;
        }

        $cursor++;
        $captionParts = [];
        for ($i = $cursor; $i < count($children); $i++) {
            $after = $children[$i];
            if ($after instanceof DOMElement) {
                $tag = strtolower($after->tagName);
                if ($tag === 'a' || $tag === 'img') {
                    return null;
                }
                if ($tag === 'br') {
                    $captionParts[] = ' ';

                    continue;
                }
            }

            $captionParts[] = (string) $after->textContent;
        }

        $captionText = trim((string) preg_replace('/\s+/u', ' ', implode('', $captionParts)));
        if ($captionText === '' || mb_strlen($captionText) > 220) {
            return null;
        }

        if (preg_match('/^(v\.l\.n\.r\.?|v\.r\.n\.l\.?|Foto\s*:|Bild\s*:|Quelle\s*:|\(Foto\b)/iu', $captionText) !== 1) {
            return null;
        }

        return $captionText;
    }

    /**
     * Entfernt ausschließlich den Bildknoten aus einem Absatz sowie ein danach nun
     * führendes <br> und führende Leerzeichen im nächsten Textknoten.
     */
    private static function removeImageNodeFromParagraph(DOMElement $paragraph, DOMNode $imageNode): void
    {
        $hasContentBefore = false;
        $cursor = $imageNode->previousSibling;
        while ($cursor !== null) {
            if ($cursor->nodeType === XML_TEXT_NODE && trim((string) $cursor->nodeValue) === '') {
                $cursor = $cursor->previousSibling;

                continue;
            }
            $hasContentBefore = true;
            break;
        }

        $next = $imageNode->nextSibling;
        $paragraph->removeChild($imageNode);

        if (! $hasContentBefore) {
            while ($next !== null && $next->nodeType === XML_TEXT_NODE && trim((string) $next->nodeValue) === '') {
                $toRemove = $next;
                $next = $next->nextSibling;
                $paragraph->removeChild($toRemove);
            }

            if ($next instanceof DOMElement && strtolower($next->tagName) === 'br') {
                $afterBr = $next->nextSibling;
                $paragraph->removeChild($next);
                $next = $afterBr;
            }

            if ($next !== null && $next->nodeType === XML_TEXT_NODE) {
                $next->nodeValue = ltrim((string) $next->nodeValue);
            }
        }
    }

    /**
     * Entfernt einen Knoten sicher aus seinem Elternelement.
     */
    private static function removeNode(DOMNode $node): void
    {
        $node->parentNode?->removeChild($node);
    }

    /**
     * Prüft, ob ein Element einen Vorfahren mit einem der angegebenen Tag-Namen besitzt.
     *
     * @param  list<string>  $tagNames
     */
    private static function hasAncestorTag(DOMNode $node, array $tagNames): bool
    {
        $parent = $node->parentNode;
        while ($parent instanceof DOMElement) {
            if (in_array(strtolower($parent->tagName), $tagNames, true)) {
                return true;
            }
            $parent = $parent->parentNode;
        }

        return false;
    }

    /**
     * Sucht den nächsten direkten Vorfahren mit dem angegebenen Tag-Namen.
     */
    private static function findAncestorTag(DOMNode $node, string $tagName): ?DOMElement
    {
        $parent = $node->parentNode;
        while ($parent instanceof DOMElement) {
            if (strtolower($parent->tagName) === $tagName) {
                return $parent;
            }
            $parent = $parent->parentNode;
        }

        return null;
    }

    /**
     * Prüft, ob ein Knoten ausschließlich Whitespace und br-Elemente enthält.
     */
    private static function isNodeEmptyOrBreaksOnly(DOMNode $node): bool
    {
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                if (trim(str_replace("\xc2\xa0", ' ', (string) $child->nodeValue)) !== '') {
                    return false;
                }

                continue;
            }

            if ($child instanceof DOMElement && strtolower($child->tagName) === 'br') {
                continue;
            }

            return false;
        }

        return true;
    }

    /**
     * Extrahiert den Dateinamen ohne Endung aus einer URL.
     */
    private static function extractStemFromUrl(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        if ($path === '') {
            return '';
        }

        return (string) pathinfo($path, PATHINFO_FILENAME);
    }

    /**
     * Normalisiert einen Dateinamen-Stamm (Kleinbuchstaben, ohne -hero / -card Suffix).
     */
    private static function normalizeFileStem(string $stem): string
    {
        $lower = strtolower(trim($stem));

        return (string) preg_replace('/-(hero|card)$/', '', $lower);
    }
}
