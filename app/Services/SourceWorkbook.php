<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use ZipArchive;

class SourceWorkbook
{
    private DOMDocument $sheet;

    private string $part;

    private array $editable = [];

    public array $cells = [];

    public array $spans = [];

    public array $widths = [];

    public int $rows = 1;

    public int $cols = 1;

    public string $name;

    public bool $landscape;

    private static function xml(ZipArchive $zip, string $part): DOMDocument
    {
        $xml = new DOMDocument;
        abort_unless($xml->loadXML($zip->getFromName($part), LIBXML_NONET), 422);

        return $xml;
    }

    private static function position(string $ref): array
    {
        preg_match('/^([A-Z]+)(\d+)$/D', $ref, $m);
        $col = 0;
        foreach (str_split($m[1]) as $letter) {
            $col = $col * 26 + ord($letter) - 64;
        }

        return [(int) $m[2], $col];
    }

    public function __construct(private string $path, int $number)
    {
        $zip = new ZipArchive;
        abort_unless($zip->open($path, ZipArchive::RDONLY) === true, 422);
        $tab = self::xml($zip, 'xl/workbook.xml')->getElementsByTagName('sheet')->item($number - 1);
        abort_unless($tab && $tab->getAttribute('state') !== 'veryHidden', 404);
        $this->name = $tab->getAttribute('name');
        foreach (self::xml($zip, 'xl/_rels/workbook.xml.rels')->getElementsByTagName('Relationship') as $link) {
            if ($link->getAttribute('Id') === $tab->getAttribute('r:id')) {
                $this->part = 'xl/worksheets/'.basename($link->getAttribute('Target'));
            }
        }
        $strings = [];
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            foreach (self::xml($zip, 'xl/sharedStrings.xml')->getElementsByTagName('si') as $si) {
                $strings[] = $si->textContent;
            }
        }
        $this->sheet = self::xml($zip, $this->part);
        $zip->close();
        $this->landscape = $this->sheet->getElementsByTagName('pageSetup')->item(0)?->getAttribute('orientation') === 'landscape';
        foreach ($this->sheet->getElementsByTagName('col') as $col) {
            for ($i = (int) $col->getAttribute('min'); $i <= min(100, (int) $col->getAttribute('max')); $i++) {
                $this->widths[$i] = max(3, min(80, (float) $col->getAttribute('width')));
            }
        }
        foreach ((new DOMXPath($this->sheet))->query('//*[local-name()="sheetData"]/*/*[local-name()="c"]') as $cell) {
            $ref = $cell->getAttribute('r');
            [$r,$c] = self::position($ref);
            $v = $cell->getElementsByTagName('v')->item(0)?->textContent ?? '';
            $v = match ($cell->getAttribute('t')) {
                's' => $strings[(int) $v] ?? '',
                'inlineStr' => $cell->textContent,
                default => $v,
            };
            $formula = $cell->getElementsByTagName('f')->length > 0;
            if ($v === '' && ! $formula && ! $cell->hasAttribute('s')) {
                continue;
            }
            $this->rows = max($r, $this->rows);
            $this->cols = max($c, $this->cols);
            $this->cells[$r][$c] = [$ref, $v, $formula];
            if (! $formula) {
                $this->editable[$ref] = $cell;
            }
        }
        foreach ($this->sheet->getElementsByTagName('mergeCell') as $merge) {
            [$start,$end] = explode(':', $merge->getAttribute('ref'));
            [$r,$c] = self::position($start);
            [$last,$right] = self::position($end);
            $this->rows = max($this->rows, $last);
            $this->cols = max($this->cols, $right);
            $this->spans[$r][$c] = [$last - $r + 1, $right - $c + 1];
        }
    }

    public function validateChanges(array $changes): void
    {
        foreach ($changes as $ref => $value) {
            abort_unless(isset($this->editable[$ref]) && is_string($value) && mb_strlen($value) <= 4000 && ! preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value), 422);
        }
    }

    public function downloadCopy(array $changes): string
    {
        $this->validateChanges($changes);
        $file = tempnam(sys_get_temp_dir(), 'smr');
        try {
            abort_unless(copy($this->path, $file), 500);
            $zip = new ZipArchive;
            abort_unless($zip->open($file) === true, 500);
            foreach ($changes as $ref => $value) {
                $cell = $this->editable[$ref];
                while ($cell->firstChild) {
                    $cell->removeChild($cell->firstChild);
                }
                $numeric = preg_match('/^-?(0|[1-9]\d{0,12})(\.\d+)?$/D', $value);
                $cell->setAttribute('t', $numeric ? 'n' : 'inlineStr');
                $node = $cell->appendChild($this->sheet->createElementNS($cell->namespaceURI, $numeric ? 'v' : 'is'));
                if (! $numeric) {
                    $node = $node->appendChild($this->sheet->createElementNS($cell->namespaceURI, 't'));
                    $node->setAttribute('xml:space', 'preserve');
                }
                $node->appendChild($this->sheet->createTextNode($value));
            }
            $zip->addFromString($this->part, $this->sheet->saveXML());
            $book = self::xml($zip, 'xl/workbook.xml');
            $calc = $book->getElementsByTagName('calcPr')->item(0);
            $calc?->setAttribute('fullCalcOnLoad', '1');
            $zip->addFromString('xl/workbook.xml', $book->saveXML());
            abort_unless($zip->close(), 500);

            return file_get_contents($file);
        } finally {
            unlink($file);
        }
    }
}
