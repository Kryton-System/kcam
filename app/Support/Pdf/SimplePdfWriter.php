<?php

declare(strict_types=1);

namespace App\Support\Pdf;

/**
 * Minimal, dependency-free PDF 1.4 writer for A4 portrait documents.
 *
 * Used as a universal fallback whenever headless Chromium is unavailable so PDF export
 * endpoints always return a valid downloadable application/pdf binary.
 */
final class SimplePdfWriter
{
    private const PAGE_WIDTH = 595.28;

    private const PAGE_HEIGHT = 841.89;

    private const MARGIN_X = 48.0;

    private const MARGIN_BOTTOM = 54.0;

    /** @var list<string> */
    private array $pages = [];

    private string $currentStream = '';

    private float $cursorY = 785.0;

    public function __construct()
    {
        $this->startPage();
    }

    public function addHeader(string $schoolName, string $title, ?string $subtitle = null): void
    {
        $this->writeCentered($schoolName, 16, true);
        $this->cursorY -= 6;
        $this->writeCentered($title, 13, true);

        if ($subtitle !== null && $subtitle !== '') {
            $this->cursorY -= 4;
            $this->writeCentered($subtitle, 10, false);
        }

        $this->cursorY -= 10;
        $this->drawRule();
        $this->cursorY -= 14;
    }

    /**
     * @param  array<string, string>  $pairs
     */
    public function addMetadata(array $pairs): void
    {
        foreach ($pairs as $label => $value) {
            $this->ensureSpace(16);
            $this->drawText(self::MARGIN_X, $this->cursorY, $label.':', 10, true);
            $this->drawText(self::MARGIN_X + 135, $this->cursorY, $value, 10, false);
            $this->cursorY -= 15;
        }

        $this->cursorY -= 8;
    }

    public function addParagraph(string $text, int $fontSize = 11): void
    {
        $maxChars = (int) floor((self::PAGE_WIDTH - 2 * self::MARGIN_X) / ($fontSize * 0.52));
        $lines = explode("\n", wordwrap($this->ascii($text), max(30, $maxChars), "\n", true));

        foreach ($lines as $line) {
            $this->ensureSpace($fontSize + 6);
            $this->drawText(self::MARGIN_X, $this->cursorY, $line, $fontSize, false);
            $this->cursorY -= ($fontSize + 5);
        }

        $this->cursorY -= 8;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     * @param  list<float>|null  $widths
     */
    public function addTable(array $headers, array $rows, ?array $widths = null): void
    {
        $usableWidth = self::PAGE_WIDTH - (2 * self::MARGIN_X);
        $colCount = max(1, count($headers));

        if ($widths === null) {
            $widths = array_fill(0, $colCount, $usableWidth / $colCount);
        }

        $this->ensureSpace(44);
        $this->drawTableRow($headers, $widths, true);

        foreach ($rows as $row) {
            $this->ensureSpace(22);
            $this->drawTableRow($row, $widths, false);
        }

        $this->cursorY -= 12;
    }

    /**
     * @param  list<string>  $labels
     */
    public function addSignatures(array $labels): void
    {
        $this->ensureSpace(60);
        $this->cursorY -= 26;

        $count = max(1, count($labels));
        $usableWidth = self::PAGE_WIDTH - (2 * self::MARGIN_X);
        $slotWidth = $usableWidth / $count;

        foreach ($labels as $index => $label) {
            $x1 = self::MARGIN_X + ($index * $slotWidth) + 8;
            $x2 = $x1 + $slotWidth - 24;
            $y = $this->cursorY;
            $this->currentStream .= sprintf("0.75 w 0.4 0.45 0.52 RG %.2F %.2F m %.2F %.2F l S\n", $x1, $y + 12, $x2, $y + 12);
            $this->drawText($x1, $y, $label, 9, false);
        }

        $this->cursorY -= 20;
    }

    public function output(): string
    {
        $allPages = [...$this->pages, $this->currentStream];

        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

        $pageObjectIds = [];
        $nextId = 5; // 3 = Helvetica, 4 = Helvetica-Bold

        $pageBodies = [];

        foreach ($allPages as $stream) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageObjectIds[] = $pageId;

            $pageBodies[] = "{$pageId} 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ".sprintf('%.2F %.2F', self::PAGE_WIDTH, self::PAGE_HEIGHT)."] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>\nendobj\n";
            $pageBodies[] = "{$contentId} 0 obj\n<< /Length ".strlen($stream)." >>\nstream\n{$stream}endstream\nendobj\n";
        }

        $kids = implode(' ', array_map(fn (int $id): string => "{$id} 0 R", $pageObjectIds));
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [{$kids}] /Count ".count($pageObjectIds)." >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";

        foreach ($pageBodies as $body) {
            $objects[] = $body;
        }

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";

        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private function startPage(): void
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
        }

