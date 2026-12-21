<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\User;
use App\Services\InternalChatService;
use DateInterval;
use DateTimeInterface;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use ZipArchive;

class InternalChatAttachmentController extends Controller
{
    private const MAX_PREVIEW_SHEETS = 10;

    private const MAX_PREVIEW_ROWS = 200;

    private const MAX_PREVIEW_COLS = 50;

    private const MAX_DOCX_BLOCKS = 300;

    private const MAX_DOCX_TABLE_ROWS = 100;

    private const MAX_DOCX_TABLE_COLS = 25;

    private const DOCX_WML_NAMESPACE = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    public function show(Request $request, int $message, InternalChatService $chatService): StreamedResponse|Response
    {
        [$chatMessage, $path] = $this->resolveAuthorizedActiveMessage($request, $message, $chatService);

        $downloadName = $chatMessage->attachment_name ?: basename($path);
        $safeFilename = str_replace(['"', "\r", "\n"], '', $downloadName);
        $forceDownload = $request->boolean('download');
        $isInline = ! $forceDownload && ($chatMessage->isImageAttachment() || $chatMessage->isPdfAttachment());

        $contentType = $chatMessage->isPdfAttachment()
            ? 'application/pdf'
            : ((string) ($chatMessage->attachment_mime ?: 'application/octet-stream'));

        try {
            $contents = $chatService->decryptAttachmentContents($chatMessage);
        } catch (Throwable) {
            abort(500, 'Lampiran terenkripsi tidak dapat dibuka.');
        }

        $disposition = ($isInline ? 'inline' : 'attachment').'; filename="'.$safeFilename.'"';

        return response($contents, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => $disposition,
            'Content-Length' => (string) strlen($contents),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function preview(Request $request, int $message, InternalChatService $chatService): JsonResponse
    {
        [$chatMessage, $path] = $this->resolveAuthorizedActiveMessage($request, $message, $chatService);

        if (! $chatMessage->isSpreadsheetPreviewableAttachment() && ! $chatMessage->isDocxPreviewableAttachment()) {
            return response()->json([
                'message' => 'Format lampiran ini tidak mendukung pratinjau langsung. Silakan unduh file.',
            ], 422);
        }

        $extension = $chatMessage->attachmentExtension();

        if ($chatMessage->isDocxPreviewableAttachment()) {
            $tempPath = null;
            try {
                $tempPath = $chatService->decryptAttachmentToTempFile($chatMessage);
                [$blocks, $truncated] = $this->readDocxBlocks($tempPath);
            } catch (Throwable) {
                return response()->json([
                    'message' => 'File Word (.docx) tidak dapat dipratinjau. Silakan unduh file untuk membukanya.',
                ], 422);
            } finally {
                if (is_string($tempPath) && $tempPath !== '') {
                    @unlink($tempPath);
                }
            }

            return response()->json([
                'kind' => 'docx',
                'file_name' => $chatMessage->attachment_name ?: basename($path),
                'file_size' => $chatMessage->formattedAttachmentSize(),
                'extension' => 'docx',
                'max_blocks' => self::MAX_DOCX_BLOCKS,
                'block_count' => count($blocks),
                'truncated' => $truncated,
                'blocks' => $blocks,
            ], 200, [
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $tempPath = null;
        try {
            $tempPath = $chatService->decryptAttachmentToTempFile($chatMessage);
            $sheets = $extension === 'csv'
                ? $this->readCsvSheets($tempPath)
                : $this->readXlsxSheets($tempPath);
        } catch (Throwable) {
            return response()->json([
                'message' => 'File spreadsheet tidak dapat dipratinjau. Silakan unduh file untuk membukanya.',
            ], 422);
        } finally {
            if (is_string($tempPath) && $tempPath !== '') {
                @unlink($tempPath);
            }
        }

        return response()->json([
            'kind' => 'spreadsheet',
            'file_name' => $chatMessage->attachment_name ?: basename($path),
            'file_size' => $chatMessage->formattedAttachmentSize(),
            'extension' => $extension,
            'max_rows' => self::MAX_PREVIEW_ROWS,
            'sheets' => $sheets,
        ], 200, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array{0: ChatMessage, 1: string}
     */
    private function resolveAuthorizedActiveMessage(Request $request, int $message, InternalChatService $chatService): array
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $chatMessage = ChatMessage::withTrashed()->with('conversation')->findOrFail($message);
        $conversation = $chatMessage->conversation;

        if ($conversation === null || ! $conversation->hasParticipant((int) $user->id)) {
            abort(403, 'Anda tidak memiliki akses ke lampiran ini.');
        }

        if ($chatMessage->trashed() || blank($chatMessage->attachment_name)) {
            abort(404, 'Lampiran tidak ditemukan.');
        }

        if ($chatService->expireAttachmentIfPastDue($chatMessage)) {
            abort(410, 'Lampiran sudah kedaluwarsa dan dihapus otomatis setelah 30 menit.');
        }

        $path = (string) ($chatMessage->attachment_path ?? '');
        if ($path === '' || ! Storage::disk(InternalChatService::ATTACHMENT_DISK)->exists($path)) {
            $chatMessage->forceFill([
                'attachment_path' => null,
                'attachment_expired_at' => $chatMessage->attachment_expired_at ?? now(),
            ])->save();

            abort(410, 'Lampiran sudah kedaluwarsa dan dihapus otomatis setelah 30 menit.');
        }

        return [$chatMessage, $path];
    }

    /**
     * @return list<array{name: string, rows: list<list<string>>, col_count: int, row_count: int, truncated: bool}>
     */
    private function readXlsxSheets(string $fullPath): array
    {
        $reader = new XlsxReader;
        $reader->open($fullPath);

        try {
            return $this->extractSheets($reader->getSheetIterator(), 'Sheet');
        } finally {
            $reader->close();
        }
    }

    /**
     * @return list<array{name: string, rows: list<list<string>>, col_count: int, row_count: int, truncated: bool}>
     */
    private function readCsvSheets(string $fullPath): array
    {
        $options = new CsvOptions;
        $options->FIELD_DELIMITER = $this->detectCsvDelimiter($fullPath);

        $reader = new CsvReader($options);
        $reader->open($fullPath);

        try {
            return $this->extractSheets($reader->getSheetIterator(), 'CSV');
        } finally {
            $reader->close();
        }
    }

    /**
     * @param  iterable<object>  $sheetIterator
     * @return list<array{name: string, rows: list<list<string>>, col_count: int, row_count: int, truncated: bool}>
     */
    private function extractSheets(iterable $sheetIterator, string $defaultPrefix): array
    {
        $sheets = [];
        $sheetIndex = 0;

        foreach ($sheetIterator as $sheet) {
            $sheetIndex++;
            if ($sheetIndex > self::MAX_PREVIEW_SHEETS) {
                break;
            }

            $rows = [];
            $maxCols = 0;
            $truncated = false;
            $rowCounter = 0;

            foreach ($sheet->getRowIterator() as $row) {
                $rowCounter++;
                if ($rowCounter > self::MAX_PREVIEW_ROWS) {
                    $truncated = true;
                    break;
                }

                $rawValues = $row->toArray();
                $sliced = array_slice($rawValues, 0, self::MAX_PREVIEW_COLS);
                $formatted = array_map(fn (mixed $value): string => $this->formatCellValue($value), $sliced);

                if (count($formatted) > $maxCols) {
                    $maxCols = count($formatted);
                }

                $rows[] = $formatted;
            }

            $colCount = min(self::MAX_PREVIEW_COLS, $maxCols);
            if ($colCount > 0) {
                $rows = array_map(
                    static fn (array $rowValues): array => array_pad($rowValues, $colCount, ''),
                    $rows,
                );
            }

            $rawName = method_exists($sheet, 'getName') ? trim((string) $sheet->getName()) : '';
            $sheetName = $rawName !== '' ? $rawName : "{$defaultPrefix} {$sheetIndex}";

            $sheets[] = [
                'name' => $this->cleanUtf8($sheetName),
                'rows' => $rows,
                'col_count' => $colCount,
                'row_count' => count($rows),
                'truncated' => $truncated,
            ];
        }

        return $sheets;
    }

    private function detectCsvDelimiter(string $fullPath): string
    {
        $handle = @fopen($fullPath, 'r');
        if ($handle === false) {
            return ',';
        }

        try {
            $sample = '';
            while (($line = fgets($handle)) !== false) {
                $trimmed = trim($line);
                if ($trimmed !== '') {
                    $sample = $trimmed;
                    break;
                }
            }
        } finally {
            fclose($handle);
        }

        if ($sample === '') {
            return ',';
        }

        $counts = [
            ',' => substr_count($sample, ','),
            ';' => substr_count($sample, ';'),
            "\t" => substr_count($sample, "\t"),
        ];

        arsort($counts);
        $topDelimiter = (string) array_key_first($counts);

        return ($counts[$topDelimiter] ?? 0) > 0 ? $topDelimiter : ',';
    }

    private function formatCellValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i:s') === '00:00:00'
                ? $value->format('Y-m-d')
                : $value->format('Y-m-d H:i');
        }

        if ($value instanceof DateInterval) {
            return $value->format('%H:%I:%S');
        }

        if (is_bool($value)) {
            return $value ? 'TRUE' : 'FALSE';
        }

        if (is_scalar($value)) {
            return $this->cleanUtf8((string) $value);
        }

        return '';
    }

    private function readDocxBlocks(string $fullPath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($fullPath) !== true) {
            throw new RuntimeException('Cannot open DOCX archive.');
        }

        try {
            $xml = $zip->getFromName('word/document.xml');
            if (! is_string($xml) || $xml === '') {
                throw new RuntimeException('Missing word/document.xml inside DOCX archive.');
            }
        } finally {
            $zip->close();
        }

        $document = new DOMDocument;
        $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if (! $loaded) {
            throw new RuntimeException('Invalid DOCX XML.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', self::DOCX_WML_NAMESPACE);

        $bodyNodes = $xpath->query('//w:body');
        if ($bodyNodes === false || $bodyNodes->length === 0) {
            return [[], false];
        }

        $body = $bodyNodes->item(0);
        if (! $body instanceof DOMNode) {
            return [[], false];
        }

        $blocks = [];
        $truncated = false;

        foreach ($body->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            if (count($blocks) >= self::MAX_DOCX_BLOCKS) {
                $truncated = true;
                break;
            }

            $localName = $child->localName;
            if ($localName === 'p') {
                $block = $this->parseDocxParagraph($xpath, $child);
                if ($block !== null) {
                    $blocks[] = $block;
                }
            } elseif ($localName === 'tbl') {
                $tableBlock = $this->parseDocxTable($xpath, $child);
                if ($tableBlock !== null) {
                    $blocks[] = $tableBlock;
                }
            }
        }

        return [$blocks, $truncated];
    }

    /**
     * @return array{type: string, level?: int, text: string}|null
     */
    private function parseDocxParagraph(DOMXPath $xpath, DOMElement $paragraph): ?array
    {
        $text = $this->extractDocxText($xpath, $paragraph);
        if (trim($text) === '') {
            return null;
        }

        $styleNodes = $xpath->query('w:pPr/w:pStyle/@w:val', $paragraph);
        $styleVal = ($styleNodes !== false && $styleNodes->length > 0)
            ? strtolower(trim((string) $styleNodes->item(0)?->nodeValue))
            : '';

        $headingLevel = match ($styleVal) {
            'title', 'heading1', 'heading 1' => 1,
            'subtitle', 'heading2', 'heading 2' => 2,
            'heading3', 'heading 3', 'heading4', 'heading 4' => 3,
            default => null,
        };

        if ($headingLevel !== null) {
            return [
                'type' => 'heading',
                'level' => $headingLevel,
                'text' => $this->cleanUtf8($text),
            ];
        }

        $numPrNodes = $xpath->query('w:pPr/w:numPr', $paragraph);
        if ($numPrNodes !== false && $numPrNodes->length > 0) {
            return [
                'type' => 'list_item',
                'text' => $this->cleanUtf8($text),
            ];
        }

        return [
            'type' => 'paragraph',
            'text' => $this->cleanUtf8($text),
        ];
    }

    /**
     * @return array{type: 'table', rows: list<list<string>>}|null
     */
    private function parseDocxTable(DOMXPath $xpath, DOMElement $table): ?array
    {
        $trNodes = $xpath->query('w:tr', $table);
        if ($trNodes === false || $trNodes->length === 0) {
            return null;
        }

        $rows = [];
        $maxCols = 0;
        $rowCount = 0;

        foreach ($trNodes as $tr) {
            if (! $tr instanceof DOMElement) {
                continue;
            }

            $rowCount++;
            if ($rowCount > self::MAX_DOCX_TABLE_ROWS) {
                break;
            }

            $tcNodes = $xpath->query('w:tc', $tr);
            if ($tcNodes === false) {
                continue;
            }

            $rowValues = [];
            $colCount = 0;

            foreach ($tcNodes as $tc) {
                if (! $tc instanceof DOMElement) {
                    continue;
                }

                $colCount++;
                if ($colCount > self::MAX_DOCX_TABLE_COLS) {
                    break;
                }

                $cellParagraphs = $xpath->query('w:p', $tc);
                $lines = [];
                if ($cellParagraphs !== false) {
                    foreach ($cellParagraphs as $p) {
                        if (! $p instanceof DOMElement) {
                            continue;
                        }
                        $pText = trim($this->extractDocxText($xpath, $p));
                        if ($pText !== '') {
                            $lines[] = $this->cleanUtf8($pText);
                        }
                    }
                }

                $rowValues[] = implode("\n", $lines);
            }

            if (count($rowValues) > $maxCols) {
                $maxCols = count($rowValues);
            }

            $rows[] = $rowValues;
        }

        if ($rows === [] || $maxCols === 0) {
            return null;
        }

        $rows = array_map(
            static fn (array $r): array => array_pad($r, $maxCols, ''),
            $rows,
        );

        return [
            'type' => 'table',
            'rows' => $rows,
        ];
    }

    private function extractDocxText(DOMXPath $xpath, DOMElement $node): string
    {
        $tokens = $xpath->query('.//w:t | .//w:tab | .//w:br', $node);
        if ($tokens === false || $tokens->length === 0) {
            return '';
        }

        $out = '';
        foreach ($tokens as $token) {
            if (! $token instanceof DOMElement) {
                continue;
            }

            $out .= match ($token->localName) {
                'tab' => ' ',
                'br' => "\n",
                default => (string) $token->nodeValue,
            };
        }

        return $out;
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
