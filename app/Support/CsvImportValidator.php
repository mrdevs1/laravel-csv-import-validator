
<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use RuntimeException;

class CsvImportValidator
{
    /**
     * Validate a CSV file and its individual rows.
     */
    public static function validate(
        string $path,
        array $requiredHeaders,
        array $rules,
        int $maxRows = 5000
    ): array {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException(
                'The CSV file does not exist or cannot be read.'
            );
        }

        if ($maxRows < 1) {
            throw new RuntimeException(
                'The maximum row limit must be greater than zero.'
            );
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Unable to open CSV file.');
        }

        try {
            return self::process(
                $handle,
                $requiredHeaders,
                $rules,
                $maxRows
            );
        } finally {
            fclose($handle);
        }
    }

    private static function process(
        $handle,
        array $requiredHeaders,
        array $rules,
        int $maxRows
    ): array {
        $headers = fgetcsv($handle, null, ',', '"', '\\');

        if ($headers === false || $headers === [null]) {
            throw new RuntimeException('The CSV file is empty.');
        }

        // Remove UTF-8 BOM from the first header.
        $headers[0] = preg_replace(
            '/^\xEF\xBB\xBF/',
            '',
            (string) $headers[0]
        );

        $headers = array_map(
            fn ($header) => trim((string) $header),
            $headers
        );

        if (in_array('', $headers, true)) {
            throw new RuntimeException(
                'CSV headers cannot be empty.'
            );
        }

        $normalizedHeaders = array_map(
            fn ($header) => strtolower($header),
            $headers
        );

        if (
            count($normalizedHeaders) !==
            count(array_unique($normalizedHeaders))
        ) {
            throw new RuntimeException(
                'Duplicate CSV headers are not allowed.'
            );
        }

        $missingHeaders = array_diff(
            $requiredHeaders,
            $headers
        );

        if ($missingHeaders !== []) {
            throw new RuntimeException(
                'Missing required headers: ' .
                implode(', ', $missingHeaders)
            );
        }

        $rows = [];
        $errors = [];
        $rowNumber = 1;

        while (
            ($values = fgetcsv(
                $handle,
                null,
                ',',
                '"',
                '\\'
            )) !== false
        ) {
            if ($values === [null]) {
                continue;
            }

            $rowNumber++;

            if (count($rows) + count($errors) >= $maxRows) {
                $errors[$rowNumber][] = 'Maximum CSV row limit exceeded.';
                break;
            }

            if (count($values) !== count($headers)) {
                $errors[$rowNumber][] =
                    'Column count does not match the CSV header.';
                continue;
            }

            $data = array_combine($headers, $values);

            $validator = Validator::make($data, $rules);

            if ($validator->fails()) {
                $errors[$rowNumber] = $validator->errors()->all();
                continue;
            }

            $rows[] = $validator->validated();
        }

        return [
            'valid' => $errors === [],
            'headers' => $headers,
            'rows' => $rows,
            'errors' => $errors,
        ];
    }
}
