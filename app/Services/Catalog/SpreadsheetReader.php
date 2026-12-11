<?php

namespace App\Services\Catalog;

use RuntimeException;

/**
 * Reads CSV (and .xlsx when OpenSpout is installed) into associative rows keyed by the header.
 * Yields [spreadsheetLineNumber => row]. Blank lines are skipped.
 */
class SpreadsheetReader
{
    /** @return \Generator<int,array<string,string>> */
    public function rows(string $path, string $extension): \Generator
    {
        $extension = strtolower($extension);

        if ($extension === 'xlsx') {
            yield from $this->xlsx($path);

            return;
        }

        yield from $this->csv($path);
    }

    public static function supportsXlsx(): bool
    {
        return class_exists(\OpenSpout\Reader\XLSX\Reader::class);
    }

    private function csv(string $path): \Generator
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            throw new RuntimeException('The file could not be read.');
        }

        try {
            $first = fgets($handle);
            if ($first === false) {
                throw new RuntimeException('The file is empty.');
            }
            $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
            // Excel in some locales saves with semicolons.
            $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            $header = $this->header(str_getcsv($first, $delimiter));

            $line = 1;
            while (($cells = fgetcsv($handle, null, $delimiter)) !== false) {
                $line++;
                if ($row = $this->combine($header, $cells)) {
                    yield $line => $row;
                }
            }
        } finally {
            fclose($handle);
        }
    }

    private function xlsx(string $path): \Generator
    {
        if (! self::supportsXlsx()) {
            throw new RuntimeException('Excel files are not supported on this server. Save the sheet as “CSV UTF-8” and upload that.');
        }

        $reader = new \OpenSpout\Reader\XLSX\Reader;
        $reader->open($path);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $header = null;
                $line = 0;
                foreach ($sheet->getRowIterator() as $row) {
                    $line++;
                    $cells = array_map(fn ($c) => $c instanceof \DateTimeInterface ? $c->format('Y-m-d') : (string) $c, $row->toArray());
                    if ($header === null) {
                        $header = $this->header($cells);

                        continue;
                    }
                    if ($assoc = $this->combine($header, $cells)) {
                        yield $line => $assoc;
                    }
                }
                break; // first sheet only
            }
        } finally {
            $reader->close();
        }
    }

    /** @return array<int,string> */
    private function header(array $cells): array
    {
        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $cells);
        if (! in_array('sku', $header, true)) {
            throw new RuntimeException('The first row must be the header and include a “sku” column. Download the template for the exact columns.');
        }

        return $header;
    }

    /** @return array<string,string>|null */
    private function combine(array $header, array $cells): ?array
    {
        if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
            return null;
        }
        $cells = array_pad(array_slice($cells, 0, count($header)), count($header), '');

        return array_filter(array_combine($header, array_map(fn ($c) => trim((string) $c), $cells)), fn ($v, $k) => $k !== '', ARRAY_FILTER_USE_BOTH);
    }
}
