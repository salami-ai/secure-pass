<?php

namespace App\Support;

/**
 * Minimal PDF writer for estate activity reports (no external PDF package).
 */
final class ReportPdfBuilder
{
    private const PAGE_WIDTH = 595.28;

    private const PAGE_HEIGHT = 841.89;

    private const MARGIN = 40.0;

    /** @var list<string> */
    private array $pageContents = [];

    private string $content = '';

    private float $y;

    public function __construct(
        private readonly string $title,
        private readonly string $subtitle = '',
    ) {
        $this->startPage();
        $this->writeCentered($this->title, 16, true);
        if ($this->subtitle !== '') {
            $this->writeCentered($this->subtitle, 10, false);
        }
        $this->y -= 8;
        $this->rule();
    }

    public function heading(string $text): self
    {
        $this->ensureSpace(28);
        $this->y -= 6;
        $this->writeText($text, self::MARGIN, $this->y, 12, true);
        $this->y -= 16;

        return $this;
    }

    public function paragraph(string $text): self
    {
        foreach ($this->wrap($text, 95) as $line) {
            $this->ensureSpace(14);
            $this->writeText($line, self::MARGIN, $this->y, 10, false);
            $this->y -= 13;
        }

        return $this;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     * @param  list<float>  $widths  relative column weights
     */
    public function table(array $headers, array $rows, array $widths): self
    {
        $usable = self::PAGE_WIDTH - (self::MARGIN * 2);
        $totalWeight = array_sum($widths) ?: 1;
        $colWidths = array_map(fn (float $w) => ($w / $totalWeight) * $usable, $widths);

        $this->ensureSpace(22);
        $this->drawRow($headers, $colWidths, true);
        $this->rule();

        if ($rows === []) {
            $this->paragraph('No records in this period.');

            return $this;
        }

        foreach ($rows as $row) {
            $this->ensureSpace(16);
            $this->drawRow($row, $colWidths, false);
        }

        $this->y -= 8;

        return $this;
    }

    public function render(): string
    {
        $this->flushPage();

        $objects = [];
        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';

        $kids = [];
        $pageCount = count($this->pageContents);
        for ($i = 0; $i < $pageCount; $i++) {
            $kids[] = (3 + ($i * 2)).' 0 R';
        }
        $objects[] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$pageCount.' >>';

        foreach ($this->pageContents as $index => $stream) {
            $contentId = 4 + ($index * 2);
            $pageId = 3 + ($index * 2);
            $objects[] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Contents %d 0 R /Resources << /Font << /F1 %d 0 R /F2 %d 0 R >> >> >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentId,
                3 + ($pageCount * 2),
                4 + ($pageCount * 2),
            );
            $objects[] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream";
        }

        $fontBase = 3 + ($pageCount * 2);
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref\n0 '.(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= 'trailer << /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\n";
        $pdf .= "startxref\n{$xref}\n%%EOF";

        return $pdf;
    }

    private function startPage(): void
    {
        $this->content = "BT\n";
        $this->y = self::PAGE_HEIGHT - self::MARGIN;
    }

    private function flushPage(): void
    {
        if ($this->content === '') {
            return;
        }

        $this->content .= "ET\n";
        $this->pageContents[] = $this->content;
        $this->content = '';
    }

    private function ensureSpace(float $needed): void
    {
        if ($this->y - $needed < self::MARGIN) {
            $this->flushPage();
            $this->startPage();
            $this->writeText($this->title.' (continued)', self::MARGIN, $this->y, 9, false);
            $this->y -= 18;
            $this->rule();
        }
    }

    private function rule(): void
    {
        $this->ensureSpace(10);
        $this->content .= "ET\n".sprintf(
            "0.75 w %.2f %.2f m %.2f %.2f l S\n",
            self::MARGIN,
            $this->y,
            self::PAGE_WIDTH - self::MARGIN,
            $this->y,
        )."BT\n";
        $this->y -= 12;
    }

    private function writeCentered(string $text, float $size, bool $bold): void
    {
        $width = $this->textWidth($text, $size);
        $x = (self::PAGE_WIDTH - $width) / 2;
        $this->writeText($text, $x, $this->y, $size, $bold);
        $this->y -= $size + 6;
    }

    /**
     * @param  list<string>  $cells
     * @param  list<float>  $widths
     */
    private function drawRow(array $cells, array $widths, bool $bold): void
    {
        $x = self::MARGIN;
        foreach ($cells as $i => $cell) {
            $maxChars = max(4, (int) floor(($widths[$i] ?? 40) / ($bold ? 6.2 : 5.2)));
            $text = $this->truncate((string) $cell, $maxChars);
            $this->writeText($text, $x, $this->y, 9, $bold);
            $x += $widths[$i] ?? 40;
        }
        $this->y -= 14;
    }

    private function writeText(string $text, float $x, float $y, float $size, bool $bold): void
    {
        $font = $bold ? '/F2' : '/F1';
        $this->content .= sprintf(
            "%s %.2f Tf 1 0 0 1 %.2f %.2f Tm (%s) Tj\n",
            $font,
            $size,
            $x,
            $y,
            $this->escape($text),
        );
    }

    private function escape(string $text): string
    {
        $text = str_replace(
            ['₦', '–', '—', '−', '…', '·', '•', '’', '‘', '“', '”', ' '],
            ['NGN ', '-', '-', '-', '...', '|', '-', "'", "'", '"', '"', ' '],
            $text,
        );
        $text = preg_replace('/[^\x20-\x7E]/', '', $text) ?? $text;
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);

        return $text;
    }

    private function truncate(string $text, int $maxChars): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        if (mb_strlen($text) <= $maxChars) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, max(1, $maxChars - 3))).'...';
    }

    /**
     * @return list<string>
     */
    private function wrap(string $text, int $width): array
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $lines = [];
        $current = '';
        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            if (mb_strlen($candidate) > $width && $current !== '') {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines ?: [''];
    }

    private function textWidth(string $text, float $size): float
    {
        return mb_strlen($text) * ($size * 0.5);
    }
}
