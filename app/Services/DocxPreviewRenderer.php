<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use RuntimeException;
use ZipArchive;

class DocxPreviewRenderer
{
    public const MAX_BLOCKS = 300;

    private const MAX_TABLE_ROWS = 150;

    private const MAX_TABLE_COLS = 30;

    private const MAX_IMAGES = 25;

    private const MAX_TOTAL_IMAGE_BYTES = 6291456;

    /**
     * @var array<string, string>
     */
    private const ALLOWED_IMAGE_MIMES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
    ];

    /**
     * @var array<string, string>
     */
    private const HIGHLIGHT_COLORS = [
        'yellow' => '#fef08a',
        'green' => '#bbf7d0',
        'cyan' => '#a5f3fc',
        'magenta' => '#f5d0fe',
        'blue' => '#bfdbfe',
        'red' => '#fecaca',
        'darkblue' => '#93c5fd',
        'darkcyan' => '#99f6e4',
        'darkgreen' => '#86efac',
        'darkmagenta' => '#e9d5ff',
        'darkred' => '#fca5a5',
        'darkyellow' => '#fde68a',
        'darkgray' => '#cbd5e1',
        'lightgray' => '#e2e8f0',
    ];

    /** @var array<string, string> */
    private array $zipIndex = [];

    /** @var array<string, array{name: string, heading: int|null, bold: bool, italic: bool, size_pt: float|null, color: string|null}> */
    private array $styles = [];

    /** @var list<array<string, mixed>> */
    private array $blocks = [];

    private int $blockCount = 0;

    private bool $truncated = false;

    private int $imageCount = 0;

    private int $imageBytesUsed = 0;

    /** @var array<string, string> */
    private array $imageDataUriCache = [];

    private bool $collectBlocks = true;

    /**
     * @return array{html: string, blocks: list<array<string, mixed>>, truncated: bool, has_content: bool, max_blocks: int}
     */
    public function render(string $fullPath): array
    {
        $this->resetState();

        $zip = new ZipArchive;
        if ($zip->open($fullPath) !== true) {
            throw new RuntimeException('Cannot open DOCX archive.');
        }

        try {
            $this->buildZipIndex($zip);
            $documentPath = $this->resolveMainDocumentPath($zip);
            $documentXml = $this->getZipEntry($zip, $documentPath);

            if (! is_string($documentXml) || trim($documentXml) === '') {
                throw new RuntimeException('Missing main document XML inside DOCX archive.');
            }

            $this->parseStyles($zip);
            $documentRels = $this->parseRelationships($zip, $documentPath);

            $dom = $this->loadXml($documentXml);
            $root = $dom->documentElement;
            if (! $root instanceof DOMElement) {
                throw new RuntimeException('Invalid DOCX XML root.');
            }

            $body = $this->findFirstDescendantByLocalName($root, 'body');

            $headerHtml = '';
            $footerHtml = '';
            $bodyHtml = '';

            if ($body instanceof DOMElement) {
                $sectPr = $this->findLastDirectChildByLocalName($body, 'sectPr');

                $this->collectBlocks = false;
                $headerHtml = $this->renderHeadersOrFooters($zip, $documentRels, $sectPr, 'headerReference', 'word/header1.xml');
                $footerHtml = $this->renderHeadersOrFooters($zip, $documentRels, $sectPr, 'footerReference', 'word/footer1.xml');

                $this->collectBlocks = true;
                $bodyHtml = $this->renderContainerChildren($body, $zip, $documentRels, $documentPath, false);
            }

            // Safety fallback: jika walk terstruktur kosong namun XML/ZIP punya teks atau gambar
            if (! $this->hasVisibleHtml($bodyHtml)) {
                $fallbackHtml = $this->renderFallbackContent($zip, $root);
                if ($fallbackHtml !== '') {
                    $bodyHtml = $fallbackHtml;
                }
            }

            $hasContent = $this->hasVisibleHtml($headerHtml.$bodyHtml.$footerHtml);

            return [
                'html' => $this->wrapA4Document($headerHtml, $bodyHtml, $footerHtml),
                'blocks' => $this->blocks,
                'truncated' => $this->truncated,
                'has_content' => $hasContent,
                'max_blocks' => self::MAX_BLOCKS,
            ];
        } finally {
            $zip->close();
        }
    }

    private function resetState(): void
    {
        $this->zipIndex = [];
        $this->styles = [];
        $this->blocks = [];
        $this->blockCount = 0;
        $this->truncated = false;
        $this->imageCount = 0;
        $this->imageBytesUsed = 0;
        $this->imageDataUriCache = [];
        $this->collectBlocks = true;
    }

    private function buildZipIndex(ZipArchive $zip): void
    {
        $this->zipIndex = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (! is_string($name)) {
                continue;
            }
            $normalized = $this->normalizeZipPath($name);
            $this->zipIndex[strtolower($normalized)] = $name;
        }
    }

    private function getZipEntry(ZipArchive $zip, string $path): ?string
    {
        $normalized = strtolower($this->normalizeZipPath($path));
        if (! isset($this->zipIndex[$normalized])) {
            return null;
        }

        $content = $zip->getFromName($this->zipIndex[$normalized]);

        return is_string($content) ? $content : null;
    }

    private function normalizeZipPath(string $path): string
    {
        $clean = str_replace('\\', '/', $path);
        $clean = ltrim($clean, '/');
        $parts = [];

        foreach (explode('/', $clean) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($parts);

                continue;
            }
            $parts[] = $segment;
        }

        return implode('/', $parts);
    }

    private function resolveRelativePath(string $basePartPath, string $target): string
    {
        $target = str_replace('\\', '/', $target);
        if (str_starts_with($target, '/')) {
            return $this->normalizeZipPath($target);
        }

        $dir = dirname(str_replace('\\', '/', $basePartPath));
        $prefix = ($dir === '.' || $dir === '/') ? '' : $dir.'/';

        return $this->normalizeZipPath($prefix.$target);
    }

    private function resolveMainDocumentPath(ZipArchive $zip): string
    {
        $relsXml = $this->getZipEntry($zip, '_rels/.rels');
        if (is_string($relsXml) && trim($relsXml) !== '') {
            try {
                $dom = $this->loadXml($relsXml);
                foreach ($this->getDirectChildrenByLocalName($dom->documentElement, 'Relationship') as $rel) {
                    $type = strtolower((string) $this->getAttr($rel, 'Type'));
                    $target = (string) $this->getAttr($rel, 'Target');
                    if ($target !== '' && str_contains($type, 'officedocument')) {
                        $normalized = $this->normalizeZipPath($target);
                        if ($this->getZipEntry($zip, $normalized) !== null) {
                            return $normalized;
                        }
                    }
                }
            } catch (\Throwable) {
                // Fallback ke word/document.xml
            }
        }

        return 'word/document.xml';
    }

    /**
     * @return array<string, array{target: string, mode: string}>
     */
    private function parseRelationships(ZipArchive $zip, string $partPath): array
    {
        $dir = dirname(str_replace('\\', '/', $partPath));
        $file = basename(str_replace('\\', '/', $partPath));
        $relsPath = ($dir === '.' || $dir === '/' ? '' : $dir.'/').'_rels/'.$file.'.rels';

        $xml = $this->getZipEntry($zip, $relsPath);
        if (! is_string($xml) || trim($xml) === '') {
            return [];
        }

        $rels = [];
        try {
            $dom = $this->loadXml($xml);
            foreach ($this->getDirectChildrenByLocalName($dom->documentElement, 'Relationship') as $rel) {
                $id = (string) $this->getAttr($rel, 'Id');
                $target = (string) $this->getAttr($rel, 'Target');
                $mode = strtolower((string) $this->getAttr($rel, 'TargetMode'));
                if ($id !== '' && $target !== '') {
                    $rels[$id] = [
                        'target' => $mode === 'external' ? $target : $this->resolveRelativePath($partPath, $target),
                        'mode' => $mode,
                    ];
                }
            }
        } catch (\Throwable) {
            return [];
        }

        return $rels;
    }

    private function parseStyles(ZipArchive $zip): void
    {
        $xml = $this->getZipEntry($zip, 'word/styles.xml');
        if (! is_string($xml) || trim($xml) === '') {
            return;
        }

        try {
            $dom = $this->loadXml($xml);
            foreach ($this->getDirectChildrenByLocalName($dom->documentElement, 'style') as $styleEl) {
                $styleId = strtolower((string) $this->getAttr($styleEl, 'styleId'));
                if ($styleId === '') {
                    continue;
                }

                $nameEl = $this->findFirstDirectChildByLocalName($styleEl, 'name');
                $styleName = $nameEl ? strtolower((string) $this->getAttr($nameEl, 'val')) : '';
                $heading = $this->detectHeadingLevel($styleId) ?? $this->detectHeadingLevel($styleName);

                $rPr = $this->findFirstDirectChildByLocalName($styleEl, 'rPr');
                $bold = false;
                $italic = false;
                $sizePt = null;
                $color = null;

                if ($rPr instanceof DOMElement) {
                    $bold = $this->isToggleOn($rPr, 'b');
                    $italic = $this->isToggleOn($rPr, 'i');
                    $szEl = $this->findFirstDirectChildByLocalName($rPr, 'sz');
                    if ($szEl) {
                        $halfPts = (float) $this->getAttr($szEl, 'val');
                        if ($halfPts > 0) {
                            $sizePt = $halfPts / 2;
                        }
                    }
                    $colorEl = $this->findFirstDirectChildByLocalName($rPr, 'color');
                    if ($colorEl) {
                        $color = $this->sanitizeHexColor((string) $this->getAttr($colorEl, 'val'));
                    }
                }

                $this->styles[$styleId] = [
                    'name' => $styleName,
                    'heading' => $heading,
                    'bold' => $bold,
                    'italic' => $italic,
                    'size_pt' => $sizePt,
                    'color' => $color,
                ];
            }
        } catch (\Throwable) {
            $this->styles = [];
        }
    }

    /**
     * @param  array<string, array{target: string, mode: string}>  $documentRels
     */
    private function renderHeadersOrFooters(
        ZipArchive $zip,
        array $documentRels,
        ?DOMElement $sectPr,
        string $refLocalName,
        string $fallbackPart,
    ): string {
        $partPath = null;
        if ($sectPr instanceof DOMElement) {
            $defaultCandidate = null;
            foreach ($this->getDirectChildrenByLocalName($sectPr, $refLocalName) as $ref) {
                $rId = (string) $this->getAttr($ref, 'id');
                $type = strtolower((string) $this->getAttr($ref, 'type'));
                if ($rId === '' || ! isset($documentRels[$rId])) {
                    continue;
                }
                if ($type === 'default' || $type === '') {
                    $defaultCandidate = $documentRels[$rId]['target'];
                    break;
                }
                $defaultCandidate ??= $documentRels[$rId]['target'];
            }
            $partPath = $defaultCandidate;
        }

        if ($partPath === null && $this->getZipEntry($zip, $fallbackPart) !== null) {
            $partPath = $fallbackPart;
        }

        if ($partPath === null) {
            return '';
        }

        $xml = $this->getZipEntry($zip, $partPath);
        if (! is_string($xml) || trim($xml) === '') {
            return '';
        }

        try {
            $dom = $this->loadXml($xml);
            $root = $dom->documentElement;
            if (! $root instanceof DOMElement) {
                return '';
            }
            $rels = $this->parseRelationships($zip, $partPath);

            return $this->renderContainerChildren($root, $zip, $rels, $partPath, true);
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * @param  array<string, array{target: string, mode: string}>  $rels
     */
    private function renderContainerChildren(
        DOMElement $container,
        ZipArchive $zip,
        array $rels,
        string $partPath,
        bool $inHeaderFooter,
    ): string {
        $html = '';

        foreach ($container->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            if ($this->collectBlocks && $this->blockCount >= self::MAX_BLOCKS) {
                $this->truncated = true;
                break;
            }

            $name = $child->localName;
            if ($name === 'del' || $name === 'sectPr' || $name === 'pPr' || $name === 'tblPr' || $name === 'tblGrid') {
                continue;
            }

            if ($name === 'p') {
                $html .= $this->renderParagraph($child, $zip, $rels, $partPath, $inHeaderFooter);
            } elseif ($name === 'tbl') {
                $html .= $this->renderTable($child, $zip, $rels, $partPath, $inHeaderFooter);
            } elseif ($name === 'sdt') {
                $sdtContent = $this->findFirstDirectChildByLocalName($child, 'sdtContent');
                if ($sdtContent instanceof DOMElement) {
                    $html .= $this->renderContainerChildren($sdtContent, $zip, $rels, $partPath, $inHeaderFooter);
                }
            } elseif ($name === 'AlternateContent') {
                $choice = $this->findFirstDirectChildByLocalName($child, 'Choice');
                $fallback = $this->findFirstDirectChildByLocalName($child, 'Fallback');
                $chosen = '';
                if ($choice instanceof DOMElement) {
                    $chosen = $this->renderContainerChildren($choice, $zip, $rels, $partPath, $inHeaderFooter);
                }
                if (trim(strip_tags($chosen)) === '' && ! str_contains($chosen, '<img') && $fallback instanceof DOMElement) {
                    $chosen = $this->renderContainerChildren($fallback, $zip, $rels, $partPath, $inHeaderFooter);
                }
                $html .= $chosen;
            } elseif ($name === 'txbxContent') {
                $inner = $this->renderContainerChildren($child, $zip, $rels, $partPath, $inHeaderFooter);
                if (trim(strip_tags($inner)) !== '' || str_contains($inner, '<img')) {
                    $html .= '<div class="docx-textbox">'.$inner.'</div>';
                }
            } else {
                // Unwrap wrapper nodes like ins, smartTag, customXml, drawing containers
                $html .= $this->renderContainerChildren($child, $zip, $rels, $partPath, $inHeaderFooter);
            }
        }

        return $html;
    }

    /**
     * @param  array<string, array{target: string, mode: string}>  $rels
     */
    private function renderParagraph(
        DOMElement $paragraph,
        ZipArchive $zip,
        array $rels,
        string $partPath,
        bool $inHeaderFooter,
    ): string {
        $pPr = $this->findFirstDirectChildByLocalName($paragraph, 'pPr');
        $styleId = '';
        $isList = false;
        $listLevel = 0;
        $css = [];

        if ($pPr instanceof DOMElement) {
            $pStyle = $this->findFirstDirectChildByLocalName($pPr, 'pStyle');
            if ($pStyle) {
                $styleId = strtolower(trim((string) $this->getAttr($pStyle, 'val')));
            }

            $jc = $this->findFirstDirectChildByLocalName($pPr, 'jc');
            if ($jc) {
                $align = strtolower((string) $this->getAttr($jc, 'val'));
                $cssAlign = match ($align) {
                    'center' => 'center',
                    'right', 'end' => 'right',
                    'both', 'distribute' => 'justify',
                    default => 'left',
                };
                if ($cssAlign !== 'left') {
                    $css[] = "text-align:{$cssAlign}";
                }
            }

            $spacing = $this->findFirstDirectChildByLocalName($pPr, 'spacing');
            if ($spacing) {
                $before = (float) $this->getAttr($spacing, 'before');
                $after = (float) $this->getAttr($spacing, 'after');
                if ($before > 0) {
                    $css[] = 'margin-top:'.round(min($before / 20, 48), 1).'pt';
                }
                if ($after >= 0 && $this->getAttr($spacing, 'after') !== null) {
                    $css[] = 'margin-bottom:'.round(min($after / 20, 36), 1).'pt';
                }
            }

            $ind = $this->findFirstDirectChildByLocalName($pPr, 'ind');
            if ($ind) {
                $left = (float) ($this->getAttr($ind, 'left') ?? $this->getAttr($ind, 'start') ?? 0);
                if ($left > 0) {
                    $css[] = 'padding-left:'.round(min($left / 20, 72), 1).'pt';
                }
            }

            $shd = $this->findFirstDirectChildByLocalName($pPr, 'shd');
            if ($shd) {
                $fill = $this->sanitizeHexColor((string) $this->getAttr($shd, 'fill'));
                if ($fill !== null && strtolower($fill) !== '#ffffff') {
                    $css[] = "background-color:{$fill}";
                    $css[] = 'padding:4pt 6pt';
                    $css[] = 'border-radius:3px';
                }
            }

            $pBdr = $this->findFirstDirectChildByLocalName($pPr, 'pBdr');
            if ($pBdr) {
                foreach (['top', 'bottom'] as $side) {
                    $bEl = $this->findFirstDirectChildByLocalName($pBdr, $side);
                    if ($bEl) {
                        $val = strtolower((string) $this->getAttr($bEl, 'val'));
                        if ($val !== '' && $val !== 'none' && $val !== 'nil') {
                            $color = $this->sanitizeHexColor((string) $this->getAttr($bEl, 'color')) ?? '#94a3b8';
                            $sz = (float) ($this->getAttr($bEl, 'sz') ?? 6);
                            $px = max(1, min(4, round($sz / 6)));
                            $borderStyle = str_contains($val, 'double') ? 'double' : (str_contains($val, 'dash') ? 'dashed' : 'solid');
                            $css[] = "border-{$side}:{$px}px {$borderStyle} {$color}";
                            $css[] = "padding-{$side}:4pt";
                        }
                    }
                }
            }

            $numPr = $this->findFirstDirectChildByLocalName($pPr, 'numPr');
            if ($numPr instanceof DOMElement) {
                $isList = true;
                $ilvl = $this->findFirstDirectChildByLocalName($numPr, 'ilvl');
                $listLevel = $ilvl ? max(0, min(5, (int) $this->getAttr($ilvl, 'val'))) : 0;
            }
        }

        $styleMeta = $this->styles[$styleId] ?? null;
        $headingLevel = $this->detectHeadingLevel($styleId) ?? ($styleMeta['heading'] ?? null);

        $plainParts = [];
        $textboxHtml = '';
        $hasPageBreak = false;
        $innerHtml = $this->renderParagraphContent($paragraph, $zip, $rels, $partPath, $styleMeta, $plainParts, $textboxHtml, $hasPageBreak);

        $plainText = trim(implode('', $plainParts));
        $hasImage = str_contains($innerHtml, '<img');

        $out = '';
        if ($hasPageBreak) {
            $out .= '<div class="docx-page-break"><span>Halaman Berikutnya</span></div>';
        }

        if ($plainText === '' && ! $hasImage) {
            // Kosong namun tetap pertahankan textbox / spacing bila ada garis batas
            if ($textboxHtml !== '') {
                return $out.$textboxHtml;
            }
            if (str_contains(implode(';', $css), 'border-')) {
                $styleAttr = ' style="'.e(implode(';', $css)).'"';

                return $out."<div class=\"docx-hr\"{$styleAttr}></div>";
            }

            return $out.($inHeaderFooter ? '' : '<p class="docx-empty-p">&nbsp;</p>');
        }

        $styleAttr = $css !== [] ? ' style="'.e(implode(';', $css)).'"' : '';

        if ($headingLevel !== null && ! $inHeaderFooter) {
            $tag = 'h'.min(3, max(1, $headingLevel));
            $out .= "<{$tag} class=\"docx-{$tag}\"{$styleAttr}>{$innerHtml}</{$tag}>";
            if ($this->collectBlocks) {
                $this->blocks[] = [
                    'type' => 'heading',
                    'level' => $headingLevel,
                    'text' => $this->cleanUtf8($plainText),
                ];
                $this->blockCount++;
            }
        } elseif ($isList) {
            $indentPx = $listLevel * 18;
            $listStyle = $indentPx > 0 ? "margin-left:{$indentPx}px;" : '';
            if ($css !== []) {
                $listStyle .= implode(';', $css);
            }
            $listStyleAttr = $listStyle !== '' ? ' style="'.e($listStyle).'"' : '';
            $out .= "<div class=\"docx-list-item\"{$listStyleAttr}><span class=\"docx-bullet\">•</span><div class=\"docx-list-body\">{$innerHtml}</div></div>";
            if ($this->collectBlocks) {
                $this->blocks[] = [
                    'type' => 'list_item',
                    'text' => $this->cleanUtf8($plainText),
                ];
                $this->blockCount++;
            }
        } else {
            $out .= "<p class=\"docx-p\"{$styleAttr}>{$innerHtml}</p>";
            if ($this->collectBlocks) {
                $this->blocks[] = [
                    'type' => $hasImage && $plainText === '' ? 'image' : 'paragraph',
                    'text' => $this->cleanUtf8($plainText),
                ];
                $this->blockCount++;
            }
        }

        if ($textboxHtml !== '') {
            $out .= $textboxHtml;
        }

        return $out;
    }

    /**
     * @param  array<string, array{target: string, mode: string}>  $rels
     * @param  array{name: string, heading: int|null, bold: bool, italic: bool, size_pt: float|null, color: string|null}|null  $styleMeta
     * @param  list<string>  $plainParts
     */
    private function renderParagraphContent(
        DOMElement $node,
        ZipArchive $zip,
        array $rels,
        string $partPath,
        ?array $styleMeta,
        array &$plainParts,
        string &$textboxHtml,
        bool &$hasPageBreak,
    ): string {
        $html = '';

        foreach ($node->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $name = $child->localName;
            if ($name === 'pPr' || $name === 'del' || $name === 'bookmarkStart' || $name === 'bookmarkEnd' || $name === 'proofErr') {
                continue;
            }

            if ($name === 'r') {
                $html .= $this->renderRun($child, $zip, $rels, $partPath, $styleMeta, $plainParts, $textboxHtml, $hasPageBreak);
            } elseif ($name === 'hyperlink') {
                $rId = (string) $this->getAttr($child, 'id');
                $inner = $this->renderParagraphContent($child, $zip, $rels, $partPath, $styleMeta, $plainParts, $textboxHtml, $hasPageBreak);
                $href = '';
                if ($rId !== '' && isset($rels[$rId]) && $rels[$rId]['mode'] === 'external') {
                    $target = $rels[$rId]['target'];
                    if (preg_match('#^https?://#i', $target) === 1) {
                        $href = $target;
                    }
                }
                $html .= $href !== ''
                    ? '<a href="'.e($href).'" target="_blank" rel="noopener noreferrer" class="docx-link">'.$inner.'</a>'
                    : $inner;
            } elseif ($name === 'sdt') {
                $sdtContent = $this->findFirstDirectChildByLocalName($child, 'sdtContent');
                if ($sdtContent instanceof DOMElement) {
                    $html .= $this->renderParagraphContent($sdtContent, $zip, $rels, $partPath, $styleMeta, $plainParts, $textboxHtml, $hasPageBreak);
                }
            } elseif ($name === 'AlternateContent') {
                $choice = $this->findFirstDirectChildByLocalName($child, 'Choice');
                $fallback = $this->findFirstDirectChildByLocalName($child, 'Fallback');
                $chosenPlain = [];
                $chosenBox = '';
                $chosenHtml = '';
                if ($choice instanceof DOMElement) {
                    $chosenHtml = $this->renderParagraphContent($choice, $zip, $rels, $partPath, $styleMeta, $chosenPlain, $chosenBox, $hasPageBreak);
                }
                if (trim(implode('', $chosenPlain)) === '' && ! str_contains($chosenHtml, '<img') && $chosenBox === '' && $fallback instanceof DOMElement) {
                    $chosenPlain = [];
                    $chosenBox = '';
                    $chosenHtml = $this->renderParagraphContent($fallback, $zip, $rels, $partPath, $styleMeta, $chosenPlain, $chosenBox, $hasPageBreak);
                }
                $plainParts = array_merge($plainParts, $chosenPlain);
                $textboxHtml .= $chosenBox;
                $html .= $chosenHtml;
            } elseif ($name === 'txbxContent') {
                $prevCollect = $this->collectBlocks;
                $this->collectBlocks = false;
                $boxInner = $this->renderContainerChildren($child, $zip, $rels, $partPath, false);
                $this->collectBlocks = $prevCollect;
                if (trim(strip_tags($boxInner)) !== '' || str_contains($boxInner, '<img')) {
                    $textboxHtml .= '<div class="docx-textbox">'.$boxInner.'</div>';
                }
            } else {
                $html .= $this->renderParagraphContent($child, $zip, $rels, $partPath, $styleMeta, $plainParts, $textboxHtml, $hasPageBreak);
            }
        }

        return $html;
    }

    /**
     * @param  array<string, array{target: string, mode: string}>  $rels
     * @param  array{name: string, heading: int|null, bold: bool, italic: bool, size_pt: float|null, color: string|null}|null  $styleMeta
     * @param  list<string>  $plainParts
     */
    private function renderRun(
        DOMElement $run,
        ZipArchive $zip,
        array $rels,
        string $partPath,
        ?array $styleMeta,
        array &$plainParts,
        string &$textboxHtml,
        bool &$hasPageBreak,
    ): string {
        $rPr = $this->findFirstDirectChildByLocalName($run, 'rPr');
        $bold = $styleMeta['bold'] ?? false;
        $italic = $styleMeta['italic'] ?? false;
        $underline = false;
        $strike = false;
        $vertAlign = '';
        $css = [];

        if ($rPr instanceof DOMElement) {
            if ($this->findFirstDirectChildByLocalName($rPr, 'b') !== null) {
                $bold = $this->isToggleOn($rPr, 'b');
            }
            if ($this->findFirstDirectChildByLocalName($rPr, 'i') !== null) {
                $italic = $this->isToggleOn($rPr, 'i');
            }
            $uEl = $this->findFirstDirectChildByLocalName($rPr, 'u');
            if ($uEl) {
                $uVal = strtolower((string) $this->getAttr($uEl, 'val'));
                $underline = $uVal !== 'none';
            }
            $strike = $this->isToggleOn($rPr, 'strike') || $this->isToggleOn($rPr, 'dstrike');

            $colorEl = $this->findFirstDirectChildByLocalName($rPr, 'color');
            if ($colorEl) {
                $hex = $this->sanitizeHexColor((string) $this->getAttr($colorEl, 'val'));
                if ($hex !== null) {
                    $css[] = "color:{$hex}";
                }
            }

            $hlEl = $this->findFirstDirectChildByLocalName($rPr, 'highlight');
            if ($hlEl) {
                $hl = strtolower((string) $this->getAttr($hlEl, 'val'));
                if (isset(self::HIGHLIGHT_COLORS[$hl])) {
                    $css[] = 'background-color:'.self::HIGHLIGHT_COLORS[$hl];
                    $css[] = 'padding:0 2px';
                    $css[] = 'border-radius:2px';
                }
            }

            $szEl = $this->findFirstDirectChildByLocalName($rPr, 'sz');
            if ($szEl) {
                $halfPts = (float) $this->getAttr($szEl, 'val');
                if ($halfPts > 0) {
                    $pt = max(7, min(36, round($halfPts / 2, 1)));
                    $css[] = "font-size:{$pt}pt";
                }
            }

            $vaEl = $this->findFirstDirectChildByLocalName($rPr, 'vertAlign');
            if ($vaEl) {
                $vertAlign = strtolower((string) $this->getAttr($vaEl, 'val'));
            }
        }

        if ($bold) {
            $css[] = 'font-weight:700';
        }
        if ($italic) {
            $css[] = 'font-style:italic';
        }
        $decorations = [];
        if ($underline) {
            $decorations[] = 'underline';
        }
        if ($strike) {
            $decorations[] = 'line-through';
        }
        if ($decorations !== []) {
            $css[] = 'text-decoration:'.implode(' ', $decorations);
        }

        $contentHtml = '';
        $imagesHtml = '';

        foreach ($run->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $name = $child->localName;
            if ($name === 'rPr' || $name === 'delText') {
                continue;
            }

            if ($name === 't') {
                $text = $this->cleanUtf8((string) $child->nodeValue);
                if ($text !== '') {
                    $plainParts[] = $text;
                    $contentHtml .= e($text);
                }
            } elseif ($name === 'tab') {
                $plainParts[] = ' ';
                $contentHtml .= '<span class="docx-tab">&nbsp;&nbsp;&nbsp;&nbsp;</span>';
            } elseif ($name === 'br' || $name === 'cr') {
                $type = strtolower((string) $this->getAttr($child, 'type'));
                if ($type === 'page') {
                    $hasPageBreak = true;
                } else {
                    $plainParts[] = "\n";
                    $contentHtml .= '<br>';
                }
            } elseif ($name === 'noBreakHyphen') {
                $plainParts[] = '-';
                $contentHtml .= '&#8209;';
            } elseif ($name === 'drawing' || $name === 'pict' || $name === 'object') {
                $imagesHtml .= $this->renderDrawingOrPict($child, $zip, $rels, $partPath, $textboxHtml);
            } elseif ($name === 'AlternateContent') {
                $choice = $this->findFirstDirectChildByLocalName($child, 'Choice');
                $fallback = $this->findFirstDirectChildByLocalName($child, 'Fallback');
                $chosenBox = '';
                $chosenImg = '';
                if ($choice instanceof DOMElement) {
                    $chosenImg = $this->renderDrawingOrPict($choice, $zip, $rels, $partPath, $chosenBox);
                }
                if ($chosenImg === '' && $chosenBox === '' && $fallback instanceof DOMElement) {
                    $chosenImg = $this->renderDrawingOrPict($fallback, $zip, $rels, $partPath, $chosenBox);
                }
                $textboxHtml .= $chosenBox;
                $imagesHtml .= $chosenImg;
            }
        }

        if ($contentHtml !== '') {
            if ($css !== []) {
                $contentHtml = '<span style="'.e(implode(';', $css)).'">'.$contentHtml.'</span>';
            }
            if ($vertAlign === 'superscript') {
                $contentHtml = '<sup>'.$contentHtml.'</sup>';
            } elseif ($vertAlign === 'subscript') {
                $contentHtml = '<sub>'.$contentHtml.'</sub>';
            }
        }

        return $contentHtml.$imagesHtml;
    }

    /**
     * @param  array<string, array{target: string, mode: string}>  $rels
     */
    private function renderDrawingOrPict(
        DOMElement $node,
        ZipArchive $zip,
        array $rels,
        string $partPath,
        string &$textboxHtml,
    ): string {
        $html = '';

        // Ekstrak textbox di dalam drawing / VML shape
        foreach ($this->findDescendantsByLocalName($node, 'txbxContent') as $txbx) {
            $prevCollect = $this->collectBlocks;
            $this->collectBlocks = false;
            $inner = $this->renderContainerChildren($txbx, $zip, $rels, $partPath, false);
            $this->collectBlocks = $prevCollect;
            if (trim(strip_tags($inner)) !== '' || str_contains($inner, '<img')) {
                $textboxHtml .= '<div class="docx-textbox">'.$inner.'</div>';
            }
        }

        // Hitung dimensi dari extent (EMU)
        $widthPx = null;
        $extent = $this->findFirstDescendantByLocalName($node, 'extent');
        if ($extent instanceof DOMElement) {
            $cx = (float) $this->getAttr($extent, 'cx');
            if ($cx > 0) {
                $widthPx = (int) round(min(700, max(24, $cx / 9525)));
            }
        }

        // DrawingML blip/@embed
        foreach ($this->findDescendantsByLocalName($node, 'blip') as $blip) {
            $rId = (string) ($this->getAttr($blip, 'embed') ?? $this->getAttr($blip, 'link') ?? '');
            if ($rId !== '' && isset($rels[$rId]) && $rels[$rId]['mode'] !== 'external') {
                $imgHtml = $this->renderImageTag($zip, $rels[$rId]['target'], $widthPx);
                if ($imgHtml !== '') {
                    $html .= $imgHtml;
                }
            }
        }

        // VML imagedata/@id
        foreach ($this->findDescendantsByLocalName($node, 'imagedata') as $imgData) {
            $rId = (string) ($this->getAttr($imgData, 'id') ?? '');
            if ($rId !== '' && isset($rels[$rId]) && $rels[$rId]['mode'] !== 'external') {
                $imgHtml = $this->renderImageTag($zip, $rels[$rId]['target'], $widthPx);
                if ($imgHtml !== '') {
                    $html .= $imgHtml;
                }
            }
        }

        return $html;
    }

    private function renderImageTag(ZipArchive $zip, string $targetPath, ?int $widthPx = null): string
    {
        $ext = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
        if (! isset(self::ALLOWED_IMAGE_MIMES[$ext])) {
            return '';
        }

        $cacheKey = strtolower($this->normalizeZipPath($targetPath));
        if (isset($this->imageDataUriCache[$cacheKey])) {
            $dataUri = $this->imageDataUriCache[$cacheKey];
        } else {
            if ($this->imageCount >= self::MAX_IMAGES) {
                return '';
            }

            $bytes = $this->getZipEntry($zip, $targetPath);
            if (! is_string($bytes) || $bytes === '') {
                return '';
            }

            $len = strlen($bytes);
            if ($this->imageBytesUsed + $len > self::MAX_TOTAL_IMAGE_BYTES) {
                return '';
            }

            $this->imageBytesUsed += $len;
            $this->imageCount++;
            $mime = self::ALLOWED_IMAGE_MIMES[$ext];
            $dataUri = 'data:'.$mime.';base64,'.base64_encode($bytes);
            $this->imageDataUriCache[$cacheKey] = $dataUri;
        }

        $style = $widthPx !== null ? "width:{$widthPx}px;max-width:100%;height:auto;" : 'max-width:100%;height:auto;';

        return '<img src="'.$dataUri.'" alt="" class="docx-img" style="'.e($style).'">';
    }

    /**
     * @param  array<string, array{target: string, mode: string}>  $rels
     */
    private function renderTable(
        DOMElement $table,
        ZipArchive $zip,
        array $rels,
        string $partPath,
        bool $inHeaderFooter,
    ): string {
        $tblPr = $this->findFirstDirectChildByLocalName($table, 'tblPr');
        $hasOuterBorder = true;

        if ($tblPr instanceof DOMElement) {
            $tblBorders = $this->findFirstDirectChildByLocalName($tblPr, 'tblBorders');
            if ($tblBorders instanceof DOMElement) {
                $anyVisible = false;
                foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $side) {
                    $b = $this->findFirstDirectChildByLocalName($tblBorders, $side);
                    if ($b) {
                        $val = strtolower((string) $this->getAttr($b, 'val'));
                        if ($val !== '' && $val !== 'none' && $val !== 'nil') {
                            $anyVisible = true;
                            break;
                        }
                    }
                }
                if ($tblBorders->childNodes->length > 0 && ! $anyVisible) {
                    $hasOuterBorder = false;
                }
            }
        }

        $trElements = $this->getDirectChildrenByLocalName($table, 'tr');
        if ($trElements === []) {
            return '';
        }

        // Hitung lebar kolom dari tblGrid
        $colWidthsPct = [];
        $tblGrid = $this->findFirstDirectChildByLocalName($table, 'tblGrid');
        if ($tblGrid instanceof DOMElement) {
            $gridCols = [];
            $totalWidth = 0.0;
            foreach ($this->getDirectChildrenByLocalName($tblGrid, 'gridCol') as $gc) {
                $w = (float) $this->getAttr($gc, 'w');
                if ($w > 0) {
                    $gridCols[] = $w;
                    $totalWidth += $w;
                }
            }
            if ($totalWidth > 0 && count($gridCols) > 0) {
                foreach ($gridCols as $w) {
                    $colWidthsPct[] = round(($w / $totalWidth) * 100, 2);
                }
            }
        }

        // Build cell matrix with gridSpan & vMerge rowspan calculation
        $matrix = [];
        $plainRows = [];
        $activeRow = 0;

        foreach ($trElements as $tr) {
            if ($activeRow >= self::MAX_TABLE_ROWS) {
                break;
            }

            $tcElements = $this->getDirectChildrenByLocalName($tr, 'tc');
            if ($tcElements === []) {
                continue;
            }

            $colIdx = 0;
            $matrix[$activeRow] = [];
            $plainRow = [];

            foreach ($tcElements as $tc) {
                if ($colIdx >= self::MAX_TABLE_COLS) {
                    break;
                }

                $tcPr = $this->findFirstDirectChildByLocalName($tc, 'tcPr');
                $colspan = 1;
                $vMerge = null;
                $cellCss = [];

                if ($tcPr instanceof DOMElement) {
                    $gridSpan = $this->findFirstDirectChildByLocalName($tcPr, 'gridSpan');
                    if ($gridSpan) {
                        $colspan = max(1, (int) $this->getAttr($gridSpan, 'val'));
                    }

                    $vmEl = $this->findFirstDirectChildByLocalName($tcPr, 'vMerge');
                    if ($vmEl instanceof DOMElement) {
                        $vmVal = strtolower(trim((string) $this->getAttr($vmEl, 'val')));
                        $vMerge = $vmVal === 'restart' ? 'restart' : 'continue';
                    }

                    $shd = $this->findFirstDirectChildByLocalName($tcPr, 'shd');
                    if ($shd) {
                        $fill = $this->sanitizeHexColor((string) $this->getAttr($shd, 'fill'));
                        if ($fill !== null) {
                            $cellCss[] = "background-color:{$fill}";
                        }
                    }

                    $vAlign = $this->findFirstDirectChildByLocalName($tcPr, 'vAlign');
                    if ($vAlign) {
                        $va = strtolower((string) $this->getAttr($vAlign, 'val'));
                        $cssVa = match ($va) {
                            'center' => 'middle',
                            'bottom' => 'bottom',
                            default => 'top',
                        };
                        $cellCss[] = "vertical-align:{$cssVa}";
                    }
                }

                if ($vMerge === 'continue' && $activeRow > 0) {
                    for ($prev = $activeRow - 1; $prev >= 0; $prev--) {
                        if (isset($matrix[$prev][$colIdx]) && $matrix[$prev][$colIdx]['skip'] === false) {
                            $matrix[$prev][$colIdx]['rowspan']++;
                            break;
                        }
                    }
                    $matrix[$activeRow][$colIdx] = ['skip' => true];
                    $colIdx += $colspan;

                    continue;
                }

                $prevCollect = $this->collectBlocks;
                $this->collectBlocks = false;
                $cellHtml = $this->renderContainerChildren($tc, $zip, $rels, $partPath, $inHeaderFooter);
                $this->collectBlocks = $prevCollect;

                $plainRow[] = trim(html_entity_decode(strip_tags($cellHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                $matrix[$activeRow][$colIdx] = [
                    'skip' => false,
                    'colspan' => $colspan,
                    'rowspan' => 1,
                    'html' => $cellHtml !== '' ? $cellHtml : '&nbsp;',
                    'css' => $cellCss,
                ];

                $colIdx += $colspan;
            }

            $plainRows[] = $plainRow;
            $activeRow++;
        }

        if ($matrix === []) {
            return '';
        }

        $tableClass = $hasOuterBorder ? 'docx-table' : 'docx-table docx-table-borderless';
        $html = '<div class="docx-table-wrap"><table class="'.$tableClass.'">';

        if ($colWidthsPct !== []) {
            $html .= '<colgroup>';
            foreach ($colWidthsPct as $pct) {
                $html .= '<col style="width:'.$pct.'%">';
            }
            $html .= '</colgroup>';
        }

        $html .= '<tbody>';
        foreach ($matrix as $rIdx => $rowCells) {
            $html .= '<tr>';
            foreach ($rowCells as $cell) {
                if ($cell['skip'] === true) {
                    continue;
                }
                $attrs = '';
                if (($cell['colspan'] ?? 1) > 1) {
                    $attrs .= ' colspan="'.(int) $cell['colspan'].'"';
                }
                if (($cell['rowspan'] ?? 1) > 1) {
                    $attrs .= ' rowspan="'.(int) $cell['rowspan'].'"';
                }
                if (! empty($cell['css'])) {
                    $attrs .= ' style="'.e(implode(';', $cell['css'])).'"';
                }
                $tag = ($hasOuterBorder && $rIdx === 0) ? 'th' : 'td';
                $html .= "<{$tag}{$attrs}>{$cell['html']}</{$tag}>";
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';

        if ($this->collectBlocks && $plainRows !== []) {
            $this->blocks[] = [
                'type' => 'table',
                'rows' => $plainRows,
            ];
            $this->blockCount++;
        }

        return $html;
    }

    private function renderFallbackContent(ZipArchive $zip, DOMElement $root): string
    {
        $html = '';
        $texts = [];

        foreach ($this->findDescendantsByLocalName($root, 't') as $tNode) {
            $val = trim($this->cleanUtf8((string) $tNode->nodeValue));
            if ($val !== '') {
                $texts[] = $val;
            }
        }

        if ($texts !== []) {
            $joined = implode(' ', $texts);
            $html .= '<p class="docx-p">'.e($joined).'</p>';
            $this->blocks[] = [
                'type' => 'paragraph',
                'text' => $joined,
            ];
            $this->blockCount++;
        }

        foreach ($this->zipIndex as $lowerPath => $originalName) {
            if (! str_starts_with($lowerPath, 'word/media/')) {
                continue;
            }
            $imgTag = $this->renderImageTag($zip, $originalName, null);
            if ($imgTag !== '') {
                $html .= '<p class="docx-p">'.$imgTag.'</p>';
                $this->blocks[] = [
                    'type' => 'image',
                    'text' => '',
                ];
                $this->blockCount++;
            }
        }

        return $html;
    }

    private function wrapA4Document(string $headerHtml, string $bodyHtml, string $footerHtml): string
    {
        $headerSection = trim($headerHtml) !== ''
            ? '<header class="docx-header">'.$headerHtml.'</header>'
            : '';
        $footerSection = trim($footerHtml) !== ''
            ? '<footer class="docx-footer">'.$footerHtml.'</footer>'
            : '';

        return <<<HTML
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  *, *::before, *::after { box-sizing: border-box; }
  html, body {
    margin: 0;
    padding: 0;
    background: #e2e8f0;
    color: #1e293b;
    font-family: "Calibri", "Segoe UI", "Plus Jakarta Sans", Arial, sans-serif;
    font-size: 10.5pt;
    line-height: 1.5;
    -webkit-font-smoothing: antialiased;
  }
  .docx-canvas {
    padding: 20px 14px 28px;
    display: flex;
    justify-content: center;
  }
  .docx-sheet {
    width: 100%;
    max-width: 794px;
    min-height: 92vh;
    background: #ffffff;
    box-shadow: 0 8px 28px rgba(15, 23, 42, 0.14), 0 1px 3px rgba(15, 23, 42, 0.08);
    border-radius: 4px;
    padding: 44px 52px;
    overflow-wrap: break-word;
  }
  @media (max-width: 640px) {
    .docx-canvas { padding: 10px 6px 18px; }
    .docx-sheet { padding: 24px 18px; }
  }
  .docx-header {
    border-bottom: 1px solid #cbd5e1;
    margin-bottom: 18px;
    padding-bottom: 10px;
    font-size: 9pt;
    color: #475569;
  }
  .docx-footer {
    border-top: 1px solid #cbd5e1;
    margin-top: 24px;
    padding-top: 10px;
    font-size: 9pt;
    color: #64748b;
  }
  .docx-p { margin: 0 0 6pt; }
  .docx-empty-p { margin: 0; height: 8pt; line-height: 8pt; font-size: 1pt; }
  .docx-h1 { font-size: 18pt; font-weight: 700; margin: 10pt 0 6pt; color: #0f172a; line-height: 1.25; }
  .docx-h2 { font-size: 14pt; font-weight: 700; margin: 9pt 0 5pt; color: #0f172a; line-height: 1.3; }
  .docx-h3 { font-size: 11.5pt; font-weight: 700; margin: 8pt 0 4pt; color: #1e293b; line-height: 1.35; }
  .docx-list-item {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    margin: 0 0 3.5pt;
    padding-left: 10px;
  }
  .docx-bullet { font-weight: 700; color: #0f172a; line-height: 1.5; flex-shrink: 0; }
  .docx-list-body { flex: 1; min-width: 0; }
  .docx-table-wrap { width: 100%; overflow-x: auto; margin: 8pt 0 10pt; }
  .docx-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 9.5pt;
    line-height: 1.4;
  }
  .docx-table th, .docx-table td {
    border: 1px solid #94a3b8;
    padding: 5px 8px;
    vertical-align: top;
  }
  .docx-table th {
    background: #f1f5f9;
    font-weight: 700;
  }
  .docx-table-borderless th, .docx-table-borderless td {
    border: none;
    padding: 2px 6px;
    background: transparent;
  }
  .docx-table p { margin: 0 0 2pt; }
  .docx-table p:last-child { margin-bottom: 0; }
  .docx-table .docx-empty-p { height: 2pt; }
  .docx-img {
    display: inline-block;
    max-width: 100%;
    height: auto;
    vertical-align: middle;
    margin: 4px 2px;
  }
  .docx-textbox {
    border: 1px dashed #cbd5e1;
    background: #f8fafc;
    border-radius: 4px;
    padding: 8px 12px;
    margin: 6pt 0;
  }
  .docx-link { color: #0054a6; text-decoration: underline; }
  .docx-hr { margin: 6pt 0; }
  .docx-page-break {
    margin: 22px -12px;
    border-top: 1px dashed #94a3b8;
    text-align: center;
    position: relative;
  }
  .docx-page-break span {
    display: inline-block;
    background: #ffffff;
    color: #64748b;
    font-size: 8pt;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    padding: 0 10px;
    transform: translateY(-55%);
  }
</style>
</head>
<body>
  <div class="docx-canvas">
    <article class="docx-sheet">
      {$headerSection}
      <main>{$bodyHtml}</main>
      {$footerSection}
    </article>
  </div>
</body>
</html>
HTML;
    }

    private function loadXml(string $xml): DOMDocument
    {
        $dom = new DOMDocument;
        $loaded = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if (! $loaded) {
            throw new RuntimeException('Failed to parse XML inside DOCX.');
        }

        return $dom;
    }

    private function getAttr(DOMElement $element, string $localName): ?string
    {
        if (! $element->hasAttributes()) {
            return null;
        }

        foreach ($element->attributes as $attr) {
            if ($attr->localName === $localName) {
                return (string) $attr->nodeValue;
            }
        }

        return null;
    }

    private function isToggleOn(DOMElement $rPr, string $localName): bool
    {
        $el = $this->findFirstDirectChildByLocalName($rPr, $localName);
        if (! $el instanceof DOMElement) {
            return false;
        }

        $val = strtolower(trim((string) ($this->getAttr($el, 'val') ?? 'true')));

        return ! in_array($val, ['0', 'false', 'off'], true);
    }

    /**
     * @return list<DOMElement>
     */
    private function getDirectChildrenByLocalName(?DOMElement $parent, string $localName): array
    {
        if (! $parent instanceof DOMElement) {
            return [];
        }

        $items = [];
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $localName) {
                $items[] = $child;
            }
        }

        return $items;
    }

    private function findFirstDirectChildByLocalName(DOMElement $parent, string $localName): ?DOMElement
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $localName) {
                return $child;
            }
        }

        return null;
    }

    private function findLastDirectChildByLocalName(DOMElement $parent, string $localName): ?DOMElement
    {
        $found = null;
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $localName) {
                $found = $child;
            }
        }

        return $found;
    }

    private function findFirstDescendantByLocalName(DOMElement $parent, string $localName): ?DOMElement
    {
        foreach ($parent->getElementsByTagName('*') as $el) {
            if ($el instanceof DOMElement && $el->localName === $localName) {
                return $el;
            }
        }

        return null;
    }

    /**
     * @return list<DOMElement>
     */
    private function findDescendantsByLocalName(DOMElement $parent, string $localName): array
    {
        $items = [];
        foreach ($parent->getElementsByTagName('*') as $el) {
            if ($el instanceof DOMElement && $el->localName === $localName) {
                $items[] = $el;
            }
        }

        return $items;
    }

    private function detectHeadingLevel(string $style): ?int
    {
        return match (strtolower(trim($style))) {
            'title', 'heading1', 'heading 1', 'judul', 'judul1', 'judul 1' => 1,
            'subtitle', 'heading2', 'heading 2', 'judul2', 'judul 2' => 2,
            'heading3', 'heading 3', 'heading4', 'heading 4', 'judul3', 'judul 3' => 3,
            default => null,
        };
    }

    private function sanitizeHexColor(string $value): ?string
    {
        $clean = ltrim(trim($value), '#');
        if ($clean === '' || strtolower($clean) === 'auto') {
            return null;
        }

        if (preg_match('/^[0-9a-fA-F]{6}$/', $clean) === 1) {
            return '#'.strtolower($clean);
        }

        return null;
    }

    private function hasVisibleHtml(string $html): bool
    {
        if (str_contains($html, '<img')) {
            return true;
        }

        $decoded = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $clean = preg_replace('/[\s\x{00A0}]+/u', '', $decoded) ?? '';

        return $clean !== '';
    }

    private function cleanUtf8(string $value): string
    {
        if (mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }

        $converted = @mb_convert_encoding($value, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');

        return is_string($converted) ? $converted : '';
    }
}
