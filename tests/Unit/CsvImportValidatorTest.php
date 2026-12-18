<?php

namespace Tests\Unit;

use App\Support\CsvImportValidator;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Tests\TestCase;

class CsvImportValidatorTest extends TestCase
{
    private string $csvPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->csvPath = tempnam(
            sys_get_temp_dir(),
            'csv_import_'
        );
    }

    protected function tearDown(): void
    {
        if (isset($this->csvPath) && is_file($this->csvPath)) {
            unlink($this->csvPath);
        }

        parent::tearDown();
    }

    private function createCsv(string $content): void
    {
        file_put_contents($this->csvPath, $content);
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
        ];
    }

    private function headers(): array
    {
        return ['name', 'email'];
    }

    public function test_it_validates_a_correct_csv_file(): void
    {
        $this->createCsv(
            "name,email\nJohn,john@example.com\nJane,jane@example.com"
        );

        $result = CsvImportValidator::validate(
            $this->csvPath,
            $this->headers(),
            $this->rules()
        );

        $this->assertTrue($result['valid']);
        $this->assertCount(2, $result['rows']);
        $this->assertSame([], $result['errors']);
    }

    public function test_it_detects_missing_required_headers(): void
    {
        $this->createCsv("name,phone\nJohn,123456");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Missing required headers');

        CsvImportValidator::validate(
            $this->csvPath,
            $this->headers(),
            $this->rules()
        );
    }

    public function test_it_detects_duplicate_headers(): void
    {
        $this->createCsv(
            "name,email,Email\nJohn,john@example.com,other@example.com"
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Duplicate CSV headers');

        CsvImportValidator::validate(
            $this->csvPath,
            $this->headers(),
            $this->rules()
        );
    }

    public function test_it_rejects_invalid_row_data(): void
    {
        $this->createCsv(
            "name,email\nJohn,invalid-email"
        );

        $result = CsvImportValidator::validate(
            $this->csvPath,
            $this->headers(),
            $this->rules()
        );

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey(2, $result['errors']);
        $this->assertSame([], $result['rows']);
    }

    public function test_it_detects_column_count_mismatch(): void
    {
        $this->createCsv(
            "name,email\nJohn,john@example.com,extra"
        );

        $result = CsvImportValidator::validate(
            $this->csvPath,
            $this->headers(),
            $this->rules()
        );

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey(2, $result['errors']);
    }

    public function test_it_removes_utf8_bom_from_first_header(): void
    {
        $this->createCsv(
            "\xEF\xBB\xBFname,email\nJohn,john@example.com"
        );

        $result = CsvImportValidator::validate(
            $this->csvPath,
            $this->headers(),
            $this->rules()
        );

        $this->assertTrue($result['valid']);
        $this->assertSame('name', $result['headers'][0]);
    }

    public function test_it_rejects_excessive_rows(): void
    {
        $this->createCsv(
            "name,email\n" .
            "John,john@example.com\n" .
            "Jane,jane@example.com"
        );

        $result = CsvImportValidator::validate(
            $this->csvPath,
            $this->headers(),
            $this->rules(),
            1
        );

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey(3, $result['errors']);
    }

    public function test_it_rejects_empty_files(): void
    {
        $this->createCsv('');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('CSV file is empty');

        CsvImportValidator::validate(
            $this->csvPath,
            $this->headers(),
            $this->rules()
        );
    }
}
