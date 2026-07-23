<?php

namespace App\Services\Csv;

use Generator;
use RuntimeException;
use SplFileObject;

final class CsvReader
{
    /**
     * @return Generator<int, array<string, string|null>>
     */
    public function read(string $filePath): Generator
    {
        if (! is_file($filePath)) {
            throw new RuntimeException(
                "CSV file not found: {$filePath}"
            );
        }

        $file = new SplFileObject($filePath);

        $file->setFlags(
            SplFileObject::READ_CSV
            | SplFileObject::SKIP_EMPTY
            | SplFileObject::DROP_NEW_LINE
        );

        $headers = $file->fgetcsv();

        if (
            $headers === false
            || $headers === [null]
        ) {
            throw new RuntimeException(
                'CSV file is empty.'
            );
        }

        $headers = $this->normalizeHeaders(
            $headers
        );

        $rowNumber = 1;

        foreach ($file as $row) {
            if (
                $row === [null]
                || $row === false
            ) {
                continue;
            }

            $rowNumber++;

            $row = array_pad(
                $row,
                count($headers),
                null
            );

            $data = array_combine(
                $headers,
                array_slice(
                    $row,
                    0,
                    count($headers)
                )
            );

            $data['_row_number'] = $rowNumber;

            yield $data;
        }
    }

    public function headers(string $filePath): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException(
                "CSV file not found: {$filePath}"
            );
        }

        $file = new SplFileObject($filePath);

        $file->setFlags(
            SplFileObject::READ_CSV
            | SplFileObject::SKIP_EMPTY
            | SplFileObject::DROP_NEW_LINE
        );

        $headers = $file->fgetcsv();

        if ($headers === false || $headers === [null]) {
            throw new RuntimeException(
                'CSV file is empty.'
            );
        }

        return $this->normalizeHeaders($headers);
    }

    /**
     * @param array<int, mixed> $headers
     * @return array<int, string>
     */
    private function normalizeHeaders(array $headers): array
    {
        return array_map(
            static fn ($header): string => trim(
                (string) $header
            ),
            $headers
        );
    }
}