<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Энгийн .xlsx / .csv уншигч (гадны сангүй). Эхний хуудасны мөрүүдийг текстийн массиваар буцаана.
 * Хоосон нүдийг баганын байрлалаар нь хадгална (B3 → index 1).
 */
class XlsxReader
{
    private const REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /** @return list<list<string>> */
    public static function read(string $path, string $extension): array
    {
        return strtolower($extension) === 'csv' ? self::readCsv($path) : self::readXlsx($path);
    }

    /** @return list<list<string>> */
    private static function readCsv(string $path): array
    {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content); // UTF-8 BOM
        $first = strtok($content, "\n") ?: '';
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

        $rows = [];
        $handle = fopen('php://memory', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        while (($row = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $rows[] = array_map(fn ($v) => trim((string) $v), $row);
        }
        fclose($handle);

        return $rows;
    }

    /** @return list<list<string>> */
    private static function readXlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Excel файлыг нээж чадсангүй.');
        }

        try {
            $strings = [];
            if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
                foreach (self::xml($xml)->si as $si) {
                    $strings[] = self::text($si);
                }
            }

            $sheet = $zip->getFromName(self::firstSheetPath($zip));
            if ($sheet === false) {
                throw new RuntimeException('Excel файлд хуудас олдсонгүй.');
            }

            $rows = [];
            foreach (self::xml($sheet)->sheetData->row ?? [] as $row) {
                $cells = [];
                foreach ($row->c as $c) {
                    $index = self::columnIndex((string) $c['r']) ?? count($cells);
                    $type = (string) $c['t'];
                    $value = match ($type) {
                        's' => $strings[(int) $c->v] ?? '',
                        'inlineStr' => self::text($c->is),
                        'b' => ((string) $c->v) === '1' ? 'TRUE' : 'FALSE',
                        default => (string) $c->v,
                    };
                    $cells[$index] = trim($value);
                }
                if ($cells) {
                    $max = max(array_keys($cells));
                    $rows[] = array_map(fn ($i) => $cells[$i] ?? '', range(0, $max));
                } else {
                    $rows[] = [];
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private static function firstSheetPath(ZipArchive $zip): string
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($workbook !== false && $rels !== false) {
            $first = self::xml($workbook)->sheets->sheet[0] ?? null;
            $id = $first ? (string) $first->attributes(self::REL_NS)['id'] : null;
            foreach (self::xml($rels)->Relationship as $rel) {
                if ((string) $rel['Id'] === $id) {
                    $target = ltrim((string) $rel['Target'], '/');

                    return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function xml(string $content): SimpleXMLElement
    {
        $xml = simplexml_load_string($content, SimpleXMLElement::class, LIBXML_NONET);
        if ($xml === false) {
            throw new RuntimeException('Excel файлын бүтэц буруу байна.');
        }

        return $xml;
    }

    /** <si>/<is> доторх энгийн болон баялаг (r/t) текстийг нийлүүлнэ */
    private static function text(?SimpleXMLElement $node): string
    {
        if (! $node) {
            return '';
        }
        if (isset($node->t)) {
            return (string) $node->t;
        }
        $out = '';
        foreach ($node->r as $run) {
            $out .= (string) $run->t;
        }

        return $out;
    }

    /** "C12" → 2 */
    private static function columnIndex(string $ref): ?int
    {
        if (! preg_match('/^([A-Z]+)/', $ref, $m)) {
            return null;
        }
        $n = 0;
        foreach (str_split($m[1]) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }
}