        $this->currentStream = '';
        $this->cursorY = self::PAGE_HEIGHT - 54.0;
    }

    private function ensureSpace(float $needed): void
    {
        if ($this->cursorY - $needed < self::MARGIN_BOTTOM) {
            $this->startPage();
        }
    }

    private function writeCentered(string $text, int $size, bool $bold): void
    {
        $clean = $this->ascii($text);
        $estimatedWidth = strlen($clean) * ($size * 0.50);
        $x = max(self::MARGIN_X, (self::PAGE_WIDTH - $estimatedWidth) / 2);

        $this->ensureSpace($size + 6);
        $this->drawText($x, $this->cursorY, $clean, $size, $bold);
        $this->cursorY -= ($size + 4);
    }

    private function drawRule(): void
    {
        $x1 = self::MARGIN_X;
        $x2 = self::PAGE_WIDTH - self::MARGIN_X;
        $y = $this->cursorY;
        $this->currentStream .= sprintf("0.8 w 0.8 0.84 0.88 RG %.2F %.2F m %.2F %.2F l S\n", $x1, $y, $x2, $y);
    }

    /**
     * @param  list<string>  $cells
     * @param  list<float>  $widths
     */
    private function drawTableRow(array $cells, array $widths, bool $isHeader): void
    {
        $rowHeight = 20.0;
        $yTop = $this->cursorY + 12;
        $yBottom = $yTop - $rowHeight;
        $usableWidth = array_sum($widths);

        if ($isHeader) {
            $this->currentStream .= sprintf(
                "0.94 0.96 0.98 rg %.2F %.2F %.2F %.2F re f\n",
                self::MARGIN_X,
                $yBottom,
                $usableWidth,
                $rowHeight,
            );
        }

        $this->currentStream .= sprintf(
            "0.5 w 0.82 0.85 0.89 RG %.2F %.2F %.2F %.2F re S\n",
            self::MARGIN_X,
            $yBottom,
            $usableWidth,
            $rowHeight,
        );

        $x = self::MARGIN_X;

        foreach ($widths as $idx => $width) {
            $text = $cells[$idx] ?? '';
            $maxChars = max(4, (int) floor(($width - 8) / 5.2));
            $clipped = mb_strimwidth($this->ascii($text), 0, $maxChars, '..');

            $this->drawText($x + 5, $yBottom + 6, $clipped, 9, $isHeader);
            $x += $width;
        }

        $this->cursorY -= $rowHeight;
    }

    private function drawText(float $x, float $y, string $text, int $size, bool $bold): void
    {
        $font = $bold ? 'F2' : 'F1';
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $this->ascii($text));
        $this->currentStream .= sprintf(
            "BT /%s %d Tf 0.06 0.09 0.16 rg %.2F %.2F Td (%s) Tj ET\n",
            $font,
            $size,
            $x,
            $y,
            $escaped,
        );
    }

    private function ascii(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        $clean = $converted !== false ? $converted : $text;

        return preg_replace('/[^\x20-\x7E]/', ' ', $clean) ?? '';
    }
}
