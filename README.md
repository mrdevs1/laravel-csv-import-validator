
# Laravel CSV Import Validator

A reusable CSV validation utility for Laravel applications.

It checks CSV headers, detects duplicate columns, validates row structures, and applies Laravel validation rules to individual rows before importing data.

## Features

- Validate required CSV headers.
- Detect duplicate column names.
- Validate individual CSV rows.
- Apply Laravel validation rules to row values.
- Detect missing and extra columns.
- Configure maximum row limits.
- Return row-specific validation errors.
- Handle UTF-8 byte order marks.
- No additional package dependencies.

## Requirements

- PHP 8.3+
- Laravel 13.x

## Installation

Copy the following file into your Laravel application:

`app/Support/CsvImportValidator.php`

No service provider registration is required.

## Usage

Import the validator:

```php
use App\Support\CsvImportValidator;
```

### Define the expected columns

```php
$requiredHeaders = [
    'name',
    'email',
    'phone',
];
```

### Define row validation rules

```php
$rules = [
    'name' => ['required', 'string', 'max:255'],
    'email' => ['required', 'email'],
    'phone' => ['nullable', 'string', 'max:30'],
];
```

### Validate a CSV file

```php
$result = CsvImportValidator::validate(
    storage_path('app/imports/customers.csv'),
    $requiredHeaders,
    $rules
);
```

### Check the result

```php
if (! $result['valid']) {
    return response()->json([
        'message' => 'CSV validation failed.',
        'errors' => $result['errors'],
    ], 422);
}
```

### Process validated rows

```php
foreach ($result['rows'] as $row) {
    // Import validated row data.
}
```

Only validated rows are included in the `rows` result.

## Configure the row limit

The default maximum is 5,000 data rows.

```php
$result = CsvImportValidator::validate(
    storage_path('app/imports/customers.csv'),
    $requiredHeaders,
    $rules,
    1000
);
```

## Result structure

The validator returns:

- `valid`: Whether the entire CSV passed validation.
- `headers`: The CSV column names.
- `rows`: Validated rows, keyed by column name.
- `errors`: Row-specific validation errors.

If any row fails validation, the overall result is invalid. Do not import the returned valid rows unless the entire result is valid.

## Important Notes

- Validate uploaded files before reading them.
- Use a reasonable upload size limit.
- Set a suitable maximum row count.
- Do not import partially validated data.
- Use database transactions when importing related records.
- Check duplicate records against your database separately.
- This validator does not automatically insert records.

## Testing

Run:

```bash
php artisan test --filter=CsvImportValidatorTest
```

## License

MIT
