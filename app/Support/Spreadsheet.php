<?php

namespace App\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Excel and CSV import/export. CSV files are written with a UTF-8 byte order
 * mark so Excel shows Bangla text correctly.
 */
class Spreadsheet
{
    /**
     * Read an uploaded .xlsx or .csv into rows keyed by the (lower-cased)
     * header row.
     */
    public static function read(string $path, string $ext): array
    {
        $raw = [];
        if (in_array(strtolower($ext), ['xlsx'], true)) {
            $reader = new XlsxReader();
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $raw[] = array_map(fn ($c) => is_scalar($c) || $c === null ? (string) $c : (method_exists($c, 'format') ? $c->format('Y-m-d H:i') : ''), $row->toArray());
                }
                break;
            }
            $reader->close();
        } else {
            $h = fopen($path, 'r');
            $first = true;
            while (($line = fgetcsv($h, 0, ',', '"', '\\')) !== false) {
                if ($first) {
                    $line[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $line[0]);
                    $first = false;
                }
                $raw[] = $line;
            }
            fclose($h);
        }

        if (! $raw) {
            return [];
        }
        $headers = array_map(fn ($h) => strtolower(trim(preg_replace('/\s+/', '_', (string) $h))), array_shift($raw));
        $rows = [];
        foreach ($raw as $r) {
            if (! array_filter($r, fn ($v) => trim((string) $v) !== '')) {
                continue;
            }
            $assoc = [];
            foreach ($headers as $i => $h) {
                $assoc[$h] = isset($r[$i]) ? trim((string) $r[$i]) : '';
            }
            $rows[] = $assoc;
        }
        return $rows;
    }

    /** Stream a download in CSV (default) or XLSX. */
    public static function download(string $filename, array $headers, iterable $rows, string $format = 'csv'): StreamedResponse
    {
        if ($format === 'xlsx') {
            return new StreamedResponse(function () use ($headers, $rows) {
                $writer = new XlsxWriter();
                $writer->openToFile('php://output');
                $writer->addRow(Row::fromValues($headers));
                foreach ($rows as $row) {
                    $writer->addRow(Row::fromValues(array_map(fn ($v) => is_numeric($v) ? $v + 0 : Sanitizer::csvCell((string) $v), array_values($row))));
                }
                $writer->close();
            }, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$filename.'.xlsx"',
            ]);
        }

        return new StreamedResponse(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ',', '"', '\\');
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => Sanitizer::csvCell((string) $v), array_values($row)), ',', '"', '\\');
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.csv"',
        ]);
    }
}
