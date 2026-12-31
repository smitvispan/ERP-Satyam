<?php

namespace App\Services;

/**
 * Minimal dependency-free PDF 1.4 generator for A4 documents.
 */
class SimplePdf
{
    private float $width;

    private float $height;

    private float $y;

    private float $margin = 36.0;

    /** @var array<int, string> */
    private array $pages = [];

    private string $current = '';

    public function __construct(bool $landscape = false)
    {
        $this->width = $landscape ? 841.89 : 595.28;
        $this->height = $landscape ? 595.28 : 841.89;
        $this->addPage();
    }

    public function addPage(): void
    {
        if ($this->current !== '') {
            $this->pages[] = $this->current;
        }
        $this->current = '';
        $this->y = $this->height - $this->margin;
    }

    public function pageWidth(): float
    {
        return $this->width;
    }

    public function contentWidth(): float
    {
        return $this->width - ($this->margin * 2);
    }

    public function margin(): float
    {
        return $this->margin;
    }

    public function y(): float
    {
        return $this->y;
    }

    public function setY(float $y): void
    {
        $this->y = $y;
    }

    public function moveY(float $delta): void
    {
        $this->y -= $delta;
        if ($this->y < $this->margin + 24) {
            $this->addPage();
        }
    }

    public function ensureSpace(float $needed): void
    {
        if ($this->y - $needed < $this->margin + 24) {
            $this->addPage();
        }
    }

    public function rect(float $x, float $yTop, float $w, float $h, ?string $fillRgb = null, ?string $strokeRgb = '0.75 0.78 0.82', float $lineWidth = 0.6): void
    {
        $yBottom = $yTop - $h;
        $ops = [];
        $ops[] = sprintf('%.2F w', $lineWidth);
        if ($fillRgb !== null) {
            $ops[] = $fillRgb.' rg';
        }
        if ($strokeRgb !== null) {
            $ops[] = $strokeRgb.' RG';
        }
        $ops[] = sprintf('%.2F %.2F %.2F %.2F re', $x, $yBottom, $w, $h);
        if ($fillRgb !== null && $strokeRgb !== null) {
            $ops[] = 'B';
        } elseif ($fillRgb !== null) {
            $ops[] = 'f';
        } else {
            $ops[] = 'S';
        }
        $this->current .= implode("\n", $ops)."\n";
    }

    public function line(float $x1, float $y1, float $x2, float $y2, string $strokeRgb = '0.75 0.78 0.82', float $lineWidth = 0.6): void
    {
        $this->current .= sprintf("%.2F w\n%s RG\n%.2F %.2F m\n%.2F %.2F l\nS\n", $lineWidth, $strokeRgb, $x1, $y1, $x2, $y2);
    }

    public function text(float $x, float $y, string $text, float $size = 9.5, bool $bold = false, string $rgb = '0.07 0.17 0.23', string $align = 'left', float $boxWidth = 0.0): void
    {
        $clean = $this->cleanText($text);
        $font = $bold ? 'F2' : 'F1';
        $drawX = $x;
        if ($align === 'right' && $boxWidth > 0) {
            $drawX = $x + max(0.0, $boxWidth - $this->estimateWidth($clean, $size, $bold));
        } elseif ($align === 'center' && $boxWidth > 0) {
            $drawX = $x + max(0.0, ($boxWidth - $this->estimateWidth($clean, $size, $bold)) / 2);
        }
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
        $this->current .= sprintf("BT\n/%s %.2F Tf\n%s rg\n%.2F %.2F Td\n(%s) Tj\nET\n", $font, $size, $rgb, $drawX, $y, $escaped);
    }

    /**
     * @return array<int, string>
     */
    public function wrapText(string $text, float $maxWidth, float $size = 9.5, bool $bold = false): array
    {
        $clean = $this->cleanText($text);
        if ($clean === '') {
            return [''];
        }
        $lines = [];
        foreach (explode("\n", $clean) as $paragraph) {
            $words = preg_split('/\s+/', trim($paragraph)) ?: [''];
            $line = '';
            foreach ($words as $word) {
                $candidate = $line === '' ? $word : $line.' '.$word;
                if ($this->estimateWidth($candidate, $size, $bold) <= $maxWidth) {
                    $line = $candidate;
                } else {
                    if ($line !== '') {
                        $lines[] = $line;
                    }
                    $line = $word;
                }
            }
            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return $lines ?: [''];
    }

    public function output(): string
    {
        $pages = $this->pages;
        if ($this->current !== '') {
            $pages[] = $this->current;
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $pageIds = [];
        $nextId = 5;
        foreach ($pages as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageIds[] = $pageId.' 0 R';
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                $this->width,
                $this->height,
                $contentId
            );
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageIds).'] /Count '.count($pageIds).' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        foreach ($objects as $id => $body) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }

    private function estimateWidth(string $text, float $size, bool $bold): float
    {
        return strlen($text) * $size * ($bold ? 0.56 : 0.51);
    }

    private function cleanText(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        $value = $converted !== false ? $converted : $text;

        return preg_replace('/[^\x20-\x7E\x80-\xFF\n]/', ' ', $value) ?? '';
    }
}
