<?php

namespace App\Services\Csv;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CsvValidator
{
    private const REQUIRED_HEADERS = [
        'handle',
        'title',
    ];

    private const HEADER_MAP = [
        'handle'       => 'handle',
        'title'        => 'title',
        'body (html)'  => 'body_html',
        'body_html'    => 'body_html',
        'vendor'       => 'vendor',
        'type'         => 'product_type',
        'product_type' => 'product_type',
        'tags'         => 'tags',
        'published'    => 'published',
    ];

    /**
     * Clean string from UTF-8 BOM and non-printable characters.
     */
    private function cleanString(string $string): string
    {
        // Strip UTF-8 BOM (\xef\xbb\xbf)
        $string = preg_replace('/\x{EF}\x{BB}\x{BF}/u', '', $string);
        // Strip hidden non-printable characters
        $string = preg_replace('/[^\x20-\x7E]/u', '', $string);

        return trim(strtolower($string));
    }

    private function normalizeHeader(string $header): string
    {
        $clean = $this->cleanString($header);

        return self::HEADER_MAP[$clean] ?? $clean;
    }

    /**
     * @param array<int, string> $headers
     */
    public function validateHeaders(array $headers): void
    {
        $normalizedHeaders = array_map(
            fn (string $header): string => $this->normalizeHeader($header),
            $headers
        );

        $missingHeaders = array_diff(
            self::REQUIRED_HEADERS,
            $normalizedHeaders
        );

        if ($missingHeaders !== []) {
            throw new RuntimeException(
                'Missing required CSV columns: '
                . implode(', ', $missingHeaders)
            );
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    public function validateRow(array $row): array
    {
        $normalizedRow = [];
        foreach ($row as $key => $value) {
            $mappedKey = $this->normalizeHeader((string) $key);
            $normalizedRow[$mappedKey] = $value;
        }

        $validator = Validator::make(
            $normalizedRow,
            [
                'handle'       => ['required', 'string', 'max:255'],
                'title'        => ['required', 'string', 'max:255'],
                'body_html'    => ['nullable', 'string'],
                'vendor'       => ['nullable', 'string', 'max:255'],
                'product_type' => ['nullable', 'string', 'max:255'],
                'tags'         => ['nullable', 'string'],
                'published'    => ['nullable'],
            ]
        );

        if ($validator->fails()) {
            throw ValidationException::withMessages(
                $validator->errors()->toArray()
            );
        }

        return $validator->validated();
    }
}